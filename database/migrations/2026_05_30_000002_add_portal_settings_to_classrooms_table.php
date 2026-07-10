<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classrooms', function (Blueprint $table) {
            $table->enum('portal_mode', ['auto', 'open', 'closed'])->default('auto')->after('homeroom_teacher_id');
            $table->text('portal_closed_note')->nullable()->after('portal_mode');
            $table->timestamp('portal_closed_at')->nullable()->after('portal_closed_note');
            $table->uuid('portal_closed_by')->nullable()->after('portal_closed_at');
        });
    }

    public function down(): void
    {
        Schema::table('classrooms', function (Blueprint $table) {
            $table->dropColumn([
                'portal_mode',
                'portal_closed_note',
                'portal_closed_at',
                'portal_closed_by',
            ]);
        });
    }
};
