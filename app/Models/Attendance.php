<?php

namespace App\Models;

use App\Traits\UUID;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory, UUID;

    protected $fillable = [
        'student_id',
        'classroom_id',
        'attendance_date',
        'scan_time',
        'status',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'scan_time'       => 'string',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'hadir'       => 'Hadir',
            'terlambat'   => 'Terlambat',
            'izin'        => 'Izin',
            'sakit'       => 'Sakit',
            'alpha'       => 'Alpha',
            'berhalangan' => 'Berhalangan',
            default       => '-',
        };
    }

    public function getStatusCodeAttribute(): string
    {
        return match ($this->status) {
            'hadir'       => 'H',
            'terlambat'   => 'T',
            'izin'        => 'I',
            'sakit'       => 'S',
            'alpha'       => 'A',
            'berhalangan' => 'B',
            default       => '-',
        };
    }
}