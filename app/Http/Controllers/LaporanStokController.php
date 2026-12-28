<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Bahan;
use App\Models\Barang; // Penting: Menambahkan Model Barang
use App\Models\Kejuruan;
use App\Models\ProgramPelatihan;
use App\Models\Paket;
use App\Models\BahanMasuk;
use App\Models\BahanKeluar;
use Illuminate\Pagination\Paginator;
use Illuminate\Pagination\LengthAwarePaginator;

class LaporanStokController extends Controller
{
    public function index(Request $request)
{
    $kejuruanId = $request->kejuruan_id;
    $programId = $request->program_pelatihan_id;
    $paketId = $request->paket_id;
    
    // Default: Barang
    $type = $request->get('type', 'barang'); 

    $kejuruanList = \App\Models\Kejuruan::all();
    $programList = $kejuruanId ? \App\Models\ProgramPelatihan::where('kejuruan_id', $kejuruanId)->get() : [];
    $paketList = $programId ? \App\Models\Paket::where('program_pelatihan_id', $programId)->get() : [];
    
    // Pilih Model
    if ($type == 'bahan') {
        $query = \App\Models\Bahan::query();
    } else {
        $query = \App\Models\Barang::query();
    }

    $query->with(['kejuruan', 'programPelatihan', 'paket']);
    if ($kejuruanId) $query->where('kejuruan_id', $kejuruanId);
    if ($programId) $query->where('program_pelatihan_id', $programId);
    if ($paketId) $query->where('paket_id', $paketId);
    
    $semuaData = $query->get();
    
    $allStok = $semuaData->map(function($item) use ($type) {
        /** 
         * LOGIKA FALLBACK KOLOM:
         * Kita cek apakah kolomnya bernama 'stok', 'jumlah', atau 'qty'
         */
        $stokAwal = $item->stok ?? $item->jumlah ?? $item->qty ?? 0; 

        $masukTransaksi = 0;
        $keluarTransaksi = 0;

        if ($type == 'bahan') {
            $masukTransaksi = \App\Models\BahanMasuk::where('bahan_id', $item->id)->sum(\Illuminate\Support\Facades\DB::raw('jumlah + COALESCE(sisa_peralihan, 0)'));
            $keluarTransaksi = \App\Models\BahanKeluar::where('bahan_id', $item->id)->sum('jumlah');
        }

        // PERHITUNGAN
        $totalMasuk = (int)$stokAwal + (int)$masukTransaksi;
        $sisaStok = $totalMasuk - (int)$keluarTransaksi;

        return [
            'item_data' => $item, // Menggunakan key 'item_data' agar seragam
            'masuk' => $totalMasuk, 
            'keluar' => $keluarTransaksi, 
            'sisa_stok' => $sisaStok
        ];
    });

    $currentPage = \Illuminate\Pagination\Paginator::resolveCurrentPage();
    $perPage = 15;
    $stokBarang = new \Illuminate\Pagination\LengthAwarePaginator(
        $allStok->slice(($currentPage - 1) * $perPage, $perPage)->values(),
        $allStok->count(), $perPage, $currentPage, ['path' => $request->url(), 'query' => $request->query()]
    );
    
    return view('laporan_stok.index', compact('stokBarang', 'kejuruanList', 'programList', 'paketList', 'kejuruanId', 'programId', 'paketId', 'type'));
}
}