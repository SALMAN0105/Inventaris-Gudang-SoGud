<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class ActivityLogController extends Controller
{
    public function index() {
    // Mengambil data log dan menggabungkan (join) dengan tabel users
    $logs = DB::table('activity_logs')
        ->join('users', 'activity_logs.user_id', '=', 'users.id')
        ->select('activity_logs.*', 'users.name as user_name')
        ->orderBy('activity_logs.created_at', 'desc')
        ->paginate(10);
        
    return view('user_management.logs', compact('logs'));
}

    public function destroy() {
        DB::table('activity_logs')->truncate();
        return back()->with('success', 'Semua log telah dibersihkan.');
    }
}