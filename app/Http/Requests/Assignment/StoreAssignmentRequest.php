<?php

namespace App\Http\Requests\Assignment;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'teacher';
    }

    public function rules(): array
    {
        return [
            'classroom_id'  => ['required', 'uuid', 'exists:classrooms,id'],
            'title'         => ['required', 'string', 'max:255'],
            'instructions'  => ['required', 'string'],
            'due_date'      => ['required', 'date', 'after:now'],
            'attachment'    => [
                'nullable',
                'file',
                'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip',
                'max:10240',
            ],
        ];
    }
}
