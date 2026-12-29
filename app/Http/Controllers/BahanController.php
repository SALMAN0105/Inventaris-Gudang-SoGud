<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Imports\BahanImport;
use App\Models\Bahan;
use App\Models\Gudang;
use App\Models\Kejuruan;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;


class BahanController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Auth::check() && Auth::user()->role === 'pegawai') {
                // Hanya izinkan akses ke index dan show untuk pegawai
                if (!in_array($request->route()->getActionMethod(), ['index', 'show', 'getByGudang', 'getAllBahan', 'getBahanByFilters', 'getStockForBahanAndPaket'])) {
                    abort(403, 'Anda tidak memiliki akses untuk melakukan tindakan ini.');
                }
            }
            return $next($request);
        });
    }

    public function index(Request $request)
    {
        // Check if user is pegawai, redirect them to permintaan-bahan page
        if (Auth::check() && Auth::user()->role === 'pegawai') {
            return redirect()->route('permintaan-bahan.index')->with('info', 'Silakan ajukan permintaan bahan melalui menu permintaan bahan.');
        }
        
        $query = Bahan::with(['gudang', 'kejuruan', 'programPelatihan', 'paket']);
        
        if ($request->has('kejuruan_id') && $request->kejuruan_id != '') {
            $query->where('kejuruan_id', $request->kejuruan_id);
        }
        
        if ($request->has('program_pelatihan_id') && $request->program_pelatihan_id != '') {
            $query->where('program_pelatihan_id', $request->program_pelatihan_id);
        }
        
        if ($request->has('paket_id') && $request->paket_id != '') {
            $query->where('paket_id', $request->paket_id);
        }
        
        $bahan = $query->latest()->paginate(10);
        $kejuruanList = Kejuruan::all();
        $programList = collect(); // Will be populated based on selected kejuruan
        $paketList = collect(); // Will be populated based on selected program
        
        // Get program list if kejuruan is selected
        if ($request->kejuruan_id) {
            $programList = \App\Models\ProgramPelatihan::where('kejuruan_id', $request->kejuruan_id)->get();
        }
        
        // Get paket list if program is selected
        if ($request->program_pelatihan_id) {
            $paketList = \App\Models\Paket::where('program_pelatihan_id', $request->program_pelatihan_id)->get();
        }
        
        // Calculate stock for each bahan
        foreach ($bahan as $item) {
            $masuk = $item->bahanMasuk()->sum('jumlah');
            $keluar = $item->bahanKeluar()->sum('jumlah');
            $item->current_stock = $masuk - $keluar;
        }
        
        return view('bahan.index', compact('bahan', 'kejuruanList', 'programList', 'paketList'));
    }

    public function create()
    {
        $kejuruanList = Kejuruan::all();
        return view('bahan.create', compact('kejuruanList'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'kejuruan_id' => 'required|exists:kejuruan,id',
            'program_pelatihan_id' => 'required|exists:program_pelatihan,id',
            'paket_id' => 'required|exists:paket,id',
            'spesifikasi' => 'required',
            'nama_bahan' => 'required',
            'satuan' => 'required',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ], [
            'gambar.image' => 'File yang diupload harus berupa gambar.',
            'gambar.mimes' => 'Format gambar harus berupa: jpeg, png, jpg, gif.',
            'gambar.max' => 'Ukuran gambar tidak boleh lebih dari 2MB.'
        ]);

        $data = $request->except('gambar');
        
        $latestBahan = Bahan::orderBy('id', 'desc')->first();
        $nextNumber = $latestBahan ? intval(substr($latestBahan->kode_bahan, 3)) + 1 : 1;
        $data['kode_bahan'] = 'BHN' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

        if ($request->hasFile('gambar')) {
            $gambar = $request->file('gambar');
            $gambarName = time() . '_' . $gambar->getClientOriginalName();
            $gambarPath = $gambar->storeAs('bahan', $gambarName, 'public');
            $data['gambar'] = $gambarPath;
        }

        // 1. Simpan Data
        $bahan = Bahan::create($data);

        // 2. Tambahkan Log (Pastikan di bagian atas sudah ada 'use Illuminate\Support\Facades\Auth;' dan 'DB')
        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id, 
            'activity'   => 'Menambah Bahan: ' . $bahan->nama_bahan,
            'url'        => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'created_at' => now(),
        ]);

        // 3. RETURN REDIRECT (Ini yang tadi hilang/kurang)
        return redirect()->route('bahan.index')
            ->with('success', 'Data bahan berhasil ditambahkan');
    }
   
    public function show(string $id)
    {
        $bahan = Bahan::with('gudang')->findOrFail($id);
        return view('bahan.show', compact('bahan'));
    }

    public function edit(string $id)
    {
        $bahan = Bahan::with(['kejuruan', 'programPelatihan', 'paket'])->findOrFail($id);
        $kejuruanList = Kejuruan::all();
        return view('bahan.edit', compact('bahan', 'kejuruanList'));
    }

    public function update(Request $request, string $id)
    {
        $bahan = Bahan::findOrFail($id);
        
        $request->validate([
            'kejuruan_id' => 'required|exists:kejuruan,id',
            'program_pelatihan_id' => 'required|exists:program_pelatihan,id',
            'paket_id' => 'required|exists:paket,id',
            'spesifikasi' => 'required',
            'nama_bahan' => 'required',
            'satuan' => 'required',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ], [
            'gambar.image' => 'File yang diupload harus berupa gambar.',
            'gambar.mimes' => 'Format gambar harus berupa: jpeg, png, jpg, gif.',
            'gambar.max' => 'Ukuran gambar tidak boleh lebih dari 2MB.'
        ]);

        $data = $request->only([
            'kejuruan_id', 'program_pelatihan_id', 'paket_id', 'gudang_id',
            'spesifikasi', 'nama_bahan', 'kategori', 'satuan', 'deskripsi', 'jenis',
        ]);

        if ($request->hasFile('gambar')) {
            // Delete old image if exists
            if ($bahan->gambar) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($bahan->gambar);
            }
            
            $gambar = $request->file('gambar');
            $gambarName = time() . '_' . $gambar->getClientOriginalName();
            $gambarPath = $gambar->storeAs('bahan', $gambarName, 'public');
            $data['gambar'] = $gambarPath;
        } elseif ($request->input('hapus_gambar') == 1) {
            // Delete image if user chooses to delete
            if ($bahan->gambar) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($bahan->gambar);
                $data['gambar'] = null;
            }
        } else {
            unset($data['gambar']); // Don't update gambar field if no new file
        }

        $bahan->update($data);

        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Mengubah Bahan: ' . $bahan->nama_bahan,
            'url'        => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'created_at' => now(),
        ]);

        return redirect()->route('bahan.index')
            ->with('success', 'Data bahan berhasil diupdate');
    }
    

   public function destroy(string $id)
    {
        $bahan = Bahan::findOrFail($id);
        
        // 1. Ambil nama bahan dari objek $bahan yang baru saja ditemukan
        $nama_bahan = $bahan->nama_bahan; 

        // 2. Sekarang kita simpan log-nya
        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Menghapus Bahan: ' . $nama_bahan, // Variabel ini sekarang sudah ada isinya!
            'url'        => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->header('User-Agent'),
            'created_at' => now(),
        ]);

        // 3. Baru kita hapus datanya
        $bahan->delete();

        return redirect()->route('bahan.index')
            ->with('success', 'Data bahan berhasil dihapus');
    }

    public function getByGudang($gudang_id)
    {
        $bahan = Bahan::where('gudang_id', $gudang_id)->get();
        return response()->json($bahan);
    }
    
    public function getAllBahan()
    {
        $bahan = Bahan::all();
        return response()->json($bahan);
    }
    
    public function getBahanByFilters(Request $request)
    {
        try {
            $query = Bahan::query();
            
            if ($request->kejuruan_id) {
                $query->where('kejuruan_id', $request->kejuruan_id);
            }
            
            if ($request->program_pelatihan_id) {
                $query->where('program_pelatihan_id', $request->program_pelatihan_id);
            }
            
            if ($request->paket_id) {
                $query->where('paket_id', $request->paket_id);
            }
            
            $bahan = $query->get(['id', 'kode_bahan', 'nama_bahan', 'satuan', 'spesifikasi']);
            
            // Add stock and sisa information for each bahan
            foreach ($bahan as $item) {
                $stokMasuk = \App\Models\BahanMasuk::where('paket_id', $request->paket_id)
                    ->where('bahan_id', $item->id)
                    ->sum(\Illuminate\Support\Facades\DB::raw('jumlah + COALESCE(sisa_peralihan, 0)'));
                $stokKeluar = \App\Models\BahanKeluar::where('paket_id', $request->paket_id)
                    ->where('bahan_id', $item->id)
                    ->sum('jumlah');
                $item->stok_tersedia = $stokMasuk - $stokKeluar;

                $totalKeluarBahan = \App\Models\BahanKeluar::where('bahan_id', $item->id)
                    ->sum('jumlah');

                $keluarByNama = 0;
                if ($request->program_pelatihan_id) {
                    $keluarByNama = \App\Models\BahanKeluar::whereHas('bahan', function($q) use ($request, $item) {
                        $q->where('program_pelatihan_id', $request->program_pelatihan_id)
                          ->where('nama_bahan', $item->nama_bahan);
                    })->sum('jumlah');
                }

                $keluarAmount = max($stokKeluar, $totalKeluarBahan, $keluarByNama);
                $item->stok_keluar = (int) $keluarAmount;
                $item->has_sisa = ($keluarAmount > 0);
            }
            
            return response()->json($bahan);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to load data'], 500);
        }
    }
    
    public function getStockForBahanAndPaket($id, Request $request)
    {
        $bahan = Bahan::findOrFail($id);
        $paketId = $request->paket_id;
        
        if (!$paketId) {
            return response()->json(['error' => 'Paket ID is required'], 400);
        }
        
        // Hitung stok berdasarkan paket
        $stokMasuk = $bahan->bahanMasuk()->where('paket_id', $paketId)->sum(\Illuminate\Support\Facades\DB::raw('jumlah + COALESCE(sisa_peralihan, 0)'));
        $stokKeluar = $bahan->bahanKeluar()->where('paket_id', $paketId)->sum('jumlah');
        $stokTersedia = $stokMasuk - $stokKeluar;
        
        return response()->json([
            'stok_tersedia' => $stokTersedia,
            'nama_bahan' => $bahan->nama_bahan,
            'kode_bahan' => $bahan->kode_bahan
        ]);
    }
    
    public function import(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|mimes:xls,xlsx'
        ], [
            'file_excel.required' => 'Pilih file Excel terlebih dahulu.',
            'file_excel.mimes' => 'Format file harus .xls atau .xlsx'
        ]);

        try {
            Excel::import(new BahanImport, $request->file('file_excel'));
            return redirect()->route('bahan.index')->with('success', 'Data bahan berhasil diimpor!');
        } catch (\Exception $e) {
            return redirect()->route('bahan.index')->with('error', 'Terjadi kesalahan saat impor: ' . $e->getMessage());
        }
    }
}