<?php

namespace App\Models;

use App\Traits\UUID;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceSession extends Model
{
    use UUID;

    protected $fillable = [
        'schedule_id',
        'created_by',
        'started_at',
        'expired_at',
        'is_active',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'expired_at' => 'datetime',
        'is_active'  => 'boolean',
    ];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function qrCodes(): HasMany
    {
        return $this->hasMany(QRCode::class);
    }

    public function isActive(): bool
    {
        return $this->is_active && now()->isBefore($this->expired_at);
    }
}