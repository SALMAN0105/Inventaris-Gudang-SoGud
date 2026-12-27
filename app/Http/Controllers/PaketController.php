<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Paket;
use App\Models\ProgramPelatihan;

class PaketController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));
        $programId = $request->query('program_pelatihan_id');

        $paket = Paket::with('programPelatihan')
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where(function ($q) use ($cari) {
                    $q->where('nama_paket', 'like', '%' . $cari . '%')
                        ->orWhere('kode_paket', 'like', '%' . $cari . '%');
                });
            })
            ->when($programId, fn ($query) => $query->where('program_pelatihan_id', $programId))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $programList = ProgramPelatihan::orderBy('nama_program')->get();

        return view('paket.index', compact('paket', 'programList', 'cari', 'programId'));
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