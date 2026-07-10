<?php

namespace App\Repositories\Eloquent;

use App\Models\Student;
use App\Repositories\Interfaces\StudentRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentStudentRepository implements StudentRepositoryInterface
{
    public function findById(string $id): ?Student
    {
        return Student::with(['user', 'classroom'])->find($id);
    }

    public function findByBarcode(string $barcode): ?Student
    {
        return Student::with(['user', 'classroom'])
            ->where('barcode', $barcode)
            ->first();
    }

    public function findByNis(string $nis): ?Student
    {
        return Student::with(['user', 'classroom'])
            ->where('nis', $nis)
            ->first();
    }

    public function all(array $filters = []): LengthAwarePaginator
    {
        return Student::with(['user', 'classroom'])
            ->when(
                ! empty($filters['classroom_id']),
                fn ($q) => $q->where('classroom_id', $filters['classroom_id'])
            )
            ->when(
                ! empty($filters['gender']),
                fn ($q) => $q->where('gender', $filters['gender'])
            )
            ->when(
                ! empty($filters['search']),
                fn ($q) => $q->whereHas(
                    'user',
                    fn ($u) => $u->where('name', 'like', '%' . $filters['search'] . '%')
                )->orWhere('nis', 'like', '%' . $filters['search'] . '%')
            )
            ->orderBy('student_number')
            ->paginate($filters['per_page'] ?? 20);
    }

    public function getByClassroom(string $classroomId): Collection
    {
        return Student::with(['user'])
            ->where('classroom_id', $classroomId)
            ->orderBy('student_number')
            ->get();
    }

    public function create(array $data): Student
    {
        return Student::create($data);
    }

    public function update(string $id, array $data): Student
    {
        $student = Student::findOrFail($id);
        $student->update($data);

        return $student->fresh(['user', 'classroom']);
    }

    public function delete(string $id): bool
    {
        return (bool) Student::findOrFail($id)->delete();
    }
}