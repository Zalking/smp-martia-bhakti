<?php

namespace Database\Seeders;

use App\Models\FemaleAttendance;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class FemaleAttendanceSeeder extends Seeder
{
    public function run(): void
    {
        $students = Student::where('gender', 'P')->orderBy('nis')->take(3)->get();

        foreach ($students as $index => $student) {
            $startDate = Carbon::now('Asia/Jakarta')->subDays(5 - $index);

            FemaleAttendance::updateOrCreate([
                'student_id'  => $student->id,
                'start_date'  => $startDate->toDateString(),
            ], [
                'end_date'    => $startDate->copy()->addDays(2)->toDateString(),
                'note'        => 'Data dummy berhalangan untuk testing.',
            ]);
        }
    }
}
