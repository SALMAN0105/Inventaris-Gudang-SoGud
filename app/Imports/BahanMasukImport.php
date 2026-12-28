<?php

namespace App\Imports;

use App\Models\Bahan;
use App\Models\BahanMasuk;
use App\Models\Kejuruan;
use App\Models\Paket;
use App\Models\ProgramPelatihan;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithValidation;
use Illuminate\Support\Collection;

class BahanMasukImport implements ToCollection, WithHeadingRow, SkipsEmptyRows, WithValidation
{
    protected $tanggal_masuk;
    protected $supplier;
    protected $penerima_barang;
    protected $keterangan;
    protected $auto_create;
    public $missingBahan = [];

    public function __construct($tanggal_masuk, $supplier, $penerima_barang, $keterangan, $auto_create = false)
    {
        $this->tanggal_masuk = $tanggal_masuk;
        $this->supplier = $supplier;
        $this->penerima_barang = $penerima_barang;
        $this->keterangan = $keterangan;
        $this->auto_create = $auto_create;
    }

    public function collection(Collection $rows)
    {
        DB::transaction(function () use ($rows) {
            $latestBahan = Bahan::where('kode_bahan', 'like', 'BHN%')->orderByDesc('id')->first();
            $nextNumber = $latestBahan ? ((int) substr($latestBahan->kode_bahan, 3)) + 1 : 1;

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
                    if (!$this->auto_create) {
                        $this->missingBahan[] = $row['nama_bahan'] . ($spesifikasiValue ? " ({$spesifikasiValue})" : "");
                    } else {
                        $bahan = Bahan::create([
                            'kode_bahan'           => 'BHN' . str_pad($nextNumber++, 3, '0', STR_PAD_LEFT),
                            'nama_bahan'           => $row['nama_bahan'],
                            'satuan'               => $row['satuan'] ?? 'Pcs',
                            'spesifikasi'          => $spesifikasiValue ?? '-',
                            'kategori'             => '-',
                            'deskripsi'            => '-',
                            'kejuruan_id'          => $relationships['kejuruan_id'],
                            'program_pelatihan_id' => $relationships['program_pelatihan_id'],
                            'paket_id'             => $relationships['paket_id'],
                        ]);
                    }
                }

                if (empty($this->missingBahan)) {
                    $transaksi = \App\Models\TransaksiBahanMasuk::firstOrCreate(
                        [
                            'paket_id'          => $bahan->paket_id,
                            'supplier'          => $this->supplier,
                            'penerima_barang'   => $this->penerima_barang,
                            'tanggal_transaksi' => $this->tanggal_masuk,
                        ],
                        [
                            'kode_transaksi'    => \App\Models\TransaksiBahanMasuk::generateKodeTransaksi($this->tanggal_masuk),
                            'kejuruan_id'       => $bahan->kejuruan_id,
                            'keterangan'        => $this->keterangan,
                        ]
                    );

                    BahanMasuk::create([
                        'kode_transaksi'     => $transaksi->kode_transaksi,
                        'transaksi_bahan_id' => $transaksi->id,
                        'gudang_id'          => $bahan->gudang_id ?? null,
                        'kejuruan_id'        => $bahan->kejuruan_id,
                        'bahan_id'           => $bahan->id,
                        'paket_id'           => $bahan->paket_id,
                        'nama_bahan'         => $bahan->nama_bahan,
                        'jumlah'             => $row['jumlah'],
                        'satuan'             => $bahan->satuan,
                        'tanggal_masuk'      => $this->tanggal_masuk,
                        'supplier'           => $this->supplier,
                        'penerima_barang'    => $this->penerima_barang,
                        'keterangan'         => $this->keterangan,
                    ]);
                }
            }
            
            if (!empty($this->missingBahan)) {
                throw new \Exception("MISSING_BAHAN");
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
            'jumlah'               => 'required|integer|min:1',
            'satuan'               => 'nullable|string',
            'spesifikasi'          => 'nullable|string',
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
            'jumlah.integer'             => 'Kolom jumlah harus berupa angka bulat.',
            'jumlah.min'                 => 'Kolom jumlah minimal 1 (tidak boleh nol atau negatif).',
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

