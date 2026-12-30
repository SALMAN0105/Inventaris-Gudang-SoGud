<?php

namespace App\Http\Controllers;

use App\Support\PeringatanStok;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Peringatan stok habis/minus, khusus Admin Gudang
 * (middleware admin.gudang di route). Panelnya di dashboard,
 * daftar lengkap dibuka dari tombol di panel itu.
 */
class AdminGudangStokController extends Controller
{
    /** Daftar lengkap stok bermasalah, bisa difilter dan dicari. */
    public function peringatan(Request $request)
    {
        $daftar = PeringatanStok::daftar();
        $ringkasan = PeringatanStok::ringkasan($daftar);

        $jenis = $request->query('jenis');
        $status = $request->query('status');
        $cari = trim((string) $request->query('cari', ''));

        $tersaring = $daftar
            ->when(in_array($jenis, ['bahan', 'perlengkapan', 'persediaan'], true),
                fn ($c) => $c->where('jenis', $jenis))
            ->when(in_array($status, ['minus', 'habis'], true),
                fn ($c) => $c->where('status', $status))
            ->when($cari !== '',
                fn ($c) => $c->filter(fn ($item) => str_contains(
                    mb_strtolower($item['nama'] . ' ' . ($item['konteks'] ?? '')),
                    mb_strtolower($cari)
                )))
            ->values();

        $halaman = LengthAwarePaginator::resolveCurrentPage();
        $items = new LengthAwarePaginator(
            $tersaring->forPage($halaman, 10)->values(),
            $tersaring->count(),
            10,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('admin_gudang.peringatan_stok', [
            'items' => $items,
            'ringkasan' => $ringkasan,
            'jenis' => $jenis,
            'status' => $status,
            'cari' => $cari,
        ]);
    }

}
