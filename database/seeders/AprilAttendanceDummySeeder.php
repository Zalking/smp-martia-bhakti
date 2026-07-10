<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AprilAttendanceDummySeeder extends Seeder
{
    private const YEAR = 2026;
    private const MONTH = 4;

    private array $studentsData = [
        ['24001', 'Faizal Ramadhan', 'L', '7A', 1],
        ['24002', 'Siti Aulia', 'P', '7A', 2],
        ['24003', 'Rizky Ramadhan', 'L', '7A', 3],
        ['24004', 'Nabila Putri', 'P', '7B', 1],
        ['24005', 'Andi Pratama', 'L', '7B', 2],
        ['24006', 'Maya Safitri', 'P', '7B', 3],
        ['24007', 'Dimas Saputra', 'L', '8A', 1],
        ['24008', 'Putri Amelia', 'P', '8A', 2],
        ['24009', 'Rafi Maulana', 'L', '8A', 3],
        ['24010', 'Nadia Khairunnisa', 'P', '8B', 1],
        ['24011', 'Bagas Firmansyah', 'L', '8B', 2],
        ['24012', 'Citra Anindya', 'P', '8B', 3],
        ['24013', 'Arkan Wijaya', 'L', '9A', 1],
        ['24014', 'Zahra Nurlaila', 'P', '9A', 2],
        ['24015', 'Fajar Nugroho', 'L', '9A', 3],
        ['24016', 'Aisyah Maharani', 'P', '9B', 1],
        ['24017', 'Daffa Alfarizi', 'L', '9B', 2],
        ['24018', 'Nayla Sabrina', 'P', '9B', 3],
    ];

    public function run(): void
    {
        $this->seedStudents();
        $this->seedAprilAttendances();
    }

    private function seedStudents(): void
    {
        foreach ($this->studentsData as [$nis, $name, $gender, $classroomName, $studentNumber]) {
            $classroom = Classroom::firstOrCreate([
                'name' => $classroomName,
                'academic_year' => '2024/2025',
            ]);

            $user = User::firstOrNew([
                'email' => $nis . '@smpmb.sch.id',
            ]);

            $user->fill([
                'name' => $name,
                'username' => $nis,
                'role' => 'student',
                'is_active' => true,
            ]);

            if (! $user->exists) {
                $user->password = 'siswa' . $nis;
            }

            $user->save();

            Student::updateOrCreate([
                'nis' => $nis,
            ], [
                'user_id' => $user->id,
                'classroom_id' => $classroom->id,
                'student_number' => $studentNumber,
                'gender' => $gender,
                'barcode' => "SMB-{$nis}-{$studentNumber}-{$classroomName}",
                'is_active' => true,
            ]);
        }
    }

    private function seedAprilAttendances(): void
    {
        $students = Student::with(['user', 'classroom'])
            ->whereIn('nis', collect($this->studentsData)->pluck(0))
            ->orderBy('nis')
            ->get();

        $daysInMonth = Carbon::create(self::YEAR, self::MONTH)->daysInMonth;

        foreach ($students as $student) {
            for ($day = 1; $day <= $daysInMonth; $day++) {
                $date = Carbon::create(self::YEAR, self::MONTH, $day, 0, 0, 0, 'Asia/Jakarta');

                if ($date->isSunday()) {
                    continue;
                }

                $status = $this->statusFor($student, $day);

                Attendance::updateOrCreate([
                    'student_id' => $student->id,
                    'attendance_date' => $date->toDateString(),
                ], [
                    'classroom_id' => $student->classroom_id,
                    'scan_time' => $this->scanTimeFor($status, $day),
                    'status' => $status,
                    'description' => $this->descriptionFor($status),
                ]);
            }
        }
    }

    private function statusFor(Student $student, int $day): string
    {
        if ($student->gender === 'P' && in_array($day, [8, 9, 10], true)) {
            return 'berhalangan';
        }

        return match (($student->student_number + $day) % 13) {
            0 => 'alpha',
            1 => 'izin',
            2 => 'sakit',
            3, 4 => 'terlambat',
            default => 'hadir',
        };
    }

    private function scanTimeFor(string $status, int $day): ?string
    {
        return match ($status) {
            'hadir' => sprintf('06:%02d:00', 5 + ($day % 20)),
            'terlambat' => sprintf('06:%02d:00', 31 + ($day % 20)),
            default => null,
        };
    }

    private function descriptionFor(string $status): ?string
    {
        return match ($status) {
            'izin' => 'Izin keluarga (data dummy April 2026)',
            'sakit' => 'Sakit (data dummy April 2026)',
            'alpha' => 'Tidak hadir (data dummy April 2026)',
            'berhalangan' => 'Berhalangan (data dummy April 2026)',
            default => null,
        };
    }
}
