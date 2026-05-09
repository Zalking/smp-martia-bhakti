<?php

namespace App\Services;

use App\Models\Schedule;
use App\Repositories\ScheduleRepository;
use Illuminate\Database\Eloquent\Collection;

class ScheduleService
{
    public function __construct(
        private readonly ScheduleRepository $scheduleRepository
    ) {}

    public function getSchedulesByClassroom(string $classroomId): Collection
    {
        return $this->scheduleRepository->getByClassroom($classroomId);
    }

    public function getSchedulesByTeacher(string $teacherId): Collection
    {
        return $this->scheduleRepository->getByTeacher($teacherId);
    }

    public function createSchedule(array $data): Schedule
    {
        return $this->scheduleRepository->create($data);
    }

    public function updateSchedule(string $scheduleId, array $data): Schedule
    {
        $schedule = $this->scheduleRepository->findById($scheduleId);
        if (! $schedule) {
            throw new \InvalidArgumentException('Jadwal tidak ditemukan.');
        }
        return $this->scheduleRepository->update($schedule, $data);
    }

    public function deleteSchedule(string $scheduleId): bool
    {
        $schedule = $this->scheduleRepository->findById($scheduleId);
        if (! $schedule) {
            throw new \InvalidArgumentException('Jadwal tidak ditemukan.');
        }
        return $this->scheduleRepository->delete($schedule);
    }

    public function findById(string $id): ?Schedule
    {
        return $this->scheduleRepository->findById($id);
    }
}