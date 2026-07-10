<?php

namespace App\Repositories\Interfaces;

use App\Models\Teacher;
use Illuminate\Pagination\LengthAwarePaginator;

interface TeacherRepositoryInterface
{
    public function findById(string $id): ?Teacher;

    public function findByUserId(string $userId): ?Teacher;

    public function all(array $filters = []): LengthAwarePaginator;

    public function create(array $data): Teacher;

    public function update(string $id, array $data): Teacher;

    public function delete(string $id): bool;
}