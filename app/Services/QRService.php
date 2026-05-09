<?php

namespace App\Services;

use App\Models\AttendanceSession;
use App\Models\QRCode;
use App\Repositories\Interfaces\QRCodeRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Str;
use RuntimeException;

class QRService
{
    private const EXPIRY_SECONDS = 60;

    public function __construct(
        private readonly QRCodeRepositoryInterface $qrCodeRepository
    ) {}

    /**
     * Generate QR payload + signature, simpan ke DB, buat session.
     */
    public function generateQR(string $scheduleId, string $teacherId): array
    {
        $expiredAt = Carbon::now()->addSeconds(self::EXPIRY_SECONDS);
        $nonce     = Str::random(16);

        // Payload: schedule_id|timestamp|nonce
        $rawData  = implode('|', [$scheduleId, now()->timestamp, $nonce]);
        $signature = hash_hmac('sha256', $rawData, config('app.key'));

        $payload = base64_encode(json_encode([
            'data'      => $rawData,
            'signature' => $signature,
        ]));

        // Buat AttendanceSession terlebih dahulu
        $session = AttendanceSession::create([
            'schedule_id' => $scheduleId,
            'created_by'  => $teacherId,
            'started_at'  => now(),
            'expired_at'  => $expiredAt,
            'is_active'   => true,
        ]);

        // Simpan QR Code
        $qrCode = $this->qrCodeRepository->store([
            'schedule_id'           => $scheduleId,
            'attendance_session_id' => $session->id,
            'payload'               => $payload,
            'signature'             => $signature,
            'expired_at'            => $expiredAt,
        ]);

        return [
            'qr_code'    => $qrCode,
            'session'    => $session,
            'payload'    => $payload,
            'expired_at' => $expiredAt,
        ];
    }

    /**
     * Decode & verifikasi QR payload dari student scan.
     * Throws RuntimeException bila tidak valid.
     */
    public function validateQR(string $encodedPayload): array
    {
        // 1. Decode
        $decoded = json_decode(base64_decode($encodedPayload), true);

        if (!$decoded || !isset($decoded['data'], $decoded['signature'])) {
            throw new RuntimeException('QR Code tidak valid.', 422);
        }

        // 2. Verifikasi signature (timing-safe)
        $expectedSig = hash_hmac('sha256', $decoded['data'], config('app.key'));

        if (!hash_equals($expectedSig, $decoded['signature'])) {
            throw new RuntimeException('Signature QR tidak valid.', 403);
        }

        // 3. Parse data
        $parts = explode('|', $decoded['data']);
        if (count($parts) !== 3) {
            throw new RuntimeException('Format QR tidak valid.', 422);
        }

        [$scheduleId, $timestamp, $nonce] = $parts;

        // 4. Cek expiry (max 60 detik dari timestamp)
        if (now()->timestamp - (int)$timestamp > self::EXPIRY_SECONDS) {
            throw new RuntimeException('QR Code sudah kadaluarsa.', 410);
        }

        // 5. Cek di database
        $qrCode = $this->qrCodeRepository->findByPayload($encodedPayload);

        if (!$qrCode) {
            throw new RuntimeException('QR Code tidak ditemukan.', 404);
        }

        if ($qrCode->is_used) {
            throw new RuntimeException('QR Code sudah digunakan.', 409);
        }

        if ($qrCode->isExpired()) {
            throw new RuntimeException('QR Code sudah kadaluarsa.', 410);
        }

        return [
            'qr_code'    => $qrCode,
            'schedule_id' => $scheduleId,
            'session'    => $qrCode->attendanceSession,
        ];
    }
}