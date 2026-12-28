<?php

namespace App\Imports;

use App\Models\Bahan;
use App\Models\BahanMasuk;
use App\Models\BahanKeluar;
use App\Models\Kejuruan;
use App\Models\Paket;
use App\Models\ProgramPelatihan;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithValidation;
use Illuminate\Support\Collection;

class BahanKeluarImport implements ToCollection, WithHeadingRow, SkipsEmptyRows, WithValidation
{
    protected $tanggal_keluar;
    protected $instruktur;
    protected $keterangan;
    protected $gambarPath;
    protected $allowZero;
    public $zeroQuantityRows = [];

    public function __construct($tanggal_keluar, $instruktur, $keterangan, $gambarPath = null, $allowZero = false)
    {
        $this->tanggal_keluar = $tanggal_keluar;
        $this->instruktur = $instruktur;
        $this->keterangan = $keterangan;
        $this->gambarPath = $gambarPath;
        $this->allowZero = $allowZero;
    }

    public function collection(Collection $rows)
    {
        DB::transaction(function () use ($rows) {
            $preparedEntries = [];
            $this->zeroQuantityRows = [];

            foreach ($rows as $index => $row) {
                // Determine row number for error messages
                $excelRow = $index + 2;

                $relationships = $this->resolveRelationships($row, $excelRow);
                
                // Cari Bahan berdasarkan nama, paket, dan spesifikasi (jika spesifikasi ada di excel)
                $bahanQuery = Bahan::where('nama_bahan', $row['nama_bahan']);
                if ($relationships['kejuruan_id']) {
                    $bahanQuery->where('kejuruan_id', $relationships['kejuruan_id']);
                }
                if ($relationships['program_pelatihan_id']) {
                    $bahanQuery->where('program_pelatihan_id', $relationships['program_pelatihan_id']);
                }
                if ($relationships['paket_id']) {
                    $bahanQuery->where('paket_id', $relationships['paket_id']);
                }

                $spesifikasiValue = $this->nullableValue($row['spesifikasi'] ?? null);
                if ($spesifikasiValue !== null) {
                    $bahan = (clone $bahanQuery)->whereRaw('LOWER(TRIM(spesifikasi)) = ?', [strtolower(trim($spesifikasiValue))])->first();
                } else {
                    $bahan = $bahanQuery->first();
                }

                if (!$bahan) {
                    $specInfo = $spesifikasiValue ? " (Spesifikasi: {$spesifikasiValue})" : "";
                    throw new \InvalidArgumentException("Baris {$excelRow}: Bahan dengan nama '{$row['nama_bahan']}'{$specInfo} tidak ditemukan. Pastikan bahan sudah terdaftar di Master Data.");
                }

                $jumlah = (int) ($row['jumlah'] ?? 0);

                // Cek Stok hanya jika jumlah > 0 (perhitungkan juga pemakaian bahan yang sama pada baris sebelumnya di file yang sama)
                $usedInThisImport = 0;
                foreach ($preparedEntries as $prevEntry) {
                    if ($prevEntry['bahan']->id === $bahan->id && $prevEntry['relationships']['paket_id'] === $relationships['paket_id']) {
                        $usedInThisImport += $prevEntry['jumlah'];
                    }
                }

                $stokMasuk = BahanMasuk::where('paket_id', $relationships['paket_id'])
                    ->where('bahan_id', $bahan->id)
                    ->sum(\Illuminate\Support\Facades\DB::raw('jumlah + COALESCE(sisa_peralihan, 0)'));
                $stokKeluar = BahanKeluar::where('paket_id', $relationships['paket_id'])
                    ->where('bahan_id', $bahan->id)
                    ->sum('jumlah');
                $stokTersedia = $stokMasuk - $stokKeluar - $usedInThisImport;

                if ($jumlah > 0 && $jumlah > $stokTersedia) {
                    $specDesc = $bahan->spesifikasi ? " [{$bahan->spesifikasi}]" : "";
                    throw new \InvalidArgumentException("Baris {$excelRow}: Stok '{$row['nama_bahan']}'{$specDesc} tidak mencukupi. Diminta: {$jumlah}, Sisa Tersedia: {$stokTersedia}.");
                }

                if ($jumlah === 0) {
                    $this->zeroQuantityRows[] = [
                        'row'        => $excelRow,
                        'nama_bahan' => $bahan->nama_bahan . ($bahan->spesifikasi && $bahan->spesifikasi !== '-' ? " ({$bahan->spesifikasi})" : ""),
                        'jumlah'     => 0,
                    ];
                }

                $preparedEntries[] = [
                    'relationships' => $relationships,
                    'bahan'         => $bahan,
                    'jumlah'        => $jumlah,
                ];
            }

            // Jika ada baris dengan jumlah 0 dan belum dikonfirmasi oleh user
            if (!$this->allowZero && !empty($this->zeroQuantityRows)) {
                throw new \Exception("HAS_ZERO_QUANTITY");
            }

            // Buat record bahan keluar
            foreach ($preparedEntries as $entry) {
                $relationships = $entry['relationships'];
                $bahan = $entry['bahan'];
                $jumlah = $entry['jumlah'];

                $transaksi = \App\Models\TransaksiBahanKeluar::firstOrCreate(
                    [
                        'paket_id'          => $relationships['paket_id'],
                        'instruktur'        => $this->instruktur,
                        'tanggal_transaksi' => $this->tanggal_keluar,
                    ],
                    [
                        'kode_transaksi'    => \App\Models\TransaksiBahanKeluar::generateKodeTransaksi($this->tanggal_keluar),
                        'kejuruan_id'       => $relationships['kejuruan_id'],
                        'keterangan'        => $this->keterangan,
                        'status'            => 'menunggu',
                        'gambar'            => $this->gambarPath,
                    ]
                );

                BahanKeluar::create([
                    'kode_transaksi'     => $transaksi->kode_transaksi,
                    'transaksi_bahan_id' => $transaksi->id,
                    'gudang_id'          => $bahan->gudang_id ?? null,
                    'kejuruan_id'        => $relationships['kejuruan_id'],
                    'bahan_id'           => $bahan->id,
                    'paket_id'           => $relationships['paket_id'],
                    'nama_bahan'         => $bahan->nama_bahan,
                    'jumlah'             => $jumlah,
                    'satuan'             => $bahan->satuan,
                    'tanggal_keluar'     => $this->tanggal_keluar,
                    'instruktur'         => $this->instruktur,
                    'keterangan'         => $this->keterangan,
                    'gambar'             => $this->gambarPath,
                    'status'             => 'menunggu'
                ]);
            }
        });
    }

    public function rules(): array
    {
        return [
            'kejuruan'             => 'required|string',
            'program_pelatihan'    => 'required|string',
            'kode_paket'           => 'required|string',
            'nama_bahan'           => 'required|string',
            'spesifikasi'          => 'nullable|string',
            'jumlah'               => 'required|numeric|min:0',
        ];
    }

    public function customValidationMessages(): array
    {
        return [
            'kejuruan.required'          => 'Kolom kejuruan wajib diisi.',
            'program_pelatihan.required' => 'Kolom program_pelatihan wajib diisi.',
            'kode_paket.required'        => 'Kolom kode_paket wajib diisi.',
            'nama_bahan.required'        => 'Kolom nama_bahan wajib diisi.',
            'jumlah.required'            => 'Kolom jumlah wajib diisi.',
            'jumlah.numeric'             => 'Kolom jumlah harus berupa angka.',
            'jumlah.min'                 => 'Kolom jumlah tidak boleh bernilai negatif.',
        ];
    }

    private function nullableValue($value)
    {
        return $value === null || $value === '' ? null : $value;
    }

    private function resolveRelationships(Collection $row, int $excelRow): array
    {
        $kejuruanName = $this->nullableValue($row['kejuruan'] ?? null);
        $programName = $this->nullableValue($row['program_pelatihan'] ?? null);
        $kodePaket = $this->nullableValue($row['kode_paket'] ?? null);

        $kejuruan = $kejuruanName
            ? Kejuruan::whereRaw('LOWER(TRIM(nama_kejuruan)) = ?', [strtolower($kejuruanName)])->first()
            : null;
        if ($kejuruanName && !$kejuruan) {
            throw new \InvalidArgumentException("Baris {$excelRow}: Kejuruan '{$kejuruanName}' tidak ditemukan.");
        }

        $program = $programName
            ? ProgramPelatihan::whereRaw('LOWER(TRIM(nama_program)) = ?', [strtolower($programName)])
                ->when($kejuruan, fn ($query) => $query->where('kejuruan_id', $kejuruan->id))
                ->first()
            : null;
        if ($programName && !$program) {
            throw new \InvalidArgumentException("Baris {$excelRow}: Program pelatihan '{$programName}' tidak ditemukan untuk kejuruan tersebut.");
        }

        $paket = $kodePaket
            ? Paket::whereRaw('LOWER(TRIM(kode_paket)) = ?', [strtolower($kodePaket)])
                ->when($program, fn ($query) => $query->where('program_pelatihan_id', $program->id))
                ->first()
            : null;
        if ($kodePaket && !$paket) {
            throw new \InvalidArgumentException("Baris {$excelRow}: Kode paket '{$kodePaket}' tidak ditemukan untuk program pelatihan tersebut.");
        }

        return [
            'kejuruan_id' => $kejuruan?->id,
            'program_pelatihan_id' => $program?->id,
            'paket_id' => $paket?->id,
        ];
    }
}

