<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Paket;
use App\Models\ProgramPelatihan;
use App\Models\BahanMasuk;
use App\Models\BahanKeluar;
use App\Models\TransaksiBahanMasuk;
use App\Models\TransaksiBahanKeluar;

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

    public function destroy(Request $request, Paket $paket)
    {
        $usedIn = [];

        $bahanMasukQuery = BahanMasuk::where('paket_id', $paket->id);
        $bahanMasukCount = (clone $bahanMasukQuery)->count();
        if ($bahanMasukCount > 0) {
            $usedIn[] = "Bahan Masuk ({$bahanMasukCount} data)";
        }

        $bahanKeluarQuery = BahanKeluar::where('paket_id', $paket->id);
        $bahanKeluarCount = (clone $bahanKeluarQuery)->count();
        if ($bahanKeluarCount > 0) {
            $usedIn[] = "Bahan Keluar ({$bahanKeluarCount} data)";
        }

        $trxMasukQuery = TransaksiBahanMasuk::where('paket_id', $paket->id);
        $trxMasukCount = (clone $trxMasukQuery)->count();
        if ($trxMasukCount > 0) {
            $usedIn[] = "Transaksi Bahan Masuk ({$trxMasukCount} data)";
        }

        $trxKeluarQuery = TransaksiBahanKeluar::where('paket_id', $paket->id);
        $trxKeluarCount = (clone $trxKeluarQuery)->count();
        if ($trxKeluarCount > 0) {
            $usedIn[] = "Transaksi Bahan Keluar ({$trxKeluarCount} data)";
        }

        $transactionCodes = collect()
            ->merge((clone $bahanMasukQuery)->whereNotNull('kode_transaksi')->pluck('kode_transaksi'))
            ->merge((clone $bahanKeluarQuery)->whereNotNull('kode_transaksi')->pluck('kode_transaksi'))
            ->merge((clone $trxMasukQuery)->whereNotNull('kode_transaksi')->pluck('kode_transaksi'))
            ->merge((clone $trxKeluarQuery)->whereNotNull('kode_transaksi')->pluck('kode_transaksi'))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        if (!empty($usedIn)) {
            if ($request->boolean('force_delete')) {
                $namaPaket = $paket->nama_paket;

                DB::transaction(function () use ($paket, $namaPaket, $request, $transactionCodes) {
                    BahanMasuk::where('paket_id', $paket->id)->delete();
                    BahanKeluar::where('paket_id', $paket->id)->delete();
                    TransaksiBahanMasuk::where('paket_id', $paket->id)->delete();
                    TransaksiBahanKeluar::where('paket_id', $paket->id)->delete();
                    $paket->delete();

                    if (auth()->check()) {
                        $kodeInfo = !empty($transactionCodes) ? ' | Kode transaksi: ' . implode(', ', array_slice($transactionCodes, 0, 20)) : '';
                        DB::table('activity_logs')->insert([
                            'user_id'    => auth()->user()->getKey(),
                            'activity'   => "Paksa hapus Paket: {$namaPaket} (ID: {$paket->id})" . $kodeInfo,
                            'url'        => $request->fullUrl(),
                            'ip_address' => $request->ip(),
                            'user_agent' => $request->header('User-Agent'),
                            'created_at' => now(),
                        ]);
                    }
                });

                $totalKode = count($transactionCodes);
                $msg = "Paket \"{$namaPaket}\" beserta seluruh data terkait";
                $msg .= $totalKode > 0 ? " ({$totalKode} kode transaksi)" : '';
                $msg .= ' berhasil dihapus paksa.';

                return redirect()->route('paket.index')->with('success', $msg);
            }

            return redirect()->route('paket.index')
                ->with('paket_delete_confirm', [
                    'paket_id'          => $paket->id,
                    'nama_paket'        => $paket->nama_paket,
                    'used_in'           => $usedIn,
                    'transaction_codes' => $transactionCodes,
                ]);
        }

        $paket->delete();

        return redirect()->route('paket.index')
            ->with('success', 'Data paket berhasil dihapus');
    }
}