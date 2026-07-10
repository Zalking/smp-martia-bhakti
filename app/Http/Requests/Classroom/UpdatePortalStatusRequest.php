<?php

namespace App\Http\Requests\Classroom;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePortalStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTeacher() ?? false;
    }

    public function rules(): array
    {
        return [
            'mode' => ['required', 'in:auto,open,closed'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
