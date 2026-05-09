<?php

namespace App\Http\Requests\Assignment;

use Illuminate\Foundation\Http\FormRequest;

class SubmitAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isStudent();
    }

    public function rules(): array
    {
        return [
            'file'  => ['required', 'file', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}