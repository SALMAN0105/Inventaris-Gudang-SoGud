<?php

namespace App\Support;

use App\Models\Bahan;
use App\Models\BarangPersediaan;
use App\Models\PerlengkapanPelatihan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Peringatan stok habis / minus untuk Admin Gudang.
 *
 * Klasifikasi: stok < 0 = minus (bermasalah), stok = 0 = habis.
 * Stok kecil yang masih positif tidak diperingatkan, karena
 * instruktur memang biasa memesan bahan sedikit-sedikit.
 */
class PeringatanStok
{
    public static function klasifikasi(int $stok): ?string
    {
        return match (true) {
            $stok < 0 => 'minus',
            $stok === 0 => 'habis',
            default => null,
        };
    }

    /**
     * Semua item bermasalah dari tiga jenis, terurut paling parah dulu
     * (minus dulu, lalu habis; lalu stok terkecil).
     *
     * @return Collection<int, array{jenis:string, nama:string, stok:int, satuan:?string, status:string, konteks:?string}>
     */
    public static function daftar(): Collection
    {
        return collect()
            ->merge(self::dariBahan())
            ->merge(self::dariPerlengkapan())
            ->merge(self::dariPersediaan())
            ->sortBy(fn ($item) => [
                ['minus' => 0, 'habis' => 1][$item['status']],
                $item['stok'],
                $item['nama'],
            ])
            ->values();
    }

    /** @return array{minus:int, habis:int, total:int} */
    public static function ringkasan(?Collection $daftar = null): array
    {
        $daftar ??= self::daftar();

        return [
            'minus' => $daftar->where('status', 'minus')->count(),
            'habis' => $daftar->where('status', 'habis')->count(),
            'total' => $daftar->count(),
        ];
    }

    private static function dariBahan(): Collection
    {
        $masuk = DB::table('bahan_masuk')
            ->select('bahan_id', DB::raw('SUM(jumlah + COALESCE(sisa_peralihan, 0)) as total'))
            ->whereNull('deleted_at')
            ->groupBy('bahan_id');
        $keluar = DB::table('bahan_keluar')
            ->select('bahan_id', DB::raw('SUM(jumlah) as total'))
            ->whereNull('deleted_at')
            ->groupBy('bahan_id');

        return Bahan::query()
            ->with(['kejuruan', 'programPelatihan', 'paket'])
            ->leftJoinSub($masuk, 'masuk', 'masuk.bahan_id', '=', 'bahan.id')
            ->leftJoinSub($keluar, 'keluar', 'keluar.bahan_id', '=', 'bahan.id')
            ->select('bahan.*', DB::raw('(COALESCE(masuk.total, 0) - COALESCE(keluar.total, 0)) as stok'))
            ->get()
            ->map(fn ($bahan) => [
                'jenis' => 'bahan',
                'nama' => $bahan->nama_bahan,
                'stok' => (int) $bahan->stok,
                'satuan' => $bahan->satuan,
                'status' => self::klasifikasi((int) $bahan->stok),
                'konteks' => collect([
                    $bahan->kejuruan?->nama_kejuruan,
                    $bahan->programPelatihan?->nama_program,
                    $bahan->paket?->kode_paket,
                ])->filter()->implode(' / ') ?: null,
            ])
            ->filter(fn ($item) => $item['status'] !== null)
            ->values();
    }

    private static function dariPerlengkapan(): Collection
    {
        return PerlengkapanPelatihan::query()
            ->with(['kejuruan', 'programPelatihan', 'paket'])
            ->where('jumlah', '<=', 0)
            ->get()
            ->map(fn ($item) => [
                'jenis' => 'perlengkapan',
                'nama' => $item->nama_perlengkapan,
                'stok' => (int) $item->jumlah,
                'satuan' => $item->satuan,
                'status' => self::klasifikasi((int) $item->jumlah),
                'konteks' => collect([
                    $item->kejuruan?->nama_kejuruan,
                    $item->programPelatihan?->nama_program,
                    $item->paket?->kode_paket,
                ])->filter()->implode(' / ') ?: null,
            ])
            ->filter(fn ($item) => $item['status'] !== null)
            ->values();
    }

    private static function dariPersediaan(): Collection
    {
        return BarangPersediaan::query()
            ->where('jumlah', '<=', 0)
            ->get()
            ->map(fn ($item) => [
                'jenis' => 'persediaan',
                'nama' => $item->nama_barang,
                'stok' => (int) $item->jumlah,
                'satuan' => $item->satuan,
                'status' => self::klasifikasi((int) $item->jumlah),
                'konteks' => collect([$item->kategori, $item->lokasi])->filter()->implode(' / ') ?: null,
            ])
            ->filter(fn ($item) => $item['status'] !== null)
            ->values();
    }
}
