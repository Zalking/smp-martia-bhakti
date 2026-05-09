<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name'         => ['required', 'string', 'max:255'],
            'email'        => ['required', 'email', 'unique:users,email'],
            'password'     => ['required', Password::min(8)->letters()->numbers()],
            'role'         => ['required', 'in:admin,teacher,student'],
            // Student only
            'classroom_id' => ['required_if:role,student', 'uuid', 'exists:classrooms,id'],
            'nis'          => ['required_if:role,student', 'string', 'unique:students,nis'],
            'nisn'         => ['nullable', 'string'],
            'gender'       => ['required_if:role,student,teacher', 'in:male,female'],
            'birth_date'   => ['nullable', 'date'],
            'parent_name'  => ['required_if:role,student', 'string'],
            'parent_phone' => ['required_if:role,student', 'string'],
            // Teacher only
            'nip'             => ['required_if:role,teacher', 'string', 'unique:teachers,nip'],
            'specialization'  => ['nullable', 'string'],
            'phone'           => ['nullable', 'string'],
        ];
    }
}