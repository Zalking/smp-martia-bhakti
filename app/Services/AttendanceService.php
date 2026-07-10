<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Student;
use App\Repositories\Interfaces\AttendanceRepositoryInterface;
use App\Repositories\Interfaces\FemaleAttendanceRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function __construct(
        private readonly AttendanceRepositoryInterface        $attendanceRepo,
        private readonly FemaleAttendanceRepositoryInterface  $femaleRepo,
        private readonly BarcodeService                       $barcodeService,
    ) {}

    public function scanBarcode(string $payload): array
    {
        return DB::transaction(function () use ($payload) {
            // 1. Parse & validasi format barcode
            if (! $this->barcodeService->isValid($payload)) {
                throw ValidationException::withMessages([
                    'barcode' => ['Format barcode tidak valid.'],
                ]);
            }

            $student = $this->barcodeService->resolveStudent($payload);

            if (! $student) {
                throw ValidationException::withMessages([
                    'barcode' => ['Siswa tidak ditemukan atau tidak aktif.'],
                ]);
            }

            $now = Carbon::now(config('app.timezone', 'Asia/Jakarta'));
            $this->ensureScanIsAllowed($now);

            $date   = $now->toDateString();
            $status = $this->determineStatus($now, $student);

            $existing = $this->attendanceRepo->findByStudentAndDate($student->id, $date);

            if ($existing) {
                if ($existing->status === 'alpha' && is_null($existing->scan_time)) {
                    $attendance = $this->attendanceRepo->update($existing->id, [
                        'scan_time'   => $now->format('H:i:s'),
                        'status'      => $status,
                        'description' => null,
                    ]);

                    return [
                        'attendance'      => $attendance->load(['student.user', 'classroom']),
                        'already_scanned' => false,
                        'message'         => "Absensi {$student->user->name} berhasil dicatat sebagai {$status}.",
                    ];
                }

                return [
                    'attendance'      => $existing->load(['student.user', 'classroom']),
                    'already_scanned' => true,
                    'message'         => "Siswa {$student->user->name} sudah absen hari ini pukul {$existing->scan_time}.",
                ];
            }

            $attendance = $this->attendanceRepo->create([
                'student_id'      => $student->id,
                'classroom_id'    => $student->classroom_id,
                'attendance_date' => $date,
                'scan_time'       => $now->format('H:i:s'),
                'status'          => $status,
            ]);

            return [
                'attendance'      => $attendance->load(['student.user', 'classroom']),
                'already_scanned' => false,
                'message'         => "Absensi {$student->user->name} berhasil dicatat sebagai {$status}.",
            ];
        });
    }

    public function manualAttendance(
        string $studentId,
        string $status,
        ?string $date = null,
        ?string $description = null
    ): Attendance {
        return DB::transaction(function () use ($studentId, $status, $date, $description) {
            $student = Student::with(['user', 'classroom'])->findOrFail($studentId);
            $date    = $date ?? today()->toDateString();

            $existing = $this->attendanceRepo->findByStudentAndDate($student->id, $date);

            if ($existing) {
                return $this->attendanceRepo->update($existing->id, [
                    'status'      => $status,
                    'description' => $description,
                ]);
            }

            return $this->attendanceRepo->create([
                'student_id'      => $studentId,
                'classroom_id'    => $student->classroom_id,
                'attendance_date' => $date,
                'scan_time'       => null,
                'status'          => $status,
                'description'     => $description,
            ]);
        });
    }

    public function recordAbsentStudents(?string $date = null, ?string $classroomId = null): int
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $attendanceDate = $date
            ? Carbon::parse($date, $timezone)
            : Carbon::now($timezone);

        if (! $this->isSchoolDay($attendanceDate)) {
            return 0;
        }

        $date = $attendanceDate->toDateString();

        return DB::transaction(function () use ($date, $classroomId) {
            $students = Student::query()
                ->with('user')
                ->where('is_active', true)
                ->whereNotNull('classroom_id')
                ->whereHas('user', fn ($q) => $q->where('is_active', true))
                ->when($classroomId, fn ($q) => $q->where('classroom_id', $classroomId))
                ->get();

            $created = 0;

            foreach ($students as $student) {
                $existing = $this->attendanceRepo->findByStudentAndDate($student->id, $date);

                if ($existing) {
                    continue;
                }

                $this->attendanceRepo->create([
                    'student_id'      => $student->id,
                    'classroom_id'    => $student->classroom_id,
                    'attendance_date' => $date,
                    'scan_time'       => null,
                    'status'          => 'alpha',
                    'description'     => 'Tidak hadir',
                ]);

                $created++;
            }

            return $created;
        });
    }

    private function determineStatus(Carbon $scanTime, Student $student): string
    {
        if ($student->gender === 'P') {
            $femaleRecord = $this->femaleRepo->findActiveOnDate(
                $student->id,
                $scanTime->toDateString()
            );

            if ($femaleRecord) {
                return 'berhalangan';
            }
        }

        $hadirUntil = $scanTime->copy()->setTimeFromTimeString(
            config('attendance.default_deadline', '06:30')
        );

        return $scanTime->lessThanOrEqualTo($hadirUntil) ? 'hadir' : 'terlambat';
    }

    private function ensureScanIsAllowed(Carbon $scanTime): void
    {
        if (! $this->isSchoolDay($scanTime)) {
            throw ValidationException::withMessages([
                'barcode' => ['Absensi hanya dapat dilakukan pada hari sekolah (Senin-Jumat dan bukan hari libur).'],
            ]);
        }

        $openTime = $scanTime->copy()->setTimeFromTimeString(
            config('attendance.default_open_time', '05:30')
        );
        $closeTime = $scanTime->copy()->setTimeFromTimeString(
            config('attendance.default_close_time', '09:00')
        );

        if ($scanTime->lt($openTime)) {
            throw ValidationException::withMessages([
                'barcode' => ['Absensi belum dibuka. Absensi dimulai pukul ' . $openTime->format('H:i') . '.'],
            ]);
        }

        if ($scanTime->gt($closeTime)) {
            throw ValidationException::withMessages([
                'barcode' => ['Absensi sudah ditutup pukul ' . $closeTime->format('H:i') . '.'],
            ]);
        }
    }

    private function isSchoolDay(Carbon $date): bool
    {
        return ! $date->isWeekend()
            && ! in_array($date->toDateString(), config('attendance.holidays', []), true);
    }

    public function buildMonthlyRecap(
        string $classroomId,
        int $year,
        int $month
    ): array {
        $students   = Student::with('user')
            ->where('classroom_id', $classroomId)
            ->orderBy('student_number')
            ->get();

        $attendances = $this->attendanceRepo
            ->getMonthlyByClassroom($classroomId, $year, $month)
            ->groupBy('student_id');

        $daysInMonth = Carbon::create($year, $month)->daysInMonth;
        $recap       = [];

        foreach ($students as $student) {
            $days        = [];
            $studentRecs = $attendances->get($student->id, collect());

            for ($day = 1; $day <= $daysInMonth; $day++) {
                $date = Carbon::create($year, $month, $day);

                if (! $this->isSchoolDay($date)) {
                    $days[$day] = '-';
                    continue;
                }

                $rec = $studentRecs->first(
                    fn ($a) => $a->attendance_date->day === $day
                );

                $days[$day] = $rec ? $rec->status_code : '';
            }

            $recap[$student->id] = [
                'student'        => $student,
                'student_number' => $student->student_number,
                'days'           => $days,
                'summary'        => $this->buildStudentSummary($studentRecs),
            ];
        }

        return $recap;
    }

    private function buildStudentSummary($attendances): array
    {
        return [
            'hadir'       => $attendances->where('status', 'hadir')->count(),
            'terlambat'   => $attendances->where('status', 'terlambat')->count(),
            'izin'        => $attendances->where('status', 'izin')->count(),
            'sakit'       => $attendances->where('status', 'sakit')->count(),
            'alpha'       => $attendances->where('status', 'alpha')->count(),
            'berhalangan' => $attendances->where('status', 'berhalangan')->count(),
        ];
    }
}
