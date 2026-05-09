<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreClassroomRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name'          => ['required', 'string', 'max:50'],
            'grade'         => ['required', 'integer', 'in:7,8,9'],
            'academic_year' => ['required', 'string', 'max:20'], // e.g. "2024/2025"
            'is_active'     => ['boolean'],
        ];
    }
}