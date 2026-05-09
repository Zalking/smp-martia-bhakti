<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $subjectId = $this->route('subject');

        return [
            'name'         => ['required', 'string', 'max:100'],
            'code'         => ['required', 'string', 'max:20', 'unique:subjects,code,' . ($subjectId ?? 'NULL') . ',id'],
            'description'  => ['nullable', 'string'],
            'credit_hours' => ['nullable', 'integer', 'min:1', 'max:6'],
        ];
    }
}