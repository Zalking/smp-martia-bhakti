<?php

namespace App\Http\Requests\FemaleAttendance;

use Illuminate\Foundation\Http\FormRequest;

class StoreFemaleAttendanceRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'uuid', 'exists:students,id'],
            'start_date' => ['required', 'date', 'date_format:Y-m-d'],
            'end_date'   => ['required', 'date', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'note'       => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.exists'        => 'Siswa tidak ditemukan.',
            'end_date.after_or_equal'  => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ];
    }
}