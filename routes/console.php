<?php

use Illuminate\Support\Facades\Schedule;
use App\Services\AttendanceService;

Schedule::call(function () {
    app(AttendanceService::class)
        ->recordAbsentStudents();
})
    ->weekdays()
    ->dailyAt(config('attendance.alpha_time', '06:31'))
    ->timezone(config('app.timezone', 'Asia/Jakarta'));
