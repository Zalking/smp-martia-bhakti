<?php

namespace App\Http\Requests\Disposition;

use Illuminate\Foundation\Http\FormRequest;

class ResendDispositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'draft_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

