<?php

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class StudentFactory extends Factory
{
    protected $model = Student::class;

    public function definition(): array
    {
        return [
            'id'          => Str::uuid()->toString(),
            'user_id'     => null,
            'nis'         => $this->faker->unique()->numerify('##########'),
            'classroom_id'=> Classroom::factory(),
            'gender'      => $this->faker->randomElement(['L', 'P']),
            'birth_date'  => $this->faker->dateTimeBetween('-17 years', '-12 years')->format('Y-m-d'),
            'address'     => $this->faker->address(),
            'phone'       => $this->faker->phoneNumber(),
        ];
    }
}