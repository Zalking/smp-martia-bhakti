<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class AttendanceFactory extends Factory
{
    protected $model = Attendance::class;

    public function definition(): array
    {
        $student = Student::query()->inRandomOrder()->first();

        if (! $student) {
            $classroom = Classroom::query()->inRandomOrder()->first();

            if (! $classroom) {
                $classroom = Classroom::query()->create([
                    'id' => Str::uuid()->toString(),
                    'name' => 'Kelas ' . $this->faker->randomElement(['7A', '7B', '8A', '8B', '9A', '9B']),
                    'academic_year' => $this->faker->year() . '/' . ($this->faker->year() + 1),
                    'homeroom_teacher_id' => null,
                ]);
            }

            $student = Student::query()->create([
                'id' => Str::uuid()->toString(),
                'user_id' => null,
                'classroom_id' => $classroom->id,
                'nis' => $this->faker->unique()->numerify('##########'),
                'student_number' => $this->faker->unique()->numberBetween(1, 9999),
                'gender' => $this->faker->randomElement(['L', 'P']),
                'is_active' => true,
            ]);
        }

        return [
            'id' => Str::uuid()->toString(),
            'student_id' => $student->id,
            'classroom_id' => $student->classroom_id,
            'attendance_date' => $this->faker->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),
            'scan_time' => $this->faker->optional()->time('H:i:s'),
            'status' => $this->faker->randomElement(['hadir', 'terlambat', 'izin', 'sakit', 'alpha', 'berhalangan']),
            'description' => $this->faker->optional()->sentence(),
        ];
    }

    public function present(): static
    {
        return $this->state(fn () => ['status' => 'hadir']);
    }

    public function late(): static
    {
        return $this->state(fn () => ['status' => 'terlambat']);
    }

    public function absent(): static
    {
        return $this->state(fn () => ['status' => 'alpha']);
    }
}
