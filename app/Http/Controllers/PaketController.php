<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Paket;
use App\Models\ProgramPelatihan;

class PaketController extends Controller
{
    public function index()
    {
        $paket = Paket::with('programPelatihan')->latest()->paginate(10);
        return view('paket.index', compact('paket'));
    }

    public function create()
    {
        $programList = ProgramPelatihan::all();
        return view('paket.create', compact('programList'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'program_pelatihan_id' => 'required|exists:program_pelatihan,id',
            'kode_paket' => 'required',
            'nama_paket' => 'required',
            'deskripsi' => 'nullable',
        ]);

        Paket::create($request->all());

        return redirect()->route('paket.index')
            ->with('success', 'Data paket berhasil ditambahkan');
    }

    public function show(Paket $paket)
    {
        return view('paket.show', compact('paket'));
    }

    public function edit(Paket $paket)
    {
        $programList = ProgramPelatihan::all();
        return view('paket.edit', compact('paket', 'programList'));
    }

    public function update(Request $request, Paket $paket)
    {
        $request->validate([
            'program_pelatihan_id' => 'required|exists:program_pelatihan,id',
            'kode_paket' => 'required',
            'nama_paket' => 'required',
            'deskripsi' => 'nullable',
        ]);

        $paket->update($request->all());

        return redirect()->route('paket.index')
            ->with('success', 'Data paket berhasil diupdate');
    }

    public function destroy(Paket $paket)
    {
        $paket->delete();

        return redirect()->route('paket.index')
            ->with('success', 'Data paket berhasil dihapus');
    }
}