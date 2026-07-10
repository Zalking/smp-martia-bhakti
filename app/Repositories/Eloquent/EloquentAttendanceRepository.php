<?php

namespace App\Repositories\Eloquent;

use App\Models\Attendance;
use App\Repositories\Interfaces\AttendanceRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentAttendanceRepository implements AttendanceRepositoryInterface
{
    public function findTodayByStudent(string $studentId): ?Attendance
    {
        return Attendance::where('student_id', $studentId)
            ->where('attendance_date', Carbon::now('Asia/Jakarta')->toDateString())
            ->first();
    }

    public function findByStudentAndDate(string $studentId, string $date): ?Attendance
    {
        return Attendance::where('student_id', $studentId)
            ->where('attendance_date', $date)
            ->first();
    }

    public function create(array $data): Attendance
    {
        return Attendance::create($data);
    }

    public function update(string $id, array $data): Attendance
    {
        $attendance = Attendance::findOrFail($id);
        $attendance->update($data);

        return $attendance->fresh(['student.user', 'classroom']);
    }

    public function findById(string $id): ?Attendance
    {
        return Attendance::with(['student.user', 'classroom'])->find($id);
    }

    public function getTodayAll(array $filters = []): Collection
    {
        return Attendance::with(['student.user', 'classroom'])
            ->where('attendance_date', Carbon::now('Asia/Jakarta')->toDateString())
            ->when(
                ! empty($filters['classroom_id']),
                fn ($q) => $q->where('classroom_id', $filters['classroom_id'])
            )
            ->when(
                ! empty($filters['status']),
                fn ($q) => $q->where('status', $filters['status'])
            )
            ->orderByDesc('scan_time')
            ->get();
    }

    public function getDailyByClassroom(string $classroomId, string $date): Collection
    {
        return Attendance::with(['student.user'])
            ->where('classroom_id', $classroomId)
            ->where('attendance_date', $date)
            ->orderBy('scan_time')
            ->get();
    }

    public function getMonthlyByStudent(string $studentId, int $year, int $month): Collection
    {
        return Attendance::where('student_id', $studentId)
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $month)
            ->orderBy('attendance_date')
            ->get();
    }

    public function getMonthlyByClassroom(string $classroomId, int $year, int $month): Collection
    {
        return Attendance::with(['student.user'])
            ->where('classroom_id', $classroomId)
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $month)
            ->orderBy('attendance_date')
            ->get();
    }

    public function getTodaySummary(?string $classroomId = null): array
    {
        $query = Attendance::where('attendance_date', Carbon::now('Asia/Jakarta')->toDateString())
            ->when($classroomId, fn ($q) => $q->where('classroom_id', $classroomId));

        $rows = $query->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        return [
            'hadir'       => $rows['hadir']       ?? 0,
            'terlambat'   => $rows['terlambat']   ?? 0,
            'izin'        => $rows['izin']         ?? 0,
            'sakit'       => $rows['sakit']        ?? 0,
            'alpha'       => $rows['alpha']        ?? 0,
            'berhalangan' => $rows['berhalangan']  ?? 0,
            'total'       => array_sum($rows),
        ];
    }

    public function getByDateRange(
        string $startDate,
        string $endDate,
        array $filters = []
    ): LengthAwarePaginator {
        return Attendance::with(['student.user', 'classroom'])
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->when(
                ! empty($filters['classroom_id']),
                fn ($q) => $q->where('classroom_id', $filters['classroom_id'])
            )
            ->when(
                ! empty($filters['status']),
                fn ($q) => $q->where('status', $filters['status'])
            )
            ->when(
                ! empty($filters['student_id']),
                fn ($q) => $q->where('student_id', $filters['student_id'])
            )
            ->orderByDesc('attendance_date')
            ->paginate($filters['per_page'] ?? 20);
    }
}
