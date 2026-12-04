<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('explanations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_record_id')->constrained('shift_records')->cascadeOnDelete();
            $table->string('status', 20)->default('pending')->index(); // draft, pending, rejected, approved, withdrawn, expired
            $table->unsignedInteger('current_round')->default(1);
            $table->string('requested_code', 20);
            $table->char('group_key', 26)->nullable()->index(); // ULID gom cac o gui cung luc
            $table->text('hr_internal_note')->nullable();
            // ADR-005: Khoa cung toi da 1 giai trinh dang mo / 1 o (MariaDB 10.4+ / MySQL 8 / SQLite)
            // Khi mo (draft/pending/rejected): open_lock_key = shift_record_id; khi dong: NULL
            $table->unsignedBigInteger('open_lock_key')->nullable()->unique('uq_explanation_open_cell');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index(['status', 'updated_at'], 'idx_explanations_status_updated');
        });

        Schema::create('explanation_rounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('explanation_id')->constrained('explanations')->cascadeOnDelete();
            $table->unsignedInteger('round_no');
            $table->string('requested_code', 20);
            $table->text('reason');
            $table->foreignId('submitted_by')->constrained('users');
            $table->dateTime('submitted_at');
            $table->string('decision', 20)->default('pending')->index(); // pending, approved, rejected
            $table->text('decision_reason')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();

            $table->unique(['explanation_id', 'round_no'], 'uq_explanation_round_no');
        });

        Schema::create('evidence_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('round_id')->constrained('explanation_rounds')->cascadeOnDelete();
            $table->string('path', 500);
            $table->string('thumb_path', 500);
            $table->string('original_name', 255)->nullable();
            $table->unsignedInteger('original_size')->default(0);
            $table->unsignedInteger('stored_size')->default(0);
            $table->string('mime', 60);
            $table->unsignedInteger('width')->default(0);
            $table->unsignedInteger('height')->default(0);
            $table->char('sha256', 64)->index();
            $table->foreignId('uploaded_by')->constrained('users');
            $table->dateTime('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evidence_files');
        Schema::dropIfExists('explanation_rounds');
        Schema::dropIfExists('explanations');
    }
};
