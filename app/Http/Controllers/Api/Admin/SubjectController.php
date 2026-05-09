<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSubjectRequest;
use App\Http\Resources\SubjectResource;
use App\Models\Subject;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class SubjectController extends Controller
{
    use ApiResponse;

    public function index(): JsonResponse
    {
        return $this->successResponse(SubjectResource::collection(Subject::all()));
    }

    public function store(StoreSubjectRequest $request): JsonResponse
    {
        $subject = Subject::create($request->validated());
        return $this->createdResponse(new SubjectResource($subject), 'Mata pelajaran berhasil dibuat.');
    }

    public function show(string $id): JsonResponse
    {
        $subject = Subject::find($id);
        if (! $subject) return $this->notFoundResponse();
        return $this->successResponse(new SubjectResource($subject));
    }

    public function update(StoreSubjectRequest $request, string $id): JsonResponse
    {
        $subject = Subject::find($id);
        if (! $subject) return $this->notFoundResponse();
        $subject->update($request->validated());
        return $this->successResponse(new SubjectResource($subject->fresh()), 'Mata pelajaran diperbarui.');
    }

    public function destroy(string $id): JsonResponse
    {
        Subject::findOrFail($id)->delete();
        return $this->successResponse(null, 'Mata pelajaran dihapus.');
    }
}