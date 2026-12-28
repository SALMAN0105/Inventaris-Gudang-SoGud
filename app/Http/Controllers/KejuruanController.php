<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Kejuruan;

class KejuruanController extends Controller
{
    public function index()
    {
        $kejuruan = Kejuruan::latest()->paginate(10);
        return view('kejuruan.index', compact('kejuruan'));
    }

    public function create()
    {
        return view('kejuruan.create');
    }

   public function store(Request $request)
    {
        $request->validate([
            'kode_kejuruan' => 'required|unique:kejuruan,kode_kejuruan',
            'nama_kejuruan' => 'required',
            'deskripsi' => 'nullable',
        ]);

        Kejuruan::create($request->all());

        return redirect()->route('kejuruan.index')
            ->with('success', 'Data kejuruan berhasil ditambahkan');
    }

    public function show(Kejuruan $kejuruan)
    {
        return view('kejuruan.show', compact('kejuruan'));
    }

    public function edit(Kejuruan $kejuruan)
    {
        return view('kejuruan.edit', compact('kejuruan'));
    }

    public function update(Request $request, Kejuruan $kejuruan)
    {
        $request->validate([
            'kode_kejuruan' => 'required|unique:kejuruan,kode_kejuruan,' . $kejuruan->id,
            'nama_kejuruan' => 'required',
            'deskripsi' => 'nullable',
        ]);

        $kejuruan->update($request->all());

        return redirect()->route('kejuruan.index')
            ->with('success', 'Data kejuruan berhasil diupdate');
    }

    public function destroy(Kejuruan $kejuruan)
    {
        $kejuruan->delete();

        return redirect()->route('kejuruan.index')
            ->with('success', 'Data kejuruan berhasil dihapus');
    }
}