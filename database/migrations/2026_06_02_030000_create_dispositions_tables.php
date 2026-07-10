<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispositions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('created_by');
            $table->string('title');
            $table->text('description')->nullable();
            $table->integer('month')->nullable();
            $table->integer('year')->nullable();
            $table->string('status')->default('assigned');
            $table->string('draft_file_path');
            $table->unsignedInteger('resend_count')->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->uuid('archived_by')->nullable();
            $table->timestamps();

            $table->foreign('created_by')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('archived_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('disposition_recipients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('disposition_id');
            $table->uuid('teacher_id');
            $table->uuid('classroom_id');
            $table->string('status')->default('assigned');
            $table->string('signed_file_path')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->foreign('disposition_id')->references('id')->on('dispositions')->cascadeOnDelete();
            $table->foreign('teacher_id')->references('id')->on('teachers')->cascadeOnDelete();
            $table->foreign('classroom_id')->references('id')->on('classrooms')->cascadeOnDelete();

            $table->unique(['disposition_id', 'teacher_id', 'classroom_id'], 'uniq_disposition_teacher_classroom');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disposition_recipients');
        Schema::dropIfExists('dispositions');
    }
};

