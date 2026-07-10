<?php

namespace App\Http\Requests\Disposition;

use Illuminate\Foundation\Http\FormRequest;

class StoreDispositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'no_surat' => ['nullable', 'string', 'max:100'],
            'no_agenda' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'perihal' => ['nullable', 'string'],
            'kepada' => ['nullable', 'string', 'max:255'],
            'jumlah_lampiran' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'jenis_surat' => ['nullable', 'string', 'max:100'],
            'klasifikasi_surat' => ['nullable', 'string', 'max:150'],
            'sifat_surat' => ['nullable', 'string', 'max:100'],
            'tanggal_surat' => ['nullable', 'date'],
            'tanggal_batas_baca' => ['nullable', 'date'],
            'pejabat_penandatangan' => ['nullable', 'string', 'max:255'],
            'asal_surat' => ['nullable', 'string', 'max:255'],
            'tanggal_undangan' => ['nullable', 'date'],
            'waktu_undangan' => ['nullable', 'date_format:H:i'],
            'lokasi_undangan' => ['nullable', 'string', 'max:255'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'classroom_ids' => ['required', 'array', 'min:1'],
            'classroom_ids.*' => ['required', 'uuid', 'exists:classrooms,id'],
            'draft_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }
}
