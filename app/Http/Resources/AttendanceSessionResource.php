<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'schedule_id'     => $this->schedule_id,
            'subject'         => $this->schedule?->classroomSubject?->subject?->name,
            'classroom'       => $this->schedule?->classroom?->name,
            'started_at'      => $this->started_at?->toIso8601String(),
            'expired_at'      => $this->expired_at?->toIso8601String(),
            'is_active'       => $this->is_active,
            'is_still_active' => $this->isActive(),
            'total_attendees' => $this->attendances_count ?? $this->attendances?->count(),
        ];
    }
}