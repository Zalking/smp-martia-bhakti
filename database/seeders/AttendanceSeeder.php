<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    public function run(): void
    {
        $schedules = Schedule::with('classroomSubject.classroom.students.user')->get();
        $teacher   = Teacher::first();

        if (! $teacher || $schedules->isEmpty()) {
            return;
        }

        foreach ($schedules->take(3) as $schedule) {
            $session = AttendanceSession::create([
                'schedule_id' => $schedule->id,
                'teacher_id'  => $teacher->id,
                'started_at'  => now()->subDays(1),
                'expired_at'  => now()->subDays(1)->addHours(2),
                'is_active'   => false, // sudah selesai
            ]);

            // Ambil siswa dari kelas yang punya jadwal ini
            $students = Student::whereHas('classroom', function ($q) use ($schedule) {
                $q->whereHas('classroomSubjects', function ($q2) use ($schedule) {
                    $q2->where('id', $schedule->classroom_subject_id);
                });
            })->with('user')->get();

            if ($students->isEmpty()) {
                // Fallback: ambil semua siswa
                $students = Student::with('user')->get();
            }

            foreach ($students as $student) {
                // Cek apakah sudah ada attendance untuk session ini
                $exists = Attendance::where('user_id', $student->user_id)
                    ->where('attendance_session_id', $session->id)
                    ->exists();

                if ($exists) continue;

                Attendance::create([
                    'user_id'               => $student->user_id,
                    'schedule_id'           => $schedule->id,
                    'attendance_session_id' => $session->id,
                    'status'                => fake()->randomElement(['present', 'present', 'present', 'late']),
                    'attended_at'           => $session->started_at->addMinutes(rand(1, 30)),
                ]);
            }
        }

        $this->command->info('AttendanceSeeder selesai.');
    }
}