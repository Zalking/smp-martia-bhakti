<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class AttendanceFactory extends Factory
{
    protected $model = Attendance::class;

    public function definition(): array
    {
        $session  = AttendanceSession::factory()->create();
        $schedule = $session->schedule;

        return [
            'id'                    => Str::uuid()->toString(),
            'user_id'               => User::factory()->student(),
            'schedule_id'           => $schedule->id,
            'attendance_session_id' => $session->id,
            'status'                => $this->faker->randomElement(['present', 'late', 'absent']),
            'attended_at'           => $this->faker->dateTimeBetween('-30 days', 'now'),
            'scanned_from'          => $this->faker->ipv4(),
        ];
    }

    public function present(): static
    {
        return $this->state(fn () => ['status' => 'present']);
    }

    public function late(): static
    {
        return $this->state(fn () => ['status' => 'late']);
    }

    public function absent(): static
    {
        return $this->state(fn () => ['status' => 'absent']);
    }
}