<?php

namespace App\Services;

use App\Repositories\Interfaces\TeacherSignatureRepositoryInterface;
use App\Repositories\Interfaces\AttendanceRepositoryInterface;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class SignatureService
{
    public function __construct(
        private readonly TeacherSignatureRepositoryInterface $signatureRepo,
        private readonly AttendanceRepositoryInterface $attendanceRepo // Butuh ambil rekap absen
    ) {}

    public function createDraft(string $classroomId, int $month, int $year)
    {
        $attendances = $this->attendanceRepo->getMonthlyByClassroom($classroomId, $year, $month);
        
        $summary = [
            'total_siswa'   => $attendances->groupBy('student_id')->count(),
            'hadir'         => $attendances->where('status', 'hadir')->count(),
            'terlambat'     => $attendances->where('status', 'terlambat')->count(),
            'alpa'          => $attendances->where('status', 'alpha')->count(),
        ];

        return $this->signatureRepo->createOrUpdateDraft([
            'classroom_id' => $classroomId,
            'year'         => $year,
            'month'        => $month,
            'summary_data' => $summary
        ]);
    }

    public function signReport(string $reportId, string $teacherId)
    {
        $report = $this->signatureRepo->findById($reportId);
        
        if ($report->status === 'signed') {
            throw new \Exception('Laporan ini sudah disahkan sebelumnya.');
        }

        $rawText = "VERIFIED|CLASS:{$report->classroom_id}|MY:{$report->month}-{$report->year}|TEACHER:{$teacherId}|TS:" . now()->timestamp;
        $signatureHash = hash('sha256', $rawText);

        return $this->signatureRepo->update($reportId, [
            'teacher_id'     => $teacherId,
            'status'         => 'signed',
            'signature_hash' => $signatureHash,
        ]);
    }
}