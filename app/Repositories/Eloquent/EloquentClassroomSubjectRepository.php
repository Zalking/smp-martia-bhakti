<?php

namespace App\Repositories\Eloquent;

use App\Models\ClassroomSubject;
use App\Repositories\Interfaces\ClassroomSubjectRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentClassroomSubjectRepository implements ClassroomSubjectRepositoryInterface
{
    public function findById(string $id): ?ClassroomSubject
    {
        return ClassroomSubject::with(['classroom', 'subject', 'teacher.user'])->find($id);
    }

    public function getByClassroom(string $classroomId): Collection
    {
        return ClassroomSubject::with(['subject', 'teacher.user'])
                               ->where('classroom_id', $classroomId)
                               ->get();
    }

    public function getByTeacher(string $teacherId): Collection
    {
        return ClassroomSubject::with(['classroom', 'subject'])
                               ->where('teacher_id', $teacherId)
                               ->get();
    }

    public function create(array $data): ClassroomSubject
    {
        return ClassroomSubject::create($data);
    }

    public function update(ClassroomSubject $classroomSubject, array $data): ClassroomSubject
    {
        $classroomSubject->update($data);
        return $classroomSubject->fresh();
    }

    public function delete(ClassroomSubject $classroomSubject): bool
    {
        return $classroomSubject->delete();
    }
}