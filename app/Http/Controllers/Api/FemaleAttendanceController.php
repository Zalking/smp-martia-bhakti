<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FemaleAttendance\StoreFemaleAttendanceRequest;
use App\Models\Attendance;
use App\Models\Student;
use App\Repositories\Interfaces\AttendanceRepositoryInterface;
use App\Repositories\Interfaces\FemaleAttendanceRepositoryInterface;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FemaleAttendanceController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly FemaleAttendanceRepositoryInterface $femaleRepo,
        private readonly AttendanceRepositoryInterface       $attendanceRepo,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->femaleRepo->all(
            $request->only(['classroom_id', 'student_id', 'per_page'])
        );

        return $this->paginatedResponse($paginator, $paginator->items());
    }

    public function show(string $id): JsonResponse
    {
        $record = $this->femaleRepo->findById($id);

        if (! $record) {
            return $this->notFoundResponse('Data tidak ditemukan.');
        }

        return $this->successResponse($record);
    }

    /**
     * Tambah data berhalangan dan otomatis update absensi pada rentang tanggal.
     */
    public function store(StoreFemaleAttendanceRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $student = Student::with(['classroom', 'user'])->findOrFail($request->student_id);

            // Validasi: hanya untuk siswi
            if ($student->gender !== 'P') {
                return $this->errorResponse('Fitur ini hanya untuk siswa perempuan.', 422);
            }

            $record = $this->femaleRepo->create($request->validated());

            // Auto-update/create absensi "berhalangan" untuk setiap hari dalam rentang
            $period = CarbonPeriod::create($request->start_date, $request->end_date);

            foreach ($period as $date) {
                // Lewati hari Minggu
                if ($date->isSunday()) {
                    continue;
                }

                $dateStr    = $date->toDateString();
                $attendance = $this->attendanceRepo->findTodayByStudent($student->id);

                // Jika tanggal == hari ini, cek record hari ini
                $existing = Attendance::where('student_id', $student->id)
                    ->where('attendance_date', $dateStr)
                    ->first();

                if ($existing) {
                    $this->attendanceRepo->update($existing->id, [
                        'status'      => 'berhalangan',
                        'description' => $request->note ?? 'Berhalangan (data female attendance)',
                    ]);
                } else {
                    // Hanya buat absensi untuk hari yang sudah lewat atau hari ini
                    if ($date->lte(Carbon::today())) {
                        $this->attendanceRepo->create([
                            'student_id'      => $student->id,
                            'classroom_id'    => $student->classroom_id,
                            'attendance_date' => $dateStr,
                            'scan_time'       => null,
                            'status'          => 'berhalangan',
                            'description'     => $request->note ?? 'Berhalangan',
                        ]);
                    }
                }
            }

            return $this->createdResponse(
                $record->load(['student.user']),
                'Data berhalangan berhasil disimpan dan absensi diperbarui.'
            );
        });
    }

    public function update(StoreFemaleAttendanceRequest $request, string $id): JsonResponse
    {
        $record = $this->femaleRepo->update($id, $request->validated());

        return $this->successResponse(
            $record->load(['student.user']),
            'Data berhalangan berhasil diperbarui.'
        );
    }

    public function destroy(string $id): JsonResponse
    {
        $this->femaleRepo->delete($id);

        return $this->successResponse(message: 'Data berhalangan berhasil dihapus.');
    }
}