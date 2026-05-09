<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'user_id'      => $this->user_id,
            'name'         => $this->user?->name,
            'email'        => $this->user?->email,
            'nis'          => $this->nis,
            'nisn'         => $this->nisn,
            'gender'       => $this->gender,
            'birth_date'   => $this->birth_date?->format('Y-m-d'),
            'classroom'    => $this->classroom?->name,
            'parent_name'  => $this->parent_name,
            'parent_phone' => $this->parent_phone,
        ];
    }
}