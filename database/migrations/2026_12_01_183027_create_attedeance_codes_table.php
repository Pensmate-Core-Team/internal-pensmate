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
    if (! Schema::hasColumn('data_anggota_pensmate', 'role')) {
        Schema::table('data_anggota_pensmate', function (Blueprint $table) {
            $table->string('role')->default('user')->after('password');
        });
    }

    if (Schema::hasTable('attedance_code') && ! Schema::hasTable('attedeance_codes')) {
        Schema::rename('attedance_code', 'attedeance_codes');
    }
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('data_anggota_pensmate', 'role')) {
            Schema::table('data_anggota_pensmate', function (Blueprint $table) {
                $table->dropColumn('role');
            });
        }
    }
};
