<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            ClassroomSeeder::class,
            StudentSeeder::class,
            ScheduleSeeder::class,
            ElearningSeeder::class,
            FemaleAttendanceSeeder::class,
            AttendanceSeeder::class,
            AprilAttendanceDummySeeder::class,
            ReportAttendanceSubmissionDummySeeder::class,
            TeacherSignatureSeeder::class,
        ]);
    }
}

