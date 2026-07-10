<?php

namespace Database\Seeders;

use App\Models\Classroom;
use App\Models\Teacher;
use Illuminate\Database\Seeder;

class ClassroomSeeder extends Seeder
{
    public function run(): void
    {
        $teachers     = Teacher::all();
        $academicYear = '2024/2025';

        $classroomsData = [
            ['name' => '7A'],
            ['name' => '7B'],
            ['name' => '8A'],
            ['name' => '8B'],
            ['name' => '9A'],
            ['name' => '9B'],
        ];

        foreach ($classroomsData as $index => $data) {
            Classroom::updateOrCreate([
                'name'          => $data['name'],
                'academic_year' => $academicYear,
            ], [
                'academic_year'       => $academicYear,
                'homeroom_teacher_id' => $teachers->get($index)?->id,
            ]);
        }
    }
}
