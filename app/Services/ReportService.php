<?php

namespace App\Services;

use App\Exports\AttendanceExport;
use App\Models\Classroom;
use App\Repositories\Interfaces\AttendanceRepositoryInterface;
use App\Repositories\Interfaces\TeacherSignatureRepositoryInterface;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Http\Response;

class ReportService
{
    public function __construct(
        private readonly AttendanceRepositoryInterface       $attendanceRepo,
        private readonly TeacherSignatureRepositoryInterface $signatureRepo,
        private readonly AttendanceService                   $attendanceService,
    ) {}

    /**
     * Export PDF laporan absensi bulanan (format buku absen tradisional).
     */
    public function exportMonthlyPdf(
        string $classroomId,
        int $year,
        int $month
    ): Response {
        $classroom   = Classroom::with(['homeroomTeacher.user'])->findOrFail($classroomId);
        $recap       = $this->attendanceService->buildMonthlyRecap($classroomId, $year, $month);
        $signatures  = $this->signatureRepo->getByClassroomAndMonth($classroomId, $year, $month);
        $daysInMonth = Carbon::create($year, $month)->daysInMonth;
        $monthName   = Carbon::create($year, $month)->translatedFormat('F Y');

        $pdf = Pdf::loadView('reports.monthly-attendance', compact(
            'classroom',
            'recap',
            'signatures',
            'daysInMonth',
            'monthName',
            'year',
            'month'
        ))->setPaper('a3', 'landscape');

        $filename = "Absensi_{$classroom->name}_{$monthName}.pdf";

        return $pdf->download($filename);
    }

    /**
     * Export Excel laporan absensi bulanan.
     */
    public function exportMonthlyExcel(
        string $classroomId,
        int $year,
        int $month
    ): BinaryFileResponse {
        $classroom = Classroom::findOrFail($classroomId);
        $recap     = $this->attendanceService->buildMonthlyRecap($classroomId, $year, $month);
        $monthName = Carbon::create($year, $month)->translatedFormat('F_Y');
        $filename  = "Absensi_{$classroom->name}_{$monthName}.xlsx";

        return Excel::download(
            new AttendanceExport($recap, $year, $month, $classroom),
            $filename
        );
    }

    /**
     * Export PDF laporan harian seluruh kelas.
     */
    public function exportDailyPdf(string $date, ?string $classroomId = null): Response
    {
        $summary   = $this->attendanceRepo->getTodaySummary($classroomId);
        $attendances = $this->attendanceRepo->getTodayAll(
            array_filter(['classroom_id' => $classroomId])
        );

        $classroom = $classroomId
            ? Classroom::find($classroomId)
            : null;

        $pdf = Pdf::loadView('reports.daily-attendance', compact(
            'summary',
            'attendances',
            'date',
            'classroom'
        ))->setPaper('a4', 'portrait');

        $filename = "Absensi_Harian_{$date}.pdf";

        return $pdf->download($filename);
    }

    /**
     * Summary statistik untuk dashboard.
     */
    public function getDashboardSummary(?string $classroomId = null): array
    {
        return $this->attendanceRepo->getTodaySummary($classroomId);
    }
}