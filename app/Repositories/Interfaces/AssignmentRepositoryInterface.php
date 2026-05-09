<?php

namespace App\Repositories\Interfaces;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use Illuminate\Database\Eloquent\Collection;

interface AssignmentRepositoryInterface
{
    public function findById(string $id): ?Assignment;

    public function getByClassroomSubject(string $classroomSubjectId): Collection;

    public function create(array $data): Assignment;

    public function update(Assignment $assignment, array $data): Assignment;

    public function delete(Assignment $assignment): bool;

    public function findSubmission(string $assignmentId, string $studentId): ?AssignmentSubmission;

    public function createSubmission(array $data): AssignmentSubmission;

    public function gradeSubmission(AssignmentSubmission $submission, array $data): AssignmentSubmission;
}