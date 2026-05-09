<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'id'                => Str::uuid()->toString(),
            'name'              => $this->faker->name(),
            'email'             => $this->faker->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password'          => Hash::make('password'),
            'role'              => 'student',
            'remember_token'    => Str::random(10),
        ];
    }

    public function student(): static
    {
        return $this->state(fn () => ['role' => 'student'])
            ->afterCreating(function (User $user) {
                Student::factory()->create(['user_id' => $user->id]);
            });
    }

    public function teacher(): static
    {
        return $this->state(fn () => ['role' => 'teacher'])
            ->afterCreating(function (User $user) {
                Teacher::factory()->create(['user_id' => $user->id]);
            });
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => 'admin']);
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}