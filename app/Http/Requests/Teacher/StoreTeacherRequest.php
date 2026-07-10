<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTeacherRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $teacherId = $this->route('id');

        return [
            'name'    => ['required', 'string', 'max:255'],
            'email'   => [
                'required', 'email',
                Rule::unique('users', 'email')->ignore(
                    optional($teacherId
                        ? \App\Models\Teacher::find($teacherId)?->user_id
                        : null
                    )
                ),
            ],
            'password'  => [$this->isMethod('POST') ? 'required' : 'nullable', 'string', 'min:8'],
            'nip'       => [
                'nullable', 'string', 'max:30',
                Rule::unique('teachers', 'nip')->ignore($teacherId),
            ],
            'gender'    => ['required', 'in:L,P'],
            'phone'     => ['nullable', 'string', 'max:20'],
            'address'   => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}