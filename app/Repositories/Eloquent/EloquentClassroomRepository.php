<?php

namespace App\Repositories\Eloquent;

use App\Models\Classroom;
use App\Repositories\Interfaces\ClassroomRepositoryInterface;
use Illuminate\Support\Collection;

class EloquentClassroomRepository implements ClassroomRepositoryInterface
{
    public function findById(string $id): ?Classroom
    {
        return Classroom::with(['homeroomTeacher.user', 'students.user'])->find($id);
    }

    public function all(?string $teacherId = null): Collection
    {
        return Classroom::query()
            ->with(['homeroomTeacher.user', 'schedules.teacher.user'])
            ->withCount('students')
            ->when($teacherId, function ($query) use ($teacherId) {
                $query->whereHas('schedules', fn ($schedule) => $schedule->where('teacher_id', $teacherId));
            })
            ->orderBy('name')
            ->get();
    }

    public function create(array $data): Classroom
    {
        return Classroom::create($data);
    }

    public function update(string $id, array $data): Classroom
    {
        $classroom = Classroom::findOrFail($id);
        $classroom->update($data);

        return $classroom->fresh(['homeroomTeacher.user']);
    }

    public function delete(string $id): bool
    {
        return (bool) Classroom::findOrFail($id)->delete();
    }
}
