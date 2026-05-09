<?php

namespace App\Http\Requests\Schedule;

use Illuminate\Foundation\Http\FormRequest;

class StoreScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && in_array($this->user()->role, ['admin', 'teacher']);
    }

    public function rules(): array
    {
        return [
            'classroom_subject_id' => ['required', 'uuid', 'exists:classroom_subjects,id'],
            'day'                  => ['required', 'in:monday,tuesday,wednesday,thursday,friday,saturday'],
            'start_time'           => ['required', 'date_format:H:i'],
            'end_time'             => ['required', 'date_format:H:i', 'after:start_time'],
            'room'                 => ['nullable', 'string', 'max:50'],
            'is_active'            => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
        ];
    }
}