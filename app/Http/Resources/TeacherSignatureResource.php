<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeacherSignatureResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'month'          => $this->month,
            'year'           => $this->year,
            'status'         => $this->status,
            'signature_hash' => $this->signature_hash,
            'report_url'     => $this->report_url,
            'summary_data'   => $this->summary_data,
            'teacher'        => $this->whenLoaded('teacher', fn () => [
                'id'   => $this->teacher->id,
                'name' => $this->teacher->user?->name,
                'nip'  => $this->teacher->nip,
            ]),
            'classroom'      => $this->whenLoaded('classroom', fn () => [
                'id'   => $this->classroom->id,
                'name' => $this->classroom->name,
            ]),
            'created_at'     => $this->created_at?->toDateTimeString(),
            'updated_at'     => $this->updated_at?->toDateTimeString(),
        ];
    }
}