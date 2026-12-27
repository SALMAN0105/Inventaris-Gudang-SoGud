<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PerlengkapanPelatihan;
use App\Models\PerlengkapanPelatihanMasuk;
use App\Models\PerlengkapanPelatihanKeluar;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PerlengkapanPelatihanController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $query = PerlengkapanPelatihan::query();
        
        $perlengkapan = $query->paginate(10);
        $perlengkapan->getCollection()->transform(function ($item) {
            $incoming = PerlengkapanPelatihanMasuk::where('perlengkapan_pelatihan_id', $item->id)->sum('jumlah');
            $outgoing = PerlengkapanPelatihanKeluar::where('perlengkapan_pelatihan_id', $item->id)->sum('jumlah');
            $item->sisa_stok = $incoming - $outgoing;
            return $item;
        });
        
        return view('perlengkapan_pelatihan.index', compact('perlengkapan'));
    }

    public function create()
    {
        return view('perlengkapan_pelatihan.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_perlengkapan' => 'required|string|max:255',
            'satuan' => 'required|string|max:50',
            'deskripsi' => 'nullable|string',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ], [
            'gambar.image' => 'File yang diupload harus berupa gambar.',
            'gambar.mimes' => 'Format gambar harus berupa: jpeg, png, jpg, gif.',
            'gambar.max' => 'Ukuran gambar tidak boleh lebih dari 2MB.'
        ]);

        $data = $request->all();
        $data['jumlah'] = 0;
        
        if ($request->hasFile('gambar')) {
            $gambar = $request->file('gambar');
            $gambarName = time() . '_' . $gambar->getClientOriginalName();
            $gambarPath = $gambar->storeAs('perlengkapan_pelatihan', $gambarName, 'public');
            $data['gambar'] = $gambarPath;
        }

        PerlengkapanPelatihan::create($data);
        
        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Menambah Perlengkapan Pelatihan: ' . $request->nama_perlengkapan,
            'url'        => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'created_at' => now(),
        ]);

        return redirect()->route('perlengkapan-pelatihan.index')->with('success', 'Perlengkapan pelatihan berhasil ditambahkan.');
    }

    public function show($id)
    {
        $perlengkapan = PerlengkapanPelatihan::findOrFail($id);
        return view('perlengkapan_pelatihan.show', compact('perlengkapan'));
    }

    public function edit($id)
    {
        $perlengkapan = PerlengkapanPelatihan::findOrFail($id);
        return view('perlengkapan_pelatihan.edit', compact('perlengkapan'));
    }

    public function update(Request $request, $id)
    {
        $perlengkapan = PerlengkapanPelatihan::findOrFail($id);
        $oldName = $perlengkapan->nama_perlengkapan;

        $request->validate([
            'nama_perlengkapan' => 'required|string|max:255',
            'satuan' => 'required|string|max:50',
            'deskripsi' => 'nullable|string',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ], [
            'gambar.image' => 'File yang diupload harus berupa gambar.',
            'gambar.mimes' => 'Format gambar harus berupa: jpeg, png, jpg, gif.',
            'gambar.max' => 'Ukuran gambar tidak boleh lebih dari 2MB.'
        ]);

        $data = $request->all();
        unset($data['jumlah']);
        
        if ($request->hasFile('gambar')) {
            if ($perlengkapan->gambar) {
                Storage::disk('public')->delete($perlengkapan->gambar);
            }
            
            $gambar = $request->file('gambar');
            $gambarName = time() . '_' . $gambar->getClientOriginalName();
            $gambarPath = $gambar->storeAs('perlengkapan_pelatihan', $gambarName, 'public');
            $data['gambar'] = $gambarPath;
        } elseif ($request->input('hapus_gambar') == 1) {
            if ($perlengkapan->gambar) {
                Storage::disk('public')->delete($perlengkapan->gambar);
                $data['gambar'] = null;
            }
        } else {
            unset($data['gambar']);
        }

        $perlengkapan->update($data);
        
        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Mengupdate Perlengkapan Pelatihan: ' . $oldName . ' menjadi ' . $request->nama_perlengkapan,
            'url'        => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'created_at' => now(),
        ]);

        return redirect()->route('perlengkapan-pelatihan.index')->with('success', 'Perlengkapan pelatihan berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $perlengkapan = PerlengkapanPelatihan::findOrFail($id);
        $nama_perlengkapan = $perlengkapan->nama_perlengkapan; 
        
        // File gambar sengaja tidak dihapus di sini: data masuk Data Terhapus
        // dan bisa dipulihkan 30 hari. File baru dihapus saat purge permanen.
        
        $perlengkapan->delete();
        
        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Menghapus Perlengkapan Pelatihan: ' . $nama_perlengkapan,
            'url'        => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->header('User-Agent'),
            'created_at' => now(),
        ]);

        return redirect()->route('perlengkapan-pelatihan.index')->with('success', 'Perlengkapan pelatihan berhasil dihapus.');
    }
}