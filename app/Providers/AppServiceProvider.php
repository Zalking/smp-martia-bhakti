<?php

namespace App\Providers;

use App\Repositories\Eloquent\EloquentAssignmentRepository;
use App\Repositories\Eloquent\EloquentAttendanceRepository;
use App\Repositories\Eloquent\EloquentClassroomSubjectRepository;
use App\Repositories\Eloquent\EloquentDiscussionRepository;
use App\Repositories\Eloquent\EloquentMaterialRepository;
use App\Repositories\Interfaces\AssignmentRepositoryInterface;
use App\Repositories\Interfaces\AttendanceRepositoryInterface;
use App\Repositories\Interfaces\ClassroomSubjectRepositoryInterface;
use App\Repositories\Interfaces\DiscussionRepositoryInterface;
use App\Repositories\Interfaces\MaterialRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bind Repository Interfaces → Eloquent Implementations
        $this->app->bind(AttendanceRepositoryInterface::class,      EloquentAttendanceRepository::class);
        $this->app->bind(AssignmentRepositoryInterface::class,      EloquentAssignmentRepository::class);
        $this->app->bind(ClassroomSubjectRepositoryInterface::class, EloquentClassroomSubjectRepository::class);
        $this->app->bind(DiscussionRepositoryInterface::class,      EloquentDiscussionRepository::class);
        $this->app->bind(MaterialRepositoryInterface::class,        EloquentMaterialRepository::class);
    }

    public function boot(): void {}
}