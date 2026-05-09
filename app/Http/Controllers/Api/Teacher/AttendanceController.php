<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Resources\AttendanceResource;
use App\Http\Resources\AttendanceSessionResource;
use App\Models\AttendanceSession;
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
     * Daftar sesi absensi yang dibuat guru ini.
     */
    public function sessions(Request $request): JsonResponse
    {
        $sessions = AttendanceSession::with(['schedule.classroomSubject.subject', 'schedule.classroom'])
            ->where('created_by', $request->user()->id)
            ->latest()
            ->paginate(15);

        return $this->successResponse(
            AttendanceSessionResource::collection($sessions)->response()->getData(true),
            'Sesi absensi berhasil diambil.'
        );
    }

    /**
     * Detail absensi per sesi.
     */
    public function sessionDetail(string $sessionId): JsonResponse
    {
        $session = AttendanceSession::with([
            'schedule.classroomSubject.subject',
            'schedule.classroom',
            'attendances.user.student',
        ])->findOrFail($sessionId);

        $attendances = $this->attendanceRepository->getBySession($sessionId);

        return $this->successResponse([
            'session'     => new AttendanceSessionResource($session),
            'attendances' => AttendanceResource::collection($attendances),
            'total'       => $attendances->count(),
            'present'     => $attendances->where('status', 'present')->count(),
            'late'        => $attendances->where('status', 'late')->count(),
        ], 'Detail sesi berhasil diambil.');
    }

    /**
     * Nonaktifkan sesi (tutup absensi).
     */
    public function closeSession(string $sessionId): JsonResponse
    {
        $session = AttendanceSession::findOrFail($sessionId);
        $session->update(['is_active' => false]);

        return $this->successResponse(null, 'Sesi absensi berhasil ditutup.');
    }
}