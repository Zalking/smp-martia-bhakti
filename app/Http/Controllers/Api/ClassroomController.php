<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Classroom\StoreClassroomRequest;
use App\Http\Requests\Classroom\UpdatePortalStatusRequest;
use App\Http\Resources\ClassroomResource;
use App\Http\Resources\StudentResource;
use App\Models\Classroom;
use App\Repositories\Interfaces\ClassroomRepositoryInterface;
use App\Repositories\Interfaces\StudentRepositoryInterface;
use App\Services\ClassroomService;
use App\Services\ClassroomPortalService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClassroomController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ClassroomRepositoryInterface $classroomRepo,
        private readonly StudentRepositoryInterface   $studentRepo,
        private readonly ClassroomService             $classroomService,
        private readonly ClassroomPortalService       $portalService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $teacherId = $user->isTeacher() ? $user->teacher?->id : null;

        $classrooms = $this->classroomRepo->all($teacherId);

        if ($teacherId) {
            $classrooms->each(function ($classroom) use ($teacherId) {
                $classroom->setRelation(
                    'schedules',
                    $classroom->schedules->where('teacher_id', $teacherId)->values()
                );
            });
        }

        return $this->successResponse(
            ClassroomResource::collection($classrooms)
        );
    }

    public function show(string $id): JsonResponse
    {
        $classroom = $this->classroomRepo->findById($id);

        if (! $classroom) {
            return $this->notFoundResponse('Kelas tidak ditemukan.');
        }

        $stats = $this->classroomService->getStats($id);

        return $this->successResponse([
            'classroom' => new ClassroomResource($classroom),
            'stats'     => $stats,
        ]);
    }

    public function store(StoreClassroomRequest $request): JsonResponse
    {
        $classroom = $this->classroomService->create($request->validated());

        return $this->createdResponse(
            new ClassroomResource($classroom->load('homeroomTeacher.user')),
            'Kelas berhasil ditambahkan.'
        );
    }

    public function update(StoreClassroomRequest $request, string $id): JsonResponse
    {
        $classroom = $this->classroomService->update($id, $request->validated());

        return $this->successResponse(
            new ClassroomResource($classroom),
            'Kelas berhasil diperbarui.'
        );
    }

    public function destroy(string $id): JsonResponse
    {
        $this->classroomService->delete($id);

        return $this->successResponse(message: 'Kelas berhasil dihapus.');
    }

    public function students(string $id): JsonResponse
    {
        $students = $this->studentRepo->getByClassroom($id);

        return $this->successResponse(
            StudentResource::collection($students)
        );
    }

    public function portalStatus(Request $request, Classroom $classroom): JsonResponse
    {
        $status = $this->portalService->getPortalStatus($classroom);

        return $this->successResponse([
            'classroom_id' => $classroom->id,
            'classroom_name' => $classroom->name,
            'portal' => $status,
        ]);
    }

    public function updatePortalStatus(UpdatePortalStatusRequest $request, Classroom $classroom): JsonResponse
    {
        $teacherId = $request->user()->teacher?->id;

        if (! $teacherId || $classroom->homeroom_teacher_id !== $teacherId) {
            return $this->forbiddenResponse('Hanya wali kelas yang dapat membuka/menutup portal kelas ini.');
        }

        $mode = $request->string('mode')->toString();

        $classroom->update([
            'portal_mode' => $mode,
            'portal_closed_note' => $mode === 'closed' ? $request->input('note') : null,
            'portal_closed_at' => $mode === 'closed' ? now('Asia/Jakarta') : null,
            'portal_closed_by' => $mode === 'closed' ? $request->user()->id : null,
        ]);

        $status = $this->portalService->getPortalStatus($classroom->fresh());

        return $this->successResponse([
            'classroom_id' => $classroom->id,
            'portal' => $status,
        ], 'Status portal kelas berhasil diperbarui.');
    }
}
