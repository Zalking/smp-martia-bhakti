<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreClassroomRequest;
use App\Models\Classroom;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class ClassroomController extends Controller
{
    use ApiResponse;

    public function index(): JsonResponse
    {
        $classrooms = Classroom::withCount('students')
            ->where('is_active', true)
            ->orderBy('grade')
            ->orderBy('name')
            ->get();

        return $this->successResponse($classrooms, 'Data kelas berhasil diambil.');
    }

    public function store(StoreClassroomRequest $request): JsonResponse
    {
        $classroom = Classroom::create($request->validated());

        return $this->successResponse($classroom, 'Kelas berhasil dibuat.', 201);
    }

    public function show(string $id): JsonResponse
    {
        $classroom = Classroom::with(['students.user', 'classroomSubjects.subject'])
            ->findOrFail($id);

        return $this->successResponse($classroom);
    }

    public function update(StoreClassroomRequest $request, string $id): JsonResponse
    {
        $classroom = Classroom::findOrFail($id);
        $classroom->update($request->validated());

        return $this->successResponse($classroom, 'Kelas berhasil diupdate.');
    }

    public function destroy(string $id): JsonResponse
    {
        Classroom::findOrFail($id)->delete();

        return $this->successResponse(null, 'Kelas berhasil dihapus.');
    }
}