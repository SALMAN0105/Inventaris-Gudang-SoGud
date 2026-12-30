<?php

namespace App\Http\Controllers;

use App\Exceptions\StokTidakCukupException;
use App\Support\StokGuard;
use Illuminate\Http\Request;
use App\Models\BahanMasuk;
use App\Models\TransaksiBahanMasuk;
use App\Models\Gudang;
use App\Models\Bahan;
use App\Models\Kejuruan;
use App\Models\Paket;
use App\Models\BahanQuantityHistory;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\SimpleType\Jc;

class BahanMasukController extends Controller
{
    public function index(Request $request)
    {
        $query = BahanMasuk::with(['gudang', 'bahan', 'kejuruan', 'paket', 'bahan.programPelatihan']);
        
        $kejuruanList = Kejuruan::all();
        $programQuery = \App\Models\ProgramPelatihan::query();
        $paketQuery = \App\Models\Paket::query();

        // 1. Filter Berdasarkan Kejuruan
        if ($request->filled('kejuruan_id')) {
            $query->where('kejuruan_id', $request->kejuruan_id);
            $programQuery->where('kejuruan_id', $request->kejuruan_id);
        }
        
        // 2. Filter Berdasarkan Program Pelatihan
        if ($request->filled('program_pelatihan_id')) {
            $query->whereHas('bahan', function($q) use ($request) {
                $q->where('program_pelatihan_id', $request->program_pelatihan_id);
            });

            // INI YANG MEMPERBAIKI MASALAH PAKET:
            // Filter dropdown paket agar HANYA memunculkan paket dari program_pelatihan_id yang dipilih
            $paketQuery->where('program_pelatihan_id', $request->program_pelatihan_id);
        }
        
        // 3. Filter Berdasarkan Paket
        if ($request->filled('paket_id')) {
            $query->where('paket_id', $request->paket_id);
        }
        
        $bahanMasuk = $query->latest()->paginate(10)->withQueryString();
        
        $programPelatihanList = $programQuery->get();
        $paketList = $paketQuery->get()->unique('nama_paket'); 
        
        return view('bahan_masuk.index', compact('bahanMasuk', 'kejuruanList', 'programPelatihanList', 'paketList'));
    }

    /**
     * Menampilkan daftar record transaksi batch bahan masuk
     */
    public function transaksiIndex(Request $request)
    {
        $query = TransaksiBahanMasuk::with(['kejuruan', 'paket.programPelatihan', 'bahanMasuk']);

        $kejuruanList = Kejuruan::all();
        $programQuery = \App\Models\ProgramPelatihan::query();
        $paketQuery = \App\Models\Paket::query();

        // 1. Filter Kejuruan
        if ($request->filled('kejuruan_id')) {
            $query->where('kejuruan_id', $request->kejuruan_id);
            $programQuery->where('kejuruan_id', $request->kejuruan_id);
        }

        // 2. Filter Program Pelatihan
        if ($request->filled('program_pelatihan_id')) {
            $query->whereHas('paket', function($q) use ($request) {
                $q->where('program_pelatihan_id', $request->program_pelatihan_id);
            });
            $paketQuery->where('program_pelatihan_id', $request->program_pelatihan_id);
        }

        // 3. Filter Paket
        if ($request->filled('paket_id')) {
            $query->where('paket_id', $request->paket_id);
        }

        // 4. Filter Search (kode_transaksi, supplier, penerima_barang)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('kode_transaksi', 'like', "%{$search}%")
                  ->orWhere('supplier', 'like', "%{$search}%")
                  ->orWhere('penerima_barang', 'like', "%{$search}%");
            });
        }

        $transaksiList = $query->orderByDesc('tanggal_transaksi')->orderByDesc('id')->paginate(10)->withQueryString();
        $programPelatihanList = $programQuery->get();
        $paketList = $paketQuery->get()->unique('nama_paket');

        return view('bahan_masuk.transaksi_index', compact('transaksiList', 'kejuruanList', 'programPelatihanList', 'paketList'));
    }

    public function create()
    {
        $kejuruanList = Kejuruan::all();
        return view('bahan_masuk.create', compact('kejuruanList'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'paket_id' => 'required|exists:paket,id',
            'tanggal_masuk' => 'required|date',
            'supplier' => 'required',
            'penerima_barang' => 'required|string|max:255',
            'nip_penerima' => 'nullable|string|max:100',
            'materials' => 'required|array|min:1',
        ]);

        $materials = $request->input('materials', []);
        $validMaterials = [];

        // Filter and validate materials that have both bahan_id and (jumlah > 0 or sisa_peralihan > 0)
        foreach ($materials as $key => $material) {
            if (isset($material['bahan_id']) && $material['bahan_id'] !== '') {
                $request->validate([
                    "materials.{$key}.bahan_id" => 'required|exists:bahan,id',
                    "materials.{$key}.jumlah" => 'nullable|integer|min:0',
                    "materials.{$key}.sisa_peralihan" => 'nullable|integer|min:0',
                ], [
                    "materials.{$key}.bahan_id.exists" => 'Peringatan: Bahan yang dipilih tidak valid atau tidak ditemukan.',
                    "materials.{$key}.jumlah.integer" => 'Peringatan: Jumlah bahan masuk harus berupa angka bulat.',
                    "materials.{$key}.jumlah.min" => 'Peringatan: Jumlah bahan masuk tidak boleh bernilai negatif.',
                    "materials.{$key}.sisa_peralihan.integer" => 'Peringatan: Sisa peralihan harus berupa angka bulat.',
                    "materials.{$key}.sisa_peralihan.min" => 'Peringatan: Sisa peralihan tidak boleh bernilai negatif.',
                ]);

                $jumlah = isset($material['jumlah']) && $material['jumlah'] !== '' ? (int) $material['jumlah'] : 0;
                $sisa   = isset($material['sisa_peralihan']) && $material['sisa_peralihan'] !== '' ? (int) $material['sisa_peralihan'] : 0;

                if (($jumlah + $sisa) > 0) {
                    $material['jumlah'] = $jumlah;
                    $material['sisa_peralihan'] = $sisa;
                    $validMaterials[] = $material;
                }
            }
        }

        // Check if there are any valid materials to process
        if (empty($validMaterials)) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['materials' => 'Harap pilih setidaknya satu bahan dan masukkan jumlah atau sisa (> 0).']);
        }

        // 1. Buat record transaksi batch terlebih dahulu
        $firstBahan = Bahan::find($validMaterials[0]['bahan_id']);
        $kejuruanId = $firstBahan->kejuruan_id ?? $request->kejuruan_id;
        $kodeTransaksi = TransaksiBahanMasuk::generateKodeTransaksi($request->tanggal_masuk);

        $transaksi = TransaksiBahanMasuk::create([
            'kode_transaksi'    => $kodeTransaksi,
            'kejuruan_id'       => $kejuruanId,
            'paket_id'          => $request->paket_id,
            'supplier'          => $request->supplier,
            'penerima_barang'   => $request->penerima_barang,
            'nip_penerima'      => $request->nip_penerima,
            'tanggal_transaksi' => $request->tanggal_masuk,
            'keterangan'        => $request->keterangan,
        ]);

        // Process each selected material
        foreach ($validMaterials as $material) {
            $bahanId = $material['bahan_id'];
            $jumlah = $material['jumlah'];

            // Validate that the material belongs to the selected filters
            $bahan = Bahan::findOrFail($bahanId);

            // Create bahan masuk record
            BahanMasuk::create([
                'kode_transaksi'     => $transaksi->kode_transaksi,
                'transaksi_bahan_id' => $transaksi->id,
                'gudang_id'          => $bahan->gudang_id !== null ? $bahan->gudang_id : null,
                'kejuruan_id'        => $bahan->kejuruan_id !== null ? $bahan->kejuruan_id : null,
                'bahan_id'           => $bahanId,
                'paket_id'           => $request->paket_id,
                'nama_bahan'         => $bahan->nama_bahan,
                'jumlah'             => $jumlah,
                'satuan'             => $bahan->satuan,
                'tanggal_masuk'      => $request->tanggal_masuk,
                'supplier'           => $request->supplier,
                'penerima_barang'    => $request->penerima_barang,
                'nip_penerima'       => $request->nip_penerima,
                'keterangan'         => $request->keterangan,
                'sisa_peralihan'     => isset($material['sisa_peralihan']) ? (int) $material['sisa_peralihan'] : 0,
            ]);
        
            $totalItemJumlah = $jumlah + (int)($material['sisa_peralihan'] ?? 0);
            \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
                'user_id'    => auth()->user()->id,
                'activity'   => 'Menambah Bahan Masuk (' . $transaksi->kode_transaksi . '): ' . $bahan->nama_bahan . ' sebanyak ' . $totalItemJumlah,
                'url'        => $request->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->header('User-Agent'),
                'created_at' => now(),
            ]);
        }

        return redirect()->route('bahan-masuk.index')
            ->with('success', 'Transaksi Bahan Masuk (' . $transaksi->kode_transaksi . ') berhasil ditambahkan');
    }

    public function show(string $id)
    {
        $transaksi = null;
        $referenceEntry = null;

        // Record routes use transaction IDs, which can overlap with item IDs.
        $item = request()->routeIs('bahan-masuk.transaksi.show')
            ? null
            : BahanMasuk::with(['gudang', 'bahan.programPelatihan', 'kejuruan', 'paket', 'transaksi.kejuruan', 'transaksi.paket.programPelatihan'])->find($id);

        if ($item) {
            $referenceEntry = $item;
            if ($item->transaksi_bahan_id) {
                $transaksi = $item->transaksi ?? TransaksiBahanMasuk::with(['kejuruan', 'paket.programPelatihan'])->find($item->transaksi_bahan_id);
                $relatedEntries = BahanMasuk::with(['gudang', 'bahan.programPelatihan', 'kejuruan', 'paket'])
                    ->where('transaksi_bahan_id', $item->transaksi_bahan_id)
                    ->orderBy('id', 'asc')
                    ->get();
            } elseif ($item->kode_transaksi) {
                $relatedEntries = BahanMasuk::with(['gudang', 'bahan.programPelatihan', 'kejuruan', 'paket'])
                    ->where('kode_transaksi', $item->kode_transaksi)
                    ->orderBy('id', 'asc')
                    ->get();
            } else {
                $relatedEntries = BahanMasuk::with(['gudang', 'bahan.programPelatihan', 'kejuruan', 'paket'])
                    ->where('tanggal_masuk', $item->tanggal_masuk)
                    ->where('supplier', $item->supplier)
                    ->where('penerima_barang', $item->penerima_barang)
                    ->orderBy('id', 'asc')
                    ->get();
            }
        } else {
            // Jika $id adalah ID dari TransaksiBahanMasuk
            $transaksi = TransaksiBahanMasuk::with(['kejuruan', 'paket.programPelatihan'])->findOrFail($id);
            $relatedEntries = BahanMasuk::with(['gudang', 'bahan.programPelatihan', 'kejuruan', 'paket'])
                ->where('transaksi_bahan_id', $transaksi->id)
                ->orderBy('id', 'asc')
                ->get();
            $referenceEntry = $relatedEntries->first() ?? new BahanMasuk([
                'kejuruan_id'     => $transaksi->kejuruan_id,
                'paket_id'        => $transaksi->paket_id,
                'supplier'        => $transaksi->supplier,
                'penerima_barang' => $transaksi->penerima_barang,
                'tanggal_masuk'   => $transaksi->tanggal_transaksi,
                'keterangan'      => $transaksi->keterangan,
                'kode_transaksi'  => $transaksi->kode_transaksi,
            ]);
        }

        $quantityHistoryByEntry = BahanQuantityHistory::with('user')
            ->where('entry_type', 'masuk')
            ->whereIn('entry_id', $relatedEntries->pluck('id'))
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('entry_id');

        return view('bahan_masuk.show', compact('relatedEntries', 'referenceEntry', 'transaksi', 'quantityHistoryByEntry'));
    }

    public function updateJumlah(Request $request, string $id)
    {
        $request->validate([
            'jumlah' => 'required|integer|min:1',
        ], [
            'jumlah.required' => 'Peringatan: Jumlah bahan masuk wajib diisi.',
            'jumlah.integer' => 'Peringatan: Jumlah bahan masuk harus berupa angka bulat.',
            'jumlah.min' => 'Peringatan: Jumlah bahan masuk minimal 1 (tidak boleh nol atau negatif).',
        ]);

        $bahanMasuk = BahanMasuk::findOrFail($id);
        $newQuantity = (int) $request->jumlah;

        if ((int) $bahanMasuk->jumlah === $newQuantity) {
            return back()->with('warning', 'Peringatan: Jumlah bahan masuk tidak berubah.');
        }

        $stockError = null;

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $id, $newQuantity, $bahanMasuk, &$stockError) {
            $entry = BahanMasuk::whereKey($id)->lockForUpdate()->firstOrFail();
            $oldQuantity = (int) $entry->jumlah;

            if ($oldQuantity === $newQuantity) {
                return;
            }

            // Cegah perubahan jumlah yang membuat stok akhir menjadi negatif
            $otherMasuk = BahanMasuk::where('paket_id', $entry->paket_id)
                ->where('bahan_id', $entry->bahan_id)
                ->where('id', '!=', $entry->id)
                ->lockForUpdate()
                ->sum(\Illuminate\Support\Facades\DB::raw('jumlah + COALESCE(sisa_peralihan, 0)'));
            $totalKeluar = \App\Models\BahanKeluar::where('paket_id', $entry->paket_id)
                ->where('bahan_id', $entry->bahan_id)
                ->sum('jumlah');
            $newTotalMasuk = $otherMasuk + $newQuantity + (int) ($entry->sisa_peralihan ?? 0);

            if ($newTotalMasuk < $totalKeluar) {
                $minAllowed = max(1, (int) ($totalKeluar - $otherMasuk - (int) ($entry->sisa_peralihan ?? 0)));
                $stockError = "Peringatan: Jumlah tidak dapat diubah menjadi {$newQuantity} karena akan membuat stok menjadi negatif (total keluar: {$totalKeluar}). Minimal jumlah masuk yang diperbolehkan adalah {$minAllowed}.";
                return;
            }

            $entry->update(['jumlah' => $newQuantity]);
            BahanQuantityHistory::create([
                'entry_type' => 'masuk',
                'entry_id' => $entry->id,
                'old_quantity' => $oldQuantity,
                'new_quantity' => $newQuantity,
                'user_id' => auth()->user()->getKey(),
            ]);

            \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
                'user_id' => auth()->user()->getKey(),
                'activity' => auth()->user()->name . ' mengubah jumlah bahan masuk: ' . $bahanMasuk->nama_bahan . ' (' . $oldQuantity . ' menjadi ' . $newQuantity . ')',
                'url' => $request->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->header('User-Agent'),
                'created_at' => now(),
            ]);
        });

        if ($stockError) {
            return back()->withInput()->with('error', $stockError)->withErrors(['jumlah' => $stockError]);
        }

        return back()->with('success', 'Jumlah bahan masuk berhasil diperbarui dan riwayatnya tersimpan.');
    }

    /**
     * Form penambahan bahan masuk bertahap (melanjutkan transaksi batch yang sama)
     */
    public function bertahap(string $id)
    {
        $transaksi = TransaksiBahanMasuk::with(['kejuruan', 'paket.programPelatihan'])->find($id);

        if (!$transaksi) {
            $bahanMasuk = BahanMasuk::with(['kejuruan', 'paket.programPelatihan'])->findOrFail($id);
            if ($bahanMasuk->transaksi_bahan_id) {
                $transaksi = TransaksiBahanMasuk::with(['kejuruan', 'paket.programPelatihan'])->findOrFail($bahanMasuk->transaksi_bahan_id);
            } else {
                $kode = TransaksiBahanMasuk::generateKodeTransaksi($bahanMasuk->tanggal_masuk);
                $transaksi = TransaksiBahanMasuk::create([
                    'kode_transaksi'    => $kode,
                    'kejuruan_id'       => $bahanMasuk->kejuruan_id,
                    'paket_id'          => $bahanMasuk->paket_id,
                    'supplier'          => $bahanMasuk->supplier,
                    'penerima_barang'   => $bahanMasuk->penerima_barang,
                    'tanggal_transaksi' => $bahanMasuk->tanggal_masuk,
                    'keterangan'        => $bahanMasuk->keterangan,
                ]);
                BahanMasuk::where('tanggal_masuk', $bahanMasuk->tanggal_masuk)
                    ->where('supplier', $bahanMasuk->supplier)
                    ->where('penerima_barang', $bahanMasuk->penerima_barang)
                    ->update([
                        'transaksi_bahan_id' => $transaksi->id,
                        'kode_transaksi'     => $kode,
                    ]);
            }
        }

        // Ambil daftar bahan yang termasuk dalam paket ini
        $allMaterials = Bahan::where('paket_id', $transaksi->paket_id)->orderBy('nama_bahan', 'asc')->get();
        if ($allMaterials->isEmpty() && $transaksi->paket && $transaksi->paket->program_pelatihan_id) {
            $allMaterials = Bahan::where('program_pelatihan_id', $transaksi->paket->program_pelatihan_id)
                ->orderBy('nama_bahan', 'asc')
                ->get();
        }

        // Ambil semua bahan yang sudah masuk pada transaksi ini
        $existingEntries = BahanMasuk::where('transaksi_bahan_id', $transaksi->id)->get();
        $receivedMap = $existingEntries->groupBy('bahan_id');

        return view('bahan_masuk.bertahap', compact('transaksi', 'allMaterials', 'receivedMap', 'existingEntries'));
    }

    /**
     * Simpan penambahan bahan masuk bertahap
     */
    public function storeBertahap(Request $request, string $id)
    {
        $request->validate([
            'tanggal_masuk'   => 'required|date',
            'supplier'        => 'required|string|max:255',
            'penerima_barang' => 'required|string|max:255',
            'nip_penerima'    => 'nullable|string|max:100',
            'materials'       => 'required|array|min:1',
        ]);

        $transaksi = TransaksiBahanMasuk::with('paket')->findOrFail($id);

        if ($request->filled('nip_penerima') && empty($transaksi->nip_penerima)) {
            $transaksi->update(['nip_penerima' => $request->nip_penerima]);
        }

        $materials = $request->input('materials', []);
        $validMaterials = [];

        foreach ($materials as $bahanId => $material) {
            $isSelected = isset($material['selected']) && $material['selected'] == '1';

            if ($isSelected) {
                $request->validate([
                    "materials.{$bahanId}.jumlah" => 'nullable|integer|min:0',
                    "materials.{$bahanId}.sisa_peralihan" => 'nullable|integer|min:0',
                ], [
                    "materials.{$bahanId}.jumlah.integer" => 'Peringatan: Jumlah bahan masuk bertahap harus berupa angka bulat.',
                    "materials.{$bahanId}.jumlah.min" => 'Peringatan: Jumlah bahan masuk bertahap tidak boleh bernilai negatif.',
                    "materials.{$bahanId}.sisa_peralihan.integer" => 'Peringatan: Sisa peralihan harus berupa angka bulat.',
                    "materials.{$bahanId}.sisa_peralihan.min" => 'Peringatan: Sisa peralihan tidak boleh bernilai negatif.',
                ]);

                $jumlah = isset($material['jumlah']) && $material['jumlah'] !== '' ? (int) $material['jumlah'] : 0;
                $sisa = isset($material['sisa_peralihan']) && $material['sisa_peralihan'] !== '' ? (int) $material['sisa_peralihan'] : 0;

                if (($jumlah + $sisa) > 0) {
                    $validMaterials[] = [
                        'bahan_id'       => $bahanId,
                        'jumlah'         => $jumlah,
                        'sisa_peralihan' => $sisa,
                    ];
                }
            }
        }

        if (empty($validMaterials)) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['materials' => 'Harap centang setidaknya satu bahan yang masuk pada tahap ini dan masukkan jumlah atau sisa (> 0).']);
        }

        foreach ($validMaterials as $item) {
            $bahan = Bahan::findOrFail($item['bahan_id']);

            BahanMasuk::create([
                'kode_transaksi'     => $transaksi->kode_transaksi,
                'transaksi_bahan_id' => $transaksi->id,
                'gudang_id'          => $bahan->gudang_id !== null ? $bahan->gudang_id : null,
                'kejuruan_id'        => $transaksi->kejuruan_id ?? $bahan->kejuruan_id,
                'bahan_id'           => $bahan->id,
                'paket_id'           => $transaksi->paket_id,
                'nama_bahan'         => $bahan->nama_bahan,
                'jumlah'             => $item['jumlah'],
                'satuan'             => $bahan->satuan,
                'tanggal_masuk'      => $request->tanggal_masuk,
                'supplier'           => $request->supplier,
                'penerima_barang'    => $request->penerima_barang,
                'nip_penerima'       => $request->nip_penerima ?? $transaksi->nip_penerima,
                'keterangan'         => $request->keterangan ?? $transaksi->keterangan,
                'sisa_peralihan'     => $item['sisa_peralihan'] ?? 0,
            ]);

            $totalItemJumlah = $item['jumlah'] + (int)($item['sisa_peralihan'] ?? 0);
            \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
                'user_id'    => auth()->user()->id,
                'activity'   => 'Menambah Bahan Masuk Bertahap (' . $transaksi->kode_transaksi . '): ' . $bahan->nama_bahan . ' sebanyak ' . $totalItemJumlah,
                'url'        => $request->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->header('User-Agent'),
                'created_at' => now(),
            ]);
        }

        return redirect()->route('bahan-masuk.show', $transaksi->id)
            ->with('success', 'Bahan masuk bertahap berhasil ditambahkan untuk tanggal ' . Carbon::parse($request->tanggal_masuk)->format('d/m/Y') . '!');
    }

    /**
     * Hapus seluruh batch transaksi bahan masuk beserta item di dalamnya
     */
    public function transaksiDestroy(string $id)
    {
        $transaksi = TransaksiBahanMasuk::findOrFail($id);
        $kode = $transaksi->kode_transaksi;

        $items = BahanMasuk::where('transaksi_bahan_id', $transaksi->id)->get();
        foreach ($items->groupBy(fn ($item) => $item->bahan_id . ':' . $item->paket_id) as $group) {
            $contoh = $group->first();
            $sisaMasuk = BahanMasuk::where('paket_id', $contoh->paket_id)
                ->where('bahan_id', $contoh->bahan_id)
                ->whereNotIn('id', $items->pluck('id'))
                ->sum(\Illuminate\Support\Facades\DB::raw('jumlah + COALESCE(sisa_peralihan, 0)'));
            $totalKeluar = \App\Models\BahanKeluar::where('paket_id', $contoh->paket_id)
                ->where('bahan_id', $contoh->bahan_id)
                ->sum('jumlah');
            if ($sisaMasuk < $totalKeluar) {
                return redirect()->back()->with('error',
                    "Record masuk {$kode} tidak dapat dihapus karena stok {$contoh->nama_bahan} akan menjadi minus "
                    . "(sisa masuk: {$sisaMasuk}, total keluar: {$totalKeluar}). Stok tidak boleh minus.");
            }
        }

        // Hapus item bahan masuk terkait
        $items->each->delete();
        $transaksi->delete();

        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Menghapus Transaksi Bahan Masuk Batch: ' . $kode,
            'url'        => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->header('User-Agent'),
            'created_at' => now(),
        ]);

        return redirect()->route('bahan-masuk.transaksi.index')
            ->with('success', 'Transaksi ' . $kode . ' beserta seluruh item bahan di dalamnya berhasil dihapus');
    }

    public function edit(string $id)
    {
        $bahanMasuk = BahanMasuk::with(['paket', 'bahan', 'kejuruan'])->findOrFail($id);
        $kejuruanList = Kejuruan::all();
        return view('bahan_masuk.edit', compact('bahanMasuk', 'kejuruanList'));
    }

   public function update(Request $request, string $id)
    {
        $request->validate([
            'paket_id' => 'required|exists:paket,id',
            'bahan_id' => 'required|exists:bahan,id',
            'jumlah' => 'required|integer|min:1',
            'tanggal_masuk' => 'required|date',
            'supplier' => 'required',
            'penerima_barang' => 'required|string|max:255',
            'nip_penerima' => 'nullable|string|max:100',
            'keterangan' => 'nullable',
        ]);
    
        $bahanMasuk = BahanMasuk::findOrFail($id);
        $oldQuantity = (int) $bahanMasuk->jumlah;
        $otherFieldsUnchanged =
            (int) $request->paket_id === (int) $bahanMasuk->paket_id &&
            (int) $request->bahan_id === (int) $bahanMasuk->bahan_id &&
            Carbon::parse($request->tanggal_masuk)->toDateString() === Carbon::parse($bahanMasuk->tanggal_masuk)->toDateString() &&
            $request->supplier === $bahanMasuk->supplier &&
            $request->penerima_barang === $bahanMasuk->penerima_barang &&
            trim((string) $request->input('nip_penerima')) === trim((string) $bahanMasuk->nip_penerima) &&
            trim((string) $request->input('keterangan')) === trim((string) $bahanMasuk->keterangan);

        if ($otherFieldsUnchanged && $oldQuantity !== (int) $request->jumlah) {
            return $this->updateJumlah($request, $id);
        }
        
        // JIKA SUPER ADMIN: Langsung Update
        if (auth()->user()->isSuperAdmin()) {
            $bahan = Bahan::findOrFail($request->bahan_id);

            // Mengurangi/mindahkan bahan masuk tidak boleh membuat stok lama minus.
            $sisaMasukLama = BahanMasuk::where('paket_id', $bahanMasuk->paket_id)
                ->where('bahan_id', $bahanMasuk->bahan_id)
                ->where('id', '!=', $bahanMasuk->id)
                ->sum(\Illuminate\Support\Facades\DB::raw('jumlah + COALESCE(sisa_peralihan, 0)'));
            $masukBaruUntukLama = ((int) $request->bahan_id === (int) $bahanMasuk->bahan_id
                && (int) $request->paket_id === (int) $bahanMasuk->paket_id)
                ? (int) $request->jumlah + (int) ($bahanMasuk->sisa_peralihan ?? 0)
                : 0;
            $totalKeluarLama = \App\Models\BahanKeluar::where('paket_id', $bahanMasuk->paket_id)
                ->where('bahan_id', $bahanMasuk->bahan_id)
                ->sum('jumlah');
            if ($sisaMasukLama + $masukBaruUntukLama < $totalKeluarLama) {
                return back()->withInput()->with('error',
                    "Perubahan tidak dapat disimpan karena stok {$bahanMasuk->nama_bahan} akan menjadi minus "
                    . "(total keluar: {$totalKeluarLama}). Stok tidak boleh minus.");
            }
            
            $bahanMasuk->update([
                'gudang_id' => $bahan->gudang_id,
                'kejuruan_id' => $bahan->kejuruan_id,
                'bahan_id' => $request->bahan_id,
                'paket_id' => $request->paket_id,
                'nama_bahan' => $bahan->nama_bahan,
                'jumlah' => $request->jumlah,
                'satuan' => $bahan->satuan,
                'tanggal_masuk' => $request->tanggal_masuk,
                'supplier' => $request->supplier,
                'penerima_barang' => $request->penerima_barang,
                'nip_penerima' => $request->nip_penerima,
                'keterangan' => $request->keterangan,
            ]);

            if ($oldQuantity !== (int) $request->jumlah) {
                BahanQuantityHistory::create([
                    'entry_type' => 'masuk',
                    'entry_id' => $bahanMasuk->id,
                    'old_quantity' => $oldQuantity,
                    'new_quantity' => (int) $request->jumlah,
                    'user_id' => auth()->user()->getKey(),
                ]);
            }
    
            // LOG AKTIVITAS (Super Admin Update Langsung)
            \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
                'user_id'    => auth()->user()->id,
                'activity'   => 'Super Admin Mengupdate Bahan Masuk ID: ' . $id,
                'url'        => $request->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->header('User-Agent'),
                'created_at' => now(),
            ]);
            
            return redirect()->route('bahan-masuk.index')->with('success', 'Data berhasil diupdate oleh Super Admin.');
        } 
        
        // JIKA ADMIN: Simpan ke tabel edit_requests
        else {
            \Illuminate\Support\Facades\DB::table('edit_requests')->insert([
            'table_name' => 'bahan_masuks',
            'target_id'  => $id,
            'old_data'   => json_encode($bahanMasuk->toArray()), 
            'new_data'   => json_encode($request->except(['_token', '_method'])),
            'admin_name' => auth()->user()->name,
            'status'     => 'pending',
            'created_at' => now()
           
        ]);
        
            \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Admin ' . auth()->user()->name . ' mengusulkan edit Bahan Masuk: ' . $bahanMasuk->nama_bahan . ' (ID: ' . $id . ')',
            'url'        => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'created_at' => now(),
        ]);
        
            return redirect()->route('bahan-masuk.index')->with('success', 'Usulan perubahan telah dikirim ke Super Admin.');
        }
    }

    public function destroy(string $id)
    {
        $stockError = null;
        $namaBahan = '';

        \Illuminate\Support\Facades\DB::transaction(function () use ($id, &$stockError, &$namaBahan) {
            $bahanMasuk = BahanMasuk::whereKey($id)->lockForUpdate()->firstOrFail();
            $namaBahan = $bahanMasuk->nama_bahan;

            // Cegah penghapusan jika membuat stok akhir menjadi negatif
            $remainingMasuk = BahanMasuk::where('paket_id', $bahanMasuk->paket_id)
                ->where('bahan_id', $bahanMasuk->bahan_id)
                ->where('id', '!=', $bahanMasuk->id)
                ->lockForUpdate()
                ->sum(\Illuminate\Support\Facades\DB::raw('jumlah + COALESCE(sisa_peralihan, 0)'));
            $totalKeluar = \App\Models\BahanKeluar::where('paket_id', $bahanMasuk->paket_id)
                ->where('bahan_id', $bahanMasuk->bahan_id)
                ->sum('jumlah');

            if ($remainingMasuk < $totalKeluar) {
                $stockError = "Peringatan: Data bahan masuk '{$namaBahan}' tidak dapat dihapus karena akan membuat stok menjadi negatif (sisa masuk: {$remainingMasuk}, total keluar: {$totalKeluar}).";
                return;
            }

            $transaksiId = $bahanMasuk->transaksi_bahan_id;
            $bahanMasuk->delete();

            // Bersihkan header transaksi jika tidak ada lagi item bahan masuk di dalamnya
            if ($transaksiId) {
                $remainingItems = BahanMasuk::where('transaksi_bahan_id', $transaksiId)->count();
                if ($remainingItems === 0) {
                    TransaksiBahanMasuk::where('id', $transaksiId)->delete();
                }
            }

            \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
                'user_id'    => auth()->user()->id,
                'activity'   => 'Menghapus Data Bahan Masuk: ' . $namaBahan,
                'url'        => request()->fullUrl(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->header('User-Agent'),
                'created_at' => now(),
            ]);
        });

        if ($stockError) {
            return redirect()->back()->with('error', $stockError);
        }

        return redirect()->route('bahan-masuk.index')
            ->with('success', 'Data bahan masuk berhasil dihapus');
    }
    
    private function computeDateMergeInfo($relatedEntries): array
    {
        $mergeInfo = [];
        $total = count($relatedEntries);

        $getPage = function ($idx) use ($total) {
            if ($total <= 24) {
                return 1;
            }
            if ($idx < 27) {
                return 1;
            }
            return 2 + (int) floor(($idx - 27) / 27);
        };

        $i = 0;
        while ($i < $total) {
            $currentDate = $relatedEntries[$i]->tanggal_masuk
                ? Carbon::parse($relatedEntries[$i]->tanggal_masuk)->format('Y-m-d')
                : 'EMPTY';
            $currentPage = $getPage($i);
            $currentSisa = (int) ($relatedEntries[$i]->sisa_peralihan ?? 0);

            // Baris dengan sisa peralihan ditampilkan tersendiri (tidak di-merge dengan baris lain)
            if ($currentSisa > 0) {
                $mergeInfo[$i] = [
                    'is_start' => true,
                    'rowspan' => 1,
                    'date_text' => ($relatedEntries[$i]->tanggal_masuk
                        ? Carbon::parse($relatedEntries[$i]->tanggal_masuk)->locale('id')->translatedFormat('d/m/Y')
                        : '-'),
                    'sisa_peralihan' => $currentSisa,
                ];
                $i++;
                continue;
            }

            // Baris biasa tanpa sisa dapat di-merge jika pada halaman yang sama dan tanggal masuk yang sama
            $span = 1;
            while (($i + $span) < $total) {
                $nextDate = $relatedEntries[$i + $span]->tanggal_masuk
                    ? Carbon::parse($relatedEntries[$i + $span]->tanggal_masuk)->format('Y-m-d')
                    : 'EMPTY';
                $nextPage = $getPage($i + $span);
                $nextSisa = (int) ($relatedEntries[$i + $span]->sisa_peralihan ?? 0);

                if ($nextDate === $currentDate && $nextPage === $currentPage && $nextSisa == 0) {
                    $span++;
                } else {
                    break;
                }
            }

            $dateText = $relatedEntries[$i]->tanggal_masuk
                ? Carbon::parse($relatedEntries[$i]->tanggal_masuk)->locale('id')->translatedFormat('d/m/Y')
                : '-';

            $mergeInfo[$i] = [
                'is_start' => true,
                'rowspan' => $span,
                'date_text' => $dateText,
                'sisa_peralihan' => 0,
            ];

            for ($k = 1; $k < $span; $k++) {
                $mergeInfo[$i + $k] = [
                    'is_start' => false,
                    'rowspan' => 0,
                    'date_text' => '',
                    'sisa_peralihan' => 0,
                ];
            }

            $i += $span;
        }

        return $mergeInfo;
    }

    private function prepareExportData(string $id): array
    {
        $item = BahanMasuk::with(['gudang', 'bahan.programPelatihan', 'kejuruan', 'paket.programPelatihan', 'transaksi'])->find($id);

        if ($item) {
            $referenceEntry = $item;
            if ($item->transaksi_bahan_id) {
                $relatedEntries = BahanMasuk::with(['gudang', 'bahan.programPelatihan', 'kejuruan', 'paket.programPelatihan'])
                    ->where('transaksi_bahan_id', $item->transaksi_bahan_id)
                    ->orderBy('id', 'asc')
                    ->get();
            } elseif ($item->kode_transaksi) {
                $relatedEntries = BahanMasuk::with(['gudang', 'bahan.programPelatihan', 'kejuruan', 'paket.programPelatihan'])
                    ->where('kode_transaksi', $item->kode_transaksi)
                    ->orderBy('id', 'asc')
                    ->get();
            } else {
                $relatedEntries = BahanMasuk::with(['gudang', 'bahan.programPelatihan', 'kejuruan', 'paket.programPelatihan'])
                    ->where('tanggal_masuk', $item->tanggal_masuk)
                    ->where('supplier', $item->supplier)
                    ->where('penerima_barang', $item->penerima_barang)
                    ->orderBy('id', 'asc')
                    ->get();
            }
        } else {
            $transaksi = TransaksiBahanMasuk::with(['kejuruan', 'paket.programPelatihan'])->findOrFail($id);
            $relatedEntries = BahanMasuk::with(['gudang', 'bahan.programPelatihan', 'kejuruan', 'paket.programPelatihan'])
                ->where('transaksi_bahan_id', $transaksi->id)
                ->orderBy('id', 'asc')
                ->get();
            $referenceEntry = $relatedEntries->first() ?? new BahanMasuk([
                'kejuruan_id'     => $transaksi->kejuruan_id,
                'paket_id'        => $transaksi->paket_id,
                'supplier'        => $transaksi->supplier,
                'penerima_barang' => $transaksi->penerima_barang,
                'nip_penerima'    => $transaksi->nip_penerima,
                'tanggal_masuk'   => $transaksi->tanggal_transaksi,
                'keterangan'      => $transaksi->keterangan,
                'kode_transaksi'  => $transaksi->kode_transaksi,
            ]);
        }

        // Kop surat sama dengan bahan keluar
        $kopPath = '/home/bpvpkendari/public_html/inventaris-update/image/kop-new.png';
        if (!file_exists($kopPath)) {
            $kopPath = public_path('image/kop-new.png');
        }

        $kopBase64 = null;
        if (file_exists($kopPath)) {
            $type = pathinfo($kopPath, PATHINFO_EXTENSION);
            $data = file_get_contents($kopPath);
            $kopBase64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
        }

        $signatureDate = Carbon::parse($referenceEntry->tanggal_masuk ?? now())
            ->locale('id')
            ->translatedFormat('d F Y');

        $mergeInfo = $this->computeDateMergeInfo($relatedEntries);

        return compact('relatedEntries', 'referenceEntry', 'kopBase64', 'signatureDate', 'mergeInfo');
    }

    public function exportDocx(string $id)
    {
        \PhpOffice\PhpWord\Settings::setOutputEscapingEnabled(true);

        $data = $this->prepareExportData($id);
        $referenceEntry = $data['referenceEntry'];
        $relatedEntries = $data['relatedEntries'];
        $signatureDate  = $data['signatureDate'];
        $mergeInfo      = $data['mergeInfo'];

        $programName = optional($referenceEntry->paket->programPelatihan)->nama_program
            ?? optional(optional($relatedEntries->first())->bahan)->programPelatihan->nama_program
            ?? optional(optional($referenceEntry->transaksi)->paket->programPelatihan)->nama_program
            ?? '-';

        $uniqueDates = $relatedEntries->pluck('tanggal_masuk')
            ->filter()
            ->map(fn($date) => Carbon::parse($date)->toDateString())
            ->unique()
            ->sort()
            ->values();
        if ($uniqueDates->count() > 1) {
            $tglMasukDisplay = Carbon::parse($uniqueDates->first())->locale('id')->translatedFormat('d F Y') . ' S/D ' . Carbon::parse($uniqueDates->last())->locale('id')->translatedFormat('d F Y');
        } elseif ($uniqueDates->count() == 1) {
            $tglMasukDisplay = Carbon::parse($uniqueDates->first())->locale('id')->translatedFormat('d F Y');
        } elseif (!empty($referenceEntry->tanggal_masuk)) {
            $tglMasukDisplay = Carbon::parse($referenceEntry->tanggal_masuk)->locale('id')->translatedFormat('d F Y');
        } else {
            $tglMasukDisplay = '-';
        }

        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Arial');
        $phpWord->setDefaultFontSize(12);

        // --- PENGATURAN KERTAS F4 & MARGIN (sama seperti BahanKeluar) ---
        $section = $phpWord->addSection([
            'pageSizeW' => 12240,
            'pageSizeH' => 18720,
            'marginLeft' => 1134,
            'marginRight' => 1134,
            'marginTop' => 350,
            'marginBottom' => 300,
        ]);

        $noSpace = [
            'spaceAfter' => 0,
            'spaceBefore' => 0,
        ];

        $centerNoSpace = [
            'alignment' => Jc::CENTER,
            'spaceAfter' => 0,
            'spaceBefore' => 0,
        ];

        $font12 = ['size' => 12];
        $font12Bold = ['size' => 12, 'bold' => true];
        $font9 = ['size' => 9];
        $font9Bold = ['size' => 9, 'bold' => true];

        // --- KOP SURAT (sama seperti BahanKeluar) ---
        $headerTable = $section->addTable([
            'width' => 100 * 50,
            'unit' => 'pct',
            'cellMargin' => 0
        ]);

        $headerTable->addRow();

        $kopCell = $headerTable->addCell(10000, [
            'valign' => 'center'
        ]);

        $kopPath = '/home/bpvpkendari/public_html/inventaris-update/image/kop-new.png';
        if (!file_exists($kopPath)) {
            $kopPath = public_path('image/kop-new.png');
        }

        if (file_exists($kopPath)) {
            $kopCell->addImage($kopPath, [
                'width' => 500,
                'alignment' => Jc::CENTER
            ]);
        }

        $section->addTextBreak(1, ['size' => 8]);

        // --- JUDUL SURAT (Font 12 Bold) ---
        $section->addText(
            'BUKTI PEMASUKAN BAHAN',
            $font12Bold,
            [
                'alignment' => Jc::CENTER,
                'spaceAfter' => 120,
                'spaceBefore' => 40
            ]
        );

        // --- PARAGRAF PEMBUKA (Font 12) ---
        $section->addText(
            'Sehubungan akan dilaksanakan pelatihan PBK/PBL di BPVP Kendari, dengan ini kami telah menerima pemasukan barang bahan pelatihan sebagai berikut :',
            $font12,
            [
                'alignment' => Jc::BOTH,
                'spaceAfter' => 120,
                'spaceBefore' => 0
            ]
        );

        // --- INFO PELATIHAN & TRANSAKSI (Font 12) ---
        $infoTable = $section->addTable([
            'cellMargin' => 0
        ]);

        $labelWidth = 2600;
        $colonWidth = 250;
        $valueWidth = 7150;

        $infoTable->addRow();
        $infoTable->addCell($labelWidth)->addText('KEJURUAN', $font12, $noSpace);
        $infoTable->addCell($colonWidth)->addText(':', $font12, $noSpace);
        $infoTable->addCell($valueWidth)->addText(strtoupper($referenceEntry->kejuruan->nama_kejuruan ?? '-'), $font12, $noSpace);

        $infoTable->addRow();
        $infoTable->addCell($labelWidth)->addText('PROGRAM', $font12, $noSpace);
        $infoTable->addCell($colonWidth)->addText(':', $font12, $noSpace);
        $infoTable->addCell($valueWidth)->addText(strtoupper($programName), $font12, $noSpace);

        $infoTable->addRow();
        $infoTable->addCell($labelWidth)->addText('PAKET', $font12, $noSpace);
        $infoTable->addCell($colonWidth)->addText(':', $font12, $noSpace);
        $infoTable->addCell($valueWidth)->addText(strtoupper($referenceEntry->paket->nama_paket ?? '-'), $font12, $noSpace);

        $infoTable->addRow();
        $infoTable->addCell($labelWidth)->addText('TANGGAL MASUK', $font12, $noSpace);
        $infoTable->addCell($colonWidth)->addText(':', $font12, $noSpace);
        $infoTable->addCell($valueWidth)->addText(strtoupper($tglMasukDisplay), $font12, $noSpace);

        $infoTable->addRow();
        $infoTable->addCell($labelWidth)->addText('SUPPLIER', $font12, $noSpace);
        $infoTable->addCell($colonWidth)->addText(':', $font12, $noSpace);
        $infoTable->addCell($valueWidth)->addText(strtoupper($referenceEntry->supplier ?? '-'), $font12, $noSpace);

        $infoTable->addRow();
        $infoTable->addCell($labelWidth)->addText('PENERIMA BARANG', $font12, $noSpace);
        $infoTable->addCell($colonWidth)->addText(':', $font12, $noSpace);
        $infoTable->addCell($valueWidth)->addText(strtoupper($referenceEntry->penerima_barang ?? '-'), $font12, $noSpace);

        $section->addTextBreak(1, ['size' => 8]);

        // --- TABEL DATA BARANG (Font 9) ---
        $tableStyle = [
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMargin' => 45,
            'width' => 100 * 50,
            'unit' => 'pct'
        ];

        $phpWord->addTableStyle('MainTableBahanMasuk', $tableStyle);

        $contentTable = $section->addTable('MainTableBahanMasuk');

        $headerCellBg = [
            'bgColor' => '5DADE2', // Biru muda seperti contoh
            'valign' => 'center'
        ];

        $contentTable->addRow(450, ['tblHeader' => true]);

        $contentTable->addCell(600, $headerCellBg)->addText('NO', $font9Bold, $centerNoSpace);
        $contentTable->addCell(2600, $headerCellBg)->addText('NAMA BARANG', $font9Bold, $centerNoSpace);
        $contentTable->addCell(3200, $headerCellBg)->addText('SPESIFIKASI', $font9Bold, $centerNoSpace);
        $contentTable->addCell(900, $headerCellBg)->addText('JUMLAH', $font9Bold, $centerNoSpace);
        $contentTable->addCell(1100, $headerCellBg)->addText('SATUAN', $font9Bold, $centerNoSpace);
        $contentTable->addCell(1600, $headerCellBg)->addText('KETERANGAN', $font9Bold, $centerNoSpace);

        foreach ($relatedEntries as $index => $entry) {
            $contentTable->addRow(300, ['cantSplit' => true]);

            $contentTable->addCell(600, ['valign' => 'center'])->addText((string)($index + 1), $font9, $centerNoSpace);
            $contentTable->addCell(2600, ['valign' => 'center'])->addText($entry->nama_bahan ?? optional($entry->bahan)->nama_bahan ?? '-', $font9, $centerNoSpace);
            $contentTable->addCell(3200, ['valign' => 'center'])->addText(optional($entry->bahan)->spesifikasi ?? '-', $font9, $centerNoSpace);
            $totalJumlah = (int)$entry->jumlah + (int)($entry->sisa_peralihan ?? 0);
            $contentTable->addCell(900, ['valign' => 'center'])->addText((string)$totalJumlah, $font9, $centerNoSpace);
            $contentTable->addCell(1100, ['valign' => 'center'])->addText($entry->satuan ?? optional($entry->bahan)->satuan ?? '-', $font9, $centerNoSpace);

            $info = $mergeInfo[$index] ?? [
                'is_start' => true,
                'rowspan' => 1,
                'date_text' => ($entry->tanggal_masuk ? Carbon::parse($entry->tanggal_masuk)->locale('id')->translatedFormat('d/m/Y') : '-'),
                'sisa_peralihan' => (int) ($entry->sisa_peralihan ?? 0)
            ];

            if ($info['rowspan'] == 1) {
                $cell = $contentTable->addCell(1600, ['valign' => 'center']);
                $cell->addText('Masuk', $font9, $centerNoSpace);
                $cell->addText($info['date_text'], $font9, $centerNoSpace);
                if (!empty($info['sisa_peralihan'])) {
                    $cell->addText('(+' . $info['sisa_peralihan'] . ' Peralihan sisa)', $font9, $centerNoSpace);
                }
            } elseif ($info['is_start']) {
                $cell = $contentTable->addCell(1600, ['vMerge' => 'restart', 'valign' => 'center']);
                $cell->addText('Masuk', $font9, $centerNoSpace);
                $cell->addText($info['date_text'], $font9, $centerNoSpace);
            } else {
                $contentTable->addCell(1600, ['vMerge' => 'continue', 'valign' => 'center']);
            }
        }

        $section->addTextBreak(1, ['size' => 12]);

        // --- BAGIAN TANDA TANGAN (Font 12) ---
        $sigTable = $section->addTable([
            'width' => 100 * 50,
            'unit' => 'pct',
            'cellMargin' => 0
        ]);

        $sigTable->addRow();
        $sigTable->addCell(5000)->addText('');
        $sigTable->addCell(5000)->addText("Kendari, $signatureDate", $font12, $centerNoSpace);

        $sigTable->addRow();
        $sigTable->addCell(5000)->addText('Penerima Barang', $font12, $centerNoSpace);
        $sigTable->addCell(5000)->addText('Supplier/Pemasok', $font12, $centerNoSpace);

        $sigTable->addRow(1000, ['exactHeight' => true]);
        $sigTable->addCell(5000)->addText('');
        $sigTable->addCell(5000)->addText('');

        $sigTable->addRow();

        $namaPenerima = !empty($referenceEntry->penerima_barang) 
            ? $referenceEntry->penerima_barang 
            : ($transaksi->penerima_barang ?? '_______________________');

        $namaSupplier = !empty($referenceEntry->supplier) 
            ? $referenceEntry->supplier 
            : ($transaksi->supplier ?? '_______________________');

        $rawNipPenerima = $referenceEntry->nip_penerima 
            ?? (optional($referenceEntry->transaksi)->nip_penerima 
            ?? ($transaksi->nip_penerima ?? null));

        $nipPenerimaText = !empty($rawNipPenerima)
            ? (str_starts_with(strtoupper(trim($rawNipPenerima)), 'NIP') ? trim($rawNipPenerima) : 'NIP ' . trim($rawNipPenerima))
            : null;

        $cellPenerima = $sigTable->addCell(5000);
        $cellPenerima->addText($namaPenerima, $font12, $centerNoSpace);
        if (!empty($nipPenerimaText)) {
            $cellPenerima->addText($nipPenerimaText, $font12, $centerNoSpace);
        }

        $cellSupplier = $sigTable->addCell(5000);
        $cellSupplier->addText($namaSupplier, $font12, $centerNoSpace);

        // --- OUTPUT KE BROWSER SEBAGAI .DOCX ---
        $filename = 'bukti_pemasukan_bahan_' . ($referenceEntry->kode_transaksi ? preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $referenceEntry->kode_transaksi) : date('Y-m-d')) . '.docx';

        $writer = IOFactory::createWriter($phpWord, 'Word2007');

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ]);
    }

    public function exportWord(string $id)
    {
        return $this->exportDocx($id);
    }

    public function exportPdf(string $id)
    {
        $data = $this->prepareExportData($id);
        $referenceEntry = $data['referenceEntry'];

        $pdf = Pdf::loadView('bahan_masuk.pdf', $data);
        // Ukuran F4 / Folio: 8.5 x 13 inch
        $pdf->setPaper([0, 0, 612, 936], 'portrait');

        $filename = "bukti_pemasukan_bahan_" . ($referenceEntry->kode_transaksi ? preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $referenceEntry->kode_transaksi) : date('Y-m-d')) . ".pdf";

        return $pdf->download($filename);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file_excel'      => 'required|mimes:xls,xlsx',
            'tanggal_masuk'   => 'required|date',
            'supplier'        => 'required|string',
            'penerima_barang' => 'required|string',
            'keterangan'      => 'nullable|string',
            'return_to'       => 'nullable|in:records',
        ], [
            'file_excel.required' => 'Pilih file Excel terlebih dahulu.',
            'file_excel.mimes' => 'Format file harus .xls atau .xlsx',
        ]);

        $redirectRoute = $request->input('return_to') === 'records'
            ? 'bahan-masuk.transaksi.index'
            : 'bahan-masuk.index';

        try {
            $import = new \App\Imports\BahanMasukImport(
                $request->tanggal_masuk,
                $request->supplier,
                $request->penerima_barang,
                $request->keterangan,
                false
            );
            \Illuminate\Support\Facades\DB::transaction(function () use ($import, $request) {
                \Maatwebsite\Excel\Facades\Excel::import($import, $request->file('file_excel'));
            });
            return redirect()->route($redirectRoute)->with('success', 'Data bahan masuk berhasil diimpor!');
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            $failuresByRow = [];
            foreach ($e->failures() as $failure) {
                $row = $failure->row();
                foreach ($failure->errors() as $err) {
                    $failuresByRow[$row][] = $err;
                }
            }
            ksort($failuresByRow);

            $errorMessages = [];
            foreach ($failuresByRow as $row => $errs) {
                $errorMessages[] = 'Baris ' . $row . ': ' . implode(' ', array_unique($errs));
            }

            return redirect()->route($redirectRoute)->withErrors($errorMessages);
        } catch (\Exception $e) {
            if ($e->getMessage() === "MISSING_BAHAN") {
                $file = $request->file('file_excel');
                $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $file->getClientOriginalName());

                // Prioritas direktori penyimpanan file sementara:
                // 1. storage_path('app/public/temp_imports')
                // 2. storage_path('app/temp_imports')
                // 3. sys_get_temp_dir() (selalu writable oleh PHP di server mana pun)
                $targetDir = storage_path('app/public/temp_imports');
                if (!is_dir($targetDir)) {
                    @mkdir($targetDir, 0775, true);
                }

                if (!is_dir($targetDir) || !is_writable($targetDir)) {
                    $targetDir = storage_path('app/temp_imports');
                    if (!is_dir($targetDir)) {
                        @mkdir($targetDir, 0775, true);
                    }
                }

                if (!is_dir($targetDir) || !is_writable($targetDir)) {
                    $targetDir = sys_get_temp_dir();
                }

                $file->move($targetDir, $filename);
                
                $missingArray = array_unique($import->missingBahan);
                return redirect()->route($redirectRoute)->with([
                    'confirm_missing' => true,
                    'missing_list' => implode(', ', $missingArray),
                    'missing_list_array' => $missingArray,
                    'missing_count' => count($missingArray),
                    'temp_file' => $filename,
                    't_tanggal_masuk' => $request->tanggal_masuk,
                    't_supplier' => $request->supplier,
                    't_penerima_barang' => $request->penerima_barang,
                    't_keterangan' => $request->keterangan,
                    'return_to' => $request->input('return_to'),
                ]);
            }
            return redirect()->route($redirectRoute)->with('error', 'Terjadi kesalahan saat impor: ' . $e->getMessage());
        }
    }

    public function importConfirm(Request $request)
    {
        $request->validate([
            'temp_file' => 'required|string',
            'tanggal_masuk'   => 'required|date',
            'supplier'        => 'required|string',
            'penerima_barang' => 'required|string',
            'return_to'       => 'nullable|in:records',
        ]);

        $redirectRoute = $request->input('return_to') === 'records'
            ? 'bahan-masuk.transaksi.index'
            : 'bahan-masuk.index';

        $filename = basename($request->temp_file);
        $possiblePaths = [
            storage_path('app/public/temp_imports/' . $filename),
            storage_path('app/temp_imports/' . $filename),
            sys_get_temp_dir() . DIRECTORY_SEPARATOR . $filename,
        ];

        $fullPath = null;
        foreach ($possiblePaths as $path) {
            if (file_exists($path)) {
                $fullPath = $path;
                break;
            }
        }
        
        if (!$fullPath) {
            return redirect()->route($redirectRoute)->with('error', 'File sementara tidak ditemukan. Silakan upload ulang.');
        }

        try {
            $import = new \App\Imports\BahanMasukImport(
                $request->tanggal_masuk,
                $request->supplier,
                $request->penerima_barang,
                $request->keterangan,
                true // auto_create = true
            );
            \Illuminate\Support\Facades\DB::transaction(function () use ($import, $fullPath) {
                \Maatwebsite\Excel\Facades\Excel::import($import, $fullPath);
            });
            
            @unlink($fullPath);
            
            return redirect()->route($redirectRoute)->with('success', 'Data bahan masuk dan master data baru berhasil diinput otomatis!');
        } catch (\Exception $e) {
            return redirect()->route($redirectRoute)->with('error', 'Terjadi kesalahan saat impor konfirmasi: ' . $e->getMessage());
        }
    }
}