<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('schedule_id');
            $table->foreign('schedule_id')->references('id')->on('schedules')->cascadeOnDelete();
            $table->uuid('created_by'); // teacher user_id
            $table->foreign('created_by')->references('id')->on('users');
            $table->timestamp('started_at');
            $table->timestamp('expired_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('schedule_id');
            $table->index('is_active');
            $table->index('expired_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_sessions');
    }
};