<?php

namespace App\Repositories\Interfaces;

use App\Models\FemaleAttendance;
use Illuminate\Pagination\LengthAwarePaginator;

interface FemaleAttendanceRepositoryInterface
{
    public function findById(string $id): ?FemaleAttendance;

    /** Cek apakah siswa sedang berhalangan pada tanggal tertentu */
    public function findActiveOnDate(string $studentId, string $date): ?FemaleAttendance;

    public function all(array $filters = []): LengthAwarePaginator;

    public function create(array $data): FemaleAttendance;

    public function update(string $id, array $data): FemaleAttendance;

    public function delete(string $id): bool;
}