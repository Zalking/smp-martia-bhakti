<?php

namespace App\Repositories;

use App\Models\Schedule;
use Illuminate\Database\Eloquent\Collection;

class ScheduleRepository
{
    public function findById(string $id): ?Schedule
    {
        return Schedule::with([
            'classroomSubject.classroom',
            'classroomSubject.subject',
            'classroomSubject.teacher.user',
        ])->find($id);
    }

    public function getByClassroom(string $classroomId): Collection
    {
        return Schedule::with(['classroomSubject.subject', 'classroomSubject.teacher.user'])
                       ->whereHas('classroomSubject', fn ($q) => $q->where('classroom_id', $classroomId))
                       ->where('is_active', true)
                       ->orderBy('day')
                       ->orderBy('start_time')
                       ->get();
    }

    public function getByTeacher(string $teacherId): Collection
    {
        return Schedule::with(['classroomSubject.classroom', 'classroomSubject.subject'])
                       ->whereHas('classroomSubject', fn ($q) => $q->where('teacher_id', $teacherId))
                       ->where('is_active', true)
                       ->orderBy('day')
                       ->orderBy('start_time')
                       ->get();
    }

    public function create(array $data): Schedule
    {
        return Schedule::create($data);
    }

    public function update(Schedule $schedule, array $data): Schedule
    {
        $schedule->update($data);
        return $schedule->fresh();
    }

    public function delete(Schedule $schedule): bool
    {
        return $schedule->delete();
    }
}