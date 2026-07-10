<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource untuk satu baris rekap absensi bulanan per siswa.
 * $this->resource = array dari buildMonthlyRecap()
 */
class MonthlyAttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $student = $this->resource['student'];

        return [
            'student_id'     => $student->id,
            'student_number' => $this->resource['student_number'],
            'name'           => $student->user?->name,
            'nis'            => $student->nis,
            'gender'         => $student->gender,
            'days'           => $this->resource['days'],    // [ 1 => 'H', 2 => 'T', ... ]
            'summary'        => $this->resource['summary'], // [ 'hadir' => 20, ... ]
        ];
    }
}