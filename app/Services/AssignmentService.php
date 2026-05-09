<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Repositories\Interfaces\AssignmentRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AssignmentService
{
    public function __construct(
        private readonly AssignmentRepositoryInterface $assignmentRepository,
        private readonly FileUploadService             $fileUploadService,
    ) {}

    public function create(array $data, ?UploadedFile $file = null): Assignment
    {
        if ($file) {
            $data['attachment_path'] = $this->fileUploadService->upload($file, 'assignments');
        }

        return $this->assignmentRepository->create($data);
    }

    public function submit(string $assignmentId, string $studentId, array $data, ?UploadedFile $file = null): AssignmentSubmission
    {
        $assignment = Assignment::findOrFail($assignmentId);

        if ($assignment->isOverdue()) {
            throw new RuntimeException('Batas waktu pengumpulan tugas sudah lewat.', 422);
        }

        $existing = AssignmentSubmission::where('assignment_id', $assignmentId)
            ->where('student_id', $studentId)
            ->first();

        if ($existing) {
            throw new RuntimeException('Anda sudah mengumpulkan tugas ini.', 409);
        }

        if ($file) {
            $data['attachment_path'] = $this->fileUploadService->upload($file, 'submissions');
        }

        return DB::transaction(fn () => $this->assignmentRepository->createSubmission([
            ...$data,
            'assignment_id' => $assignmentId,
            'student_id'    => $studentId,
            'submitted_at'  => now(),
        ]));
    }

    public function grade(string $submissionId, float $score, ?string $feedback = null): AssignmentSubmission
    {
        $submission = AssignmentSubmission::findOrFail($submissionId);

        $submission->update([
            'score'     => $score,
            'feedback'  => $feedback,
            'graded_at' => now(),
        ]);

        return $submission;
    }
}