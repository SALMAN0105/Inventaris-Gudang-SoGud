<?php
namespace App\Http\Controllers;

use App\Models\BahanMasuk;
use App\Models\BahanQuantityHistory;
use App\Models\Bahan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EditRequestController extends Controller
{
    public function index() {
    $requests = \Illuminate\Support\Facades\DB::table('edit_requests')
        ->where('status', 'pending')
        ->orderBy('created_at', 'desc')
        ->get();
        
    // Kita proses di sini agar di view tinggal pakai
    foreach ($requests as $req) {
        $req->old = json_decode($req->old_data, true);
        $req->new = json_decode($req->new_data, true);
        
        // Tambahan: Ambil nama bahan agar tidak muncul angka ID saja
        if(isset($req->new['bahan_id'])) {
            $bahan = Bahan::find($req->new['bahan_id']);
            $req->new['Bahan'] = $bahan ? $bahan->nama_bahan : 'Tidak ditemukan';
        }
    }
        
    return view('user_management.verifikasi-edit', compact('requests'));
}

    public function approve($id) {
    DB::transaction(function () use ($id) {
        $req = DB::table('edit_requests')->where('id', $id)->lockForUpdate()->first();
        abort_if(!$req, 404);
        $data = json_decode($req->new_data, true);

        if ($req->table_name == 'bahan_masuks') {
            $bahan = Bahan::findOrFail($data['bahan_id']);
            $entry = BahanMasuk::whereKey($req->target_id)->lockForUpdate()->firstOrFail();
            $oldQuantity = (int) $entry->jumlah;

            $updateData = [
                'gudang_id' => $bahan->gudang_id,
                'kejuruan_id' => $bahan->kejuruan_id,
                'bahan_id' => $data['bahan_id'],
                'paket_id' => $data['paket_id'],
                'nama_bahan' => $bahan->nama_bahan,
                'jumlah' => $data['jumlah'],
                'satuan' => $bahan->satuan,
                'tanggal_masuk' => $data['tanggal_masuk'],
                'supplier' => $data['supplier'],
                'penerima_barang' => $data['penerima_barang'],
                'nip_penerima' => $data['nip_penerima'] ?? $entry->nip_penerima,
                'keterangan' => $data['keterangan'] ?? null,
            ];

            $entry->update($updateData);

            if ($oldQuantity !== (int) $data['jumlah']) {
                BahanQuantityHistory::create([
                    'entry_type' => 'masuk',
                    'entry_id' => $entry->id,
                    'old_quantity' => $oldQuantity,
                    'new_quantity' => (int) $data['jumlah'],
                    'user_id' => auth()->user()->getKey(),
                ]);
            }

            DB::table('activity_logs')->insert([
                'user_id' => auth()->user()->getKey(),
                'activity' => 'Super Admin menyetujui perubahan data Bahan Masuk: ' . $bahan->nama_bahan . ' (ID: ' . $req->target_id . ')',
                'url' => request()->fullUrl(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->header('User-Agent'),
                'created_at' => now(),
            ]);
        }

        DB::table('edit_requests')->where('id', $id)->update(['status' => 'disetujui']);
    });

    return back()->with('success', 'Perubahan data berhasil diterapkan.');
}

    public function reject($id) {
        DB::table('edit_requests')->where('id', $id)->update(['status' => 'ditolak']);
        return back()->with('success', 'Usulan perubahan ditolak.');
    }
}