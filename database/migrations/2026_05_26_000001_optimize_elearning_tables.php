<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materials', function (Blueprint $table) {
            $table->index(['classroom_id', 'created_at'], 'materials_classroom_created_idx');
            $table->index(['teacher_id', 'created_at'], 'materials_teacher_created_idx');
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->index(['classroom_id', 'due_date'], 'assignments_classroom_due_idx');
            $table->index(['teacher_id', 'due_date'], 'assignments_teacher_due_idx');
        });

        Schema::table('assignment_submissions', function (Blueprint $table) {
            $table->enum('status', ['submitted', 'graded', 'late'])
                ->default('submitted')
                ->after('file_path');
            $table->index(['student_id', 'submitted_at'], 'submissions_student_submitted_idx');
            $table->index(['assignment_id', 'status'], 'submissions_assignment_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('assignment_submissions', function (Blueprint $table) {
            $table->dropIndex('submissions_assignment_status_idx');
            $table->dropIndex('submissions_student_submitted_idx');
            $table->dropColumn('status');
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->dropIndex('assignments_teacher_due_idx');
            $table->dropIndex('assignments_classroom_due_idx');
        });

        Schema::table('materials', function (Blueprint $table) {
            $table->dropIndex('materials_teacher_created_idx');
            $table->dropIndex('materials_classroom_created_idx');
        });
    }
};
