<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class ActivityLogMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // Jalankan request ke sistem terlebih dahulu (agar database terupdate)
        $response = $next($request);

        // Setelah database terupdate, baru kita catat log-nya
        if (Auth::check()) {
            DB::table('activity_logs')->insert([
                'user_id' => Auth::user()->getKey(),
                'activity' => $request->method() . ' ke ' . $request->path(),
                'url' => $request->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->header('User-Agent'),
                'created_at' => now(),
            ]);
        }

        return $response;
    }
}