<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $users = User::with(['student.classroom', 'teacher'])
            ->when($request->role, fn($q) => $q->where('role', $request->role))
            ->when($request->search, fn($q) => $q->where('name', 'like', "%{$request->search}%"))
            ->paginate(20);

        return $this->successResponse($users, 'Data user berhasil diambil.');
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $user = User::create([
                'name'      => $request->name,
                'email'     => $request->email,
                'password'  => Hash::make($request->password),
                'role'      => $request->role,
                'is_active' => true,
            ]);

            if ($request->role === 'student') {
                Student::create([
                    'user_id'      => $user->id,
                    'classroom_id' => $request->classroom_id,
                    'nis'          => $request->nis,
                    'nisn'         => $request->nisn,
                    'gender'       => $request->gender,
                    'birth_date'   => $request->birth_date,
                    'parent_name'  => $request->parent_name,
                    'parent_phone' => $request->parent_phone,
                ]);
            } elseif ($request->role === 'teacher') {
                Teacher::create([
                    'user_id'         => $user->id,
                    'nip'             => $request->nip,
                    'gender'          => $request->gender,
                    'specialization'  => $request->specialization,
                    'phone'           => $request->phone,
                ]);
            }

            return $this->successResponse(
                $user->load(['student', 'teacher']),
                'User berhasil dibuat.',
                201
            );
        });
    }

    public function show(string $id): JsonResponse
    {
        $user = User::with(['student.classroom', 'teacher'])->findOrFail($id);

        return $this->successResponse($user);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $user->update($request->only(['name', 'email', 'is_active']));

        if ($request->password) {
            $user->update(['password' => Hash::make($request->password)]);
        }

        return $this->successResponse($user, 'User berhasil diupdate.');
    }

    public function destroy(string $id): JsonResponse
    {
        User::findOrFail($id)->delete();

        return $this->successResponse(null, 'User berhasil dihapus.');
    }
}