<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;

class ScanQRRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->hasRole('student');
    }

    public function rules(): array
    {
        return [
            'payload' => ['required', 'string', 'min:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'payload.required' => 'QR payload wajib diisi.',
            'payload.string'   => 'QR payload harus berupa string.',
            'payload.min'      => 'QR payload tidak valid.',
        ];
    }
}