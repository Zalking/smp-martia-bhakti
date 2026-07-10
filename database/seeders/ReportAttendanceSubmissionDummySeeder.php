<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\TeacherSignature;
use Illuminate\Database\Seeder;

class ReportAttendanceSubmissionDummySeeder extends Seeder
{
    private const YEAR = 2026;
    private const MONTH = 4;

    public function run(): void
    {
        $this->call(AprilAttendanceDummySeeder::class);

        Classroom::query()
            ->with('homeroomTeacher')
            ->orderBy('name')
            ->get()
            ->each(function (Classroom $classroom, int $index): void {
                $attendances = Attendance::query()
                    ->where('classroom_id', $classroom->id)
                    ->whereYear('attendance_date', self::YEAR)
                    ->whereMonth('attendance_date', self::MONTH)
                    ->get();

                $status = $index % 3 === 0 ? 'signed' : 'pending';

                TeacherSignature::updateOrCreate([
                    'classroom_id' => $classroom->id,
                    'month' => self::MONTH,
                    'year' => self::YEAR,
                ], [
                    'teacher_id' => $classroom->homeroom_teacher_id,
                    'status' => $status,
                    'signature_hash' => $status === 'signed'
                        ? hash('sha256', "dummy-report-{$classroom->id}-" . self::MONTH . '-' . self::YEAR)
                        : null,
                    'summary_data' => [
                        'total_siswa' => $attendances->groupBy('student_id')->count(),
                        'hadir' => $attendances->where('status', 'hadir')->count(),
                        'terlambat' => $attendances->where('status', 'terlambat')->count(),
                        'izin' => $attendances->where('status', 'izin')->count(),
                        'sakit' => $attendances->where('status', 'sakit')->count(),
                        'alpha' => $attendances->where('status', 'alpha')->count(),
                        'berhalangan' => $attendances->where('status', 'berhalangan')->count(),
                    ],
                    'pdf_path' => "reports/dummy-absensi-{$classroom->name}-april-2026.pdf",
                ]);
            });
    }
}
