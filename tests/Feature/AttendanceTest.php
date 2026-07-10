<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;
    private User $studentUser;
    private Student $student;
    private Classroom $classroom;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::create([
            'name' => 'Guru Penguji',
            'email' => 'guru.penguji@example.test',
            'password' => 'password-test',
            'role' => 'teacher',
            'is_active' => true,
        ]);

        $this->studentUser = User::create([
            'name' => 'Siswa Penguji',
            'email' => 'siswa.penguji@example.test',
            'password' => 'password-test',
            'role' => 'student',
            'is_active' => true,
        ]);

        $this->classroom = Classroom::create([
            'name' => 'IX-A',
            'academic_year' => '2026/2027',
        ]);

        $this->student = Student::create([
            'user_id' => $this->studentUser->id,
            'classroom_id' => $this->classroom->id,
            'nis' => '12345',
            'student_number' => 8,
            'gender' => 'L',
            'barcode' => 'SMB-12345-8-IX-A',
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_teacher_can_scan_excel_barcode_with_hyphen_format(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 29, 6, 0, 0, 'Asia/Jakarta'));

        $response = $this->actingAs($this->teacher, 'sanctum')
            ->postJson('/api/attendance/scan', [
                'barcode' => 'SMB-12345-08-IX-A',
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('already_scanned', false)
            ->assertJsonPath('data.student.nis', '12345')
            ->assertJsonPath('data.student.student_number', 8)
            ->assertJsonPath('data.classroom.name', 'IX-A')
            ->assertJsonPath('data.status', 'hadir');

        $this->assertDatabaseHas('attendances', [
            'student_id' => $this->student->id,
            'attendance_date' => '2026-06-29',
            'status' => 'hadir',
        ]);
    }

    public function test_teacher_can_scan_canonical_pipe_format(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 29, 6, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($this->teacher, 'sanctum')
            ->postJson('/api/attendance/scan', [
                'barcode' => 'SMB|12345|08|IX-A',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'hadir');
    }

    public function test_duplicate_scan_does_not_create_second_attendance(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 29, 6, 0, 0, 'Asia/Jakarta'));
        $payload = ['barcode' => 'SMB-12345-08-IX-A'];

        $this->actingAs($this->teacher, 'sanctum')
            ->postJson('/api/attendance/scan', $payload)
            ->assertCreated();

        $this->actingAs($this->teacher, 'sanctum')
            ->postJson('/api/attendance/scan', $payload)
            ->assertOk()
            ->assertJsonPath('already_scanned', true);

        $this->assertSame(1, Attendance::where('student_id', $this->student->id)->count());
    }

    public function test_scan_after_threshold_is_recorded_as_late(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 29, 6, 31, 0, 'Asia/Jakarta'));

        $this->actingAs($this->teacher, 'sanctum')
            ->postJson('/api/attendance/scan', [
                'barcode' => 'SMB-12345-08-IX-A',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'terlambat');
    }

    public function test_student_is_not_allowed_to_use_scanner_endpoint(): void
    {
        $this->actingAs($this->studentUser, 'sanctum')
            ->postJson('/api/attendance/scan', [
                'barcode' => 'SMB-12345-08-IX-A',
            ])
            ->assertForbidden();
    }

    public function test_invalid_or_inactive_student_barcode_is_rejected(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 29, 6, 0, 0, 'Asia/Jakarta'));
        $this->studentUser->update(['is_active' => false]);

        $this->actingAs($this->teacher, 'sanctum')
            ->postJson('/api/attendance/scan', [
                'barcode' => 'SMB-12345-08-IX-A',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('barcode');
    }

    public function test_scan_before_open_time_is_rejected(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 29, 5, 29, 59, 'Asia/Jakarta'));

        $this->actingAs($this->teacher, 'sanctum')
            ->postJson('/api/attendance/scan', [
                'barcode' => 'SMB-12345-08-IX-A',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('barcode');

        $this->assertDatabaseMissing('attendances', ['student_id' => $this->student->id]);
    }

    public function test_scan_after_close_time_is_rejected(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 29, 9, 0, 1, 'Asia/Jakarta'));

        $this->actingAs($this->teacher, 'sanctum')
            ->postJson('/api/attendance/scan', [
                'barcode' => 'SMB-12345-08-IX-A',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('barcode');
    }

    public function test_scan_on_weekend_is_rejected(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 28, 6, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($this->teacher, 'sanctum')
            ->postJson('/api/attendance/scan', [
                'barcode' => 'SMB-12345-08-IX-A',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('barcode');
    }

    public function test_scan_on_configured_holiday_is_rejected(): void
    {
        Config::set('attendance.holidays', ['2026-06-30']);
        Carbon::setTestNow(Carbon::create(2026, 6, 30, 6, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($this->teacher, 'sanctum')
            ->postJson('/api/attendance/scan', [
                'barcode' => 'SMB-12345-08-IX-A',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('barcode');
    }

    public function test_absent_students_are_not_recorded_on_weekend(): void
    {
        $created = app(AttendanceService::class)->recordAbsentStudents('2026-06-28');

        $this->assertSame(0, $created);
        $this->assertDatabaseMissing('attendances', [
            'student_id' => $this->student->id,
            'attendance_date' => '2026-06-28',
        ]);
    }
}
