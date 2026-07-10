<?php

namespace App\Repositories\Interfaces;

use App\Models\Classroom;
use Illuminate\Support\Collection;

interface ClassroomRepositoryInterface
{
    public function findById(string $id): ?Classroom;

    public function all(?string $teacherId = null): Collection;

    public function create(array $data): Classroom;

    public function update(string $id, array $data): Classroom;

    public function delete(string $id): bool;
}
