<?php

namespace App\Repositories\Eloquent;

use App\Models\Attendance;
use App\Repositories\Interfaces\AttendanceRepositoryInterface;
use Illuminate\Support\Collection;

class EloquentAttendanceRepository implements AttendanceRepositoryInterface
{
    public function create(array $data): Attendance
    {
        return Attendance::create($data);
    }

    public function findByUserAndSession(string $userId, string $sessionId): ?Attendance
    {
        return Attendance::where('user_id', $userId)
            ->where('attendance_session_id', $sessionId)
            ->first();
    }

    public function getBySession(string $sessionId): Collection
    {
        return Attendance::with(['user.student'])
            ->where('attendance_session_id', $sessionId)
            ->orderBy('attended_at')
            ->get();
    }

    public function getBySchedule(string $scheduleId): Collection
    {
        return Attendance::with(['user', 'attendanceSession'])
            ->where('schedule_id', $scheduleId)
            ->orderBy('attended_at', 'desc')
            ->get();
    }

    public function getStudentHistory(string $userId, int $perPage = 15)
    {
        return Attendance::with(['schedule.classroomSubject.subject'])
            ->where('user_id', $userId)
            ->orderBy('attended_at', 'desc')
            ->paginate($perPage);
    }
}