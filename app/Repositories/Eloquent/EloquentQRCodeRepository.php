<?php

namespace App\Repositories\Eloquent;

use App\Models\QRCode;
use App\Repositories\Interfaces\QRCodeRepositoryInterface;

class EloquentQRCodeRepository implements QRCodeRepositoryInterface
{
    public function store(array $data): QRCode
    {
        return QRCode::create($data);
    }

    public function findByPayload(string $payload): ?QRCode
    {
        return QRCode::where('payload', $payload)
            ->with(['attendanceSession', 'schedule'])
            ->first();
    }

    public function markAsUsed(string $id): bool
    {
        return QRCode::where('id', $id)->update(['is_used' => true]);
    }

    public function deactivateBySession(string $sessionId): void
    {
        QRCode::where('attendance_session_id', $sessionId)
            ->update(['is_used' => true]);
    }
}