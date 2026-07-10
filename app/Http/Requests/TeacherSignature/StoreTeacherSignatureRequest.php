<?php

namespace App\Http\Requests\TeacherSignature;

use Illuminate\Foundation\Http\FormRequest;

class StoreTeacherSignatureRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'classroom_id' => ['required', 'uuid', 'exists:classrooms,id'],
            'month'        => ['required', 'integer', 'min:1', 'max:12'],
            'year'         => ['required', 'integer', 'min:2000'],
        ];
    }
}