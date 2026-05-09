<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'status'      => $this->status,
            'attended_at' => $this->attended_at->toIso8601String(),
            'student'     => [
                'id'   => $this->user?->id,
                'name' => $this->user?->name,
                'nis'  => $this->user?->student?->nis,
            ],
            'schedule'    => [
                'id'      => $this->schedule?->id,
                'subject' => $this->schedule?->classroomSubject?->subject?->name,
            ],
            'session_id'  => $this->attendance_session_id,
        ];
    }
}