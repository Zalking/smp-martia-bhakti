<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Resources\ScheduleResource;
use App\Repositories\ScheduleRepository;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClassController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ScheduleRepository $scheduleRepository
    ) {}

    /**
     * GET /api/teacher/schedules
     * Daftar jadwal + kelas yang diampu guru ini.
     */
    public function index(Request $request): JsonResponse
    {
        $teacher   = $request->user()->teacher;

        if (! $teacher) {
            return $this->errorResponse('Data guru tidak ditemukan.', null, 404);
        }

        $schedules = $this->scheduleRepository->getByTeacher($teacher->id);

        return $this->successResponse([
            'schedules' => ScheduleResource::collection($schedules),
            'total'     => $schedules->count(),
        ]);
    }
}