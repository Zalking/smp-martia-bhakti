<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreClassroomSubjectRequest;
use App\Http\Resources\ClassroomSubjectResource;
use App\Services\ClassroomService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClassroomSubjectController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly ClassroomService $classroomService) {}

    public function index(Request $request): JsonResponse
    {
        $classroomId = $request->query('classroom_id');
        $subjects = $classroomId
            ? $this->classroomService->getClassroomSubjects($classroomId)
            : \App\Models\ClassroomSubject::with(['classroom', 'subject', 'teacher.user'])->get();

        return $this->successResponse(ClassroomSubjectResource::collection($subjects));
    }

    public function store(StoreClassroomSubjectRequest $request): JsonResponse
    {
        $cs = $this->classroomService->assignSubject($request->validated());
        return $this->createdResponse(
            new ClassroomSubjectResource($cs->load(['classroom', 'subject', 'teacher.user'])),
            'Mata pelajaran berhasil ditugaskan.'
        );
    }

    public function destroy(string $id): JsonResponse
    {
        \App\Models\ClassroomSubject::findOrFail($id)->delete();
        return $this->successResponse(null, 'Penugasan dihapus.');
    }
}