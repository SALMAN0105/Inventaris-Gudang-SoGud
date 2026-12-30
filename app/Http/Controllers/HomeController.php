<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Barang;
use App\Models\Bahan;
use App\Models\BahanMasuk;
use App\Models\BahanKeluar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $user = Auth::user();

        // 1. INSTRUKTUR: Langsung diarahkan ke permintaan bahan
         if ($user->isInstruktur() || $user->role == 'pegawai_biasa') {
        return redirect()->route('pegawai.dashboard');
    }
        
        

        // 2. ADMIN & SUPER ADMIN: Menampilkan Dashboard Statistik
        $totalBarang = Barang::count();
        $totalBahan = Bahan::count();
        $totalKejuruan = DB::table('kejuruan')->count();
        $totalBahanMasuk = BahanMasuk::sum('jumlah') ?? 0;
        $totalBahanKeluar = BahanKeluar::sum('jumlah') ?? 0;
        
        $bahanMasukBulanIni = BahanMasuk::whereMonth('tanggal_masuk', date('m'))
            ->whereYear('tanggal_masuk', date('Y'))->sum('jumlah') ?? 0;
        
        $bahanKeluarBulanIni = BahanKeluar::whereMonth('tanggal_keluar', date('m'))
            ->whereYear('tanggal_keluar', date('Y'))->sum('jumlah') ?? 0;
        
        $stokPerBarang = Bahan::withCount(['bahanMasuk as total_masuk' => function($q) { $q->select(DB::raw('COALESCE(SUM(jumlah), 0)')); }])
            ->withCount(['bahanKeluar as total_keluar' => function($q) { $q->select(DB::raw('COALESCE(SUM(jumlah), 0)')); }])
            ->get()->map(function($bahan) {
                $bahan->stok_tersedia = $bahan->total_masuk - $bahan->total_keluar;
                return $bahan;
            });

        $stokPerKejuruan = DB::table('kejuruan')
            ->leftJoinSub(DB::table('bahan_masuk')->select('kejuruan_id', DB::raw('SUM(jumlah) as total_masuk'))->groupBy('kejuruan_id'), 'masuk', 'kejuruan.id', '=', 'masuk.kejuruan_id')
            ->leftJoinSub(DB::table('bahan_keluar')->select('kejuruan_id', DB::raw('SUM(jumlah) as total_keluar'))->groupBy('kejuruan_id'), 'keluar', 'kejuruan.id', '=', 'keluar.kejuruan_id')
            ->select('kejuruan.id', 'kejuruan.nama_kejuruan', 
                DB::raw('COALESCE(masuk.total_masuk, 0) as total_masuk'),
                DB::raw('COALESCE(keluar.total_keluar, 0) as total_keluar'),
                DB::raw('(COALESCE(masuk.total_masuk, 0) - COALESCE(keluar.total_keluar, 0)) as stok_tersedia'))
            ->get();
        
        $transaksiMasuk = BahanMasuk::with(['bahan', 'kejuruan'])->latest('tanggal_masuk')->take(5)->get()->map(fn($i) => ['jenis' => 'Masuk', 'tanggal' => $i->tanggal_masuk, 'bahan' => $i->nama_bahan, 'barang' => $i->bahan->nama_bahan ?? '-', 'kejuruan' => $i->kejuruan->nama_kejuruan ?? '-', 'jumlah' => $i->jumlah, 'keterangan' => $i->supplier]);
        $transaksiKeluar = BahanKeluar::with(['bahan', 'kejuruan'])->latest('tanggal_keluar')->take(5)->get()->map(fn($i) => ['jenis' => 'Keluar', 'tanggal' => $i->tanggal_keluar, 'bahan' => $i->nama_bahan, 'barang' => $i->bahan->nama_bahan ?? '-', 'kejuruan' => $i->kejuruan->nama_kejuruan ?? '-', 'jumlah' => $i->jumlah, 'keterangan' => $i->keterangan ?? '-']);
        
        $transaksiTerbaru = $transaksiMasuk->concat($transaksiKeluar)->sortByDesc('tanggal')->take(10);
        
        // Panel peringatan stok hanya untuk Admin Gudang.
        $peringatanStok = null;
        if ($user->isAdminGudang()) {
            $daftarPeringatan = \App\Support\PeringatanStok::daftar();
            $peringatanStok = [
                'ringkasan' => \App\Support\PeringatanStok::ringkasan($daftarPeringatan),
                'teratas' => $daftarPeringatan->take(5),
            ];
        }

        return view('home', compact(
            'totalBarang', 'totalBahan', 'totalKejuruan', 'totalBahanMasuk', 'totalBahanKeluar',
            'bahanMasukBulanIni', 'bahanKeluarBulanIni', 'stokPerBarang', 'stokPerKejuruan', 'transaksiTerbaru', 'peringatanStok'
        ));
    }
}