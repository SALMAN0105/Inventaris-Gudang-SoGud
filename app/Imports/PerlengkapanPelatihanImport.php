<?php

namespace App\Imports;

use App\Models\PerlengkapanPelatihan;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class PerlengkapanPelatihanImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        // Pastikan nama kolom di baris pertama Excel (Heading) sesuai dengan key array di bawah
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
}