<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assignment\StoreAssignmentRequest;
use App\Models\Classroom;
use App\Models\Assignment;
use App\Models\Schedule;
use App\Services\ClassroomPortalService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AssignmentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ClassroomPortalService $portalService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $assignments = Assignment::query()
            ->with(['teacher.user', 'classroom'])
            ->when(
                $request->filled('classroom_id'),
                fn ($q) => $q->where('classroom_id', $request->classroom_id)
            )
            ->orderBy('due_date')
            ->paginate($request->integer('per_page', 20));

        return $this->paginatedResponse($assignments, $assignments->items());
    }

    public function byClassroom(Request $request, Classroom $classroom): JsonResponse
    {
        if ($request->user()->isStudent()) {
            $status = $this->portalService->getPortalStatus($classroom);
            if (! $status['is_open']) {
                return $this->forbiddenResponse($status['message']);
            }
        }

        $assignments = Assignment::query()
            ->with(['teacher.user', 'classroom'])
            ->where('classroom_id', $classroom->id)
            ->orderBy('due_date')
            ->paginate($request->integer('per_page', 20));

        return $this->paginatedResponse($assignments, $assignments->items());
    }

    public function store(StoreAssignmentRequest $request): JsonResponse
    {
        if (! $request->user()->teacher) {
            return $this->errorResponse('Profil guru tidak ditemukan.', 422);
        }

        $path = $request->hasFile('attachment')
            ? $request->file('attachment')->store('assignments', 'public')
            : null;

        $assignment = Assignment::create([
            'classroom_id'  => $request->classroom_id,
            'teacher_id'    => $request->user()->teacher->id,
            'title'         => $request->title,
            'instructions'  => $request->instructions,
            'file_path'     => $path,
            'due_date'      => $request->due_date,
        ]);

        return $this->createdResponse(
            $assignment->load(['teacher.user', 'classroom']),
            'Tugas berhasil dibuat.'
        );
    }

    public function show(Assignment $assignment): JsonResponse
    {
        if (! $this->canAccessClassroom(request()->user(), $assignment->classroom_id)) {
            return $this->forbiddenResponse('Anda tidak memiliki akses ke tugas ini.');
        }

        if (request()->user()->isStudent()) {
            $status = $this->portalService->getPortalStatus($assignment->classroom);
            if (! $status['is_open']) {
                return $this->forbiddenResponse($status['message']);
            }
        }

        return $this->successResponse(
            $assignment->load(['teacher.user', 'classroom', 'submissions.student.user'])
        );
    }

    public function download(Request $request, Assignment $assignment)
    {
        if (! $this->canAccessClassroom($request->user(), $assignment->classroom_id)) {
            return $this->forbiddenResponse('Anda tidak memiliki akses ke file tugas ini.');
        }

        if ($request->user()->isStudent()) {
            $status = $this->portalService->getPortalStatus($assignment->classroom);
            if (! $status['is_open']) {
                return $this->forbiddenResponse($status['message']);
            }
        }

        abort_unless($assignment->file_path, 404);
        abort_unless(Storage::disk('public')->exists($assignment->file_path), 404);

        return Storage::disk('public')->download($assignment->file_path);
    }

    public function destroy(Request $request, Assignment $assignment): JsonResponse
    {
        if (! $request->user()->isTeacher()) {
            return $this->forbiddenResponse('Hanya guru yang boleh menghapus tugas.');
        }

        if ($assignment->file_path && Storage::disk('public')->exists($assignment->file_path)) {
            Storage::disk('public')->delete($assignment->file_path);
        }

        $assignment->delete();

        return $this->successResponse(message: 'Tugas berhasil dihapus.');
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
