<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClassroomSubjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'academic_year' => $this->academic_year,
            'semester'      => $this->semester,

            'classroom' => $this->whenLoaded('classroom', fn () => new ClassroomResource($this->classroom)),
            'subject'   => $this->whenLoaded('subject', fn () => new SubjectResource($this->subject)),
            'teacher'   => $this->whenLoaded('teacher', fn () => new TeacherResource($this->teacher)),

            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}