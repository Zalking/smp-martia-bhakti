<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\ClassroomSubject;
use Illuminate\Support\Facades\DB;

class ClassroomService
{
    public function assignSubject(string $classroomId, string $subjectId, string $teacherId): ClassroomSubject
    {
        $exists = ClassroomSubject::where('classroom_id', $classroomId)
            ->where('subject_id', $subjectId)
            ->exists();

        if ($exists) {
            throw new \RuntimeException('Mata pelajaran sudah ditugaskan di kelas ini.', 409);
        }

        return ClassroomSubject::create([
            'classroom_id' => $classroomId,
            'subject_id'   => $subjectId,
            'teacher_id'   => $teacherId,
        ]);
    }

    public function getStudentList(string $classroomId)
    {
        return Classroom::with(['students.user'])
            ->findOrFail($classroomId)
            ->students;
    }

    public function updateTeacher(string $classroomSubjectId, string $newTeacherId): ClassroomSubject
    {
        $cs = ClassroomSubject::findOrFail($classroomSubjectId);
        $cs->update(['teacher_id' => $newTeacherId]);

        return $cs;
    }
}