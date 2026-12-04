<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('export_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('periods')->cascadeOnDelete();
            $table->foreignId('import_batch_id')->constrained('import_batches');
            $table->foreignId('restaurant_id')->nullable()->constrained('restaurants')->nullOnDelete();
            $table->string('file_name', 255);
            $table->string('stored_path', 500);
            $table->boolean('is_provisional')->default(false);
            $table->longText('options')->nullable();
            $table->unsignedInteger('patched_cell_count')->default(0);
            $table->string('status', 20)->default('completed')->index(); // queued, processing, completed, failed
            $table->text('error_message')->nullable();
            $table->foreignId('exported_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('export_logs');
    }
};
