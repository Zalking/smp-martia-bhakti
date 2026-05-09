<?php

namespace App\Repositories\Eloquent;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Repositories\Interfaces\AssignmentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentAssignmentRepository implements AssignmentRepositoryInterface
{
    public function findById(string $id): ?Assignment
    {
        return Assignment::with(['classroomSubject.subject', 'classroomSubject.classroom'])->find($id);
    }

    public function getByClassroomSubject(string $classroomSubjectId): Collection
    {
        return Assignment::where('classroom_subject_id', $classroomSubjectId)
                         ->orderBy('due_date')
                         ->get();
    }

    public function create(array $data): Assignment
    {
        return Assignment::create($data);
    }

    public function update(Assignment $assignment, array $data): Assignment
    {
        $assignment->update($data);
        return $assignment->fresh();
    }

    public function delete(Assignment $assignment): bool
    {
        return $assignment->delete();
    }

    public function findSubmission(string $assignmentId, string $studentId): ?AssignmentSubmission
    {
        return AssignmentSubmission::where('assignment_id', $assignmentId)
                                   ->where('student_id', $studentId)
                                   ->first();
    }

    public function createSubmission(array $data): AssignmentSubmission
    {
        return AssignmentSubmission::create($data);
    }

    public function gradeSubmission(AssignmentSubmission $submission, array $data): AssignmentSubmission
    {
        $submission->update(array_merge($data, [
            'status'    => 'graded',
            'graded_at' => now(),
        ]));
        return $submission->fresh();
    }
}