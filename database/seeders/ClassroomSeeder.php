<?php

namespace Database\Seeders;

use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Database\Seeder;

class ClassroomSeeder extends Seeder
{
    public function run(): void
    {
        $classes = [
            ['name' => '7A', 'grade' => 7],
            ['name' => '7B', 'grade' => 7],
            ['name' => '8A', 'grade' => 8],
            ['name' => '8B', 'grade' => 8],
            ['name' => '9A', 'grade' => 9],
            ['name' => '9B', 'grade' => 9],
        ];

        foreach ($classes as $class) {
            Classroom::create([
                'name'          => $class['name'],
                'grade'         => $class['grade'],
                'academic_year' => '2024/2025',
                'is_active'     => true,
            ]);
        }

        // Assign siswa ke kelas 7A
        $classroom7A = Classroom::where('name', '7A')->first();
        Student::whereNull('classroom_id')->update(['classroom_id' => $classroom7A->id]);
    }
}