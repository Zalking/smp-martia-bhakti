<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->uuid('schedule_id');
            $table->foreign('schedule_id')->references('id')->on('schedules')->cascadeOnDelete();
            $table->uuid('attendance_session_id');
            $table->foreign('attendance_session_id')->references('id')->on('attendance_sessions')->cascadeOnDelete();
            $table->enum('status', ['present', 'late', 'absent'])->default('present');
            $table->timestamp('attended_at');
            $table->ipAddress('scanned_from')->nullable();
            $table->timestamps();

            // Prevent duplicate attendance per session
            $table->unique(['user_id', 'attendance_session_id']);

            $table->index('attended_at');
            $table->index('schedule_id');
            $table->index('attendance_session_id');
            $table->index(['user_id', 'schedule_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};