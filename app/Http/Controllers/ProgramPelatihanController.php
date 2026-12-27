<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ProgramPelatihan;
use App\Models\Kejuruan;

class ProgramPelatihanController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));
        $kejuruanId = $request->query('kejuruan_id');

        $program = ProgramPelatihan::with('kejuruan')
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where(function ($q) use ($cari) {
                    $q->where('nama_program', 'like', '%' . $cari . '%')
                        ->orWhere('kode_program', 'like', '%' . $cari . '%');
                });
            })
            ->when($kejuruanId, fn ($query) => $query->where('kejuruan_id', $kejuruanId))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $kejuruanList = Kejuruan::orderBy('nama_kejuruan')->get();

        return view('program_pelatihan.index', compact('program', 'kejuruanList', 'cari', 'kejuruanId'));
    }

    public function create()
    {
        $kejuruanList = Kejuruan::all();
        return view('program_pelatihan.create', compact('kejuruanList'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'kejuruan_id' => 'required|exists:kejuruan,id',
            'kode_program' => 'required',
            'nama_program' => 'required',
            'deskripsi' => 'nullable',
        ]);

        ProgramPelatihan::create($request->all());

        return redirect()->route('program-pelatihan.index')
            ->with('success', 'Data program pelatihan berhasil ditambahkan');
    }

    public function show(ProgramPelatihan $program)
    {
        return view('program_pelatihan.show', compact('program'));
    }

    public function edit(ProgramPelatihan $program_pelatihan)
    {
        $kejuruanList = Kejuruan::all();
        return view('program_pelatihan.edit', compact('program_pelatihan', 'kejuruanList'));
    }

    public function update(Request $request, ProgramPelatihan $program_pelatihan)
    {
        $request->validate([
            'kejuruan_id' => 'required|exists:kejuruan,id',
            'kode_program' => 'required',
            'nama_program' => 'required',
            'deskripsi' => 'nullable',
        ]);

        $program_pelatihan->update($request->all());

        return redirect()->route('program-pelatihan.index')
            ->with('success', 'Data program pelatihan berhasil diupdate');
    }

    public function destroy(ProgramPelatihan $program_pelatihan)
    {
        $program_pelatihan->delete();

        return redirect()->route('program-pelatihan.index')
            ->with('success', 'Data program pelatihan berhasil dihapus');
    }
}