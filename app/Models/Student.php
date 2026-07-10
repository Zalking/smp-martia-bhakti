<?php

namespace App\Models;

use App\Traits\UUID;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use HasFactory, UUID, SoftDeletes;

    protected $fillable = [
        'user_id',
        'classroom_id',
        'nis',
        'student_number',
        'gender',
        'barcode',
        'photo',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::created(function (Student $student) {

            $classroomName = $student->classroom?->name ?? 'UNKNOWN';

            // PERBAIKAN: Gunakan tanda strip (-) agar tidak menimpa format seeder
            $student->update([
                'barcode' => "SMB-{$student->nis}-{$student->student_number}-{$classroomName}"
            ]);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function femaleAttendances(): HasMany
    {
        return $this->hasMany(FemaleAttendance::class);
    }

    public function getNameAttribute(): string
    {
        return $this->user->name ?? '';
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo
            ? asset('storage/' . $this->photo)
            : null;
    }

    public function getBarcodePayloadAttribute(): string
    {
        // PERBAIKAN: Gunakan tanda strip (-)
        return "SMB-{$this->nis}-{$this->student_number}-{$this->classroom?->name}";
    }

    public function isBerhalangan(Carbon $date): bool
    {
        return $this->femaleAttendances()
            ->where('start_date', '<=', $date->toDateString())
            ->where('end_date', '>=', $date->toDateString())
            ->exists();
    }

    public function hasAttendanceToday(): bool
    {
        return $this->attendances()
            ->whereDate('attendance_date', today())
            ->exists();
    }
}