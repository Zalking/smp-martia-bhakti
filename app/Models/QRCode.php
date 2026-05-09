<?php

namespace App\Models;

use App\Traits\UUID;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QRCode extends Model
{
    use UUID;

    protected $table = 'qr_codes';

    protected $fillable = [
        'schedule_id',
        'attendance_session_id',
        'payload',
        'signature',
        'is_used',
        'expired_at',
    ];

    protected $casts = [
        'is_used'    => 'boolean',
        'expired_at' => 'datetime',
    ];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function attendanceSession(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class);
    }

    public function isExpired(): bool
    {
        return now()->isAfter($this->expired_at);
    }
}