<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreStudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\Classroom; // <-- Wajib ditambahkan untuk memanggil nama kelas
use App\Models\Student;
use App\Models\User;
use App\Repositories\Interfaces\StudentRepositoryInterface;
use App\Services\BarcodeService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StudentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly StudentRepositoryInterface $studentRepo,
        private readonly BarcodeService            $barcodeService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->studentRepo->all(
            $request->only(['classroom_id', 'gender', 'search', 'per_page'])
        );

        return $this->paginatedResponse(
            $paginator,
            StudentResource::collection($paginator)
        );
    }

    public function show(string $id): JsonResponse
    {
        $student = $this->studentRepo->findById($id);

        if (! $student) {
            return $this->notFoundResponse('Siswa tidak ditemukan.');
        }

        return $this->successResponse(new StudentResource($student));
    }

    public function store(StoreStudentRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $user = User::create([
                'name'      => $request->name,
                'email'     => $request->email,
                'password'  => Hash::make($request->password),
                'role'      => 'student',
                'is_active' => $request->boolean('is_active', true),
            ]);

            $student = Student::create([
                'user_id'        => $user->id,
                'classroom_id'   => $request->classroom_id,
                'nis'            => $request->nis,
                'student_number' => $request->student_number,
                'gender'         => $request->gender,
                'barcode'        => 'temp', 
            ]);

            $classroom = Classroom::find($request->classroom_id);

            $barcode = $this->barcodeService->generate(
                $request->nis,
                $request->student_number,
                $classroom->name
            );

            $student->update(['barcode' => $barcode]);

            return $this->createdResponse(
                new StudentResource($student->load(['user', 'classroom'])),
                'Siswa berhasil ditambahkan.'
            );
        });
    }

    public function update(StoreStudentRequest $request, string $id): JsonResponse
    {
        return DB::transaction(function () use ($request, $id) {
            $student = Student::with('user')->findOrFail($id);

            $userUpdate = array_filter([
                'name'      => $request->name,
                'email'     => $request->email,
                'is_active' => $request->has('is_active')
                    ? $request->boolean('is_active')
                    : null,
            ], fn ($v) => ! is_null($v));

            if ($request->filled('password')) {
                $userUpdate['password'] = Hash::make($request->password);
            }

            $student->user->update($userUpdate);

            $studentUpdate = $request->only([
                'classroom_id',
                'nis',
                'student_number',
                'gender',
            ]);

            if (
                isset($studentUpdate['nis']) ||
                isset($studentUpdate['student_number']) ||
                isset($studentUpdate['classroom_id'])
            ) {
                $nis           = $studentUpdate['nis'] ?? $student->nis;
                $studentNumber = $studentUpdate['student_number'] ?? $student->student_number;
                $classroomId   = $studentUpdate['classroom_id'] ?? $student->classroom_id;
                
                $classroom     = Classroom::find($classroomId);
                $studentUpdate['barcode'] = $this->barcodeService->generate(
                    $nis,
                    $studentNumber,
                    $classroom->name
                );
            }

            $updated = $this->studentRepo->update($id, $studentUpdate);

            return $this->successResponse(
                new StudentResource($updated),
                'Data siswa berhasil diperbarui.'
            );
        });
    }

    public function destroy(string $id): JsonResponse
    {
        $this->studentRepo->delete($id);

        return $this->successResponse(message: 'Siswa berhasil dihapus.');
    }

    public function getBarcode(string $id): JsonResponse
    {
        $student = $this->studentRepo->findById($id);

        if (! $student) {
            return $this->notFoundResponse('Siswa tidak ditemukan.');
        }

        return $this->successResponse([
            'id'             => $student->id,
            'name'           => $student->user->name,
            'nis'            => $student->nis,
            'student_number' => $student->student_number,
            'classroom'      => $student->classroom?->name,
            'barcode'        => $student->barcode,
        ]);
    }

    public function validateBarcode(Request $request): JsonResponse
    {
        $request->validate(['barcode' => ['required', 'string']]);
        
        // Membersihkan bintang dari hasil scan (jika scan dilakukan di endpoint ini)
        $cleanBarcode = trim($request->barcode, '*');
        
        $student = $this->barcodeService->resolveStudent($cleanBarcode);

        if (! $student) {
            return $this->errorResponse('Barcode tidak valid atau siswa tidak aktif.', 404);
        }

        return $this->successResponse(
            new StudentResource($student),
            'Barcode valid.'
        );
    }
}