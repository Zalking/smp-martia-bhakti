<?php

namespace Tests\Feature;

use App\Models\AttendanceSession;
use App\Models\Classroom;
use App\Models\ClassroomSubject;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QRTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;
    private User $student;
    private Schedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $classroom = Classroom::create([
            'name' => '7A', 'grade' => 7, 'academic_year' => '2024/2025', 'is_active' => true,
        ]);

        $subject = Subject::create(['name' => 'Matematika', 'code' => 'MTK']);

        $this->teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
        Teacher::create(['user_id' => $this->teacher->id, 'nip' => '123456', 'gender' => 'male']);

        $this->student = User::factory()->create(['role' => 'student', 'is_active' => true]);
        Student::create([
            'user_id' => $this->student->id, 'classroom_id' => $classroom->id,
            'nis' => '001', 'gender' => 'male',
        ]);

        $cs = ClassroomSubject::create([
            'classroom_id' => $classroom->id,
            'subject_id'   => $subject->id,
            'teacher_id'   => $this->teacher->id,
        ]);

        $this->schedule = Schedule::create([
            'classroom_subject_id' => $cs->id,
            'classroom_id'         => $classroom->id,
            'teacher_id'           => $this->teacher->id,
            'day_of_week'          => 1,
            'start_time'           => '07:00',
            'end_time'             => '08:30',
            'is_active'            => true,
        ]);
    }

    public function test_teacher_can_generate_qr(): void
    {
        $response = $this->actingAs($this->teacher)
            ->postJson('/api/teacher/qr/generate', [
                'schedule_id' => $this->schedule->id,
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success', 'data' => ['id', 'payload', 'expired_at', 'session'],
            ]);
    }

    public function test_student_cannot_generate_qr(): void
    {
        $this->actingAs($this->student)
            ->postJson('/api/teacher/qr/generate', [
                'schedule_id' => $this->schedule->id,
            ])
            ->assertStatus(403);
    }

    public function test_student_can_scan_valid_qr(): void
    {
        // 1. Generate QR sebagai guru
        $genResponse = $this->actingAs($this->teacher)
            ->postJson('/api/teacher/qr/generate', [
                'schedule_id' => $this->schedule->id,
            ]);

        $payload = $genResponse->json('data.payload');

        // 2. Scan QR sebagai siswa
        $scanResponse = $this->actingAs($this->student)
            ->postJson('/api/attendance/scan', [
                'payload' => $payload,
            ]);

        $scanResponse->assertStatus(201)
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'data' => ['id', 'status', 'attended_at'],
            ]);
    }

    public function test_student_cannot_scan_twice(): void
    {
        $genResponse = $this->actingAs($this->teacher)
            ->postJson('/api/teacher/qr/generate', ['schedule_id' => $this->schedule->id]);

        $payload = $genResponse->json('data.payload');

        $this->actingAs($this->student)
            ->postJson('/api/attendance/scan', ['payload' => $payload]);

        // Scan kedua harus ditolak
        $this->actingAs($this->student)
            ->postJson('/api/attendance/scan', ['payload' => $payload])
            ->assertStatus(409);
    }

    public function test_expired_qr_is_rejected(): void
    {
        $genResponse = $this->actingAs($this->teacher)
            ->postJson('/api/teacher/qr/generate', ['schedule_id' => $this->schedule->id]);

        $payload = $genResponse->json('data.payload');

        // Travel 2 menit ke depan
        Carbon::setTestNow(now()->addMinutes(2));

        $this->actingAs($this->student)
            ->postJson('/api/attendance/scan', ['payload' => $payload])
            ->assertStatus(410);

        Carbon::setTestNow();
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $this->actingAs($this->student)
            ->postJson('/api/attendance/scan', [
                'payload' => base64_encode(json_encode([
                    'data'      => 'fake|123|nonce',
                    'signature' => 'invalidsignature',
                ])),
            ])
            ->assertStatus(403);
    }
}