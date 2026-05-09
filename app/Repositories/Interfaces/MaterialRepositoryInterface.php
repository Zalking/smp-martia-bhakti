<?php

namespace App\Repositories\Interfaces;

use App\Models\Material;
use Illuminate\Database\Eloquent\Collection;

interface MaterialRepositoryInterface
{
    public function findById(string $id): ?Material;

    public function getByClassroomSubject(string $classroomSubjectId): Collection;

    public function create(array $data): Material;

    public function update(Material $material, array $data): Material;

    public function delete(Material $material): bool;
}