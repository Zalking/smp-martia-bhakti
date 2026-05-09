<?php

namespace App\Exports;

use App\Models\Attendance;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AttendanceExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithTitle
{
    public function __construct(
        private readonly string $classroomId,
        private readonly string $startDate,
        private readonly string $endDate,
    ) {}

    public function collection()
    {
        return Attendance::with(['user.student', 'schedule.classroomSubject.subject'])
            ->whereHas('user.student', fn($q) => $q->where('classroom_id', $this->classroomId))
            ->whereBetween('attended_at', [
                Carbon::parse($this->startDate)->startOfDay(),
                Carbon::parse($this->endDate)->endOfDay(),
            ])
            ->orderBy('attended_at')
            ->get();
    }

    public function headings(): array
    {
        return ['No', 'Nama Siswa', 'NIS', 'Mata Pelajaran', 'Status', 'Waktu Absen'];
    }

    public function map($row): array
    {
        static $no = 0;
        $no++;

        return [
            $no,
            $row->user?->name,
            $row->user?->student?->nis,
            $row->schedule?->classroomSubject?->subject?->name,
            ucfirst($row->status),
            $row->attended_at?->format('d/m/Y H:i'),
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    public function title(): string
    {
        return "Absensi {$this->startDate} - {$this->endDate}";
    }
}