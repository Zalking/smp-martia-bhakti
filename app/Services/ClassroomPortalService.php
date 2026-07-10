<?php

namespace App\Services;

use App\Models\Classroom;
use Carbon\Carbon;

class ClassroomPortalService
{
    public function getPortalStatus(Classroom $classroom): array
    {
        $mode = $classroom->portal_mode ?? 'auto';

        if ($mode === 'open') {
            return $this->buildStatus(true, 'Portal kelas dibuka manual oleh guru.', $mode);
        }

        if ($mode === 'closed') {
            $note = $classroom->portal_closed_note
                ? "Portal kelas ditutup guru. Catatan: {$classroom->portal_closed_note}"
                : 'Portal kelas ditutup manual oleh guru.';

            return $this->buildStatus(false, $note, $mode);
        }

        $now = Carbon::now('Asia/Jakarta');
        $day = $this->getIndonesianDayName($now->dayOfWeekIso);
        $time = $now->format('H:i:s');

        $hasActiveSchedule = $classroom->schedules()
            ->where('day', $day)
            ->whereTime('start_time', '<=', $time)
            ->whereTime('end_time', '>=', $time)
            ->exists();

        if ($hasActiveSchedule) {
            return $this->buildStatus(true, 'Portal kelas aktif sesuai jadwal pelajaran saat ini.', $mode);
        }

        $hasScheduleToday = $classroom->schedules()
            ->where('day', $day)
            ->exists();

        if ($hasScheduleToday) {
            return $this->buildStatus(true, 'Portal kelas tersedia untuk siswa kelas ini selama hari belajar berlangsung.', $mode);
        }

        return $this->buildStatus(false, 'Belum ada jadwal pelajaran untuk kelas ini hari ini.', $mode);
    }

    private function buildStatus(bool $isOpen, string $message, string $mode): array
    {
        return [
            'is_open' => $isOpen,
            'mode' => $mode,
            'message' => $message,
        ];
    }

    private function getIndonesianDayName(int $dayOfWeekIso): string
    {
        return match ($dayOfWeekIso) {
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            default => 'Minggu',
        };
    }
}
