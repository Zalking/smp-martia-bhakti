<?php

namespace App\Repositories\Interfaces;

use App\Models\Attendance;
use Illuminate\Support\Collection;

interface AttendanceRepositoryInterface
{
    public function create(array $data): Attendance;
    public function findByUserAndSession(string $userId, string $sessionId): ?Attendance;
    public function getBySession(string $sessionId): Collection;
    public function getBySchedule(string $scheduleId): Collection;
    public function getStudentHistory(string $userId, int $perPage = 15);
}