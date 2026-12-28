<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
   public function boot(): void
    {
        \PhpOffice\PhpWord\Settings::setOutputEscapingEnabled(true);
        Paginator::useBootstrapFive(); 
        
        view()->composer(['layouts.kai', 'components.sidebar', 'components.pegawai_sidebar'], function ($view) {
            $user = auth()->user();
            
            // Inisialisasi awal (default 0)
            $view->with([
                'pendingVerificationCount' => 0,
                'pendingVerificationCountPerlengkapan' => 0,
                'pendingVerificationCountPersediaan' => 0,
                'pendingEditCount' => 0,
            ]);

            if ($user) {
                // Logika untuk Admin (Verifikasi)
                if ($user->isAdmin()) {
                    $view->with([
                        'pendingVerificationCount' => \App\Models\PermintaanBahan::where('status', 'menunggu')->count(),
                        'pendingVerificationCountPerlengkapan' => \App\Models\PermintaanPerlengkapan::where('status', 'menunggu')->count(),
                        'pendingVerificationCountPersediaan' => \App\Models\PermintaanPersediaan::where('status', 'menunggu')->count(),
                    ]);
                }
                
                // Logika untuk Super Admin (Verifikasi Perubahan Edit)
                if ($user->isSuperAdmin()) {
                    $view->with([
                        'pendingEditCount' => \Illuminate\Support\Facades\DB::table('edit_requests')->where('status', 'pending')->count(),
                    ]);
                }
            }
        });
    }
}
