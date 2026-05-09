<?php

namespace App\Repositories\Eloquent;

use App\Models\Material;
use App\Repositories\Interfaces\MaterialRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentMaterialRepository implements MaterialRepositoryInterface
{
    public function findById(string $id): ?Material
    {
        return Material::with('classroomSubject.subject')->find($id);
    }

    public function getByClassroomSubject(string $classroomSubjectId): Collection
    {
        return Material::where('classroom_subject_id', $classroomSubjectId)
                       ->whereNotNull('published_at')
                       ->where('published_at', '<=', now())
                       ->latest('published_at')
                       ->get();
    }

    public function create(array $data): Material
    {
        return Material::create($data);
    }

    public function update(Material $material, array $data): Material
    {
        $material->update($data);
        return $material->fresh();
    }

    public function delete(Material $material): bool
    {
        return $material->delete();
    }
}