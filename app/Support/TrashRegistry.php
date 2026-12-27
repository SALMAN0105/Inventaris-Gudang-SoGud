<?php

namespace App\Support;

use App\Models\Bahan;
use App\Models\BahanKeluar;
use App\Models\BahanMasuk;
use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\BarangPersediaan;
use App\Models\BarangPersediaanKeluar;
use App\Models\BarangPersediaanMasuk;
use App\Models\Gudang;
use App\Models\Kejuruan;
use App\Models\Paket;
use App\Models\PerlengkapanPelatihan;
use App\Models\PerlengkapanPelatihanKeluar;
use App\Models\PerlengkapanPelatihanMasuk;
use App\Models\PermintaanBahan;
use App\Models\PermintaanPerlengkapan;
use App\Models\PermintaanPersediaan;
use App\Models\ProgramPelatihan;
use App\Models\TransaksiBahanKeluar;
use App\Models\TransaksiBahanMasuk;

/**
 * Daftar jenis data yang masuk menu Data Terhapus.
 *
 * Urutan array ini juga urutan hapus permanen (purge): data anak/transaksi
 * lebih dulu, data master/struktur belakangan, supaya foreign key tidak
 * meng-cascade data yang masih aktif.
 */
class TrashRegistry
{
    /** Maksimal hari data terhapus bisa dipulihkan sebelum dihapus permanen. */
    public const RETENTION_DAYS = 30;

    /**
     * key => [model, label, kolom untuk nama tampilan]
     */
    public static function types(): array
    {
        return [
            'permintaan-bahan' => [PermintaanBahan::class, 'Permintaan Bahan', []],
            'permintaan-perlengkapan' => [PermintaanPerlengkapan::class, 'Permintaan Perlengkapan', []],
            'permintaan-persediaan' => [PermintaanPersediaan::class, 'Permintaan Persediaan', ['batch_code']],
            'bahan-masuk' => [BahanMasuk::class, 'Bahan Masuk', ['nama_bahan', 'kode_transaksi']],
            'bahan-keluar' => [BahanKeluar::class, 'Bahan Keluar', ['nama_bahan', 'kode_transaksi']],
            'transaksi-bahan-masuk' => [TransaksiBahanMasuk::class, 'Record Masuk Bahan', ['kode_transaksi']],
            'transaksi-bahan-keluar' => [TransaksiBahanKeluar::class, 'Record Keluar Bahan', ['kode_transaksi']],
            'barang-masuk' => [BarangMasuk::class, 'Barang Masuk', ['nama_barang']],
            'barang-keluar' => [BarangKeluar::class, 'Barang Keluar', ['nama_barang']],
            'persediaan-masuk' => [BarangPersediaanMasuk::class, 'Persediaan Masuk', ['nama_barang']],
            'persediaan-keluar' => [BarangPersediaanKeluar::class, 'Persediaan Keluar', ['nama_barang']],
            'perlengkapan-masuk' => [PerlengkapanPelatihanMasuk::class, 'Perlengkapan Masuk', ['nama_perlengkapan']],
            'perlengkapan-keluar' => [PerlengkapanPelatihanKeluar::class, 'Perlengkapan Keluar', ['nama_perlengkapan']],
            'bahan' => [Bahan::class, 'Data Bahan', ['nama_bahan', 'kode_bahan']],
            'barang' => [Barang::class, 'Data Barang', ['nama_barang']],
            'barang-persediaan' => [BarangPersediaan::class, 'Barang Persediaan', ['nama_barang', 'kode_barang']],
            'perlengkapan' => [PerlengkapanPelatihan::class, 'Perlengkapan Pelatihan', ['nama_perlengkapan']],
            'paket' => [Paket::class, 'Paket', ['nama_paket', 'kode_paket']],
            'program-pelatihan' => [ProgramPelatihan::class, 'Program Pelatihan', ['nama_program', 'kode_program']],
            'kejuruan' => [Kejuruan::class, 'Kejuruan', ['nama_kejuruan', 'kode_kejuruan']],
            'gudang' => [Gudang::class, 'Gudang', ['nama_gudang', 'kode_gudang']],
        ];
    }

    public static function get(string $key): ?array
    {
        return self::types()[$key] ?? null;
    }

    public static function displayName(string $key, $model): string
    {
        $definition = self::get($key);
        $label = $definition[1] ?? 'Data';

        foreach (($definition[2] ?? []) as $field) {
            $value = $model->{$field} ?? null;
            if ($value !== null && trim((string) $value) !== '') {
                return (string) $value;
            }
        }

        return $label . ' #' . $model->getKey();
    }
}
