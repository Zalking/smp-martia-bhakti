<?php

namespace App\Models;

use App\Traits\UUID;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherSignature extends Model
{
    use HasFactory, UUID;

    protected $fillable = [
        'teacher_id',
        'classroom_id',
        'month',
        'year',
        'status',
        'signature_hash',
        'summary_data',
        'pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'summary_data' => 'array',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function getReportUrlAttribute(): ?string
    {
        return $this->pdf_path ? asset('storage/' . $this->pdf_path) : null;
    }
}