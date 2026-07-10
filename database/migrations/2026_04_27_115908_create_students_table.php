<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {

            $table->uuid('id')->primary();

            $table->uuid('user_id')->unique();

            $table->uuid('classroom_id')->nullable();

            $table->string('nis')->unique();

            $table->unsignedInteger('student_number');

            $table->enum('gender', ['L', 'P']);

            $table->string('barcode')->unique();

            $table->string('photo')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->softDeletes();

            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->cascadeOnDelete();

            $table->foreign('classroom_id')
                  ->references('id')
                  ->on('classrooms')
                  ->nullOnDelete();

            $table->index('barcode');
            $table->index('nis');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};