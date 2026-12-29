<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Bahan;
use App\Models\PerlengkapanPelatihan;
use App\Models\BarangPersediaan;
use App\Models\BahanMasuk;
use App\Models\BahanKeluar;
use App\Models\BarangMasuk;
use App\Models\BarangKeluar;
use App\Models\PerlengkapanPelatihanMasuk;
use App\Models\PerlengkapanPelatihanKeluar;
use App\Models\BarangPersediaanMasuk;
use App\Models\BarangPersediaanKeluar;
use Illuminate\Http\Request;

class StockReportController extends Controller
{
    public function index(Request $request)
    {
        // Get filter parameters
        $kejuruanId = $request->kejuruan_id;
        $programId = $request->program_pelatihan_id;
        $paketId = $request->paket_id;
        $persediaanKategori = $request->persediaan_kategori;
        $persediaanNama = $request->persediaan_nama;

        $baseQuery = $request->except([
            'barang_page', 'bahan_page', 'perlengkapan_page', 'persediaan_page', 'active_tab',
        ]);

        $activeTab = $request->active_tab ?? 'barang';

        // ================= 1. BARANG =================
        $barangQuery = Barang::query();
        $barangPaginator = $barangQuery
            ->paginate(10, ['*'], 'barang_page')
            ->appends(array_merge($baseQuery, ['active_tab' => 'barang']));

        $barangData = $barangPaginator->getCollection()->map(function ($item) {
            $incoming = BarangMasuk::where('barang_id', $item->id)->sum('jumlah');
            $outgoing = BarangKeluar::where('barang_id', $item->id)->sum('jumlah');
            $remaining = $incoming - $outgoing; // Sisa = Masuk - Keluar
            
            return [
                'item' => $item, 'incoming' => $incoming, 'outgoing' => $outgoing, 'remaining' => $remaining
            ];
        });
        $barangPaginator->setCollection($barangData);
        $barangTotal = $barangPaginator->total();

        // ================= 2. BAHAN =================
        $bahanQuery = Bahan::query();
        if ($kejuruanId) $bahanQuery->where('kejuruan_id', $kejuruanId);
        if ($programId) $bahanQuery->where('program_pelatihan_id', $programId);
        if ($paketId) $bahanQuery->where('paket_id', $paketId);
        
        $bahanPaginator = $bahanQuery
            ->paginate(10, ['*'], 'bahan_page')
            ->appends(array_merge($baseQuery, ['active_tab' => 'bahan']));

        $bahanData = $bahanPaginator->getCollection()->map(function ($item) {
            $incoming = BahanMasuk::where('bahan_id', $item->id)->sum(\Illuminate\Support\Facades\DB::raw('jumlah + COALESCE(sisa_peralihan, 0)'));
            $outgoing = BahanKeluar::where('bahan_id', $item->id)->sum('jumlah');
            $remaining = $incoming - $outgoing;
            
            return [
                'item' => $item, 'incoming' => $incoming, 'outgoing' => $outgoing, 'remaining' => $remaining
            ];
        });
        $bahanPaginator->setCollection($bahanData);
        $bahanTotal = $bahanPaginator->total();

        // ================= 3. PERLENGKAPAN =================
        $perlengkapanQuery = PerlengkapanPelatihan::query();
        $perlengkapanPaginator = $perlengkapanQuery
            ->paginate(10, ['*'], 'perlengkapan_page')
            ->appends(array_merge($baseQuery, ['active_tab' => 'perlengkapan']));

        $perlengkapanData = $perlengkapanPaginator->getCollection()->map(function ($item) {
            $incoming = PerlengkapanPelatihanMasuk::where('perlengkapan_pelatihan_id', $item->id)->sum('jumlah');
            $outgoing = PerlengkapanPelatihanKeluar::where('perlengkapan_pelatihan_id', $item->id)->sum('jumlah');
            $remaining = $incoming - $outgoing;
            
            return [
                'item' => $item, 'incoming' => $incoming, 'outgoing' => $outgoing, 'remaining' => $remaining
            ];
        });
        $perlengkapanPaginator->setCollection($perlengkapanData);
        $perlengkapanTotal = $perlengkapanPaginator->total();

        // ================= 4. PERSEDIAAN =================
        $persediaanQuery = BarangPersediaan::query();
        if ($persediaanKategori) $persediaanQuery->where('kategori', $persediaanKategori);
        if ($persediaanNama) $persediaanQuery->where('nama_barang', 'like', '%' . $persediaanNama . '%');

        $persediaanPaginator = $persediaanQuery
            ->paginate(10, ['*'], 'persediaan_page')
            ->appends(array_merge($baseQuery, ['active_tab' => 'persediaan']));

        $persediaanData = $persediaanPaginator->getCollection()->map(function ($item) {
            $incoming = BarangPersediaanMasuk::where('barang_id', $item->id)->sum('jumlah');
            $outgoing = BarangPersediaanKeluar::where('barang_id', $item->id)->sum('jumlah');
            $remaining = $incoming - $outgoing;
            
            return [
                'item' => $item, 'incoming' => $incoming, 'outgoing' => $outgoing, 'remaining' => $remaining
            ];
        });
        $persediaanPaginator->setCollection($persediaanData);
        $persediaanTotal = $persediaanPaginator->total();

         // 1. Barang (Hitung semua tanpa limit pagination)
        $bMasuk = BarangMasuk::sum('jumlah');
        $bKeluar = BarangKeluar::sum('jumlah');
        $bSisa = $bMasuk - $bKeluar;

        // 2. Bahan (Buat query baru agar bebas dari LIMIT pagination, tapi tetap difilter)
        $qBahanStats = Bahan::query();
        if ($kejuruanId) $qBahanStats->where('kejuruan_id', $kejuruanId);
        if ($programId) $qBahanStats->where('program_pelatihan_id', $programId);
        if ($paketId) $qBahanStats->where('paket_id', $paketId);
        
        $idBahan = $qBahanStats->pluck('id');
        $bhMasuk = BahanMasuk::whereIn('bahan_id', $idBahan)->sum(\Illuminate\Support\Facades\DB::raw('jumlah + COALESCE(sisa_peralihan, 0)'));
        $bhKeluar = BahanKeluar::whereIn('bahan_id', $idBahan)->sum('jumlah');
        $bhSisa = $bhMasuk - $bhKeluar;

        // 3. Perlengkapan (Hitung semua tanpa limit pagination)
        $pMasuk = PerlengkapanPelatihanMasuk::sum('jumlah');
        $pKeluar = PerlengkapanPelatihanKeluar::sum('jumlah');
        $pSisa = $pMasuk - $pKeluar;

        // 4. Persediaan (Buat query baru agar bebas dari LIMIT pagination, tapi tetap difilter)
        $qPersediaanStats = BarangPersediaan::query();
        if ($persediaanKategori) $qPersediaanStats->where('kategori', $persediaanKategori);
        if ($persediaanNama) $qPersediaanStats->where('nama_barang', 'like', '%' . $persediaanNama . '%');
        
        $idPersediaan = $qPersediaanStats->pluck('id');
        $psMasuk = BarangPersediaanMasuk::whereIn('barang_id', $idPersediaan)->sum('jumlah');
        $psKeluar = BarangPersediaanKeluar::whereIn('barang_id', $idPersediaan)->sum('jumlah');
        $psSisa = $psMasuk - $psKeluar;

        // Bungkus data stats ke dalam array untuk dikirim ke View/JavaScript
        $tabStats = [
            'barang' => ['masuk' => $bMasuk, 'keluar' => $bKeluar, 'sisa' => $bSisa],
            'bahan' => ['masuk' => $bhMasuk, 'keluar' => $bhKeluar, 'sisa' => $bhSisa],
            'perlengkapan' => ['masuk' => $pMasuk, 'keluar' => $pKeluar, 'sisa' => $pSisa],
            'persediaan' => ['masuk' => $psMasuk, 'keluar' => $psKeluar, 'sisa' => $psSisa],
        ];
        
        // --- Filter List Logic ---
        $kejuruanList = \App\Models\Kejuruan::all();
        $programList = $kejuruanId ? \App\Models\ProgramPelatihan::where('kejuruan_id', $kejuruanId)->get() : collect();
        $paketList = $programId ? \App\Models\Paket::where('program_pelatihan_id', $programId)->get() : collect();

        return view('reports.stock.index', compact(
            'barangPaginator', 'bahanPaginator', 'perlengkapanPaginator', 'persediaanPaginator',
            'barangData', 'bahanData', 'perlengkapanData', 'persediaanData',
            'barangTotal', 'bahanTotal', 'perlengkapanTotal', 'persediaanTotal',
            'persediaanKategori', 'persediaanNama', 'kejuruanList', 'programList', 'paketList',
            'kejuruanId', 'programId', 'paketId',
            'tabStats', 'activeTab'
        ));
    }


    // ================= DETAIL LAPORAN STOK PER JENIS =================
    public function show(Request $request, string $type)
    {
        $kejuruanId = $request->kejuruan_id;
        $programId = $request->program_pelatihan_id;
        $paketId = $request->paket_id;

        $config = [
            'barang' => ['title' => 'Laporan Stok Barang', 'model' => Barang::class,
                'masuk' => BarangMasuk::class, 'keluar' => BarangKeluar::class, 'fk' => 'barang_id'],
            'bahan' => ['title' => 'Laporan Stok Bahan', 'model' => Bahan::class,
                'masuk' => BahanMasuk::class, 'keluar' => BahanKeluar::class, 'fk' => 'bahan_id'],
            'perlengkapan' => ['title' => 'Laporan Stok Perlengkapan Pelatihan', 'model' => PerlengkapanPelatihan::class,
                'masuk' => PerlengkapanPelatihanMasuk::class, 'keluar' => PerlengkapanPelatihanKeluar::class, 'fk' => 'perlengkapan_pelatihan_id'],
            'perlengkapan_pelatihan' => ['title' => 'Laporan Stok Perlengkapan Pelatihan', 'model' => PerlengkapanPelatihan::class,
                'masuk' => PerlengkapanPelatihanMasuk::class, 'keluar' => PerlengkapanPelatihanKeluar::class, 'fk' => 'perlengkapan_pelatihan_id'],
            'persediaan' => ['title' => 'Laporan Stok Barang Persediaan', 'model' => BarangPersediaan::class,
                'masuk' => BarangPersediaanMasuk::class, 'keluar' => BarangPersediaanKeluar::class, 'fk' => 'barang_id'],
            'barang_persediaan' => ['title' => 'Laporan Stok Barang Persediaan', 'model' => BarangPersediaan::class,
                'masuk' => BarangPersediaanMasuk::class, 'keluar' => BarangPersediaanKeluar::class, 'fk' => 'barang_id'],
        ];

        abort_unless(isset($config[$type]), 404);
        $cfg = $config[$type];
        $title = $cfg['title'];

        $query = $cfg['model']::query();
        if ($type === 'bahan') {
            if ($kejuruanId) $query->where('kejuruan_id', $kejuruanId);
            if ($programId) $query->where('program_pelatihan_id', $programId);
            if ($paketId) $query->where('paket_id', $paketId);
        }

        $data = $query->paginate(10)->through(function ($item) use ($cfg, $type) {
            $incoming = $type === 'bahan'
                ? $cfg['masuk']::where($cfg['fk'], $item->id)->sum(\Illuminate\Support\Facades\DB::raw('jumlah + COALESCE(sisa_peralihan, 0)'))
                : $cfg['masuk']::where($cfg['fk'], $item->id)->sum('jumlah');
            $outgoing = $cfg['keluar']::where($cfg['fk'], $item->id)->sum('jumlah');

            return [
                'item' => $item,
                'incoming' => $incoming,
                'outgoing' => $outgoing,
                'remaining' => $incoming - $outgoing,
            ];
        })->appends($request->query());

        // View memakai nama jenis lama untuk dua tab ini.
        $viewType = match ($type) {
            'perlengkapan' => 'perlengkapan_pelatihan',
            'persediaan' => 'barang_persediaan',
            default => $type,
        };

        return view('reports.stock.show', [
            'title' => $title,
            'type' => $viewType,
            'data' => $data,
            'kejuruanId' => $kejuruanId,
            'programId' => $programId,
            'paketId' => $paketId,
        ]);
    }

    // ================= FUNGSI EXPORT EXCEL =================
    public function exportExcel(Request $request)
    {
        $activeTab = $request->active_tab ?? 'barang';
        $kejuruanId = $request->kejuruan_id;
        $programId = $request->program_pelatihan_id;
        $paketId = $request->paket_id;

        $data = collect();
        $filename = "Laporan_Stok_";

        if ($activeTab === 'barang') {
            $filename .= "Barang_" . date('Ymd');
            $items = Barang::all();
            $data = $items->map(function ($item) {
                $masuk = BarangMasuk::where('barang_id', $item->id)->sum('jumlah');
                $keluar = BarangKeluar::where('barang_id', $item->id)->sum('jumlah');
                return [
                    'nama' => $item->nama_barang, 'kode' => $item->kode_barang,
                    'masuk' => $masuk, 'keluar' => $keluar, 'sisa' => $masuk - $keluar,
                ];
            });
        } elseif ($activeTab === 'bahan') {
            $filename .= "Bahan_" . date('Ymd');
            $query = Bahan::query();
            if ($kejuruanId) $query->where('kejuruan_id', $kejuruanId);
            if ($programId) $query->where('program_pelatihan_id', $programId);
            if ($paketId) $query->where('paket_id', $paketId);
            
            $items = $query->get();
            $data = $items->map(function ($item) {
                $masuk = BahanMasuk::where('bahan_id', $item->id)->sum(\Illuminate\Support\Facades\DB::raw('jumlah + COALESCE(sisa_peralihan, 0)'));
                $keluar = BahanKeluar::where('bahan_id', $item->id)->sum('jumlah');
                return [
                    'nama' => $item->nama_bahan ?? $item->nama_barang ?? '-',
                    'kode' => $item->kode_bahan ?? $item->kode_barang ?? '-',
                    'masuk' => $masuk, 'keluar' => $keluar, 'sisa' => $masuk - $keluar,
                ];
            });
        } elseif ($activeTab === 'perlengkapan') {
            $filename .= "Perlengkapan_" . date('Ymd');
            $items = PerlengkapanPelatihan::all();
            $data = $items->map(function ($item) {
                $masuk = PerlengkapanPelatihanMasuk::where('perlengkapan_pelatihan_id', $item->id)->sum('jumlah');
                $keluar = PerlengkapanPelatihanKeluar::where('perlengkapan_pelatihan_id', $item->id)->sum('jumlah');
                return [
                    'nama' => $item->nama_perlengkapan ?? $item->nama_barang ?? '-',
                    'kode' => $item->kode_perlengkapan ?? $item->kode_barang ?? '-',
                    'masuk' => $masuk, 'keluar' => $keluar, 'sisa' => $masuk - $keluar,
                ];
            });
        } elseif ($activeTab === 'persediaan') {
            $filename .= "Persediaan_" . date('Ymd');
            $items = BarangPersediaan::all();
            $data = $items->map(function ($item) {
                $masuk = BarangPersediaanMasuk::where('barang_id', $item->id)->sum('jumlah');
                $keluar = BarangPersediaanKeluar::where('barang_id', $item->id)->sum('jumlah');
                return [
                    'nama' => $item->nama_barang ?? '-',
                    'kode' => $item->kategori ?? '-',
                    'masuk' => $masuk, 'keluar' => $keluar, 'sisa' => $masuk - $keluar,
                ];
            });
        }

        return response()->view('reports.stock.excel', compact('data', 'activeTab'))
            ->header('Content-Type', 'application/vnd.ms-excel')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '.xls"')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }
}