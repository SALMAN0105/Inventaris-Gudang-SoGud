<?php

namespace App\Support;

use App\Exceptions\StokTidakCukupException;
use App\Models\Bahan;
use App\Models\BahanKeluar;
use App\Models\BahanMasuk;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Penjaga stok tidak boleh minus.
 *
 * Dua bentuk stok di SoGud:
 * - Master berkolom jumlah (perlengkapan pelatihan, barang persediaan):
 *   kurangiMaster() mengunci baris master, memeriksa, baru mengurangi.
 * - Bahan: stok dihitung dari total bahan masuk (+ sisa peralihan)
 *   dikurangi total bahan keluar, per paket seperti pemeriksaan yang
 *   sudah ada. pastikanKeluarBahan() menolak keluar melebihi stok.
 *
 * Panggil di dalam DB::transaction agar penguncian baris efektif dan
 * dua proses bersamaan tidak lolos berdua.
 */
class StokGuard
{
    /**
     * Kurangi kolom jumlah master sejumlah $jumlah, atau lempar
     * StokTidakCukupException bila stok tidak cukup (tidak ada
     * pengurangan sebagian).
     */
    public static function kurangiMaster(Model $master, int $jumlah, string $nama): void
    {
        if ($jumlah <= 0) {
            return;
        }

        $query = $master->newQuery();
        if (method_exists($master, 'trashed')) {
            $query->withTrashed();
        }
        $terkunci = $query->whereKey($master->getKey())->lockForUpdate()->first() ?? $master;
        $stok = (int) $terkunci->jumlah;

        if ($jumlah > $stok) {
            throw StokTidakCukupException::buat($nama, $stok, $jumlah);
        }

        $terkunci->decrement('jumlah', $jumlah);
        $master->jumlah = $stok - $jumlah;
    }

    /** Periksa saja tanpa mengurangi (untuk validasi batch sebelum menulis). */
    public static function pastikanMasterCukup(Model $master, int $jumlah, string $nama): void
    {
        if ($jumlah <= 0) {
            return;
        }

        $query = $master->newQuery();
        if (method_exists($master, 'trashed')) {
            $query->withTrashed();
        }
        $terkunci = $query->whereKey($master->getKey())->lockForUpdate()->first() ?? $master;
        $stok = (int) $terkunci->jumlah;

        if ($jumlah > $stok) {
            throw StokTidakCukupException::buat($nama, $stok, $jumlah);
        }
    }

    /** Stok bahan saat ini: total masuk (+ sisa peralihan) - total keluar. */
    public static function stokBahan(int $bahanId, ?int $paketId = null): int
    {
        $masuk = BahanMasuk::where('bahan_id', $bahanId)
            ->when($paketId, fn ($q) => $q->where('paket_id', $paketId))
            ->sum(DB::raw('jumlah + COALESCE(sisa_peralihan, 0)'));
        $keluar = BahanKeluar::where('bahan_id', $bahanId)
            ->when($paketId, fn ($q) => $q->where('paket_id', $paketId))
            ->sum('jumlah');

        return (int) $masuk - (int) $keluar;
    }

    /**
     * Tolak bahan keluar yang melebihi stok tersedia.
     * $sudahDihitung: jumlah keluar bahan yang sama yang akan dibuat
     * dalam aksi yang sama (batch), agar totalnya tidak lolos.
     */
    public static function pastikanKeluarBahan(Bahan $bahan, int $jumlah, int $sudahDihitung = 0): void
    {
        if ($jumlah <= 0) {
            return;
        }

        // Kunci baris bahan agar pemeriksaan dan penulisan keluar
        // dalam transaksi yang sama tidak disela proses lain.
        Bahan::whereKey($bahan->getKey())->lockForUpdate()->first();

        $stok = self::stokBahan($bahan->id, $bahan->paket_id ? (int) $bahan->paket_id : null) - $sudahDihitung;

        if ($jumlah > $stok) {
            throw StokTidakCukupException::buat($bahan->nama_bahan, $stok, $jumlah);
        }
    }
}
