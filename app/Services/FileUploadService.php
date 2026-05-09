<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileUploadService
{
    /**
     * Upload file ke disk storage, return path relatif.
     */
    public function upload(UploadedFile $file, string $folder = 'uploads', string $disk = 'public'): string
    {
        $filename  = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $path      = $file->storeAs($folder, $filename, $disk);

        return $path;
    }

    /**
     * Hapus file dari storage.
     */
    public function delete(?string $path, string $disk = 'public'): bool
    {
        if (!$path) return false;

        return Storage::disk($disk)->delete($path);
    }

    /**
     * Return URL publik sebuah file.
     */
    public function url(?string $path, string $disk = 'public'): ?string
    {
        if (!$path) return null;

        return Storage::disk($disk)->url($path);
    }

    /**
     * Validasi ekstensi yang diizinkan.
     */
    public function validateExtension(UploadedFile $file, array $allowed): bool
    {
        return in_array(strtolower($file->getClientOriginalExtension()), $allowed);
    }
}