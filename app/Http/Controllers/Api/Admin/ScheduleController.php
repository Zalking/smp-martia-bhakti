<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreScheduleRequest;
use App\Models\Schedule;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $schedules = Schedule::with(['classroomSubject.subject', 'classroomSubject.teacher.teacher', 'classroom'])
            ->when($request->classroom_id, fn($q) => $q->where('classroom_id', $request->classroom_id))
            ->when($request->day_of_week,  fn($q) => $q->where('day_of_week', $request->day_of_week))
            ->where('is_active', true)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        return $this->successResponse($schedules, 'Jadwal berhasil diambil.');
    }

    public function store(StoreScheduleRequest $request): JsonResponse
    {
        $schedule = Schedule::create($request->validated());

        return $this->successResponse(
            $schedule->load(['classroomSubject.subject', 'classroom']),
            'Jadwal berhasil dibuat.',
            201
        );
    }

    public function update(StoreScheduleRequest $request, string $id): JsonResponse
    {
        $schedule = Schedule::findOrFail($id);
        $schedule->update($request->validated());

        return $this->successResponse($schedule, 'Jadwal berhasil diupdate.');
    }

    public function destroy(string $id): JsonResponse
    {
        Schedule::findOrFail($id)->delete();

        return $this->successResponse(null, 'Jadwal berhasil dihapus.');
    }
}