<?php

namespace App\Repositories\Interfaces;

use App\Models\ClassroomSubject;
use Illuminate\Database\Eloquent\Collection;

interface ClassroomSubjectRepositoryInterface
{
    public function findById(string $id): ?ClassroomSubject;

    public function getByClassroom(string $classroomId): Collection;

    public function getByTeacher(string $teacherId): Collection;

    public function create(array $data): ClassroomSubject;

    public function update(ClassroomSubject $classroomSubject, array $data): ClassroomSubject;

    public function delete(ClassroomSubject $classroomSubject): bool;
}