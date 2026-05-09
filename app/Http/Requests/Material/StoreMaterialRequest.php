<?php

namespace App\Http\Requests\Material;

use Illuminate\Foundation\Http\FormRequest;

class StoreMaterialRequest extends FormRequest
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
            'file'                 => ['nullable', 'file', 'max:20480', 'mimes:pdf,doc,docx,ppt,pptx,mp4,zip'],
            'published_at'         => ['nullable', 'date'],
        ];
    }
}