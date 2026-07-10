<?php

namespace App\Providers;

use App\Repositories\Eloquent\EloquentAttendanceRepository;
use App\Repositories\Eloquent\EloquentClassroomRepository;
use App\Repositories\Eloquent\EloquentFemaleAttendanceRepository;
use App\Repositories\Eloquent\EloquentStudentRepository;
use App\Repositories\Eloquent\EloquentTeacherRepository;
use App\Repositories\Eloquent\EloquentTeacherSignatureRepository;
use App\Repositories\Interfaces\AttendanceRepositoryInterface;
use App\Repositories\Interfaces\ClassroomRepositoryInterface;
use App\Repositories\Interfaces\FemaleAttendanceRepositoryInterface;
use App\Repositories\Interfaces\StudentRepositoryInterface;
use App\Repositories\Interfaces\TeacherRepositoryInterface;
use App\Repositories\Interfaces\TeacherSignatureRepositoryInterface;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Repository bindings
        $this->app->bind(AttendanceRepositoryInterface::class,      EloquentAttendanceRepository::class);
        $this->app->bind(StudentRepositoryInterface::class,         EloquentStudentRepository::class);
        $this->app->bind(TeacherRepositoryInterface::class,         EloquentTeacherRepository::class);
        $this->app->bind(ClassroomRepositoryInterface::class,       EloquentClassroomRepository::class);
        $this->app->bind(FemaleAttendanceRepositoryInterface::class, EloquentFemaleAttendanceRepository::class);
        $this->app->bind(TeacherSignatureRepositoryInterface::class, EloquentTeacherSignatureRepository::class);
    }

    public function boot(): void
    {
        \Carbon\Carbon::setLocale('id');

        RateLimiter::for('login', function (Request $request) {
            $email = (string) $request->input('email');

            return [
                Limit::perMinute(5)->by($email . '|' . $request->ip()),
            ];
        });
    }
}
