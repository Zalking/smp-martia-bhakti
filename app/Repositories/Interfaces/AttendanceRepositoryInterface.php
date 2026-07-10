<?php

namespace App\Repositories\Interfaces;

use App\Models\Attendance;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface AttendanceRepositoryInterface
{
    public function findTodayByStudent(string $studentId): ?Attendance;

    public function findByStudentAndDate(string $studentId, string $date): ?Attendance;

    public function create(array $data): Attendance;

    public function update(string $id, array $data): Attendance;

    public function findById(string $id): ?Attendance;

    public function getTodayAll(array $filters = []): Collection;

    public function getDailyByClassroom(string $classroomId, string $date): Collection;

    public function getMonthlyByStudent(string $studentId, int $year, int $month): Collection;

    public function getMonthlyByClassroom(string $classroomId, int $year, int $month): Collection;

    public function getTodaySummary(?string $classroomId = null): array;

    public function getByDateRange(string $startDate, string $endDate, array $filters = []): LengthAwarePaginator;
}
