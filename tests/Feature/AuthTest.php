<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_login(): void
    {
        $user = User::factory()->create([
            'email'    => 'siswa@test.com',
            'password' => bcrypt('password123'),
            'role'     => 'student',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email'    => 'siswa@test.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success', 'data' => ['token', 'user'],
            ]);
    }

    public function test_login_fails_with_wrong_credentials(): void
    {
        $this->postJson('/api/auth/login', [
            'email'    => 'wrong@test.com',
            'password' => 'wrongpass',
        ])->assertStatus(401);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'email'     => 'inactive@test.com',
            'password'  => bcrypt('password123'),
            'is_active' => false,
        ]);

        $this->postJson('/api/auth/login', [
            'email'    => 'inactive@test.com',
            'password' => 'password123',
        ])->assertStatus(403);
    }
}