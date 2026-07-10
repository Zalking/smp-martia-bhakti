<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    private array $statusPool = [
        'hadir', 'hadir', 'hadir', 'hadir', 'hadir',
        'hadir', 'hadir', 'hadir', 'terlambat', 'terlambat',
        'izin', 'sakit', 'alpha',
    ];

    public function run(): void
    {
        $students = Student::with('classroom')->get();
        $today    = Carbon::today();

        for ($i = 29; $i >= 1; $i--) {
            $date = $today->copy()->subDays($i);

            if ($date->isSunday()) {
                continue;
            }

            foreach ($students as $student) {
                if (rand(1, 10) === 1) {
                    continue;
                }

                $status   = $this->statusPool[array_rand($this->statusPool)];
                $scanTime = null;

                if (in_array($status, ['hadir', 'terlambat'])) {
                    $scanTime = $status === 'hadir'
                        ? $date->copy()->setTime(rand(5, 6), rand(30, 59))->format('H:i:s')
                        : $date->copy()->setTime(6, rand(31, 59))->format('H:i:s');
                }

                Attendance::updateOrCreate([
                    'student_id'      => $student->id,
                    'attendance_date' => $date->toDateString(),
                ], [
                    'classroom_id'    => $student->classroom_id,
                    'scan_time'       => $scanTime,
                    'status'          => $status,
                    'description'     => null,
                ]);
            }
        }
    }
}
