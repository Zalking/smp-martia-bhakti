<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classrooms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('academic_year');
            $table->uuid('homeroom_teacher_id')->nullable();
            $table->timestamps();

            $table->index('homeroom_teacher_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classrooms');
    }
};
