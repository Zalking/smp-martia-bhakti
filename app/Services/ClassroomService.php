<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Student;
use App\Repositories\Interfaces\ClassroomRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClassroomService
{
    public function __construct(
        private readonly ClassroomRepositoryInterface $classroomRepo,
    ) {}

    public function create(array $data): Classroom
    {
        return $this->classroomRepo->create($data);
    }

    public function update(string $id, array $data): Classroom
    {
        return $this->classroomRepo->update($id, $data);
    }

    public function delete(string $id): bool
    {
        return DB::transaction(function () use ($id) {
            $classroom = Classroom::withCount(['students'])->findOrFail($id);

            if ($classroom->students_count > 0) {
                throw ValidationException::withMessages([
                    'classroom' => ['Tidak dapat menghapus kelas yang masih memiliki siswa.'],
                ]);
            }

            return $this->classroomRepo->delete($id);
        });
    }

    public function getStats(string $classroomId): array
    {
        $classroom = Classroom::withCount('students')->findOrFail($classroomId);
        $students  = Student::where('classroom_id', $classroomId)->get();

        return [
            'total_students'  => $students->count(),
            'male_students'   => $students->where('gender', 'L')->count(),
            'female_students' => $students->where('gender', 'P')->count(),
        ];
    }
}
