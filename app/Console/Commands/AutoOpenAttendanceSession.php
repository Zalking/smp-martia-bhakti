<?php

namespace App\Console\Commands;

use App\Models\AttendanceSession;
use App\Models\Schedule;
use App\Models\Teacher;
use App\Services\QRService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AutoOpenAttendanceSession extends Command
{
    /**
     * Dijalankan setiap menit via scheduler.
     * Cek jadwal yang dimulai dalam 5 menit ke depan,
     * buka sesi absensi otomatis jika belum ada sesi aktif.
     */
    protected $signature   = 'attendance:auto-open';
    protected $description = 'Otomatis buka sesi absensi sesuai jadwal pelajaran';

    public function __construct(private readonly QRService $qrService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $now     = Carbon::now();
        $dayName = strtolower($now->englishDayOfWeek); // 'monday', 'tuesday', etc.

        // Cari jadwal yang:
        // - Hari ini
        // - Mulai dalam 5 menit ke depan ATAU sudah mulai (toleransi 10 menit terlambat)
        // - Aktif
        $schedules = Schedule::with(['classroomSubject.teacher'])
            ->where('day', $dayName)
            ->where('is_active', true)
            ->whereTime('start_time', '>=', $now->copy()->subMinutes(10)->format('H:i:s'))
            ->whereTime('start_time', '<=', $now->copy()->addMinutes(5)->format('H:i:s'))
            ->get();

        if ($schedules->isEmpty()) {
            $this->info("Tidak ada jadwal dalam 5 menit ke depan ({$now->format('H:i')} hari {$dayName}).");
            return self::SUCCESS;
        }

        foreach ($schedules as $schedule) {
            try {
                $this->processSchedule($schedule, $now);
            } catch (\Throwable $e) {
                Log::error("AutoOpenAttendance error schedule {$schedule->id}: " . $e->getMessage());
                $this->error("Error schedule {$schedule->id}: " . $e->getMessage());
            }
        }

        return self::SUCCESS;
    }

    private function processSchedule(Schedule $schedule, Carbon $now): void
    {
        $teacher = $schedule->classroomSubject?->teacher;

        if (! $teacher) {
            $this->warn("Schedule {$schedule->id}: guru tidak ditemukan, skip.");
            return;
        }

        // Cek sudah ada sesi aktif untuk jadwal ini hari ini
        $existingSession = AttendanceSession::where('schedule_id', $schedule->id)
            ->where('teacher_id', $teacher->id)
            ->whereDate('started_at', today())
            ->where('is_active', true)
            ->exists();

        if ($existingSession) {
            $this->info("Schedule {$schedule->id}: sesi sudah aktif, skip.");
            return;
        }

        // Buka sesi baru
        DB::transaction(function () use ($schedule, $teacher, $now) {
            // Nonaktifkan sesi lama (jika ada)
            AttendanceSession::where('schedule_id', $schedule->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            // Buat sesi baru — berlaku selama durasi pelajaran + 15 menit toleransi
            $startTime = Carbon::createFromFormat('H:i:s', $schedule->start_time)->setDateFrom($now);
            $endTime   = Carbon::createFromFormat('H:i:s', $schedule->end_time)->setDateFrom($now);
            $sessionDurationMinutes = $startTime->diffInMinutes($endTime) + 15;

            $session = AttendanceSession::create([
                'schedule_id' => $schedule->id,
                'teacher_id'  => $teacher->id,
                'started_at'  => $now,
                'expired_at'  => $now->copy()->addMinutes($sessionDurationMinutes),
                'is_active'   => true,
                'notes'       => 'Auto-opened by scheduler',
            ]);

            // Generate QR pertama
            $this->qrService->generateQR($schedule->id);

            $subjectName   = $schedule->classroomSubject?->subject?->name ?? '-';
            $classroomName = $schedule->classroomSubject?->classroom?->name ?? '-';
            $teacherName   = $teacher->user?->name ?? '-';

            $this->info("✓ Sesi dibuka: {$subjectName} - {$classroomName} (Guru: {$teacherName}) | Sesi ID: {$session->id}");

            Log::info("AutoOpenAttendance: sesi dibuka", [
                'schedule_id' => $schedule->id,
                'session_id'  => $session->id,
                'subject'     => $subjectName,
                'classroom'   => $classroomName,
                'teacher'     => $teacherName,
            ]);
        });
    }
}