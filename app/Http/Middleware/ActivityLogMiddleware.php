<?php

namespace App\Http\Middleware;

use App\Support\ActivityDescription;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ActivityLogMiddleware
{
    /**
     * Catat aktivitas yang mengubah data, dalam bahasa manusia:
     * siapa (nama akun), melakukan apa, dari IP mana, tanggal/jam berapa.
     *
     * Membuka halaman tidak dicatat, supaya log tidak penuh tulisan
     * "GET ke ..." dan fokus ke siapa menambah/mengubah/menghapus apa.
     * Aksi yang controller-nya sudah mencatat rinci juga dilewati
     * supaya tidak dobel. Dilihat Admin Gudang di menu Log Aktivitas.
     */
    public function handle(Request $request, Closure $next)
    {
        $userBefore = Auth::user();
        $capturedName = ActivityDescription::captureNameBefore($request);
        $errorsBefore = $this->sessionErrors($request);

        // Jalankan request ke sistem terlebih dahulu (agar database terupdate)
        $response = $next($request);

        // Setelah logout, user sudah tidak login; pakai user sebelum request.
        $user = Auth::user() ?? $userBefore;

        if (! $user || $response->getStatusCode() >= 400) {
            return $response;
        }

        // Validasi gagal (form dikembalikan dengan error baru) bukan
        // aktivitas berhasil, jadi tidak dicatat.
        if ($this->sessionErrors($request) !== $errorsBefore
            && $request->hasSession() && $request->session()->has('errors')) {
            return $response;
        }

        try {
            $activity = ActivityDescription::describe($request, $capturedName);

            if ($activity !== null) {
                DB::table('activity_logs')->insert([
                    'user_id' => $user->getKey(),
                    'activity' => $activity,
                    // url() tanpa query string, supaya token di URL tidak ikut tercatat.
                    'url' => $request->url(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->header('User-Agent'),
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            // Gagal mencatat log tidak boleh menggagalkan request user.
            report($e);
        }

        return $response;
    }

    private function sessionErrors(Request $request): ?string
    {
        if (! $request->hasSession() || ! $request->session()->has('errors')) {
            return null;
        }

        $errors = $request->session()->get('errors');

        return json_encode($errors?->getBag('default')->messages() ?? []);
    }
}
