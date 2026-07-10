<?php

namespace App\Models;

use App\Traits\UUID;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Disposition extends Model
{
    use UUID;

    protected $fillable = [
        'created_by',
        'title',
        'no_surat',
        'no_agenda',
        'description',
        'perihal',
        'kepada',
        'jumlah_lampiran',
        'jenis_surat',
        'klasifikasi_surat',
        'sifat_surat',
        'tanggal_surat',
        'tanggal_batas_baca',
        'pejabat_penandatangan',
        'asal_surat',
        'tanggal_undangan',
        'waktu_undangan',
        'lokasi_undangan',
        'month',
        'year',
        'status',
        'draft_file_path',
        'resend_count',
        'archived_at',
        'archived_by',
    ];

    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
            'tanggal_surat' => 'date',
            'tanggal_batas_baca' => 'date',
            'tanggal_undangan' => 'date',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function archiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(DispositionRecipient::class);
    }

    public function getDraftFileUrlAttribute(): ?string
    {
        return $this->draft_file_path ? asset('storage/' . $this->draft_file_path) : null;
    }
}
