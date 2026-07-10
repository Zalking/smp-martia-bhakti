<?php

namespace App\Repositories\Eloquent;

use App\Models\Teacher;
use App\Repositories\Interfaces\TeacherRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class EloquentTeacherRepository implements TeacherRepositoryInterface
{
    public function findById(string $id): ?Teacher
    {
        return Teacher::with(['user', 'classrooms'])->find($id);
    }

    public function findByUserId(string $userId): ?Teacher
    {
        return Teacher::with(['user', 'classrooms'])
            ->where('user_id', $userId)
            ->first();
    }

    public function all(array $filters = []): LengthAwarePaginator
    {
        return Teacher::with(['user', 'classrooms'])
            ->when(
                ! empty($filters['search']),
                fn ($q) => $q->whereHas(
                    'user',
                    fn ($u) => $u->where('name', 'like', '%' . $filters['search'] . '%')
                )
            )
            ->paginate($filters['per_page'] ?? 20);
    }

    public function create(array $data): Teacher
    {
        return Teacher::create($data);
    }

    public function update(string $id, array $data): Teacher
    {
        $teacher = Teacher::findOrFail($id);
        $teacher->update($data);

        return $teacher->fresh(['user', 'classrooms']);
    }

    public function delete(string $id): bool
    {
        return (bool) Teacher::findOrFail($id)->delete();
    }
}