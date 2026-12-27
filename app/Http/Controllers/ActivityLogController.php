<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActivityLogController extends Controller
{
    /** Log aktivitas untuk super_admin (menu lama). */
    public function index(Request $request)
    {
        return $this->renderLogs($request, canClear: true);
    }

    /** Log aktivitas khusus Admin Gudang. */
    public function adminGudang(Request $request)
    {
        return $this->renderLogs($request, canClear: false);
    }

    private function renderLogs(Request $request, bool $canClear)
    {
        $filter = $request->query('jenis', 'semua');
        $search = trim((string) $request->query('cari', ''));

        $query = DB::table('activity_logs')
            ->leftJoin('users', 'activity_logs.user_id', '=', 'users.id')
            ->select('activity_logs.*', 'users.name as user_name', 'users.role as user_role')
            ->orderByDesc('activity_logs.created_at')
            ->orderByDesc('activity_logs.id');

        // Filter jenis aktivitas: tambah / hapus / update / pulih / akses.
        // Log lama formatnya "POST ke bahan", log controller formatnya
        // "Menambah Bahan: ...", keduanya dikenali di sini.
        match ($filter) {
            'tambah' => $query->where(function ($q) {
                $q->where('activity_logs.activity', 'like', 'Menambah%')
                    ->orWhere('activity_logs.activity', 'like', 'Mengimpor%')
                    ->orWhere('activity_logs.activity', 'like', 'Mengajukan%')
                    ->orWhere('activity_logs.activity', 'like', 'Mengeluarkan%')
                    // Log lama "POST ke ..." yang benar-benar menambah data.
                    // Masuk/keluar sistem, verifikasi, dan sejenisnya bukan
                    // menambah data, jadi dikeluarkan dari filter ini.
                    ->orWhere(function ($q) {
                        $q->where('activity_logs.activity', 'like', 'POST ke %')
                            ->whereNotIn('activity_logs.activity', ['POST ke login', 'POST ke logout'])
                            ->where('activity_logs.activity', 'not like', '%/status')
                            ->where('activity_logs.activity', 'not like', '%/verify')
                            ->where('activity_logs.activity', 'not like', '%/unverify')
                            ->where('activity_logs.activity', 'not like', '%/approve')
                            ->where('activity_logs.activity', 'not like', '%/reject')
                            ->where('activity_logs.activity', 'not like', '%/restore')
                            ->where('activity_logs.activity', 'not like', '%/hapus-permanen')
                            ->where('activity_logs.activity', 'not like', '%approve-by-instruktur%');
                    });
            }),
            'hapus' => $query->where(function ($q) {
                $q->where('activity_logs.activity', 'like', 'Menghapus%')
                    ->orWhere('activity_logs.activity', 'like', 'DELETE ke %');
            }),
            'update' => $query->where(function ($q) {
                $q->where('activity_logs.activity', 'like', 'Mengupdate%')
                    ->orWhere('activity_logs.activity', 'like', 'Mengubah%')
                    ->orWhere('activity_logs.activity', 'like', 'Memverifikasi%')
                    ->orWhere('activity_logs.activity', 'like', 'Menyetujui%')
                    ->orWhere('activity_logs.activity', 'like', 'Menolak%')
                    ->orWhere('activity_logs.activity', 'like', '%mengusulkan%')
                    ->orWhere('activity_logs.activity', 'like', '%mengubah jumlah%')
                    ->orWhere('activity_logs.activity', 'like', 'Mengedit%')
                    ->orWhere('activity_logs.activity', 'like', 'PUT ke %')
                    ->orWhere('activity_logs.activity', 'like', 'PATCH ke %');
            }),
            'pulih' => $query->where('activity_logs.activity', 'like', 'Memulihkan%'),
            'masuk' => $query->where(function ($q) {
                $q->whereIn('activity_logs.activity', [
                        'Masuk ke sistem', 'Keluar dari sistem',
                        'POST ke login', 'POST ke logout',
                    ]);
            }),
            'akses' => $query->where(function ($q) {
                $q->where('activity_logs.activity', 'like', 'Mengakses%')
                    ->orWhere('activity_logs.activity', 'like', 'Membuka halaman%')
                    ->orWhere('activity_logs.activity', 'like', 'GET ke %');
            }),
            default => null,
        };

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('users.name', 'like', '%' . $search . '%')
                    ->orWhere('activity_logs.activity', 'like', '%' . $search . '%')
                    ->orWhere('activity_logs.ip_address', 'like', '%' . $search . '%');
            });
        }

        $logs = $query->paginate(10)->withQueryString();

        return view('user_management.logs', [
            'logs' => $logs,
            'filter' => $filter,
            'search' => $search,
            'canClear' => $canClear,
        ]);
    }

    public function destroy()
    {
        DB::table('activity_logs')->truncate();

        return back()->with('success', 'Semua log telah dibersihkan.');
    }
}
