<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClassroomResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'grade'          => $this->grade,
            'academic_year'  => $this->academic_year,
            'capacity'       => $this->capacity,
            'description'    => $this->description,
            'students_count' => $this->when(
                isset($this->students_count),
                $this->students_count
            ),

            'students' => $this->whenLoaded('students', fn () =>
                StudentResource::collection($this->students)
            ),

            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}