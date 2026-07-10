<?php

namespace App\Exports;

use App\Models\Classroom;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AttendanceExport implements
    FromArray,
    \Maatwebsite\Excel\Concerns\WithHeadings,
    \Maatwebsite\Excel\Concerns\WithStyles,
    \Maatwebsite\Excel\Concerns\ShouldAutoSize,
    \Maatwebsite\Excel\Concerns\WithTitle,
    \Maatwebsite\Excel\Concerns\WithEvents
{
    private array  $recap;
    private int    $year;
    private int    $month;
    private Classroom $classroom;
    private int    $daysInMonth;

    public function __construct(array $recap, int $year, int $month, Classroom $classroom)
    {
        $this->recap       = $recap;
        $this->year        = $year;
        $this->month       = $month;
        $this->classroom   = $classroom;
        $this->daysInMonth = Carbon::create($year, $month)->daysInMonth;
    }

    public function title(): string
    {
        return "Absensi {$this->classroom->name}";
    }

    public function headings(): array
    {
        $monthName = Carbon::create($this->year, $this->month)->translatedFormat('F Y');
        $heading   = ["REKAP ABSENSI KELAS {$this->classroom->name} — {$monthName}"];

        // Baris header kolom
        $cols = ['No', 'Nama Siswa', 'NIS'];

        for ($d = 1; $d <= $this->daysInMonth; $d++) {
            $date = Carbon::create($this->year, $this->month, $d);
            $cols[] = $date->isSunday() ? 'M' : (string) $d;
        }

        $cols = array_merge($cols, ['H', 'T', 'I', 'S', 'A', 'B']);

        return [$heading, $cols];
    }

    public function array(): array
    {
        $rows = [];

        foreach ($this->recap as $row) {
            $student = $row['student'];
            $days    = $row['days'];
            $summary = $row['summary'];

            $line = [
                $row['student_number'],
                $student->user?->name ?? '-',
                $student->nis,
            ];

            for ($d = 1; $d <= $this->daysInMonth; $d++) {
                $line[] = $days[$d] ?? '';
            }

            $line[] = $summary['hadir'];
            $line[] = $summary['terlambat'];
            $line[] = $summary['izin'];
            $line[] = $summary['sakit'];
            $line[] = $summary['alpha'];
            $line[] = $summary['berhalangan'];

            $rows[] = $line;
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            // Header judul
            1 => [
                'font'      => ['bold' => true, 'size' => 13],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ],
            // Header kolom
            2 => [
                'fill'      => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1E3A5F'],
                ],
                'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet      = $event->sheet->getDelegate();
                $totalCols  = 3 + $this->daysInMonth + 6; // no + nama + nis + days + summary
                $lastColLetter = Coordinate::stringFromColumnIndex($totalCols);
                $lastRow       = count($this->recap) + 2;

                // Merge judul
                $sheet->mergeCells("A1:{$lastColLetter}1");

                // Border seluruh tabel
                $sheet->getStyle("A2:{$lastColLetter}{$lastRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color'       => ['rgb' => '000000'],
                        ],
                    ],
                ]);

                // Alternating row color
                for ($row = 3; $row <= $lastRow; $row++) {
                    if ($row % 2 === 0) {
                        $sheet->getStyle("A{$row}:{$lastColLetter}{$row}")
                            ->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()
                            ->setRGB('F0F4F8');
                    }
                }

                // Center align semua kolom hari
                for ($d = 1; $d <= $this->daysInMonth + 6; $d++) {
                    $col = Coordinate::stringFromColumnIndex($d + 3);
                    $sheet->getColumnDimension($col)->setWidth(4);
                    $sheet->getStyle("{$col}2:{$col}{$lastRow}")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                // Freeze panes
                $sheet->freezePane('D3');

                // Legend
                $legendRow = $lastRow + 2;
                $sheet->setCellValue("A{$legendRow}", 'Keterangan: H=Hadir, T=Terlambat, I=Izin, S=Sakit, A=Alpha, B=Berhalangan, M=Minggu');
                $sheet->getStyle("A{$legendRow}")->getFont()->setItalic(true)->setSize(9);
            },
        ];
    }
}
