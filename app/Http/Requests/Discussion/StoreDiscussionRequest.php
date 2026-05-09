<?php

namespace App\Http\Requests\Discussion;

use Illuminate\Foundation\Http\FormRequest;

class StoreDiscussionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'classroom_subject_id' => ['required', 'uuid', 'exists:classroom_subjects,id'],
            'title'                => ['required', 'string', 'max:255'],
            'body'                 => ['required', 'string'],
        ];
    }
}