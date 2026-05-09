<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classroom_subjects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('classroom_id');
            $table->uuid('subject_id');
            $table->uuid('teacher_id');
            $table->string('academic_year', 9);
            $table->tinyInteger('semester');     // 1 | 2
            $table->timestamps();

            $table->foreign('classroom_id')->references('id')->on('classrooms')->onDelete('cascade');
            $table->foreign('subject_id')->references('id')->on('subjects')->onDelete('cascade');
            $table->foreign('teacher_id')->references('id')->on('teachers')->onDelete('cascade');

            $table->unique(['classroom_id', 'subject_id', 'academic_year', 'semester'], 'unique_classroom_subject');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classroom_subjects');
    }
};