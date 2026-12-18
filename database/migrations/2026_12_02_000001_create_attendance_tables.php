<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 8)->unique();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('expires_at');
            $table->timestamp('closed_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('attendance_check_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_session_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->timestamp('created_at');
            $table->unique(['attendance_session_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_check_ins');
        Schema::dropIfExists('attendance_sessions');
    }
};
