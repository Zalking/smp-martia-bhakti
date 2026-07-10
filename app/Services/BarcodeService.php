<?php

namespace App\Services;

use App\Models\Student;

class BarcodeService
{
    private const PREFIX = 'SMB';

    public function generate(string $nis, string $studentNumber, string $classroomName): string
    {
        return implode('-', [self::PREFIX, $nis, $studentNumber, $classroomName]);
    }

    public function parse(string $payload): ?array
    {
        $payload = trim($payload);

        // Format kanonik menggunakan pipe agar nama kelas seperti IX-A aman.
        // Format lama dengan tanda minus tetap diterima untuk kompatibilitas.
        $parts = str_contains($payload, '|')
            ? explode('|', $payload, 4)
            : explode('-', $payload, 4);

        if (count($parts) !== 4) {
            return null;
        }

        [$prefix, $nis, $studentNumber, $classroomName] = array_map('trim', $parts);

        if (
            $prefix !== self::PREFIX
            || ! preg_match('/^\d+$/', $nis)
            || ! preg_match('/^\d+$/', $studentNumber)
            || $classroomName === ''
        ) {
            return null;
        }

        return [
            'prefix'         => $prefix,
            'nis'            => $nis,      
            'student_number' => $studentNumber,  
            'classroom_name' => $classroomName,  
        ];
    }

    public function isValid(string $payload): bool
    {
        return $this->parse($payload) !== null;
    }

    public function resolveStudent(string $payload): ?Student
    {
        $parsed = $this->parse($payload);

        if (! $parsed) {
            return null;
        }

        return Student::with(['user', 'classroom'])
            ->where('nis', $parsed['nis'])
            ->where('student_number', (int) $parsed['student_number'])
            ->whereHas('classroom', fn ($q) => $q->where('name', $parsed['classroom_name']))
            ->where('is_active', true)
            ->whereHas('user', fn($q) => $q->where('is_active', true))
            ->first();
    }
}
