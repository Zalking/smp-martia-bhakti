<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreTeacherRequest;
use App\Http\Resources\TeacherResource;
use App\Models\Schedule;
use App\Models\Teacher;
use App\Models\User;
use App\Repositories\Interfaces\TeacherRepositoryInterface;
use App\Services\ClassroomPortalService;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TeacherController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly TeacherRepositoryInterface $teacherRepo,
        private readonly ClassroomPortalService $portalService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->teacherRepo->all(
            $request->only(['search', 'per_page'])
        );

        return $this->paginatedResponse(
            $paginator,
            TeacherResource::collection($paginator)
        );
    }

    public function show(string $id): JsonResponse
    {
        $teacher = $this->teacherRepo->findById($id);

        if (! $teacher) {
            return $this->notFoundResponse('Guru tidak ditemukan.');
        }

        return $this->successResponse(new TeacherResource($teacher));
    }

    public function store(StoreTeacherRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $user = User::create([
                'name'      => $request->name,
                'email'     => $request->email,
                'password'  => Hash::make($request->password),
                'role'      => 'teacher',
                'is_active' => $request->boolean('is_active', true),
            ]);

            $teacher = $this->teacherRepo->create([
                'user_id' => $user->id,
                'nip'     => $request->nip,
                'gender'  => $request->gender,
                'phone'   => $request->phone,
                'address' => $request->address,
            ]);

            return $this->createdResponse(
                new TeacherResource($teacher->load(['user', 'classrooms'])),
                'Guru berhasil ditambahkan.'
            );
        });
    }

    public function update(StoreTeacherRequest $request, string $id): JsonResponse
    {
        return DB::transaction(function () use ($request, $id) {
            $teacher = Teacher::with('user')->findOrFail($id);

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

            $teacher->user->update($userUpdate);

            $updated = $this->teacherRepo->update($id, $request->only([
                'nip', 'gender', 'phone', 'address',
            ]));

            return $this->successResponse(
                new TeacherResource($updated),
                'Data guru berhasil diperbarui.'
            );
        });
    }

    public function destroy(string $id): JsonResponse
    {
        $this->teacherRepo->delete($id);

        return $this->successResponse(message: 'Guru berhasil dihapus.');
    }

    public function mySchedules(Request $request): JsonResponse
    {
        $user = $request->user();
        $teacherId = $user?->teacher?->id;

        if (! $teacherId) {
            return $this->forbiddenResponse('Profil guru tidak ditemukan.');
        }

        $timezone = 'Asia/Jakarta';
        $day = $request->string('day')->toString();

        if ($day === '') {
            $day = $this->getIndonesianDayName(Carbon::now($timezone)->dayOfWeekIso);
        }

        $todaySchedules = Schedule::query()
            ->with(['classroom', 'teacher.user'])
            ->where('teacher_id', $teacherId)
            ->where('day', $day)
            ->orderBy('start_time')
            ->get();

        $weeklySchedules = Schedule::query()
            ->with(['classroom', 'teacher.user'])
            ->where('teacher_id', $teacherId)
            ->orderByRaw("
                CASE day
                    WHEN 'Senin' THEN 1
                    WHEN 'Selasa' THEN 2
                    WHEN 'Rabu' THEN 3
                    WHEN 'Kamis' THEN 4
                    WHEN 'Jumat' THEN 5
                    WHEN 'Sabtu' THEN 6
                    WHEN 'Minggu' THEN 7
                END
            ")
            ->orderBy('start_time')
            ->get();

        $classrooms = $weeklySchedules
            ->groupBy('classroom_id')
            ->map(function ($items) {
                $first = $items->first();
                $classroom = $first?->classroom;

                if (! $classroom) {
                    return null;
                }

                return [
                    'classroom_id' => $classroom->id,
                    'classroom_name' => $classroom->name,
                    'academic_year' => $classroom->academic_year,
                    'subjects' => $items->pluck('subject_name')->unique()->values()->all(),
                ];
            })
            ->filter()
            ->values()
            ->all();

        $now = Carbon::now($timezone)->format('H:i:s');

        $todayData = $todaySchedules->map(function ($schedule) use ($day, $now) {
            $portal = $this->portalService->getPortalStatus($schedule->classroom);

            return [
                'id' => $schedule->id,
                'day' => $day,
                'subject_name' => $schedule->subject_name,
                'start_time' => $schedule->start_time,
                'end_time' => $schedule->end_time,
                'is_current' => $schedule->start_time <= $now && $schedule->end_time >= $now,
                'classroom' => [
                    'id' => $schedule->classroom?->id,
                    'name' => $schedule->classroom?->name,
                ],
                'portal' => $portal,
            ];
        })->values();

        $weeklyData = $weeklySchedules->map(function ($schedule) use ($now) {
            $portal = $this->portalService->getPortalStatus($schedule->classroom);

            return [
                'id' => $schedule->id,
                'day' => $schedule->day,
                'subject_name' => $schedule->subject_name,
                'start_time' => $schedule->start_time,
                'end_time' => $schedule->end_time,
                'is_current' => $schedule->start_time <= $now && $schedule->end_time >= $now,
                'classroom' => [
                    'id' => $schedule->classroom?->id,
                    'name' => $schedule->classroom?->name,
                ],
                'portal' => $portal,
            ];
        })->values();

        return $this->successResponse([
            'teacher' => [
                'id' => $teacherId,
                'name' => $user->name,
            ],
            'day' => $day,
            'today_schedules' => $todayData,
            'weekly_schedules' => $weeklyData,
            'classrooms' => $classrooms,
        ]);
    }

    private function getIndonesianDayName(int $dayOfWeekIso): string
    {
        return match ($dayOfWeekIso) {
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            default => 'Minggu',
        };
    }
}
