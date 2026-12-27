<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Data terhapus yang sudah lewat 30 hari dihapus permanen oleh sistem.
// Di server production, pastikan scheduler jalan:
//   * * * * * php artisan schedule:run
Schedule::command('trash:purge-expired')->dailyAt('00:30');
