<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    
    ->withMiddleware(function (Middleware $middleware) {
        // 1. Daftarkan Alias agar bisa dipanggil manual dengan ->middleware('log.activity')
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'log.activity' => \App\Http\Middleware\ActivityLogMiddleware::class,
            'admin.gudang' => \App\Http\Middleware\CheckAdminGudang::class,
        ]);

        // 2. TAMBAHKAN INI agar middleware log.activity berjalan di SEMUA halaman web
        $middleware->web(append: [
            \App\Http\Middleware\ActivityLogMiddleware::class,
        ]);
    })
    
    
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();