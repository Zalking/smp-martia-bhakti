<?php

namespace App\Repositories\Eloquent;

use App\Models\FemaleAttendance;
use App\Repositories\Interfaces\FemaleAttendanceRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class EloquentFemaleAttendanceRepository implements FemaleAttendanceRepositoryInterface
{
    public function findById(string $id): ?FemaleAttendance
    {
        return FemaleAttendance::with(['student.user'])->find($id);
    }

    public function findActiveOnDate(string $studentId, string $date): ?FemaleAttendance
    {
        return FemaleAttendance::where('student_id', $studentId)
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->first();
    }

    public function all(array $filters = []): LengthAwarePaginator
    {
        return FemaleAttendance::with(['student.user', 'student.classroom'])
            ->when(
                ! empty($filters['classroom_id']),
                fn ($q) => $q->whereHas(
                    'student',
                    fn ($s) => $s->where('classroom_id', $filters['classroom_id'])
                )
            )
            ->when(
                ! empty($filters['student_id']),
                fn ($q) => $q->where('student_id', $filters['student_id'])
            )
            ->orderByDesc('start_date')
            ->paginate($filters['per_page'] ?? 20);
    }

    public function create(array $data): FemaleAttendance
    {
        return FemaleAttendance::create($data);
    }

    public function update(string $id, array $data): FemaleAttendance
    {
        $record = FemaleAttendance::findOrFail($id);
        $record->update($data);

        return $record->fresh(['student.user']);
    }

    public function delete(string $id): bool
    {
        return (bool) FemaleAttendance::findOrFail($id)->delete();
    }
}