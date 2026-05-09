<?php

namespace App\Http\Controllers\Api;

use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;

class StudentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $students = Student::with('todayAttendance')
            ->when($request->class_name, fn ($q) => $q->where('class_name', $request->class_name))
            ->when($request->search, fn ($q) => $q->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('nis', 'like', "%{$request->search}%");
            }))
            ->orderBy('class_name')->orderBy('name')
            ->paginate(30);
        return response()->json(['success' => true, 'data' => $students]);
    }

    public function store(Request $request): JsonResponse
    {
        $v = $request->validate([
            'name'         => ['required', 'string', 'max:100'],
            'nis'          => ['required', 'string', 'max:20', 'unique:students,nis'],
            'class_name'   => ['required', 'string', 'max:20'],
            'gender'       => ['required', 'in:male,female'],
            'email'        => ['nullable', 'email', 'unique:students,email'],
            'birth_date'   => ['nullable', 'date'],
            'parent_name'  => ['nullable', 'string'],
            'parent_phone' => ['nullable', 'string'],
            'address'      => ['nullable', 'string'],
        ]);
        $student = Student::create(array_merge($v, ['password' => Hash::make($v['nis'])]));
        return response()->json(['success' => true, 'message' => 'Siswa berhasil ditambahkan.', 'data' => $student], 201);
    }

    public function show(string $id): JsonResponse
    {
        $student = Student::with(['todayAttendance', 'dailyAttendances' => fn ($q) => $q->latest('attendance_date')->limit(30)])->findOrFail($id);
        return response()->json(['success' => true, 'data' => $student]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $student = Student::findOrFail($id);
        $v = $request->validate([
            'name'         => ['sometimes', 'string', 'max:100'],
            'class_name'   => ['sometimes', 'string', 'max:20'],
            'gender'       => ['sometimes', 'in:male,female'],
            'email'        => ['nullable', 'email', "unique:students,email,{$id}"],
            'birth_date'   => ['nullable', 'date'],
            'parent_name'  => ['nullable', 'string'],
            'parent_phone' => ['nullable', 'string'],
            'is_active'    => ['boolean'],
        ]);
        $student->update($v);
        return response()->json(['success' => true, 'message' => 'Data siswa diperbarui.', 'data' => $student->fresh()]);
    }

    public function destroy(string $id): JsonResponse
    {
        Student::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Siswa dihapus.']);
    }

    public function getQrData(string $id): JsonResponse
    {
        $student = Student::findOrFail($id);
        return response()->json(['success' => true, 'data' => [
            'qr_payload'   => $student->qr_code,
            'student_name' => $student->name,
            'nis'          => $student->nis,
            'class_name'   => $student->class_name,
            'photo_url'    => $student->photo_url,
        ]]);
    }

    public function regenerateQr(string $id): JsonResponse
    {
        $student = Student::findOrFail($id);
        $student->update(['qr_code' => Student::generateQrPayload($student->nis)]);
        return response()->json(['success' => true, 'message' => 'QR Code baru berhasil dibuat.', 'data' => ['qr_payload' => $student->qr_code]]);
    }
}