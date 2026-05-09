<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ── Attendance Auto-Scheduler ────────────────────────────────────────────────
// Jalankan setiap menit untuk cek jadwal yang akan mulai
Schedule::command('attendance:auto-open')->everyMinute()
    ->between('06:00', '18:00')  // Hanya aktif jam sekolah
    ->withoutOverlapping()
    ->runInBackground();

// Tutup sesi yang expired setiap 5 menit
Schedule::command('attendance:auto-close')->everyFiveMinutes()
    ->withoutOverlapping();