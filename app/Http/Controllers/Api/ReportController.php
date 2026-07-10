<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MonthlyAttendanceResource;
use App\Repositories\Interfaces\AttendanceRepositoryInterface;
use App\Services\AttendanceService;
use App\Services\ReportService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ReportService                 $reportService,
        private readonly AttendanceService             $attendanceService,
        private readonly AttendanceRepositoryInterface $attendanceRepo,
    ) {}

    /**
     * Dashboard summary — kartu statistik hari ini.
     * GET /api/reports/dashboard
     */
    public function dashboard(Request $request): JsonResponse
    {
        $summary = $this->reportService->getDashboardSummary(
            $request->classroom_id
        );

        $recentAttendances = $this->attendanceRepo->getTodayAll(
            array_filter(['classroom_id' => $request->classroom_id])
        )->take(10);

        return $this->successResponse([
            'date'               => today()->toDateString(),
            'summary'            => $summary,
            'recent_attendances' => $recentAttendances,
        ]);
    }

    /**
     * Rekap bulanan per kelas — format buku absen.
     * GET /api/reports/monthly
     */
    public function monthly(Request $request): JsonResponse
    {
        $request->validate([
            'classroom_id' => ['required', 'uuid', 'exists:classrooms,id'],
            'year'         => ['required', 'integer', 'min:2020', 'max:2100'],
            'month'        => ['required', 'integer', 'between:1,12'],
        ]);

        $recap = $this->attendanceService->buildMonthlyRecap(
            $request->classroom_id,
            (int) $request->year,
            (int) $request->month
        );

        $resources = collect($recap)->map(
            fn ($row) => new MonthlyAttendanceResource($row)
        )->values();

        return $this->successResponse([
            'year'      => $request->year,
            'month'     => $request->month,
            'classroom' => $request->classroom_id,
            'students'  => $resources,
        ]);
    }

    /**
     * Export PDF rekap bulanan.
     * GET /api/reports/monthly/pdf
     */
    public function exportMonthlyPdf(Request $request): Response
    {
        $request->validate([
            'classroom_id' => ['required', 'uuid', 'exists:classrooms,id'],
            'year'         => ['required', 'integer'],
            'month'        => ['required', 'integer', 'between:1,12'],
        ]);

        return $this->reportService->exportMonthlyPdf(
            $request->classroom_id,
            (int) $request->year,
            (int) $request->month
        );
    }

    /**
     * Export Excel rekap bulanan.
     * GET /api/reports/monthly/excel
     */
    public function exportMonthlyExcel(Request $request): BinaryFileResponse
    {
        $request->validate([
            'classroom_id' => ['required', 'uuid', 'exists:classrooms,id'],
            'year'         => ['required', 'integer'],
            'month'        => ['required', 'integer', 'between:1,12'],
        ]);

        return $this->reportService->exportMonthlyExcel(
            $request->classroom_id,
            (int) $request->year,
            (int) $request->month
        );
    }

    /**
     * Export PDF laporan harian.
     * GET /api/reports/daily/pdf
     */
    public function exportDailyPdf(Request $request): Response
    {
        $request->validate([
            'date'         => ['required', 'date'],
            'classroom_id' => ['nullable', 'uuid', 'exists:classrooms,id'],
        ]);

        return $this->reportService->exportDailyPdf(
            $request->date,
            $request->classroom_id
        );
    }

    /**
     * Rekap kehadiran satu siswa dalam rentang tanggal.
     * GET /api/reports/student/{id}
     */
    public function studentReport(Request $request, string $studentId): JsonResponse
    {
        $request->validate([
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $paginator = $this->attendanceRepo->getByDateRange(
            $request->start_date,
            $request->end_date,
            ['student_id' => $studentId, 'per_page' => 31]
        );

        $summary = $paginator->getCollection()
            ->groupBy('status')
            ->map->count();

        return $this->successResponse([
            'student_id' => $studentId,
            'period'     => [
                'start' => $request->start_date,
                'end'   => $request->end_date,
            ],
            'summary'    => [
                'hadir'       => $summary->get('hadir', 0),
                'terlambat'   => $summary->get('terlambat', 0),
                'izin'        => $summary->get('izin', 0),
                'sakit'       => $summary->get('sakit', 0),
                'alpha'       => $summary->get('alpha', 0),
                'berhalangan' => $summary->get('berhalangan', 0),
            ],
            'attendances' => $paginator->items(),
        ]);
    }
}