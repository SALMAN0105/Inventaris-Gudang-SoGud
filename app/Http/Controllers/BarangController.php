<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class BarangController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Barang::query();
        
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nama_barang', 'like', '%' . $search . '%')
                 ->orWhere('kategori', 'like', '%' . $search . '%')
                  ->orWhere('spesifikasi', 'like', '%' . $search . '%')
                  ->orWhere('lokasi', 'like', '%' . $search . '%');
            });
        }
        
        if ($request->has('kondisi') && $request->kondisi != '') {
            $query->where('kondisi', $request->kondisi);
        }
        
        if ($request->has('penanggung_jawab') && $request->penanggung_jawab != '') {
            $query->where('penanggung_jawab', 'like', '%' . $request->penanggung_jawab . '%');
        }
        
        $barang = $query->paginate(10);
        return view('barang.index', compact('barang'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('barang.create');
    }

    /**
     * Store a newly created resource in storage.
     */
     public function store(Request $request)
    {
        $request->validate([
            'nama_barang' => 'required|string|max:255',
            'spesifikasi' => 'required|string',
            'jumlah' => 'nullable|integer|min:0',
            'satuan' => 'nullable|string|max:50',
            'kondisi' => 'required|in:baik,rusak ringan,rusak berat,tidak di ketahui',
            'lokasi' => 'required|string|max:255',
            'penanggung_jawab' => 'required|string|max:255',
            'kategori_select' => 'required',
            'kategori_lain' => 'required_if:kategori_select,LAIN-LAIN|nullable|string|max:255',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $data = $request->except(['gambar', 'kategori_select', 'kategori_lain']);
        
        // LOGIKA KATEGORI:
        if ($request->kategori_select == 'LAIN-LAIN') {
            $data['kategori'] = $request->kategori_lain;
        } else {
            $data['kategori'] = $request->kategori_select;
        }
        
        // Handle image upload
        if ($request->hasFile('gambar')) {
            $gambar = $request->file('gambar');
            $gambarName = time() . '_' . $gambar->getClientOriginalName();
            $gambarPath = $gambar->storeAs('barang', $gambarName, 'public');
            $data['gambar'] = $gambarPath;
        }
        
        $data['jumlah'] = ($request->jumlah !== null) ? $request->jumlah : 0;

        Barang::create($data);
        
        DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Menambah Barang Baru: ' . $request->nama_barang,
            'url'        => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'created_at' => now(),
        ]);

        return redirect()->route('barang.index')->with('success', 'Barang berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     * (INI ADALAH FUNGSI SHOW YANG BENAR UNTUK MENAMPILKAN DETAIL)
     */
    public function show(Barang $barang)
    {
        return view('barang.show', compact('barang'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Barang $barang)
    {
        return view('barang.edit', compact('barang'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Barang $barang)
    {
        $request->validate([
            'nama_barang' => 'required|string|max:255',
            'spesifikasi' => 'required|string',
            'jumlah' => 'nullable|integer|min:0',
            'satuan' => 'nullable|string|max:50',
            'kondisi' => 'required|in:baik,rusak ringan,rusak berat,tidak di ketahui',
            'lokasi' => 'required|string|max:255',
            'penanggung_jawab' => 'required|string|max:255',
            'kategori_select' => 'required',
            'kategori_lain' => 'required_if:kategori_select,LAIN-LAIN|nullable|string|max:255',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $data = $request->except(['gambar', 'kategori_select', 'kategori_lain']);

        // LOGIKA KATEGORI:
        if ($request->kategori_select == 'LAIN-LAIN') {
            $data['kategori'] = $request->kategori_lain;
        } else {
            $data['kategori'] = $request->kategori_select;
        }

        // Handle image upload
        if ($request->hasFile('gambar')) {
            if ($barang->gambar) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($barang->gambar);
            }
            $gambar = $request->file('gambar');
            $gambarName = time() . '_' . $gambar->getClientOriginalName();
            $gambarPath = $gambar->storeAs('barang', $gambarName, 'public');
            $data['gambar'] = $gambarPath;
        } elseif ($request->input('hapus_gambar') == 1) {
            if ($barang->gambar) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($barang->gambar);
                $data['gambar'] = null;
            }
        }

        if (!isset($request->jumlah) || $request->jumlah === null) {
            unset($data['jumlah']);
        }
        
        $barang->update($data);
        
        DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Mengupdate Barang: ' . $barang->nama_barang,
            'url'        => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'created_at' => now(),
        ]);

        return redirect()->route('barang.index')->with('success', 'Barang berhasil diupdate.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Barang $barang)
    {
        
        $nama_barang = $barang->nama_barang; // Simpan nama untuk log

        // Tambahkan Log
        DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Menghapus Barang: ' . $nama_barang,
            'url'        => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->header('User-Agent'),
            'created_at' => now(),
        ]);
        
        $barang->delete();

        return redirect()->route('barang.index')
            ->with('success', 'Barang deleted successfully');
    }
}