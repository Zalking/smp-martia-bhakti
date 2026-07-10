<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;

class ScanBarcodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
    
    protected function prepareForValidation(): void
    {
        if ($this->has('barcode')) {
            $this->merge([
                'barcode' => trim($this->barcode, '*')
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'barcode' => ['required', 'string', 'min:5'],
        ];
    }

    public function messages(): array
    {
        return [
            'barcode.required' => 'Payload barcode wajib diisi.',
            'barcode.min'      => 'Payload barcode tidak valid.',
        ];
    }
}