<?php

namespace App\Http\Controllers;

use App\Models\PermintaanBahan;
use App\Models\PermintaanPerlengkapan;
use App\Models\PermintaanPersediaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Pagination\LengthAwarePaginator;

class PermintaanController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function activity(Request $request)
    {
        $user = Auth::user();
        
        // Fetch all types of requests for this user
        $bahan = PermintaanBahan::with('bahan')
            ->where('user_id', $user->id)
            ->get()
            ->map(function($item) {
                $item->type = 'Bahan';
                $item->item_name = $item->bahan->nama_bahan ?? 'N/A';
                return $item;
            });

        $perlengkapan = PermintaanPerlengkapan::with('perlengkapan')
            ->where('user_id', $user->id)
            ->get()
            ->map(function($item) {
                $item->type = 'Perlengkapan';
                $item->item_name = $item->perlengkapan->nama_perlengkapan ?? 'N/A';
                return $item;
            });

        $persediaan = PermintaanPersediaan::with('barang')
            ->where('user_id', $user->id)
            ->get()
            ->map(function($item) {
                $item->type = 'Persediaan';
                $item->item_name = $item->barang->nama_barang ?? 'N/A';
                return $item;
            });

        // Combine and sort
        $combined = $bahan->concat($perlengkapan)->concat($persediaan)
            ->sortByDesc('created_at');

        // Manual Pagination
        $page = $request->input('page', 1);
        $perPage = 15;
        $offset = ($page * $perPage) - $perPage;
        
        $paginatedItems = new LengthAwarePaginator(
            $combined->slice($offset, $perPage)->values(),
            $combined->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('pegawai.activity', compact('paginatedItems'));
    }
}
