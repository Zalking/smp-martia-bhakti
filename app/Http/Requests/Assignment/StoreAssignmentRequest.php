<?php

namespace App\Http\Requests\Assignment;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isTeacher();
    }

    public function rules(): array
    {
        return [
            'classroom_subject_id' => ['required', 'uuid', 'exists:classroom_subjects,id'],
            'title'                => ['required', 'string', 'max:255'],
            'description'          => ['nullable', 'string'],
            'file'                 => ['nullable', 'file', 'max:10240'],  // 10MB
            'due_date'             => ['required', 'date', 'after:now'],
            'max_score'            => ['nullable', 'integer', 'min:1', 'max:100'],
            'is_published'         => ['boolean'],
        ];
    }
}