<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QRResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'payload'    => $this->payload,
            'expired_at' => $this->expired_at->toIso8601String(),
            'session'    => [
                'id'         => $this->attendanceSession?->id,
                'started_at' => $this->attendanceSession?->started_at->toIso8601String(),
                'expired_at' => $this->attendanceSession?->expired_at->toIso8601String(),
                'is_active'  => $this->attendanceSession?->is_active,
            ],
            'schedule_id' => $this->schedule_id,
        ];
    }
}