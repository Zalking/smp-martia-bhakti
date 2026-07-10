<?php

namespace App\Repositories\Interfaces;

use App\Models\TeacherSignature;
use Illuminate\Support\Collection;

interface TeacherSignatureRepositoryInterface
{
    public function findById(string $id): ?TeacherSignature;
    
    public function findByClassroomAndMonth(string $classroomId, int $year, int $month): ?TeacherSignature;

    public function getPendingForTeacher(string $classroomId): Collection;

    public function getAllReports(array $filters): Collection;

    public function createOrUpdateDraft(array $data): TeacherSignature;

    public function update(string $id, array $data): TeacherSignature;

    public function delete(string $id): bool;
}