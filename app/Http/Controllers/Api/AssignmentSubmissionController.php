<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assignment\StoreAssignmentSubmissionRequest;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Schedule;
use App\Services\ClassroomPortalService;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AssignmentSubmissionController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ClassroomPortalService $portalService,
    ) {}

    public function store(StoreAssignmentSubmissionRequest $request, Assignment $assignment): JsonResponse
    {
        if (! $this->canAccessClassroom($request->user(), $assignment->classroom_id)) {
            return $this->forbiddenResponse('Anda tidak memiliki akses untuk mengumpulkan tugas kelas ini.');
        }

        $status = $this->portalService->getPortalStatus($assignment->classroom);
        if (! $status['is_open']) {
            return $this->forbiddenResponse($status['message']);
        }

        if (Carbon::parse($assignment->due_date)->isPast()) {
            return $this->errorResponse('Batas waktu pengumpulan sudah lewat.', 422);
        }

        $student = $request->user()->student;

        if (! $student) {
            return $this->errorResponse('Profil siswa tidak ditemukan.', 422);
        }

        $existing = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existing) {
            return $this->errorResponse('Anda sudah mengumpulkan tugas ini.', 409);
        }

        $path = $request->file('file')->store('submissions', 'public');

        $submission = AssignmentSubmission::create([
            'assignment_id' => $assignment->id,
            'student_id'    => $student->id,
            'file_path'     => $path,
            'status'        => 'submitted',
            'student_note'  => $request->student_note,
            'submitted_at'  => Carbon::now('Asia/Jakarta'),
        ]);

        return $this->createdResponse(
            $submission->load(['assignment', 'student.user']),
            'Tugas berhasil dikumpulkan.'
        );
    }

    public function download(Request $request, AssignmentSubmission $submission)
    {
        $user = $request->user();
        $classroomId = $submission->assignment?->classroom_id;

        if ($user->isStudent() && $submission->student_id !== $user->student?->id) {
            abort(403);
        }

        if ($classroomId && ! $this->canAccessClassroom($user, $classroomId)) {
            return $this->forbiddenResponse('Anda tidak memiliki akses ke file pengumpulan ini.');
        }

        if ($classroomId && $user->isStudent()) {
            $status = $this->portalService->getPortalStatus($submission->assignment->classroom);
            if (! $status['is_open']) {
                return $this->forbiddenResponse($status['message']);
            }
        }

        abort_unless(Storage::disk('public')->exists($submission->file_path), 404);

        return Storage::disk('public')->download($submission->file_path);
    }

    private function canAccessClassroom($user, string $classroomId): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isStudent()) {
            return $user->student?->classroom_id === $classroomId;
        }

        if ($user->isTeacher()) {
            $teacherId = $user->teacher?->id;
            if (! $teacherId) {
                return false;
            }

            $isHomeroomTeacher = $user->teacher->classrooms()->where('id', $classroomId)->exists();
            $isScheduledTeacher = Schedule::where('classroom_id', $classroomId)
                ->where('teacher_id', $teacherId)
                ->exists();

            return $isHomeroomTeacher || $isScheduledTeacher;
        }

        return false;
    }
}
