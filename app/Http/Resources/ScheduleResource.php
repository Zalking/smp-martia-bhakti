<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScheduleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $days = ['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        return [
            'id'          => $this->id,
            'day'         => $days[$this->day_of_week] ?? '-',
            'day_of_week' => $this->day_of_week,
            'start_time'  => $this->start_time,
            'end_time'    => $this->end_time,
            'is_active'   => $this->is_active,
            'subject'     => $this->classroomSubject?->subject?->name,
            'teacher'     => $this->teacher?->name,
            'classroom'   => $this->classroom?->name,
        ];
    }
}