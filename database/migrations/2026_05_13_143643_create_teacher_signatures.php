<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_signatures', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('teacher_id')->nullable();
            $table->uuid('classroom_id');
            $table->integer('month');
            $table->integer('year');
            $table->string('status')->default('pending');
            $table->string('signature_hash')->nullable()->unique(); 
            $table->json('summary_data')->nullable(); 
            $table->string('pdf_path')->nullable(); 
            $table->timestamps();

            $table->foreign('teacher_id')->references('id')->on('teachers')->nullOnDelete();
            $table->foreign('classroom_id')->references('id')->on('classrooms')->cascadeOnDelete();

            $table->unique(['classroom_id', 'month', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_signatures');
    }
};