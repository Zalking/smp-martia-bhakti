<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exports\AttendanceExport;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Classroom;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    use ApiResponse;

    /**
     * Rekap absensi per kelas dalam rentang tanggal.
     */
    public function byClass(Request $request): JsonResponse
    {
        $request->validate([
            'classroom_id' => ['required', 'uuid', 'exists:classrooms,id'],
            'start_date'   => ['required', 'date'],
            'end_date'     => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $classroom = Classroom::with('students.user')->findOrFail($request->classroom_id);

        $attendances = Attendance::with(['user.student', 'schedule.classroomSubject.subject'])
            ->whereHas('user.student', fn($q) => $q->where('classroom_id', $request->classroom_id))
            ->whereBetween('attended_at', [
                Carbon::parse($request->start_date)->startOfDay(),
                Carbon::parse($request->end_date)->endOfDay(),
            ])
            ->get();

        $summary = $attendances
            ->groupBy('user_id')
            ->map(function ($records, $userId) {
                $user = $records->first()->user;
                return [
                    'student_name' => $user->name,
                    'nis'          => $user->student?->nis,
                    'present'      => $records->where('status', 'present')->count(),
                    'late'         => $records->where('status', 'late')->count(),
                    'absent'       => $records->where('status', 'absent')->count(),
                    'total'        => $records->count(),
                ];
            })
            ->values();

        return $this->successResponse([
            'classroom'   => $classroom->name,
            'date_range'  => "{$request->start_date} s/d {$request->end_date}",
            'total_students' => $classroom->students->count(),
            'summary'     => $summary,
        ], 'Laporan kelas berhasil diambil.');
    }

    /**
     * Rekap per siswa.
     */
    public function byStudent(Request $request, string $userId): JsonResponse
    {
        $request->validate([
            'start_date' => ['sometimes', 'date'],
            'end_date'   => ['sometimes', 'date'],
        ]);

        $query = Attendance::with(['schedule.classroomSubject.subject'])
            ->where('user_id', $userId);

        if ($request->start_date) {
            $query->where('attended_at', '>=', Carbon::parse($request->start_date)->startOfDay());
        }
        if ($request->end_date) {
            $query->where('attended_at', '<=', Carbon::parse($request->end_date)->endOfDay());
        }

        $records = $query->latest('attended_at')->get();

        return $this->successResponse([
            'total'   => $records->count(),
            'present' => $records->where('status', 'present')->count(),
            'late'    => $records->where('status', 'late')->count(),
            'absent'  => $records->where('status', 'absent')->count(),
            'records' => $records,
        ], 'Laporan siswa berhasil diambil.');
    }

    /**
     * Export Excel.
     */
    public function export(Request $request)
    {
        $request->validate([
            'classroom_id' => ['required', 'uuid', 'exists:classrooms,id'],
            'start_date'   => ['required', 'date'],
            'end_date'     => ['required', 'date'],
        ]);

        $filename = "absensi_{$request->classroom_id}_{$request->start_date}.xlsx";

        return Excel::download(
            new AttendanceExport($request->classroom_id, $request->start_date, $request->end_date),
            $filename
        );
    }
}