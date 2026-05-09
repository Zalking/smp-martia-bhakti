<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\ScanQRRequest;
use App\Http\Resources\AttendanceResource;
use App\Services\AttendanceService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class QrScanController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly AttendanceService $attendanceService) {}

    public function scan(ScanQRRequest $request): JsonResponse
    {
        try {
            $attendance = $this->attendanceService->scanQR(
                user:          $request->user(),
                encodedPayload: $request->validated('payload'),
                ipAddress:     $request->ip(),
            );

            return $this->successResponse(
                data:    new AttendanceResource($attendance),
                message: 'Absensi berhasil dicatat.',
                code:    201,
            );
        } catch (RuntimeException $e) {
            Log::warning('Invalid QR scan attempt', [
                'user_id' => $request->user()?->id,
                'ip'      => $request->ip(),
                'reason'  => $e->getMessage(),
            ]);

            return $this->errorResponse($e->getMessage(), $e->getCode() ?: 422);
        } catch (Throwable $e) {
            Log::error('QR Scan Unexpected Error', ['error' => $e->getMessage()]);

            return $this->errorResponse('Terjadi kesalahan server.', 500);
        }
    }
}