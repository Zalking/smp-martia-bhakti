<?php

namespace App\Http\Controllers\Api;

use App\Models\AttendanceSetting;
use App\Models\DailyAttendance;
use App\Models\Student;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AdminController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService
    ) {}

    // ── GET /api/admin/dashboard ──────────────────────────────────────────
    public function dashboard(): JsonResponse
    {
        $summary    = $this->attendanceService->getTodaySummary();
        $recentScan = DailyAttendance::with('student')
            ->whereDate('attendance_date', today())
            ->latest('scanned_at')
            ->limit(5)
            ->get()
            ->map(fn ($a) => [
                'name'       => $a->student->name,
                'class_name' => $a->student->class_name,
                'status'     => $a->status,
                'time'       => $a->scanned_at->format('H:i'),
            ]);

        return response()->json([
            'success' => true,
            'data'    => [
                'today'       => now()->isoFormat('dddd, D MMMM YYYY'),
                'summary'     => $summary,
                'recent_scan' => $recentScan,
            ],
        ]);
    }

    // ── GET /api/admin/report ─────────────────────────────────────────────
    public function report(Request $request): JsonResponse
    {
        $request->validate([
            'date'       => ['required', 'date'],
            'class_name' => ['nullable', 'string'],
        ]);

        $data = $this->attendanceService->getReportByDate(
            $request->input('date'),
            $request->input('class_name'),
        );

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function exportCsv(Request $request)
    {
        $request->validate([
            'date'       => ['required', 'date'],
            'class_name' => ['nullable', 'string'],
        ]);

        $data     = $this->attendanceService->getReportByDate(
            $request->input('date'),
            $request->input('class_name'),
        );
        $date     = $request->input('date');
        $filename = "absensi_{$date}.csv";

        $rows   = [];
        $rows[] = ['No', 'Nama', 'NIS', 'Kelas', 'Status', 'Jam Absen'];

        $no = 1;
        foreach ($data['attendances'] as $a) {
            $rows[] = [
                $no++,
                $a->student->name,
                $a->student->nis,
                $a->student->class_name,
                $a->status_label,
                $a->scanned_at->format('H:i:s'),
            ];
        }

        foreach ($data['absent'] as $s) {
            $rows[] = [$no++, $s->name, $s->nis, $s->class_name, 'Tidak Hadir', '-'];
        }

        $output = fopen('php://temp', 'r+');
        fputs($output, "\xEF\xBB\xBF"); // BOM UTF-8
        foreach ($rows as $row) fputcsv($output, $row);
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    // ── GET /api/admin/settings ───────────────────────────────────────────
    public function getSettings(): JsonResponse
    {
        $settings = AttendanceSetting::all()->pluck('value', 'key');

        return response()->json(['success' => true, 'data' => $settings]);
    }

    // ── PUT /api/admin/settings ───────────────────────────────────────────
    public function updateSettings(Request $request): JsonResponse
    {
        $request->validate([
            'attendance_open_time'  => ['nullable', 'date_format:H:i'],
            'attendance_deadline'   => ['nullable', 'date_format:H:i'],
            'attendance_close_time' => ['nullable', 'date_format:H:i'],
        ]);

        foreach ($request->only(['attendance_open_time', 'attendance_deadline', 'attendance_close_time']) as $key => $value) {
            if ($value) AttendanceSetting::set($key, $value);
        }

        return response()->json(['success' => true, 'message' => 'Pengaturan berhasil disimpan.']);
    }

    // ── GET /api/admin/classes ────────────────────────────────────────────
    public function getClasses(): JsonResponse
    {
        $classes = Student::select('class_name')
            ->distinct()
            ->orderBy('class_name')
            ->pluck('class_name');

        return response()->json(['success' => true, 'data' => $classes]);
    }
}