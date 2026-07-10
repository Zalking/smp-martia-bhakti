<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Material\StoreMaterialRequest;
use App\Models\Classroom;
use App\Models\Material;
use App\Models\Schedule;
use App\Services\ClassroomPortalService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MaterialController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ClassroomPortalService $portalService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $materials = Material::query()
            ->with(['teacher.user', 'classroom'])
            ->when(
                $request->filled('classroom_id'),
                fn ($q) => $q->where('classroom_id', $request->classroom_id)
            )
            ->latest()
            ->paginate($request->integer('per_page', 20));

        return $this->paginatedResponse($materials, $materials->items());
    }

    public function byClassroom(Request $request, Classroom $classroom): JsonResponse
    {
        if ($request->user()->isStudent()) {
            $status = $this->portalService->getPortalStatus($classroom);
            if (! $status['is_open']) {
                return $this->forbiddenResponse($status['message']);
            }
        }

        $materials = Material::query()
            ->with(['teacher.user', 'classroom'])
            ->where('classroom_id', $classroom->id)
            ->latest()
            ->paginate($request->integer('per_page', 20));

        return $this->paginatedResponse($materials, $materials->items());
    }

    public function store(StoreMaterialRequest $request): JsonResponse
    {
        if (! $request->user()->teacher) {
            return $this->errorResponse('Profil guru tidak ditemukan.', 422);
        }

        $path = $request->file('file')->store('materials', 'public');

        $material = Material::create([
            'classroom_id' => $request->classroom_id,
            'teacher_id'   => $request->user()->teacher->id,
            'title'        => $request->title,
            'description'  => $request->description,
            'file_path'    => $path,
        ]);

        return $this->createdResponse(
            $material->load(['teacher.user', 'classroom']),
            'Materi berhasil diunggah.'
        );
    }

    public function download(Request $request, Material $material)
    {
        $user = $request->user();

        if (! $this->canAccessClassroom($user, $material->classroom_id)) {
            return $this->forbiddenResponse('Anda tidak memiliki akses ke file materi ini.');
        }

        if ($user->isStudent()) {
            $status = $this->portalService->getPortalStatus($material->classroom);
            if (! $status['is_open']) {
                return $this->forbiddenResponse($status['message']);
            }
        }

        abort_unless(Storage::disk('public')->exists($material->file_path), 404);

        return Storage::disk('public')->download($material->file_path);
    }

    public function destroy(Request $request, Material $material): JsonResponse
    {
        if (! $request->user()->isTeacher()) {
            return $this->forbiddenResponse('Hanya guru yang boleh menghapus materi.');
        }

        if (Storage::disk('public')->exists($material->file_path)) {
            Storage::disk('public')->delete($material->file_path);
        }

        $material->delete();

        return $this->successResponse(message: 'Materi berhasil dihapus.');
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
