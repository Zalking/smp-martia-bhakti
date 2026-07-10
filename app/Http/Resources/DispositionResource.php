<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DispositionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'no_surat' => $this->no_surat,
            'no_agenda' => $this->no_agenda,
            'description' => $this->description,
            'perihal' => $this->perihal,
            'kepada' => $this->kepada,
            'jumlah_lampiran' => $this->jumlah_lampiran,
            'jenis_surat' => $this->jenis_surat,
            'klasifikasi_surat' => $this->klasifikasi_surat,
            'sifat_surat' => $this->sifat_surat,
            'tanggal_surat' => $this->tanggal_surat?->toDateString(),
            'tanggal_batas_baca' => $this->tanggal_batas_baca?->toDateString(),
            'pejabat_penandatangan' => $this->pejabat_penandatangan,
            'asal_surat' => $this->asal_surat,
            'tanggal_undangan' => $this->tanggal_undangan?->toDateString(),
            'waktu_undangan' => $this->waktu_undangan,
            'lokasi_undangan' => $this->lokasi_undangan,
            'month' => $this->month,
            'year' => $this->year,
            'status' => $this->status,
            'resend_count' => $this->resend_count,
            'draft_file_url' => $this->draft_file_url,
            'surat' => [
                'no_surat' => $this->no_surat,
                'no_agenda' => $this->no_agenda,
                'perihal' => $this->perihal,
                'kepada' => $this->kepada,
                'jumlah_lampiran' => $this->jumlah_lampiran,
                'jenis_surat' => $this->jenis_surat,
                'klasifikasi_surat' => $this->klasifikasi_surat,
                'sifat_surat' => $this->sifat_surat,
                'tanggal_surat' => $this->tanggal_surat?->toDateString(),
                'tanggal_batas_baca' => $this->tanggal_batas_baca?->toDateString(),
                'pejabat_penandatangan' => $this->pejabat_penandatangan,
                'asal_surat' => $this->asal_surat,
                'tanggal_undangan' => $this->tanggal_undangan?->toDateString(),
                'waktu_undangan' => $this->waktu_undangan,
                'lokasi_undangan' => $this->lokasi_undangan,
            ],
            'archived_at' => $this->archived_at?->toDateTimeString(),
            'created_at' => $this->created_at?->toDateTimeString(),
            'creator' => $this->whenLoaded('creator', fn () => [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
            ]),
            'recipients' => $this->whenLoaded('recipients', fn () => $this->recipients->map(fn ($recipient) => [
                'id' => $recipient->id,
                'status' => $recipient->status,
                'signed_at' => $recipient->signed_at?->toDateTimeString(),
                'note' => $recipient->note,
                'signed_file_url' => $recipient->signed_file_url,
                'teacher' => [
                    'id' => $recipient->teacher?->id,
                    'name' => $recipient->teacher?->user?->name,
                ],
                'classroom' => [
                    'id' => $recipient->classroom?->id,
                    'name' => $recipient->classroom?->name,
                ],
            ])->values()),
        ];
    }
}
