<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssignmentSubmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'file_path'    => $this->file_path,
            'notes'        => $this->notes,
            'score'        => $this->score,
            'feedback'     => $this->feedback,
            'status'       => $this->status,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'graded_at'    => $this->graded_at?->toIso8601String(),

            'assignment' => $this->whenLoaded('assignment', fn () =>
                new AssignmentResource($this->assignment)
            ),
            'student'    => $this->whenLoaded('student', fn () =>
                new StudentResource($this->student)
            ),

            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}