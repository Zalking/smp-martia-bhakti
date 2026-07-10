<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\ManualAttendanceRequest;
use App\Http\Requests\Attendance\ScanBarcodeRequest;
use App\Http\Resources\AttendanceResource;
use App\Repositories\Interfaces\AttendanceRepositoryInterface;
use App\Services\AttendanceService;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AttendanceService             $attendanceService,
        private readonly AttendanceRepositoryInterface $attendanceRepo,
    ) {}

    /**
     * Scan barcode — endpoint utama dipanggil saat kamera mendeteksi barcode.
     * POST /api/attendance/scan
     */
    public function scan(ScanBarcodeRequest $request): JsonResponse
    {
        $result = $this->attendanceService->scanBarcode($request->barcode);

        $statusCode = $result['already_scanned'] ? 200 : 201;

        return response()->json([
            'success'         => true,
            'message'         => $result['message'],
            'already_scanned' => $result['already_scanned'],
            'data'            => new AttendanceResource($result['attendance']),
        ], $statusCode);
    }

    /**
     * Input absensi manual (izin/sakit/alpha).
     * POST /api/attendance/manual
     */
    public function manual(ManualAttendanceRequest $request): JsonResponse
    {
        $attendance = $this->attendanceService->manualAttendance(
            $request->student_id,
            $request->status,
            $request->date,
            $request->description
        );

        return $this->createdResponse(
            new AttendanceResource($attendance),
            'Absensi manual berhasil disimpan.'
        );
    }

    /**
     * Update status absensi yang sudah ada (koreksi).
     * PATCH /api/attendance/{id}
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'status'      => ['required', 'in:hadir,terlambat,izin,sakit,alpha,berhalangan'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $attendance = $this->attendanceRepo->update($id, $request->only(['status', 'description']));

        return $this->successResponse(
            new AttendanceResource($attendance),
            'Absensi berhasil diperbarui.'
        );
    }

    /**
     * Realtime dashboard — semua absensi hari ini.
     * GET /api/attendance/today
     */
    public function today(Request $request): JsonResponse
    {
        $date = Carbon::now('Asia/Jakarta')->toDateString();

        $attendances = $this->attendanceRepo->getTodayAll(
            $request->only(['classroom_id', 'status'])
        );

        $summary = $this->attendanceRepo->getTodaySummary(
            $request->classroom_id
        );

        return $this->successResponse([
            'date'        => $date,
            'summary'     => $summary,
            'attendances' => AttendanceResource::collection($attendances),
        ]);
    }

    /**
     * Absensi harian per kelas.
     * GET /api/attendance/daily
     */
    public function daily(Request $request): JsonResponse
    {
        $request->validate([
            'classroom_id' => ['required', 'uuid', 'exists:classrooms,id'],
            'date'         => ['required', 'date'],
        ]);

        $attendances = $this->attendanceRepo->getDailyByClassroom(
            $request->classroom_id,
            $request->date
        );

        return $this->successResponse(
            AttendanceResource::collection($attendances)
        );
    }

    /**
     * Rekap absensi per rentang tanggal (dengan pagination).
     * GET /api/attendance/range
     */
    public function range(Request $request): JsonResponse
    {
        $request->validate([
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $paginator = $this->attendanceRepo->getByDateRange(
            $request->start_date,
            $request->end_date,
            $request->only(['classroom_id', 'status', 'student_id', 'per_page'])
        );

        return $this->paginatedResponse(
            $paginator,
            AttendanceResource::collection($paginator)
        );
    }

    /**
     * Detail satu record absensi.
     * GET /api/attendance/{id}
     */
    public function show(string $id): JsonResponse
    {
        $attendance = $this->attendanceRepo->findById($id);

        if (! $attendance) {
            return $this->notFoundResponse('Data absensi tidak ditemukan.');
        }

        return $this->successResponse(new AttendanceResource($attendance));
    }
}
