<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreClassroomSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'classroom_id'  => ['required', 'uuid', 'exists:classrooms,id'],
            'subject_id'    => ['required', 'uuid', 'exists:subjects,id'],
            'teacher_id'    => ['required', 'uuid', 'exists:teachers,id'],
            'academic_year' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester'      => ['required', 'integer', 'in:1,2'],
        ];
    }
}