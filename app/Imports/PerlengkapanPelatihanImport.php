<?php

namespace App\Imports;

use App\Models\PerlengkapanPelatihan;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;

class PerlengkapanPelatihanImport implements ToModel, WithHeadingRow, WithValidation, SkipsEmptyRows
{
    public function model(array $row)
    {
        // Baris tidak lengkap dilewati, bukan membuat data kosong / error 500.
        if (empty($row['nama_perlengkapan']) || empty($row['satuan'])) {
            return null;
        }

        return new PerlengkapanPelatihan([
            'nama_perlengkapan'    => $row['nama_perlengkapan'] ?? null,
            'satuan'               => $row['satuan'] ?? null,
            'jumlah'               => 0, // Default 0 seperti fungsi store Anda
            'deskripsi'            => $row['deskripsi'] ?? null,
            'kejuruan_id'          => isset($row['kejuruan_id']) && $row['kejuruan_id'] != '' ? $row['kejuruan_id'] : null,
            'program_pelatihan_id' => isset($row['program_pelatihan_id']) && $row['program_pelatihan_id'] != '' ? $row['program_pelatihan_id'] : null,
            'paket_id'             => isset($row['paket_id']) && $row['paket_id'] != '' ? $row['paket_id'] : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama_perlengkapan' => 'nullable|string|max:255',
            'satuan' => 'nullable|string|max:50',
            'deskripsi' => 'nullable|string',
        ];
    }
}
