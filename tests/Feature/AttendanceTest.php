<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\QRCode;
use App\Models\Schedule;
use App\Models\User;
use App\Services\QRService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private User     $teacher;
    private User     $student;
    private Schedule $schedule;
    private array    $qrResult;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher  = User::factory()->teacher()->create();
        $this->student  = User::factory()->student()->create();
        $this->schedule = Schedule::factory()->create();

        $service       = app(QRService::class);
        $this->qrResult = $service->generateQR($this->schedule->id, $this->teacher->id);
    }

    public function test_student_can_scan_valid_qr(): void
    {
        $response = $this->actingAs($this->student, 'sanctum')
            ->postJson('/api/attendance/scan', [
                'payload' => $this->qrResult['payload'],
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'status',
                    'attended_at',
                    'student' => ['id', 'name', 'nis'],
                ],
            ]);

        $this->assertDatabaseHas('attendances', [
            'user_id'               => $this->student->id,
            'attendance_session_id' => $this->qrResult['session']->id,
        ]);
    }

    public function test_student_cannot_attend_twice(): void
    {
        $payload = $this->qrResult['payload'];

        $this->actingAs($this->student, 'sanctum')
            ->postJson('/api/attendance/scan', ['payload' => $payload])
            ->assertStatus(201);

        $this->actingAs($this->student, 'sanctum')
            ->postJson('/api/attendance/scan', ['payload' => $payload])
            ->assertStatus(409);
    }

    public function test_teacher_cannot_scan_qr(): void
    {
        $this->actingAs($this->teacher, 'sanctum')
            ->postJson('/api/attendance/scan', [
                'payload' => $this->qrResult['payload'],
            ])
            ->assertForbidden();
    }

    public function test_attendance_status_is_late_after_threshold(): void
    {
        // Ubah started_at session menjadi 20 menit lalu
        $this->qrResult['session']->update([
            'started_at' => now()->subMinutes(20),
        ]);

        $this->actingAs($this->student, 'sanctum')
            ->postJson('/api/attendance/scan', [
                'payload' => $this->qrResult['payload'],
            ]);

        $this->assertDatabaseHas('attendances', [
            'user_id' => $this->student->id,
            'status'  => 'late',
        ]);
    }

    public function test_inactive_session_rejected(): void
    {
        $this->qrResult['session']->update(['is_active' => false]);

        $this->actingAs($this->student, 'sanctum')
            ->postJson('/api/attendance/scan', [
                'payload' => $this->qrResult['payload'],
            ])
            ->assertStatus(422);
    }

    public function test_student_history_is_accessible(): void
    {
        Attendance::factory()->count(3)->create([
            'user_id'     => $this->student->id,
            'schedule_id' => $this->schedule->id,
        ]);

        $this->actingAs($this->student, 'sanctum')
            ->getJson('/api/student/attendance/history')
            ->assertStatus(200)
            ->assertJsonStructure(['success', 'data']);
    }
}