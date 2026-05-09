<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class DailyAttendance extends Model
{
    use HasUuids;

    protected $fillable = [
        'student_id',
        'attendance_date',
        'scanned_at',
        'status',
        'scanned_by_device',
        'photo_path',
        'notes',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'scanned_at'      => 'datetime',
    ];

    public function student(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'present' => 'Hadir',
            'late'    => 'Terlambat',
            'absent'  => 'Tidak Hadir',
            default   => $this->status,
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'present' => 'success',
            'late'    => 'warning',
            'absent'  => 'error',
            default   => 'grey',
        };
    }
}