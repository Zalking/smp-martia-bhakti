<?php

namespace App\Models;

use App\Traits\UUID;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    use HasFactory, UUID;

    protected $fillable = [
        'user_id',
        'nip',
        'gender',
        'phone',
        'address',
        'signature_path',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class, 'homeroom_teacher_id');
    }

    public function signatures(): HasMany
    {
        return $this->hasMany(TeacherSignature::class);
    }

    // ── Computed ──────────────────────────────────────────────────────────────

    public function getNameAttribute(): string
    {
        return $this->user->name ?? '';
    }

    public function getSignatureUrlAttribute(): ?string
    {
        return $this->signature_path
            ? asset('storage/' . $this->signature_path)
            : null;
    }
}