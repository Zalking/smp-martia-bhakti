<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\ScheduleResource;
use App\Models\Schedule;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $classroomId = $request->user()->student?->classroom_id;

        if (!$classroomId) {
            return $this->errorResponse('Siswa belum terdaftar di kelas.', 422);
        }

        $schedules = Schedule::with(['classroomSubject.subject', 'teacher'])
            ->where('classroom_id', $classroomId)
            ->where('is_active', true)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        return $this->successResponse(
            ScheduleResource::collection($schedules),
            'Jadwal berhasil diambil.'
        );
    }
}