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

        // Setelah database terupdate, catat log beserta status HTTP / indikator penolakan
        if (Auth::check()) {
            $statusCode = method_exists($response, 'getStatusCode') ? $response->getStatusCode() : 200;
            $hasValidationError = $request->hasSession() && $request->session()->has('errors');
            $activity = $request->method() . ' ke ' . $request->path() . ' [HTTP ' . $statusCode . ']';

            if ($hasValidationError) {
                $activity .= ' [DITOLAK: Validasi Gagal]';
            } elseif ($statusCode >= 400) {
                $activity .= ' [GAGAL]';
            }

            DB::table('activity_logs')->insert([
                'user_id' => Auth::user()->getKey(),
                'activity' => $activity,
                'url' => $request->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->header('User-Agent'),
                'created_at' => now(),
            ]);
        }

        return $response;
    }
}