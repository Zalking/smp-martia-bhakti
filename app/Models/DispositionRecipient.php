<?php

namespace App\Models;

use App\Traits\UUID;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DispositionRecipient extends Model
{
    use UUID;

    protected $fillable = [
        'disposition_id',
        'teacher_id',
        'classroom_id',
        'status',
        'signed_file_path',
        'signed_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'signed_at' => 'datetime',
        ];
    }

    public function disposition(): BelongsTo
    {
        return $this->belongsTo(Disposition::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function getSignedFileUrlAttribute(): ?string
    {
        return $this->signed_file_path ? asset('storage/' . $this->signed_file_path) : null;
    }
}

