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
            $table->uuid('student_id');
            $table->uuid('classroom_id');
            $table->date('attendance_date');
            $table->time('scan_time')->nullable();
            $table->enum('status', [
                'hadir',
                'terlambat',
                'izin',
                'sakit',
                'alpha',
                'berhalangan',
            ])->default('hadir');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->foreign('student_id')
                  ->references('id')
                  ->on('students')
                  ->cascadeOnDelete();

            $table->foreign('classroom_id')
                  ->references('id')
                  ->on('classrooms')
                  ->cascadeOnDelete();

            $table->unique(['student_id', 'attendance_date']);

            $table->index(['attendance_date', 'status']);
            $table->index(['classroom_id', 'attendance_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
