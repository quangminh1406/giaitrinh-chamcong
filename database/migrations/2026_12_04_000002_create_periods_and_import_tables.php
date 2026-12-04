<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 190);
            $table->date('date_from')->index();
            $table->date('date_to')->index();
            $table->string('status', 20)->default('draft')->index(); // draft, open, locked, completed
            $table->dateTime('default_deadline')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->dateTime('locked_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('period_restaurants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('periods')->cascadeOnDelete();
            $table->foreignId('restaurant_id')->constrained('restaurants');
            $table->dateTime('deadline')->nullable();
            $table->string('status', 20)->default('not_started')->index(); // not_started, in_progress, submitted, locked, completed
            $table->dateTime('reminded_2d_at')->nullable();
            $table->dateTime('reminded_1d_at')->nullable();
            $table->timestamps();

            $table->unique(['period_id', 'restaurant_id']);
        });

        Schema::create('import_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->nullable()->constrained('periods')->nullOnDelete();
            $table->string('file_name', 255);
            $table->char('file_hash', 64)->index();
            $table->string('stored_path', 500);
            $table->string('sheet_name', 100)->nullable();
            $table->integer('header_row')->nullable();
            $table->unsignedInteger('row_count')->default(0);
            $table->unsignedInteger('cell_count')->default(0);
            $table->string('overlap_policy', 20)->default('skip'); // skip, update_ok, cancel
            $table->longText('warnings')->nullable();
            $table->longText('errors')->nullable();
            $table->longText('preview_meta')->nullable();
            $table->string('status', 20)->default('uploaded')->index(); // uploaded, previewed, queued, importing, imported, failed
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->foreignId('uploaded_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('shift_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('periods')->cascadeOnDelete();
            $table->foreignId('import_batch_id')->constrained('import_batches');
            $table->foreignId('employee_id')->constrained('employees');
            $table->foreignId('restaurant_id')->constrained('restaurants');
            $table->date('work_date')->index();
            $table->string('original_code', 20)->nullable();
            $table->string('current_code', 20)->nullable();
            $table->string('status', 20)->default('ok')->index(); // ok, pending, rejected, approved, expired
            $table->string('change_source', 20)->default('none'); // none, explanation, hr_direct
            $table->unsignedInteger('src_row');
            $table->unsignedInteger('src_col');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->unique(['period_id', 'employee_id', 'work_date'], 'uq_shift_period_emp_date');
            $table->index(['period_id', 'restaurant_id'], 'idx_shift_period_rest');
            $table->index(['employee_id', 'work_date'], 'idx_shift_emp_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_records');
        Schema::dropIfExists('import_batches');
        Schema::dropIfExists('period_restaurants');
        Schema::dropIfExists('periods');
    }
};
