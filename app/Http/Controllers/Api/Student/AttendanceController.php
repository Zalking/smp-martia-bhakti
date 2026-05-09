<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\AttendanceResource;
use App\Repositories\Interfaces\AttendanceRepositoryInterface;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AttendanceRepositoryInterface $attendanceRepository
    ) {}

    /**
     * Riwayat absensi siswa yang sedang login.
     */
    public function history(Request $request): JsonResponse
    {
        $history = $this->attendanceRepository->getStudentHistory(
            userId:  $request->user()->id,
            perPage: (int) $request->get('per_page', 15),
        );

        return $this->successResponse(
            AttendanceResource::collection($history)->response()->getData(true),
            'Riwayat absensi berhasil diambil.'
        );
    }

    /**
     * Summary rekap (hadir/terlambat/absen) per siswa.
     */
    public function summary(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $counts = \App\Models\Attendance::where('user_id', $userId)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return $this->successResponse([
            'present' => $counts['present'] ?? 0,
            'late'    => $counts['late']    ?? 0,
            'absent'  => $counts['absent']  ?? 0,
            'total'   => $counts->sum(),
        ], 'Rekap absensi berhasil diambil.');
    }
}