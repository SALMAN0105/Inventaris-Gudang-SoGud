<?php

namespace App\Imports;

use App\Models\BarangPersediaan;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class BarangPersediaanImport implements ToModel, WithHeadingRow, WithValidation
{
    public function model(array $row)
    {
        return new BarangPersediaan([
            'nama_barang'  => $row['nama_barang'],
            'kode_barang'  => $row['kode_barang'] ?? null,
            'kategori'     => $row['kategori'],
            'satuan'       => $row['satuan'] ?? null,
            'lokasi'       => $row['lokasi'] ?? 'Gudang',
            'spesifikasi'  => $row['spesifikasi'] ?? null,
            'jumlah'       => 0, // Initial stock is 0, should be updated via transactions
        ]);
    }

    public function rules(): array
    {
        return [
            'nama_barang' => 'required|string|max:255',
            'kode_barang' => 'nullable|string|unique:barang_persediaans,kode_barang',
            'kategori'    => 'required|string|in:Alat Tulis Kantor,Komputer Supply,Alat Kebersihan,Bahan Kebersihan,Pemeliharaan Jaringan Listrik,Pemeliharaan Air,Perlengkapan Lainnya',
            'satuan'      => 'nullable|string|max:50',
            'lokasi'      => 'nullable|string|max:255',
            'spesifikasi' => 'nullable|string',
        ];
    }
}
