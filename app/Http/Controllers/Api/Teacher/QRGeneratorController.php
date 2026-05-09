<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\CreateSessionRequest;
use App\Http\Resources\QRResource;
use App\Services\QRService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class QRGeneratorController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly QRService $qrService) {}

    public function generate(CreateSessionRequest $request): JsonResponse
    {
        try {
            $result = $this->qrService->generateQR(
                scheduleId: $request->validated('schedule_id'),
                teacherId:  $request->user()->id,
            );

            return $this->successResponse(
                data:    new QRResource($result['qr_code']->load('attendanceSession')),
                message: 'QR Code berhasil dibuat.',
                code:    201,
            );
        } catch (Throwable $e) {
            Log::error('QR Generate Error', ['error' => $e->getMessage()]);

            return $this->errorResponse('Gagal membuat QR Code.', 500);
        }
    }
}