<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreScheduleRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'classroom_subject_id' => ['required', 'uuid', 'exists:classroom_subjects,id'],
            'classroom_id'         => ['required', 'uuid', 'exists:classrooms,id'],
            'teacher_id'           => ['required', 'uuid', 'exists:users,id'],
            'day_of_week'          => ['required', 'integer', 'min:1', 'max:6'],
            'start_time'           => ['required', 'date_format:H:i'],
            'end_time'             => ['required', 'date_format:H:i', 'after:start_time'],
            'is_active'            => ['boolean'],
        ];
    }
}