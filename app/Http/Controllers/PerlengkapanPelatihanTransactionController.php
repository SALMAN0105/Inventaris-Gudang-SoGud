<?php

namespace App\Http\Controllers;

use App\Exceptions\StokTidakCukupException;
use App\Support\StokGuard;
use Illuminate\Http\Request;
use App\Models\PerlengkapanPelatihan;
use App\Models\PerlengkapanPelatihanMasuk;
use App\Models\PerlengkapanPelatihanKeluar;
use App\Models\Gudang;
use App\Models\Kejuruan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PerlengkapanPelatihanTransactionController extends Controller
{
    // ============= TAMBAHAN METHOD UNTUK AJAX FILTERING =============
    
    public function getProgramByKejuruan($kejuruanId)
    {
        $programs = \App\Models\ProgramPelatihan::where('kejuruan_id', $kejuruanId)->get();
        return response()->json($programs);
    }

    public function getPaketByProgram($programId)
    {
        $pakets = \App\Models\Paket::where('program_pelatihan_id', $programId)->get();
        return response()->json($pakets);
    }

    public function getPerlengkapanFiltered(Request $request)
    {
        $query = PerlengkapanPelatihan::query();

        if ($request->kejuruan_id) {
            $query->where('kejuruan_id', $request->kejuruan_id);
        }
        if ($request->program_pelatihan_id) {
            $query->where('program_pelatihan_id', $request->program_pelatihan_id);
        }
        if ($request->paket_id) {
            $query->where('paket_id', $request->paket_id);
        }

        $perlengkapans = $query
            ->with(['kejuruan', 'programPelatihan', 'paket'])
            ->get()
            ->map(function ($item) {
                $incoming = PerlengkapanPelatihanMasuk::where('perlengkapan_pelatihan_id', $item->id)->sum('jumlah');
                $outgoing = PerlengkapanPelatihanKeluar::where('perlengkapan_pelatihan_id', $item->id)->sum('jumlah');
                $item->sisa_stok = $incoming - $outgoing;
                return $item;
            });
        
        return response()->json($perlengkapans);
    }

    // ============= METHODS MASUK =============
    
    public function indexMasuk()
    {
        $transactions = PerlengkapanPelatihanMasuk::with(['perlengkapanPelatihan', 'gudang', 'kejuruan'])->latest()->paginate(10);
        $perlengkapans = PerlengkapanPelatihan::all();
        $gudangs = Gudang::all();
        $kejuruanList = Kejuruan::all();
        
        return view('perlengkapan-transactions.masuk.index', compact('transactions', 'perlengkapans', 'gudangs', 'kejuruanList'));
    }

    public function createMasuk()
    {
        $perlengkapans = PerlengkapanPelatihan::with(['kejuruan', 'programPelatihan', 'paket'])->get();
        $gudangs = Gudang::all();
        $kejuruanList = Kejuruan::all();
        $programList = \App\Models\ProgramPelatihan::all();
        $paketList = \App\Models\Paket::all();
        
        return view('perlengkapan-transactions.masuk.create', compact('perlengkapans', 'gudangs', 'kejuruanList', 'programList', 'paketList'));
    }

    public function storeMasuk(Request $request)
    {
        $request->validate([
            'perlengkapan' => 'required|array|min:1',
            'perlengkapan.*.perlengkapan_pelatihan_id' => 'required|exists:perlengkapan_pelatihans,id',
            'perlengkapan.*.jumlah' => 'required|integer|min:1',
            'tanggal_masuk' => 'required|date',
            'supplier' => 'required|string|max:255',
            'penerima_barang' => 'required|string|max:255',
            'keterangan' => 'nullable|string',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ], [
            'perlengkapan.required' => 'Harap pilih setidaknya satu perlengkapan.',
            'perlengkapan.array' => 'Perlengkapan harus berupa daftar.',
            'perlengkapan.min' => 'Harap pilih setidaknya satu perlengkapan.',
            'perlengkapan.*.perlengkapan_pelatihan_id.required' => 'Perlengkapan pelatihan id wajib diisi.',
            'perlengkapan.*.perlengkapan_pelatihan_id.exists' => 'Perlengkapan pelatihan yang dipilih tidak valid.',
            'perlengkapan.*.jumlah.required' => 'Jumlah wajib diisi.',
            'perlengkapan.*.jumlah.integer' => 'Jumlah harus berupa angka.',
            'perlengkapan.*.jumlah.min' => 'Jumlah minimal adalah 1.',
        ]);

        $gambarPath = null;
        if ($request->hasFile('gambar')) {
            $file = $request->file('gambar');
            $name = time() . '_' . $file->getClientOriginalName();
            // BENAR: Simpan ke folder public/perlengkapan_transaksi_masuk
            $file->storeAs('public/perlengkapan_transaksi_masuk', $name);
            // BENAR: Simpan path relatif tanpa kata 'public'
            $gambarPath = 'perlengkapan_transaksi_masuk/' . $name;
        }

        foreach ($request->perlengkapan as $item) {
            $perlengkapan = PerlengkapanPelatihan::findOrFail($item['perlengkapan_pelatihan_id']);
            
            $perlengkapan->increment('jumlah', $item['jumlah']);

            PerlengkapanPelatihanMasuk::create([
                'perlengkapan_pelatihan_id' => $perlengkapan->id,
                'nama_perlengkapan' => $perlengkapan->nama_perlengkapan,
                'jumlah' => $item['jumlah'],
                'satuan' => $perlengkapan->satuan ?? '-',
                'tanggal_masuk' => $request->tanggal_masuk,
                'supplier' => $request->supplier,
                'penerima_barang' => $request->penerima_barang,
                'keterangan' => $request->keterangan,
                'gambar' => $gambarPath,
                'gudang_id' => $perlengkapan->gudang_id,
                'kejuruan_id' => $perlengkapan->kejuruan_id,
            ]);
            
             \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Menambah Perlengkapan Masuk: ' . $perlengkapan->nama_perlengkapan . ' (' . $item['jumlah'] . ')',
            'url'        => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'created_at' => now(),
        ]);
            
        }

        return redirect()->route('perlengkapan-transactions.masuk.index')->with('success', 'Transaksi perlengkapan masuk berhasil ditambahkan.');
    }

    public function editMasuk($id)
    {
        $transaction = PerlengkapanPelatihanMasuk::findOrFail($id);
        $perlengkapans = PerlengkapanPelatihan::all();
        $gudangs = Gudang::all();
        $kejuruanList = Kejuruan::all();
        
        return view('perlengkapan-transactions.masuk.edit', compact('transaction', 'perlengkapans', 'gudangs', 'kejuruanList'));
    }

    public function updateMasuk(Request $request, $id)
    {
        $transaction = PerlengkapanPelatihanMasuk::findOrFail($id);
        $oldJumlah = $transaction->jumlah;
        $oldPerlengkapanId = $transaction->perlengkapan_pelatihan_id;
        
        $request->validate([
            'perlengkapan_pelatihan_id' => 'required|exists:perlengkapan_pelatihans,id',
            'jumlah' => 'required|integer|min:1',
            'tanggal_masuk' => 'required|date',
            'supplier' => 'required|string|max:255',
            'penerima_barang' => 'required|string|max:255',
            'keterangan' => 'nullable|string',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $newPerlengkapan = PerlengkapanPelatihan::findOrFail($request->perlengkapan_pelatihan_id);
        try {
            DB::transaction(function () use ($oldPerlengkapanId, $oldJumlah, $newPerlengkapan, $request) {
                $oldPerlengkapan = PerlengkapanPelatihan::find($oldPerlengkapanId);
                if ($oldPerlengkapan) {
                    // Mengurangi stok masuk lama tidak boleh membuat stok minus.
                    StokGuard::kurangiMaster($oldPerlengkapan, (int) $oldJumlah, $oldPerlengkapan->nama_perlengkapan);
                }
                $newPerlengkapan->increment('jumlah', $request->jumlah);
            });
        } catch (StokTidakCukupException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
        
        $data = [
            'perlengkapan_pelatihan_id' => $request->perlengkapan_pelatihan_id,
            'nama_perlengkapan' => $newPerlengkapan->nama_perlengkapan,
            'jumlah' => $request->jumlah,
            'satuan' => $newPerlengkapan->satuan ?? '-',
            'tanggal_masuk' => $request->tanggal_masuk,
            'supplier' => $request->supplier,
            'penerima_barang' => $request->penerima_barang,
            'keterangan' => $request->keterangan,
        ];

        if ($request->hasFile('gambar')) {
            if ($transaction->gambar) {
                Storage::disk('public')->delete($transaction->gambar);
            }
            
            $file = $request->file('gambar');
            $name = time() . '_' . $file->getClientOriginalName();
            $file->storeAs('public/perlengkapan_transaksi_masuk', $name);
            $data['gambar'] = 'perlengkapan_transaksi_masuk/' . $name;
        } elseif ($request->input('hapus_gambar') == 1) {
            if ($transaction->gambar) {
                Storage::disk('public')->delete($transaction->gambar);
                $data['gambar'] = null;
            }
        } else {
            unset($data['gambar']);
        }

        $transaction->update($data);
        
        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Mengupdate Transaksi Perlengkapan Masuk ID: ' . $id,
            'url'        => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'created_at' => now(),
        ]);

        return redirect()->route('perlengkapan-transactions.masuk.index')->with('success', 'Transaksi perlengkapan masuk berhasil diperbarui.');
    }

    public function destroyMasuk($id)
    {
        $transaction = PerlengkapanPelatihanMasuk::findOrFail($id);
        
        $perlengkapan = PerlengkapanPelatihan::find($transaction->perlengkapan_pelatihan_id);
        try {
            DB::transaction(function () use ($perlengkapan, $transaction) {
                if ($perlengkapan) {
                    StokGuard::kurangiMaster($perlengkapan, (int) $transaction->jumlah, $perlengkapan->nama_perlengkapan);
                }
                $transaction->delete();
            });
        } catch (StokTidakCukupException $e) {
            return redirect()->back()->with('error', 'Data masuk tidak dapat dihapus. ' . $e->getMessage());
        }

        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
        'user_id'    => auth()->user()->id,
        'activity'   => 'Menghapus Transaksi Perlengkapan Masuk: ' . $transaction->nama_perlengkapan,
        'url'        => request()->fullUrl(),
        'ip_address' => request()->ip(),
        'user_agent' => request()->header('User-Agent'),
        'created_at' => now(),
    ]);
    
        return redirect()->route('perlengkapan-transactions.masuk.index')->with('success', 'Transaksi perlengkapan masuk berhasil dihapus.');
    }

    // ============= METHODS KELUAR VERIFIKASI =============
    
    public function verifikasiIndex(Request $request)
    {
        $query = PerlengkapanPelatihanKeluar::with(['perlengkapanPelatihan', 'kejuruan'])->latest();
        
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('kejuruan_id')) {
            $query->where('kejuruan_id', $request->kejuruan_id);
        }
        if ($request->filled('search')) {
            $query->whereHas('perlengkapanPelatihan', function($q) use ($request) {
                $q->where('nama_perlengkapan', 'like', '%' . $request->search . '%');
            });
        }

        $transactions = $query->paginate(10)->appends($request->query());
        $kejuruanList = Kejuruan::all();

        $stats = [
            'total' => PerlengkapanPelatihanKeluar::count(),
            'menunggu' => PerlengkapanPelatihanKeluar::where('status', 'menunggu')->count(),
            'disetujui' => PerlengkapanPelatihanKeluar::where('status', 'disetujui')->count(),
            'ditolak' => PerlengkapanPelatihanKeluar::where('status', 'ditolak')->count(),
        ];

        return view('perlengkapan-transactions.keluar.verifikasi', compact('transactions', 'kejuruanList', 'stats'));
    }


    /**
     * Verifikasi transaksi perlengkapan keluar (route PATCH .../verifikasi).
     * Stok master hanya berubah saat status berpindah masuk/keluar
     * "disetujui", jadi persetujuan berulang tidak mengurangi stok dua kali.
     */
    public function updateVerifikasiStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:disetujui,ditolak',
        ]);

        $transaction = PerlengkapanPelatihanKeluar::findOrFail($id);
        $statusLama = $transaction->status ?? 'menunggu';
        $statusBaru = $request->status;

        if ($statusLama !== $statusBaru) {
            try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($transaction, $statusLama, $statusBaru) {
                $perlengkapan = $transaction->perlengkapanPelatihan;

                if ($perlengkapan && $statusBaru === 'disetujui' && $statusLama !== 'disetujui') {
                    StokGuard::kurangiMaster($perlengkapan, (int) $transaction->jumlah, $perlengkapan->nama_perlengkapan);
                }
                if ($perlengkapan && $statusLama === 'disetujui' && $statusBaru !== 'disetujui') {
                    $perlengkapan->increment('jumlah', $transaction->jumlah);
                }

                $transaction->update([
                    'status' => $statusBaru,
                    'approved_by' => auth()->user()->id,
                    'tanggal_disetujui' => $statusBaru === 'disetujui' ? now() : null,
                ]);
            });

            \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
                'user_id' => auth()->user()->id,
                'activity' => ($statusBaru === 'disetujui' ? 'Menyetujui' : 'Menolak')
                    . ' verifikasi perlengkapan keluar: ' . $transaction->nama_perlengkapan
                    . ' sebanyak ' . $transaction->jumlah,
                'url' => $request->url(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->header('User-Agent'),
                'created_at' => now(),
            ]);
            } catch (StokTidakCukupException $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }
        }

        return redirect()->back()->with('success', 'Status verifikasi perlengkapan keluar berhasil diperbarui.');
    }

    public function verifikasiApprove($id)
    {
        $transaction = PerlengkapanPelatihanKeluar::findOrFail($id);
        
        if ($transaction->status !== 'menunggu') {
            return redirect()->back()->with('error', 'Transaksi sudah diproses sebelumnya.');
        }

        try {
            DB::transaction(function () use ($transaction) {
                $perlengkapan = $transaction->perlengkapanPelatihan;
                if ($perlengkapan) {
                    StokGuard::kurangiMaster($perlengkapan, (int) $transaction->jumlah, $perlengkapan->nama_perlengkapan);
                }
                $transaction->update([
                    'status' => 'disetujui',
                    'approved_by' => auth()->user()->id,
                    'tanggal_disetujui' => now(),
                ]);
            });
        } catch (StokTidakCukupException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
        'user_id'    => auth()->user()->id,
        'activity'   => 'Menyetujui Perlengkapan Keluar: ' . $transaction->nama_perlengkapan,
        'url'        => request()->fullUrl(),
        'ip_address' => request()->ip(),
        'user_agent' => request()->header('User-Agent'),
        'created_at' => now(),
    ]);

        return redirect()->back()->with('success', 'Transaksi berhasil disetujui.');
    }

    public function verifikasiReject($id)
    {
        $transaction = PerlengkapanPelatihanKeluar::findOrFail($id);
        
        if ($transaction->status !== 'menunggu') {
            return redirect()->back()->with('error', 'Transaksi sudah diproses sebelumnya.');
        }

        $transaction->update([
            'status' => 'ditolak',
            'approved_by' => auth()->user()->id,
            'tanggal_disetujui' => now(),
        ]);
        
        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
        'user_id'    => auth()->user()->id,
        'activity'   => 'Menolak Perlengkapan Keluar: ' . $transaction->nama_perlengkapan,
        'url'        => request()->fullUrl(),
        'ip_address' => request()->ip(),
        'user_agent' => request()->header('User-Agent'),
        'created_at' => now(),
    ]);

        return redirect()->back()->with('success', 'Transaksi berhasil ditolak.');
    }

    // ============= METHODS KELUAR (DIPERBAIKI) =============
    
    public function indexKeluar(Request $request)
    {
        $query = PerlengkapanPelatihanKeluar::with(['perlengkapanPelatihan', 'gudang', 'kejuruan'])->latest();
        
        if ($request->filled('kategori')) {
            $query->whereHas('perlengkapanPelatihan', function($q) use ($request) {
                $q->where('kategori', $request->kategori);
            });
        }
        if ($request->filled('search')) {
            $query->whereHas('perlengkapanPelatihan', function($q) use ($request) {
                $q->where('nama_perlengkapan', 'like', '%' . $request->search . '%');
            });
        }

        $transactions = $query->paginate(10)->appends($request->query());
        $perlengkapans = PerlengkapanPelatihan::all();
        $gudangs = Gudang::all();
        $kejuruanList = Kejuruan::all();
        
        return view('perlengkapan-transactions.keluar.index', compact('transactions', 'perlengkapans', 'gudangs', 'kejuruanList'));
    }

    public function createKeluar()
    {
        $perlengkapans = PerlengkapanPelatihan::with(['kejuruan', 'programPelatihan', 'paket'])->get();
        $gudangs = Gudang::all();
        $kejuruanList = Kejuruan::all();
        $programList = \App\Models\ProgramPelatihan::all();
        $paketList = \App\Models\Paket::all();
        
        return view('perlengkapan-transactions.keluar.create', compact('perlengkapans', 'gudangs', 'kejuruanList', 'programList', 'paketList'));
    }

    public function storeKeluar(Request $request)
    {
        $request->validate([
            'perlengkapan' => 'required|array|min:1',
            'perlengkapan.*.perlengkapan_pelatihan_id' => 'required|exists:perlengkapan_pelatihans,id',
            'perlengkapan.*.jumlah' => 'required|integer|min:1',
            'tanggal_keluar' => 'required|date',
            'instruktur' => 'required|string|max:255',
            'keterangan' => 'nullable|string',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ], [
            'perlengkapan.required' => 'Harap pilih setidaknya satu perlengkapan.',
            'perlengkapan.array' => 'Perlengkapan harus berupa daftar.',
            'perlengkapan.min' => 'Harap pilih setidaknya satu perlengkapan.',
            'perlengkapan.*.perlengkapan_pelatihan_id.required' => 'ID perlengkapan pelatihan wajib diisi.',
            'perlengkapan.*.perlengkapan_pelatihan_id.exists' => 'Perlengkapan pelatihan yang dipilih tidak valid.',
            'perlengkapan.*.jumlah.required' => 'Jumlah wajib diisi.',
            'perlengkapan.*.jumlah.integer' => 'Jumlah harus berupa angka.',
            'perlengkapan.*.jumlah.min' => 'Jumlah minimal adalah 1.',
            'instruktur.required' => 'Instruktur wajib diisi.',
            'gambar.image' => 'File yang diupload harus berupa gambar.',
            'gambar.mimes' => 'Format gambar harus berupa: jpeg, png, jpg, gif.',
            'gambar.max' => 'Ukuran gambar tidak boleh lebih dari 2MB.'
        ]);

        $gambarPath = null;

        // DIPERBAIKI: Logika upload disesuaikan dengan storeMasuk
        if ($request->hasFile('gambar')) {
            $gambar = $request->file('gambar');
            $gambarName = time() . '_' . $gambar->getClientOriginalName();
            
            // Simpan ke folder public/perlengkapan_transaksi_keluar
            $gambar->storeAs('public/perlengkapan_transaksi_keluar', $gambarName);
            
            // Simpan path relatif TANPA kata 'public' ke database
            $gambarPath = 'perlengkapan_transaksi_keluar/' . $gambarName;
        }

        $createdTransactions = [];

        $totalPerPerlengkapan = [];
        foreach ($request->perlengkapan as $item) {
            $totalPerPerlengkapan[$item['perlengkapan_pelatihan_id']] =
                ($totalPerPerlengkapan[$item['perlengkapan_pelatihan_id']] ?? 0) + (int) $item['jumlah'];
        }
        foreach ($totalPerPerlengkapan as $perlengkapanId => $totalDiminta) {
            $cek = PerlengkapanPelatihan::findOrFail($perlengkapanId);
            if ($totalDiminta > $cek->jumlah) {
                return redirect()->back()->withErrors(['error' => "Stok tidak mencukupi untuk {$cek->nama_perlengkapan}. Stok tersedia: {$cek->jumlah}, jumlah diminta: {$totalDiminta}. Stok tidak boleh minus."])->withInput();
            }
        }

        foreach ($request->perlengkapan as $item) {
            $perlengkapan = PerlengkapanPelatihan::findOrFail($item['perlengkapan_pelatihan_id']);

            $data = [
                'perlengkapan_pelatihan_id' => $perlengkapan->id,
                'nama_perlengkapan' => $perlengkapan->nama_perlengkapan,
                'jumlah' => $item['jumlah'],
                'satuan' => $perlengkapan->satuan ?? '-',
                'tanggal_keluar' => $request->tanggal_keluar,
                'instruktur' => $request->instruktur,
                'keterangan' => $request->keterangan,
                'gambar' => $gambarPath,
                'status' => 'menunggu',
                'gudang_id' => $perlengkapan->gudang_id,
                'kejuruan_id' => $perlengkapan->kejuruan_id,
            ];

            $transaction = PerlengkapanPelatihanKeluar::create($data);
            $createdTransactions[] = $transaction;
            
            \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
                'user_id'    => auth()->user()->id,
                'activity'   => 'Mengajukan Perlengkapan Keluar: ' . $perlengkapan->nama_perlengkapan . ' (' . $item['jumlah'] . ')',
                'url'        => $request->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->header('User-Agent'),
                'created_at' => now(),
            ]);
        }

        $firstTransactionId = !empty($createdTransactions) ? $createdTransactions[0]->id : null;

        return redirect()->route('perlengkapan-transactions.keluar.index')
            ->with('success', 'Transaksi perlengkapan keluar berhasil ditambahkan.')
            ->with('export_confirmation_id', $firstTransactionId);
    }

    public function editKeluar($id)
    {
        $transaction = PerlengkapanPelatihanKeluar::findOrFail($id);
        $perlengkapans = PerlengkapanPelatihan::all();
        $gudangs = Gudang::all();
        $kejuruanList = Kejuruan::all();
        $programList = \App\Models\ProgramPelatihan::all();
        $paketList = \App\Models\Paket::all();
        
        return view('perlengkapan-transactions.keluar.edit', compact(
            'transaction', 
            'perlengkapans', 
            'gudangs', 
            'kejuruanList', 
            'programList', 
            'paketList'
        ));
    }

    public function updateKeluar(Request $request, $id)
    {
        $transaction = PerlengkapanPelatihanKeluar::findOrFail($id);
        $oldJumlah = $transaction->jumlah;
        
        $request->validate([
            'perlengkapan_pelatihan_id' => 'required|exists:perlengkapan_pelatihans,id',
            'jumlah' => 'required|integer|min:1',
            'tanggal_keluar' => 'required|date',
            'instruktur' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $perlengkapan = PerlengkapanPelatihan::findOrFail($request->perlengkapan_pelatihan_id);

        if ($transaction->status === 'disetujui') {
            try {
                DB::transaction(function () use ($transaction, $perlengkapan, $oldJumlah, $request) {
                    $lama = PerlengkapanPelatihan::find($transaction->perlengkapan_pelatihan_id);
                    if ($lama) {
                        $lama->increment('jumlah', $oldJumlah);
                    }
                    StokGuard::kurangiMaster($perlengkapan, (int) $request->jumlah, $perlengkapan->nama_perlengkapan);
                });
            } catch (StokTidakCukupException $e) {
                return redirect()->back()->with('error', $e->getMessage())->withInput();
            }
        }

        $data = [
            'perlengkapan_pelatihan_id' => $request->perlengkapan_pelatihan_id,
            'nama_perlengkapan' => $perlengkapan->nama_perlengkapan,
            'jumlah' => $request->jumlah,
            'satuan' => $perlengkapan->satuan ?? '-',
            'tanggal_keluar' => $request->tanggal_keluar,
            'instruktur' => $request->instruktur,
            'keterangan' => $request->keterangan,
        ];

        // DIPERBAIKI: Logika upload disesuaikan dengan updateMasuk
        if ($request->hasFile('gambar')) {
            if ($transaction->gambar) {
                Storage::disk('public')->delete($transaction->gambar);
            }
            
            $gambar = $request->file('gambar');
            $gambarName = time() . '_' . $gambar->getClientOriginalName();
            
            // Simpan ke folder public/perlengkapan_transaksi_keluar
            $gambar->storeAs('public/perlengkapan_transaksi_keluar', $gambarName);
            
            // Simpan path relatif TANPA kata 'public' ke database
            $data['gambar'] = 'perlengkapan_transaksi_keluar/' . $gambarName;
        } elseif ($request->input('hapus_gambar') == 1) {
            if ($transaction->gambar) {
                Storage::disk('public')->delete($transaction->gambar);
                $data['gambar'] = null;
            }
        } else {
            unset($data['gambar']);
        }

        $transaction->update($data);
        
        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
        'user_id'    => auth()->user()->id ?? 0, // Tambahkan ?? 0 agar tidak error jika auth null
        'activity'   => 'Mengupdate Transaksi Perlengkapan Keluar ID: ' . $id,
        'url'        => $request->fullUrl(),
        'ip_address' => $request->ip(),
        'user_agent' => $request->header('User-Agent'),
        'created_at' => now(),
    ]);

        return redirect()->route('perlengkapan-transactions.keluar.index')->with('success', 'Transaksi perlengkapan keluar berhasil diperbarui.');
    }

   public function destroyKeluar(Request $request, $id) 
    {
        $transaction = PerlengkapanPelatihanKeluar::findOrFail($id);
        $nama = $transaction->nama_perlengkapan;
        
        if ($transaction->status === 'disetujui') {
            $perlengkapan = $transaction->perlengkapanPelatihan;
            if ($perlengkapan) {
                $perlengkapan->increment('jumlah', $transaction->jumlah);
            }
        }
        
        $transaction->delete();
        
         \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
        'user_id'    => auth()->user()->id ?? 0,
        'activity'   => 'Menghapus Transaksi Perlengkapan Keluar: ' . $nama,
        'url'        => $request->fullUrl(), 
        'ip_address' => $request->ip(),
        'user_agent' => $request->header('User-Agent'),
        'created_at' => now(),
    ]);

        return redirect()->route('perlengkapan-transactions.keluar.index')->with('success', 'Transaksi perlengkapan keluar berhasil dihapus.');
    }
    
    public function exportDocx($id)
{
    $transaction = PerlengkapanPelatihanKeluar::with(['perlengkapanPelatihan', 'gudang', 'kejuruan'])->findOrFail($id);

    $phpWord = new \PhpOffice\PhpWord\PhpWord();
    $phpWord->setDefaultFontName('Arial');
    $phpWord->setDefaultFontSize(12);

    $section = $phpWord->addSection([
        'marginLeft' => 800,
        'marginRight' => 800,
        'marginTop' => 600,
        'marginBottom' => 600,
        'pageSizeW' => 11906,
        'pageSizeH' => 16838
    ]);
// --- KOP SURAT (MENGGUNAKAN GAMBAR KOP-NEW.PNG) ---
        $headerTable = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'cellMargin' => 0]);
        $headerTable->addRow();
        
        $kopCell = $headerTable->addCell(10000, ['valign' => 'center']);
        
        // Path ke folder: public_html/inventaris/image/kop-new.png
        // public_path() secara default mengarah ke folder public aplikasi Laravel
        // Ganti bagian ini:
        // $kopPath = public_path('inventaris/image/kop-new.png');
        
        // Menjadi ini (path absolut sesuai dengan struktur di server Anda):
        $kopPath = '/home/bpvpkendari/public_html/inventaris-update/image/kop-new.png';
        
        if(file_exists($kopPath)) {
            $kopCell->addImage($kopPath, [
                'width' => 500, 
                'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER
            ]);
        } else {
            $kopCell->addText('File tidak ditemukan di: ' . $kopPath, ['color' => 'FF0000']);
        }

    // --- SELESAI KOP SURAT ---

    $section->addText('SURAT PENGELUARAN PERLENGKAPAN PELATIHAN', ['bold' => true, 'underline' => 'single', 'size' => 12], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER, 'spaceAfter' => 0, 'spaceBefore' => 0]);
    $section->addText('Nomor :         ', [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER, 'spaceAfter' => 0, 'spaceBefore' => 0]);
    $section->addTextBreak(1, ['size' => 10]);

    $section->addText('Sehubungan akan dilaksanakan pelatihan PBK/PBL di BPVP Kendari, dengan ini kami Mengeluarkan barang digudang sebagai berikut :', [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::BOTH, 'spaceAfter' => 100]);
    
    $info = $section->addTable(['cellMargin' => 0]);
    $info->addRow();
    $info->addCell(2500)->addText('KEJURUAN');
    $info->addCell(200)->addText(':');
    $info->addCell(7300)->addText(optional($transaction->kejuruan)->nama_kejuruan ?? '-');
    $info->addRow();
    $info->addCell(2500)->addText('PROGRAM PELATIHAN');
    $info->addCell(200)->addText(':');
    $info->addCell(7300)->addText(optional(optional($transaction->perlengkapanPelatihan)->programPelatihan)->nama_program ?? '-');
    $info->addRow();
    $info->addCell(2500)->addText('PAKET / TAHAP');
    $info->addCell(200)->addText(':');
    $info->addCell(7300)->addText(optional(optional($transaction->perlengkapanPelatihan)->paket)->nama_paket ?? '-');
    $info->addRow();
    $info->addCell(2500)->addText('TAHUN');
    $info->addCell(200)->addText(':');
    $info->addCell(7300)->addText(\Carbon\Carbon::parse($transaction->tanggal_keluar ?? now())->format('Y'));

    $related = PerlengkapanPelatihanKeluar::with(['perlengkapanPelatihan'])
        ->where('tanggal_keluar', $transaction->tanggal_keluar)
        ->where('instruktur', $transaction->instruktur)
        ->get();

    $table = $section->addTable([
        'borderSize' => 6,
        'borderColor' => '000000',
        'cellMargin' => 50,
        'alignment' => \PhpOffice\PhpWord\SimpleType\JcTable::CENTER,
        'layout' => \PhpOffice\PhpWord\Style\Table::LAYOUT_FIXED,
        'width' => 10700
    ]);
    $table->addRow();
    $headers = [
        ['text' => 'NO.', 'width' => 900],
        ['text' => 'NAMA BARANG', 'width' => 3600],
        ['text' => 'SPESIFIKASI', 'width' => 2600],
        ['text' => 'JUMLAH', 'width' => 1200],
        ['text' => 'KETERANGAN', 'width' => 2100],
    ];
    foreach ($headers as $h) {
        $table->addCell($h['width'], ['bgColor' => 'F2F2F2'])->addText($h['text'], ['bold' => true], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
    }

    foreach ($related as $i => $tx) {
        $table->addRow();
        $table->addCell(900)->addText((string)($i + 1), [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        $table->addCell(3600)->addText($tx->nama_perlengkapan ?? '-');
        $table->addCell(2600)->addText(optional($tx->perlengkapanPelatihan)->spesifikasi ?? '-');
        $table->addCell(1200)->addText((string)$tx->jumlah, [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        $table->addCell(2100)->addText('');
    }

    $section->addTextBreak(1);
    
    $sign = $section->addTable([
        'width' => 100 * 50,
        'unit' => 'pct',
        'cellMargin' => 0,
        'borderSize' => 0,
        'borderInsideHSize' => 0,
        'borderInsideVSize' => 0
    ]);
    $sign->addRow();
    $sign->addCell(5000, ['borderSize' => 0, 'borderColor' => 'FFFFFF'])->addText('');
    $sign->addCell(5000, ['borderSize' => 0, 'borderColor' => 'FFFFFF'])->addText(
        'Kendari, ' . \Carbon\Carbon::parse($transaction->tanggal_keluar ?? now())->translatedFormat('d F Y'),
        [],
        ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]
    );
    $sign->addRow();
    $sign->addCell(5000, ['borderSize' => 0, 'borderColor' => 'FFFFFF'])->addText('Penerima Barang', ['bold' => true], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
    $sign->addCell(5000, ['borderSize' => 0, 'borderColor' => 'FFFFFF'])->addText('Petugas Gudang', ['bold' => true], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
    $sign->addRow(700, ['exactHeight' => true]);
    $sign->addCell(5000, ['borderSize' => 0, 'borderColor' => 'FFFFFF'])->addText('');
    $sign->addCell(5000, ['borderSize' => 0, 'borderColor' => 'FFFFFF'])->addText('');
    $sign->addRow();
    $sign->addCell(5000, ['borderSize' => 0, 'borderColor' => 'FFFFFF'])->addText('............................', [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
    $sign->addCell(5000, ['borderSize' => 0, 'borderColor' => 'FFFFFF'])->addText('Amirullah, S.E', ['bold' => true], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
    $sign->addRow();
    $sign->addCell(5000, ['borderSize' => 0, 'borderColor' => 'FFFFFF'])->addText('', [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
    $sign->addCell(5000, ['borderSize' => 0, 'borderColor' => 'FFFFFF'])->addText('NIP. 19790611 200901 1 006', [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
    
    $mengTable = $section->addTable([
        'width' => 100 * 50,
        'unit' => 'pct',
        'cellMargin' => 0,
        'borderSize' => 0,
        'borderInsideHSize' => 0,
        'borderInsideVSize' => 0
    ]);
    $mengTable->addRow();
    $cellMeng = $mengTable->addCell(10000, ['borderSize' => 0, 'borderColor' => 'FFFFFF']);
    $cellMeng->addText('Mengetahui,', [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
    $cellMeng->addText('KA. SUBAG UMUM', ['bold' => true], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
    $mengTable->addRow(700, ['exactHeight' => true]);
    $mengTable->addCell(10000, ['borderSize' => 0, 'borderColor' => 'FFFFFF'])->addText('');
    $mengTable->addRow();
    $cellNameMeng = $mengTable->addCell(10000, ['borderSize' => 0, 'borderColor' => 'FFFFFF']);
    $cellNameMeng->addText('ANSHARI, S.Sos., M.Ak', ['bold' => true], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
    $cellNameMeng->addText('NIP. 19770731 200312 1 007', [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);

    $filename = 'perlengkapan_pelatihan_keluar_' . date('Y-m-d_H-i-s') . '.docx';
    $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
    return response()->streamDownload(function () use ($writer) {
        $writer->save('php://output');
    }, $filename, [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ]);
}
}