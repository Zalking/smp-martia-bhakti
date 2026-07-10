<?php

namespace App\Repositories\Interfaces;

use App\Models\Student;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface StudentRepositoryInterface
{
    public function findById(string $id): ?Student;

    public function findByBarcode(string $barcode): ?Student;

    public function findByNis(string $nis): ?Student;

    public function all(array $filters = []): LengthAwarePaginator;

    public function getByClassroom(string $classroomId): Collection;

    public function create(array $data): Student;

    public function update(string $id, array $data): Student;

    public function delete(string $id): bool;
}