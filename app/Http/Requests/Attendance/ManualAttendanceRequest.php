<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;

class ManualAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id'  => ['required', 'uuid', 'exists:students,id'],
            'status'      => ['required', 'in:hadir,terlambat,izin,sakit,alpha,berhalangan'],
            'date'        => ['nullable', 'date', 'date_format:Y-m-d'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.required' => 'Siswa wajib dipilih.',
            'student_id.exists'   => 'Siswa tidak ditemukan.',
            'status.required'     => 'Status kehadiran wajib dipilih.',
            'status.in'           => 'Status tidak valid. Pilih: hadir, terlambat, izin, sakit, alpha, atau berhalangan.',
        ];
    }
}