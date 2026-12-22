<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('action', 64)->index();
            $table->string('auditable_type', 64);
            $table->unsignedBigInteger('auditable_id');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['auditable_type', 'auditable_id']);
        });

        Schema::create('point_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('source_type', 32);
            $table->unsignedSmallInteger('points');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('point_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('point_rule_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('corrects_id')->nullable()->constrained('point_transactions')->restrictOnDelete();
            $table->string('kind', 16);
            $table->integer('amount');
            // Copies, so renamed rules, edited content, or a division move never rewrite old rows.
            $table->string('activity', 120);
            $table->string('source_type', 32);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('source_label');
            $table->string('division')->nullable()->index();
            $table->foreignId('verified_by')->constrained('users')->restrictOnDelete();
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['user_id', 'source_type', 'source_id', 'point_rule_id'], 'point_transactions_source_unique');
        });

        Schema::create('point_correction_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('point_transaction_id')->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->text('reason');
            $table->string('status', 16)->default('submitted')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('decision_reason')->nullable();
            $table->foreignId('result_transaction_id')->nullable()->constrained('point_transactions')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('point_transactions')->exists() || DB::table('audit_logs')->exists()) {
            throw new RuntimeException('Ekspor buku besar poin dan log audit sebelum rollback; migration tidak akan membuang riwayat.');
        }
        Schema::dropIfExists('point_correction_requests');
        Schema::dropIfExists('point_transactions');
        Schema::dropIfExists('point_rules');
        Schema::dropIfExists('audit_logs');
    }
};
