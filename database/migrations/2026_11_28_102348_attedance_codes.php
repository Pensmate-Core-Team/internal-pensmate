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
        Schema::create('attedeance_codes', function (Blueprint $table){
            $table ->id();
            $table -> string('code',8)->unique();
            $table -> timestamp('expires_at')->nullable();
            $table -> boolean('is_active')->default(true);
            $table -> string('created_by')->nullable();
            $table -> timestamps();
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
