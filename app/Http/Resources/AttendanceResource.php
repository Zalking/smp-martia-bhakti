<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'attendance_date' => $this->attendance_date?->toDateString(),
            'scan_time'       => $this->scan_time,
            'status'          => $this->status,
            'status_label'    => $this->status_label,
            'status_code'     => $this->status_code,
            'description'     => $this->description,
            'student'         => $this->whenLoaded('student', fn () => [
                'id'             => $this->student->id,
                'name'           => $this->student->user?->name,
                'nis'            => $this->student->nis,
                'student_number' => $this->student->student_number,
                'gender'         => $this->student->gender,
                'avatar_url'     => $this->student->user?->avatar_url,
            ]),
            'classroom'       => $this->whenLoaded('classroom', fn () => [
                'id'   => $this->classroom->id,
                'name' => $this->classroom->name,
            ]),
            'created_at'      => $this->created_at?->toDateTimeString(),
        ];
    }
}