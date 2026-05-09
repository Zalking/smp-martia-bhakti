<?php

namespace App\Models;

use App\Traits\UUID;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    use UUID;

    protected $fillable = [
        'classroom_subject_id',
        'teacher_id',
        'title',
        'description',
        'due_date',
        'max_score',
        'attachment_path',
        'is_published',
    ];

    protected $casts = [
        'due_date'     => 'datetime',
        'is_published' => 'boolean',
        'max_score'    => 'integer',
    ];

    public function classroomSubject(): BelongsTo
    {
        return $this->belongsTo(ClassroomSubject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function isOverdue(): bool
    {
        return now()->isAfter($this->due_date);
    }
}