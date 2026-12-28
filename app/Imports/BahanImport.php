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

class BahanImport implements ToCollection, WithHeadingRow, SkipsEmptyRows, WithValidation
{
    public function collection(Collection $rows)
    {
        DB::transaction(function () use ($rows) {
            $nextNumber = $this->nextCodeNumber();

            foreach ($rows as $index => $row) {
                $relationships = $this->resolveRelationships($row, $index + 2);

                $spesifikasi = $this->nullableValue($row['spesifikasi'] ?? null);

                // Cari bahan yang sudah ada dengan paket, nama_bahan, dan spesifikasi yang sama
                $bahanQuery = Bahan::where('nama_bahan', $row['nama_bahan'])
                    ->where('paket_id', $relationships['paket_id']);

                if ($spesifikasi !== null) {
                    $bahan = $bahanQuery->whereRaw('LOWER(TRIM(spesifikasi)) = ?', [strtolower(trim($spesifikasi))])->first();
                } else {
                    $bahan = $bahanQuery->first();
                }

                if (!$bahan) {
                    $bahan = Bahan::create([
                        'kode_bahan'           => 'BHN' . str_pad($nextNumber++, 3, '0', STR_PAD_LEFT),
                        'nama_bahan'           => $row['nama_bahan'],
                        'spesifikasi'          => $spesifikasi ?? '-',
                        'satuan'               => $row['satuan'],
                        'kategori'             => $row['kategori'] ?? null,
                        'deskripsi'            => $row['deskripsi'] ?? null,
                        'kejuruan_id'          => $relationships['kejuruan_id'],
                        'program_pelatihan_id' => $relationships['program_pelatihan_id'],
                        'paket_id'             => $relationships['paket_id'],
                    ]);
                }

                BahanMasuk::create([
                    'kejuruan_id'      => $bahan->kejuruan_id,
                    'bahan_id'         => $bahan->id,
                    'paket_id'         => $bahan->paket_id,
                    'nama_bahan'       => $bahan->nama_bahan,
                    'jumlah'           => $row['jumlah'],
                    'satuan'           => $bahan->satuan,
                ]);
            }
        });
    }

    public function rules(): array
    {
        return [
            'nama_bahan'           => 'required|string|max:255',
            'spesifikasi'          => 'nullable|string',
            'satuan'               => 'required|string|max:255',
            'kategori'             => 'nullable|string|max:255',
            'deskripsi'            => 'nullable|string',
            'kejuruan'             => 'required|string|max:255',
            'program_pelatihan'    => 'required|string|max:255',
            'kode_paket'           => 'required|string|max:255',
            'jumlah'               => 'required|integer|min:0',
        ];
    }

    private function nextCodeNumber(): int
    {
        $latestBahan = Bahan::where('kode_bahan', 'like', 'BHN%')
            ->orderByDesc('id')
            ->first();

        return $latestBahan ? ((int) substr($latestBahan->kode_bahan, 3)) + 1 : 1;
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