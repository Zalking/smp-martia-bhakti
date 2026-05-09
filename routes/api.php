<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\QrScanController;
use App\Http\Controllers\Api\Admin\ClassroomController;
use App\Http\Controllers\Api\Admin\ReportController;
use App\Http\Controllers\Api\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Student\AttendanceController as StudentAttendanceController;
use App\Http\Controllers\Api\Student\DashboardController;
use App\Http\Controllers\Api\Student\ScheduleController as StudentScheduleController;
use App\Http\Controllers\Api\Teacher\AttendanceController as TeacherAttendanceController;
use App\Http\Controllers\Api\Teacher\QRGeneratorController;
use Illuminate\Support\Facades\Route;

// ── Public ────────────────────────────────────────────────────────────
Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// ── Authenticated ─────────────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me',     [AuthController::class, 'me']);

    // ── Student ───────────────────────────────────────────────────────
    Route::middleware('role:student')
        ->prefix('student')
        ->group(function () {
            Route::get('dashboard',            [DashboardController::class, 'index']);
            Route::get('schedules',            [StudentScheduleController::class, 'index']);
            Route::get('attendances',          [StudentAttendanceController::class, 'history']);
            Route::get('attendances/summary',  [StudentAttendanceController::class, 'summary']);
        });

    // Scan QR (student, rate limited)
    Route::middleware(['role:student', 'throttle:10,1'])
        ->post('attendance/scan', [QrScanController::class, 'scan']);

    // ── Teacher ───────────────────────────────────────────────────────
    Route::middleware('role:teacher')
        ->prefix('teacher')
        ->group(function () {
            Route::post('qr/generate',                   [QRGeneratorController::class, 'generate']);
            Route::get('attendance/sessions',            [TeacherAttendanceController::class, 'sessions']);
            Route::get('attendance/sessions/{id}',       [TeacherAttendanceController::class, 'sessionDetail']);
            Route::patch('attendance/sessions/{id}/close', [TeacherAttendanceController::class, 'closeSession']);
        });

    // ── Admin ─────────────────────────────────────────────────────────
    Route::middleware('role:admin')
        ->prefix('admin')
        ->group(function () {
            // Users
            Route::apiResource('users', UserController::class);

            // Classrooms
            Route::apiResource('classrooms', ClassroomController::class);

            // Schedules
            Route::apiResource('schedules', AdminScheduleController::class)->except('show');

            // Reports
            Route::get('reports/class',           [ReportController::class, 'byClass']);
            Route::get('reports/student/{userId}', [ReportController::class, 'byStudent']);
            Route::get('reports/export',          [ReportController::class, 'export']);
        });
});