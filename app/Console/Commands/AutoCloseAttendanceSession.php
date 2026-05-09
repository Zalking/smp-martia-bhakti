<?php

namespace App\Console\Commands;

use App\Models\AttendanceSession;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class AutoCloseAttendanceSession extends Command
{
    protected $signature   = 'attendance:auto-close';
    protected $description = 'Otomatis tutup sesi absensi yang sudah melewati jam selesai pelajaran';

    public function handle(): int
    {
        // Tutup semua sesi yang expired_at sudah lewat dan masih is_active
        $closed = AttendanceSession::where('is_active', true)
            ->where('expired_at', '<', Carbon::now())
            ->update(['is_active' => false]);

        if ($closed > 0) {
            $this->info("✓ {$closed} sesi absensi ditutup otomatis.");
            Log::info("AutoCloseAttendance: {$closed} sesi ditutup.");
        } else {
            $this->info('Tidak ada sesi yang perlu ditutup.');
        }

        return self::SUCCESS;
    }
}