<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $studentId = $this->route('id');

        return [
            'name'           => ['required', 'string', 'max:255'],
            'email'          => [
                'required', 'email',
                Rule::unique('users', 'email')->ignore(
                    optional($studentId
                        ? \App\Models\Student::find($studentId)?->user_id
                        : null
                    )
                ),
            ],
            'password'       => [$this->isMethod('POST') ? 'required' : 'nullable', 'string', 'min:8'],
            'classroom_id'   => ['required', 'uuid', 'exists:classrooms,id'],
            'nis'            => [
                'required', 'string', 'max:20',
                Rule::unique('students', 'nis')->ignore($studentId),
            ],
            'student_number' => ['required', 'string', 'max:10'],
            'gender'         => ['required', 'in:L,P'],
            'is_active'      => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nis.unique'           => 'NIS sudah digunakan oleh siswa lain.',
            'classroom_id.exists'  => 'Kelas tidak ditemukan.',
            'gender.in'            => 'Jenis kelamin harus L atau P.',
        ];
    }
}