<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'nis'            => $this->nis,
            'student_number' => $this->student_number,
            'gender'         => $this->gender,
            'barcode'        => $this->barcode,
            'name'           => $this->user?->name,
            'email'          => $this->user?->email,
            'avatar_url'     => $this->user?->avatar_url,
            'is_active'      => $this->user?->is_active,
            'classroom'      => $this->whenLoaded('classroom', fn () => [
                'id'            => $this->classroom->id,
                'name'          => $this->classroom->name,
                'academic_year' => $this->classroom->academic_year,
            ]),
            'created_at'     => $this->created_at?->toDateTimeString(),
        ];
    }
}