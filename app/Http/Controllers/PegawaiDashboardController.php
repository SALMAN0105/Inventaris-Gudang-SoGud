<?php

namespace App\Http\Controllers;

use App\Models\BahanKeluar;
use App\Models\PermintaanBahan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PegawaiDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        // PERBAIKAN: Mengizinkan instruktur DAN pegawai_biasa
        $user = Auth::user();
        if ($user->role !== 'instruktur' && $user->role !== 'pegawai_biasa') {
            abort(403, 'Unauthorized access');
        }
        
        // Jika pegawai belum terverifikasi, tampilkan pesan khusus
        if (!$user->is_verified) {
            return view('pegawai.pending_verification', [
                'user' => $user
            ]);
        }

        // Ambil data statistik untuk permintaan bahan milik pegawai ini
        $totalPermintaan = PermintaanBahan::where('user_id', $user->id)->count();
        $permintaanPending = PermintaanBahan::where('user_id', $user->id)
            ->where('status', 'menunggu')
            ->count();
        $permintaanDisetujui = PermintaanBahan::where('user_id', $user->id)
            ->where('status', 'disetujui')
            ->count();
        $permintaanDitolak = PermintaanBahan::where('user_id', $user->id)
            ->where('status', 'ditolak')
            ->count();

        // Ambil 5 permintaan terbaru milik pegawai ini
        $riwayatPermintaan = PermintaanBahan::with('bahan') // Include bahan relationship
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        return view('pegawai.dashboard', compact(
            'totalPermintaan',
            'permintaanPending', 
            'permintaanDisetujui', 
            'permintaanDitolak',
            'riwayatPermintaan'
        ));
    }
}