<?php

namespace App\Repositories;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use Illuminate\Database\Eloquent\Collection;

/**
 * Legacy repository kept for backward compatibility.
 * Prefer using EloquentAttendanceRepository via DI.
 */
class AttendanceRepository
{
    public function getBySchedule(string $scheduleId): Collection
    {
        return Attendance::with(['user.student'])
                         ->whereHas('attendanceSession', fn ($q) => $q->where('schedule_id', $scheduleId))
                         ->latest()
                         ->get();
    }

    public function getSummaryBySession(string $sessionId): array
    {
        $total   = Attendance::where('attendance_session_id', $sessionId)->count();
        $present = Attendance::where('attendance_session_id', $sessionId)
                             ->where('status', 'present')
                             ->count();
        $late    = Attendance::where('attendance_session_id', $sessionId)
                             ->where('status', 'late')
                             ->count();

        return compact('total', 'present', 'late');
    }
}