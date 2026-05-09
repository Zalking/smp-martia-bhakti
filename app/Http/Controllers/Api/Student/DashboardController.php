<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Schedule;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $user        = $request->user()->load('student.classroom');
        $userId      = $user->id;
        $classroomId = $user->student?->classroom_id;

        // Rekap bulan ini
        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd   = Carbon::now()->endOfMonth();

        $monthlyStats = Attendance::where('user_id', $userId)
            ->whereBetween('attended_at', [$monthStart, $monthEnd])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        // Jadwal hari ini
        $todaySchedules = Schedule::with(['classroomSubject.subject'])
            ->where('classroom_id', $classroomId)
            ->where('day_of_week', Carbon::now()->dayOfWeekIso) // 1=Mon
            ->where('is_active', true)
            ->orderBy('start_time')
            ->get();

        // 5 absensi terakhir
        $recentAttendances = Attendance::with(['schedule.classroomSubject.subject'])
            ->where('user_id', $userId)
            ->latest('attended_at')
            ->limit(5)
            ->get();

        return $this->successResponse([
            'student'     => [
                'name'      => $user->name,
                'nis'       => $user->student?->nis,
                'classroom' => $user->student?->classroom?->name,
            ],
            'this_month'  => [
                'present' => $monthlyStats['present'] ?? 0,
                'late'    => $monthlyStats['late']    ?? 0,
                'absent'  => $monthlyStats['absent']  ?? 0,
            ],
            'today_schedules'   => $todaySchedules,
            'recent_attendances' => $recentAttendances,
        ], 'Dashboard siswa berhasil diambil.');
    }
}