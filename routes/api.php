<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AssignmentController;
use App\Http\Controllers\Api\AssignmentSubmissionController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\FemaleAttendanceController;
use App\Http\Controllers\Api\MaterialController;
use App\Http\Controllers\Api\TeacherSignatureController;
use App\Http\Controllers\Api\ClassroomController;
use App\Http\Controllers\Api\TeacherController;
use App\Http\Controllers\Api\DispositionController;

Route::prefix('auth')->group(function () {

    Route::post('/login', [
        AuthController::class,
        'login'
    ])->middleware('throttle:login');

    Route::middleware('auth:sanctum')
        ->group(function () {

            Route::post('/logout', [
                AuthController::class,
                'logout'
            ]);

            Route::get('/me', [
                AuthController::class,
                'me'
            ]);

            Route::post('/change-password', [
                AuthController::class,
                'changePassword'
            ]);
        });
});


Route::prefix('attendance')
    ->middleware(['auth:sanctum', 'role:admin,teacher'])
    ->group(function () {

        Route::post('/scan', [
            AttendanceController::class,
            'scan'
        ]);

        Route::post('/manual', [
            AttendanceController::class,
            'manual'
        ]);

        Route::get('/today', [
            AttendanceController::class,
            'today'
        ]);

        Route::get('/daily', [
            AttendanceController::class,
            'daily'
        ]);

        Route::get('/range', [
            AttendanceController::class,
            'range'
        ]);

        Route::get('/monthly/{classroom}/{month}/{year}', [
            ReportController::class,
            'monthly'
        ]);

        Route::patch('/{id}', [
            AttendanceController::class,
            'update'
        ]);

        Route::get('/{id}', [
            AttendanceController::class,
            'show'
        ]);
    });

Route::middleware('auth:sanctum')
    ->group(function () {

        Route::get('/students', [
            StudentController::class,
            'index'
        ]);

        Route::get('/students/{id}', [
            StudentController::class,
            'show'
        ]);

        Route::get('/teachers/me/schedules', [
            TeacherController::class,
            'mySchedules'
        ])->middleware('role:teacher');
    });

Route::post('/female-attendance', [
    FemaleAttendanceController::class,
    'store'
])->middleware(['auth:sanctum', 'role:admin,teacher']);

Route::middleware('auth:sanctum')
    ->group(function () {
        Route::get('/classrooms', [
            ClassroomController::class,
            'index'
        ]);

        Route::get('/classrooms/{id}', [
            ClassroomController::class,
            'show'
        ]);

        Route::get('/classrooms/{classroom}/portal-status', [
            ClassroomController::class,
            'portalStatus'
        ]);

        Route::patch('/classrooms/{classroom}/portal-status', [
            ClassroomController::class,
            'updatePortalStatus'
        ])->middleware('role:teacher');

        Route::get('/materials', [
            MaterialController::class,
            'index'
        ]);

        Route::get('/classrooms/{classroom}/materials', [
            MaterialController::class,
            'byClassroom'
        ]);

        Route::post('/materials', [
            MaterialController::class,
            'store'
        ])->middleware('role:teacher');

        Route::get('/materials/{material}/download', [
            MaterialController::class,
            'download'
        ]);

        Route::delete('/materials/{material}', [
            MaterialController::class,
            'destroy'
        ])->middleware('role:teacher');

        Route::get('/assignments', [
            AssignmentController::class,
            'index'
        ]);

        Route::get('/classrooms/{classroom}/assignments', [
            AssignmentController::class,
            'byClassroom'
        ]);

        Route::post('/assignments', [
            AssignmentController::class,
            'store'
        ])->middleware('role:teacher');

        Route::get('/assignments/{assignment}', [
            AssignmentController::class,
            'show'
        ]);

        Route::get('/assignments/{assignment}/download', [
            AssignmentController::class,
            'download'
        ]);

        Route::delete('/assignments/{assignment}', [
            AssignmentController::class,
            'destroy'
        ])->middleware('role:teacher');

        Route::post('/assignments/{assignment}/submissions', [
            AssignmentSubmissionController::class,
            'store'
        ])->middleware('role:student');

        Route::get('/submissions/{submission}/download', [
            AssignmentSubmissionController::class,
            'download'
        ]);
    });

Route::middleware(['auth:sanctum', 'role:admin'])
    ->group(function () {
        Route::post('/classrooms', [
            ClassroomController::class,
            'store'
        ]);

        Route::put('/classrooms/{id}', [
            ClassroomController::class,
            'update'
        ]);

        Route::delete('/classrooms/{id}', [
            ClassroomController::class,
            'destroy'
        ]);

        Route::get('/classrooms/{id}/students', [
            ClassroomController::class,
            'students'
        ]);

        Route::get('/teachers', [
            TeacherController::class,
            'index'
        ]);

        Route::post('/teachers', [
            TeacherController::class,
            'store'
        ]);

        Route::get('/teachers/{id}', [
            TeacherController::class,
            'show'
        ]);

        Route::put('/teachers/{id}', [
            TeacherController::class,
            'update'
        ]);

        Route::delete('/teachers/{id}', [
            TeacherController::class,
            'destroy'
        ]);
    });


Route::prefix('reports')
    ->middleware(['auth:sanctum', 'role:admin,teacher'])
    ->group(function () {
        Route::get('/dashboard', [
            ReportController::class,
            'dashboard'
        ]);

        Route::get('/monthly', [
            ReportController::class,
            'monthly'
        ]);

        Route::get('/monthly/pdf', [
            ReportController::class,
            'exportMonthlyPdf'
        ]);

        Route::get('/monthly/excel', [
            ReportController::class,
            'exportMonthlyExcel'
        ]);

        Route::get('/daily/pdf', [
            ReportController::class,
            'exportDailyPdf'
        ]);

        Route::get('/student/{id}', [
            ReportController::class,
            'studentReport'
        ]);
    });
Route::prefix('signatures')
    ->middleware('auth:sanctum')
    ->group(function () {
        Route::get('/', [
            TeacherSignatureController::class,
            'index'
        ]);

        Route::post('/draft', [
            TeacherSignatureController::class,
            'storeDraft'
        ])->middleware('role:admin');

        Route::post('/{id}/sign', [
            TeacherSignatureController::class,
            'signReport'
        ])->middleware('role:teacher');
    });

Route::prefix('dispositions')
    ->middleware('auth:sanctum')
    ->group(function () {
        Route::get('/', [
            DispositionController::class,
            'index'
        ]);

        Route::get('/{id}', [
            DispositionController::class,
            'show'
        ]);

        Route::get('/{id}/draft/download', [
            DispositionController::class,
            'downloadDraft'
        ]);

        Route::get('/{dispositionId}/recipients/{recipientId}/signed/download', [
            DispositionController::class,
            'downloadSigned'
        ]);

        Route::post('/', [
            DispositionController::class,
            'store'
        ])->middleware('role:admin');

        Route::post('/{id}/resend', [
            DispositionController::class,
            'resend'
        ])->middleware('role:admin');

        Route::post('/{id}/archive', [
            DispositionController::class,
            'archive'
        ])->middleware('role:admin');

        Route::post('/{dispositionId}/recipients/{recipientId}/submit-signed', [
            DispositionController::class,
            'submitSigned'
        ])->middleware('role:teacher');
    });
