<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssignmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'title'        => $this->title,
            'description'  => $this->description,
            'file_path'    => $this->file_path,
            'due_date'     => $this->due_date?->toIso8601String(),
            'max_score'    => $this->max_score,
            'is_published' => $this->is_published,
            'is_overdue'   => now()->isAfter($this->due_date),

            'classroom_subject' => $this->whenLoaded('classroomSubject', fn () =>
                new ClassroomSubjectResource($this->classroomSubject)
            ),

            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}