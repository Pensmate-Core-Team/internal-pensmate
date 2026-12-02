<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $attendanceCodesTable = Schema::hasTable('attedeance_codes')
            ? 'attedeance_codes'
            : 'attedeance_code';

        Schema::create("attedeance_anggota", function (Blueprint $table) use ($attendanceCodesTable){
            $table->id();
            $table->foreignId("attedance_code_id")
                ->nullable()
                ->constrained($attendanceCodesTable)
                ->nullOnDelete();
            $table->string('user_id');
            $table->foreign('user_id')
                ->references('nrp')
                ->on('data_anggota_pensmate')
                ->cascadeOnDelete();
            $table->string('code_used', 8)->nullable();
            $table->date("attedance_date");
            $table->timestamp("checked_in_at");
            $table->timestamps();
            $table->unique(['user_id', 'attedance_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
