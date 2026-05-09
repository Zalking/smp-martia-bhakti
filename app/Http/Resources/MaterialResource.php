<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaterialResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'title'        => $this->title,
            'description'  => $this->description,
            'file_path'    => $this->file_path,
            'file_type'    => $this->file_type,
            'file_size'    => $this->file_size,
            'published_at' => $this->published_at?->toIso8601String(),

            'classroom_subject' => $this->whenLoaded('classroomSubject', fn () => [
                'subject' => $this->classroomSubject->subject?->name,
            ]),

            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}