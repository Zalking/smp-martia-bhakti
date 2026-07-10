<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClassroomResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'name'          => $this->name,
            'academic_year' => $this->academic_year,
            'portal_mode'   => $this->portal_mode ?? 'auto',
            'portal_closed_note' => $this->portal_closed_note,
            'portal_closed_at' => $this->portal_closed_at?->toDateTimeString(),
            'students_count' => $this->whenCounted('students'),
            'homeroom_teacher' => $this->whenLoaded('homeroomTeacher', fn () => [
                'id'    => $this->homeroomTeacher->id,
                'name'  => $this->homeroomTeacher->user?->name,
                'nip'   => $this->homeroomTeacher->nip,
            ]),
            'schedules' => $this->whenLoaded('schedules', fn () => $this->schedules
                ->sortBy('start_time')
                ->map(fn ($schedule) => [
                    'id' => $schedule->id,
                    'day' => $schedule->day,
                    'subject_name' => $schedule->subject_name,
                    'start_time' => $schedule->start_time,
                    'end_time' => $schedule->end_time,
                    'teacher' => [
                        'id' => $schedule->teacher?->id,
                        'name' => $schedule->teacher?->user?->name,
                    ],
                ])
                ->values()),
            'created_at'    => $this->created_at?->toDateTimeString(),
        ];
    }
}
