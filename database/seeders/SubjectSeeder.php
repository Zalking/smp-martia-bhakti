<?php

namespace Database\Seeders;

use App\Models\Subject;
use Illuminate\Database\Seeder;

class SubjectSeeder extends Seeder
{
    public function run(): void
    {
        $subjects = [
            ['name' => 'Matematika',                'code' => 'MTK'],
            ['name' => 'Bahasa Indonesia',          'code' => 'BIN'],
            ['name' => 'Bahasa Inggris',            'code' => 'BING'],
            ['name' => 'Ilmu Pengetahuan Alam',     'code' => 'IPA'],
            ['name' => 'Ilmu Pengetahuan Sosial',   'code' => 'IPS'],
            ['name' => 'Pendidikan Agama Islam',    'code' => 'PAI'],
            ['name' => 'Pendidikan Jasmani',        'code' => 'PJOK'],
            ['name' => 'Seni Budaya',               'code' => 'SBK'],
            ['name' => 'Teknologi Informasi',       'code' => 'TIK'],
        ];

        foreach ($subjects as $subject) {
            Subject::create($subject);
        }
    }
}