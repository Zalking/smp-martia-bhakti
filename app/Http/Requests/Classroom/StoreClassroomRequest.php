<?php

namespace App\Http\Requests\Classroom;

use Illuminate\Foundation\Http\FormRequest;

class StoreClassroomRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name'                => ['required', 'string', 'max:20'],
            'academic_year'       => ['required', 'string', 'max:20'],
            'homeroom_teacher_id' => ['nullable', 'uuid', 'exists:teachers,id'],
        ];
    }
}