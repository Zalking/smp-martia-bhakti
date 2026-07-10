<?php

namespace App\Repositories\Eloquent;

use App\Models\TeacherSignature;
use App\Repositories\Interfaces\TeacherSignatureRepositoryInterface;
use Illuminate\Support\Collection;

class EloquentTeacherSignatureRepository implements TeacherSignatureRepositoryInterface
{
    public function findById(string $id): ?TeacherSignature
    {
        return TeacherSignature::with(['teacher.user', 'classroom'])->find($id);
    }

    public function findByClassroomAndMonth(string $classroomId, int $year, int $month): ?TeacherSignature
    {
        return TeacherSignature::where('classroom_id', $classroomId)
            ->where('year', $year)->where('month', $month)->first();
    }

    public function getPendingForTeacher(string $classroomId): Collection
    {
        return TeacherSignature::with(['classroom'])
            ->where('classroom_id', $classroomId)
            ->where('status', 'pending')
            ->get();
    }

    public function getAllReports(array $filters): Collection
    {
        $query = TeacherSignature::with(['teacher.user', 'classroom']);
        
        if (!empty($filters['classroom_id'])) {
            $query->where('classroom_id', $filters['classroom_id']);
        }
        if (!empty($filters['year'])) {
            $query->where('year', $filters['year']);
        }
        if (!empty($filters['month'])) {
            $query->where('month', $filters['month']);
        }

        return $query->orderByDesc('year')->orderByDesc('month')->get();
    }

    public function createOrUpdateDraft(array $data): TeacherSignature
    {
        return TeacherSignature::updateOrCreate(
            [
                'classroom_id' => $data['classroom_id'],
                'year'         => $data['year'],
                'month'        => $data['month'],
            ],
            [
                'status'       => 'pending',
                'summary_data' => $data['summary_data']
            ]
        );
    }

    public function update(string $id, array $data): TeacherSignature
    {
        $report = TeacherSignature::findOrFail($id);
        $report->update($data);
        return $report;
    }

    public function delete(string $id): bool
    {
        return (bool) TeacherSignature::findOrFail($id)->delete();
    }
}