<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;
use App\Repositories\Interfaces\AttendanceRepositoryInterface;
use App\Repositories\Interfaces\QRCodeRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class AttendanceService
{
    // Batas waktu "hadir tepat waktu" dalam menit dari started_at
    private const LATE_THRESHOLD_MINUTES = 15;

    public function __construct(
        private readonly AttendanceRepositoryInterface $attendanceRepository,
        private readonly QRCodeRepositoryInterface     $qrCodeRepository,
        private readonly QRService                     $qrService,
    ) {}

    /**
     * Proses scan QR oleh siswa.
     */
    public function scanQR(User $user, string $encodedPayload, ?string $ipAddress = null): Attendance
    {
        return DB::transaction(function () use ($user, $encodedPayload, $ipAddress) {

            // 1. Validasi QR (decode, signature, expiry, DB check)
            $validated = $this->qrService->validateQR($encodedPayload);

            $qrCode  = $validated['qr_code'];
            $session = $validated['session'];

            // 2. Cek session aktif
            if (!$session || !$session->isActive()) {
                throw new RuntimeException('Sesi absensi tidak aktif.', 422);
            }

            // 3. Cek duplikat absensi
            if ($this->checkAlreadyAttended($user->id, $session->id)) {
                throw new RuntimeException('Anda sudah melakukan absensi pada sesi ini.', 409);
            }

            // 4. Tentukan status: present / late
            $status = $this->determineStatus($session->started_at);

            // 5. Simpan attendance
            $attendance = $this->attendanceRepository->create([
                'user_id'               => $user->id,
                'schedule_id'           => $qrCode->schedule_id,
                'attendance_session_id' => $session->id,
                'status'                => $status,
                'attended_at'           => now(),
                'scanned_from'          => $ipAddress,
            ]);

            // 6. Tandai QR sudah dipakai (single-use per QR record)
            // Note: QR tetap bisa dipakai siswa lain, tapi 1 siswa hanya 1x
            // Jika ingin single-use total, uncomment baris berikut:
            // $this->qrCodeRepository->markAsUsed($qrCode->id);

            Log::info('Attendance recorded', [
                'user_id'    => $user->id,
                'session_id' => $session->id,
                'status'     => $status,
                'ip'         => $ipAddress,
            ]);

            return $attendance->load(['user', 'schedule', 'attendanceSession']);
        });
    }

    public function checkAlreadyAttended(string $userId, string $sessionId): bool
    {
        return $this->attendanceRepository->findByUserAndSession($userId, $sessionId) !== null;
    }

    private function determineStatus(Carbon $startedAt): string
    {
        $minutesLate = $startedAt->diffInMinutes(now(), false);

        return $minutesLate > self::LATE_THRESHOLD_MINUTES
            ? Attendance::STATUS_LATE
            : Attendance::STATUS_PRESENT;
    }
}