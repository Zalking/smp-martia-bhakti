<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeacherResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'user_id'        => $this->user_id,
            'name'           => $this->user?->name,
            'email'          => $this->user?->email,
            'nip'            => $this->nip,
            'gender'         => $this->gender,
            'specialization' => $this->specialization,
            'phone'          => $this->phone,
        ];
    }
}