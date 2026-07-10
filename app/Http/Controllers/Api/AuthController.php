<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\StudentResource;
use App\Http\Resources\TeacherResource;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use ApiResponse;

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::with(['student.user', 'student.classroom', 'teacher.user'])
            ->where('email', $request->email)
            ->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return $this->errorResponse('Email atau password salah.', 401);
        }

        if (! $user->is_active) {
            return $this->errorResponse('Akun Anda dinonaktifkan. Hubungi administrator.', 403);
        }

        // Hapus token lama
        $user->tokens()->delete();

        $abilities = match ($user->role) {
            'admin'   => ['admin:*', 'attendance:*', 'materials:*', 'assignments:*', 'signatures:*', 'profile:read', 'profile:write'],
            'teacher' => ['attendance:read', 'attendance:write', 'materials:read', 'materials:write', 'assignments:read', 'assignments:write', 'signatures:sign', 'profile:read', 'profile:write'],
            'student' => ['attendance:read', 'materials:read', 'assignments:read', 'assignments:submit', 'profile:read', 'profile:write'],
            default   => ['profile:read'],
        };

        $token = $user->createToken('auth_token', $abilities, now()->addDays(7))->plainTextToken;

        return $this->successResponse([
            'token'      => $token,
            'token_type' => 'Bearer',
            'expires_in' => now()->addDays(7)->toIso8601String(),
            'user'       => $this->buildUserPayload($user),
        ], 'Login berhasil');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['student.user', 'student.classroom', 'teacher.user']);

        return $this->successResponse($this->buildUserPayload($user));
    }

    private function buildUserPayload(User $user): array
    {
        return [
            'id'         => $user->id,
            'name'       => $user->name,
            'email'      => $user->email,
            'role'       => $user->role,
            'avatar_url' => $user->avatar_url,
            'is_active'  => $user->is_active,
            'profile'    => match ($user->role) {
                'student' => $user->student ? new StudentResource($user->student) : null,
                'teacher' => $user->teacher ? new TeacherResource($user->teacher) : null,
                default   => null,
            },
        ];
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->successResponse(message: 'Logout berhasil.');
    }

    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();

        if (! Hash::check($request->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Password lama tidak sesuai.'],
            ]);
        }

        $user->update(['password' => $request->password]);
        $user->tokens()->delete();

        return $this->successResponse(message: 'Password berhasil diubah. Silakan login kembali.');
    }

    public function updateAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $path = $request->file('avatar')->store('avatars', 'public');
        $user->update(['avatar' => $path]);

        return $this->successResponse(
            ['avatar_url' => asset('storage/' . $path)],
            'Foto profil berhasil diperbarui.'
        );
    }
}
