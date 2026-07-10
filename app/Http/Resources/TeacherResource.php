<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeacherResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'nip'           => $this->nip,
            'gender'        => $this->gender,
            'phone'         => $this->phone,
            'address'       => $this->address,
            'signature_url' => $this->signature_url,
            'name'          => $this->user?->name,
            'email'         => $this->user?->email,
            'avatar_url'    => $this->user?->avatar_url,
            'is_active'     => $this->user?->is_active,
            'classrooms'    => $this->whenLoaded('classrooms', fn () =>
                $this->classrooms->map(fn ($c) => [
                    'id'            => $c->id,
                    'name'          => $c->name,
                    'academic_year' => $c->academic_year,
                ])
            ),
            'created_at'    => $this->created_at?->toDateTimeString(),
        ];
    }
}