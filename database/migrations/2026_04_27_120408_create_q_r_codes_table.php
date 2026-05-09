<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qr_codes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('schedule_id');
            $table->foreign('schedule_id')->references('id')->on('schedules')->cascadeOnDelete();
            $table->uuid('attendance_session_id')->nullable();
            $table->foreign('attendance_session_id')->references('id')->on('attendance_sessions')->nullOnDelete();
            $table->text('payload');        // raw QR string
            $table->string('signature');    // HMAC signature
            $table->boolean('is_used')->default(false);
            $table->timestamp('expired_at');
            $table->timestamps();

            $table->index('schedule_id');
            $table->index('expired_at');
            $table->index('is_used');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_codes');
    }
};