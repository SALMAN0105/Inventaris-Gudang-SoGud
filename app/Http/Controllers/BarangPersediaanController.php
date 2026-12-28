<?php

namespace App\Http\Controllers;

use App\Models\BarangPersediaan;
use App\Models\BarangPersediaanMasuk;
use App\Models\BarangPersediaanKeluar;
use App\Imports\BarangPersediaanImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BarangPersediaanController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xls,xlsx'
        ]);

        try {
            Excel::import(new BarangPersediaanImport, $request->file('file'));
            return redirect()->route('barang-persediaan.index')->with('success', 'Data barang persediaan berhasil diimport.');
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            $failures = $e->failures();
            $errors = [];
            foreach ($failures as $failure) {
                $errors[] = "Baris " . $failure->row() . ": " . implode(', ', $failure->errors());
            }
            return redirect()->route('barang-persediaan.index')->withErrors($errors);
        } catch (\Exception $e) {
            return redirect()->route('barang-persediaan.index')->with('error', 'Terjadi kesalahan saat mengimport data: ' . $e->getMessage());
        }
    }

    public function index(Request $request)
    {
        $query = BarangPersediaan::query();

        // Filter by category
        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        // Search by name
        if ($request->filled('search')) {
            $query->where('nama_barang', 'like', '%' . $request->search . '%');
        }

        $barangPersediaan = $query->paginate(10)->through(function ($item) {
            $incoming = BarangPersediaanMasuk::where('barang_id', $item->id)->sum('jumlah');
            $outgoing = BarangPersediaanKeluar::where('barang_id', $item->id)->sum('jumlah');
            $item->current_stock = $incoming - $outgoing;

            return $item;
        })->appends($request->query());

        return view('barang_persediaan.index', compact('barangPersediaan'));
    }

    public function create()
    {
        return view('barang_persediaan.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_barang' => 'required|string|max:255',
            'kode_barang' => 'nullable|string|unique:barang_persediaans,kode_barang',
            'kategori' => 'required|string|in:Alat Tulis Kantor,Komputer Supply,Alat Kebersihan,Bahan Kebersihan,Pemeliharaan Jaringan Listrik,Pemeliharaan Air,Perlengkapan Lainnya',
            'satuan' => 'nullable|string|max:50',
            'lokasi' => 'nullable|string|max:255',
            'spesifikasi' => 'nullable|string',
        ]);

        $data = $request->only(['nama_barang', 'kode_barang', 'kategori', 'satuan', 'lokasi', 'spesifikasi']);
        $data['lokasi'] = $data['lokasi'] ?: 'Gudang';
        $data['jumlah'] = 0;

        BarangPersediaan::create($data);
        
        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Menambah Barang Persediaan: ' . $request->nama_barang,
            'url'        => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'created_at' => now(),
        ]);

        return redirect()->route('barang-persediaan.index')
            ->with('success', 'Barang persediaan berhasil ditambahkan.');
    }

    public function show($id)
    {
        $barangPersediaan = BarangPersediaan::findOrFail($id);
        return view('barang_persediaan.show', compact('barangPersediaan'));
    }

    public function edit($id)
    {
        $barangPersediaan = BarangPersediaan::findOrFail($id);
        return view('barang_persediaan.edit', compact('barangPersediaan'));
    }

    public function update(Request $request, $id)
    {
        $barangPersediaan = BarangPersediaan::findOrFail($id);
        $oldName = $barangPersediaan->nama_barang;
        
        $request->validate([
            'nama_barang' => 'required|string|max:255',
            'kode_barang' => 'nullable|string|unique:barang_persediaans,kode_barang,' . $id,
            'kategori' => 'required|string|in:Alat Tulis Kantor,Komputer Supply,Alat Kebersihan,Bahan Kebersihan,Pemeliharaan Jaringan Listrik,Pemeliharaan Air,Perlengkapan Lainnya',
            'satuan' => 'nullable|string|max:50',
            'lokasi' => 'nullable|string|max:255',
            'spesifikasi' => 'nullable|string',
        ]);

        $data = $request->only(['nama_barang', 'kode_barang', 'kategori', 'satuan', 'lokasi', 'spesifikasi']);
        $data['lokasi'] = $data['lokasi'] ?: 'Gudang';

        $barangPersediaan->update($data);
        
        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Mengupdate Barang Persediaan: ' . $oldName . ' menjadi ' . $request->nama_barang,
            'url'        => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'created_at' => now(),
        ]);

        return redirect()->route('barang-persediaan.index')
            ->with('success', 'Barang persediaan berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $barangPersediaan = BarangPersediaan::findOrFail($id);
        $nama_barang = $barangPersediaan->nama_barang;
        
        $barangPersediaan->delete();
        
        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Menghapus Barang Persediaan: ' . $nama_barang,
            'url'        => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->header('User-Agent'),
            'created_at' => now(),
        ]);

        return redirect()->route('barang-persediaan.index')
            ->with('success', 'Barang persediaan berhasil dihapus.');
    }
}
