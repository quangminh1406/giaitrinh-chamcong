<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shift_records', function (Blueprint $table) {
            $table->index(['period_id', 'status'], 'idx_shift_period_status');
            $table->index(['period_id', 'restaurant_id', 'status'], 'idx_shift_period_rest_status');
            $table->index(['period_id', 'import_batch_id', 'src_row', 'src_col'], 'idx_shift_export_order');
        });

        Schema::table('explanations', function (Blueprint $table) {
            $table->index(['shift_record_id', 'status'], 'idx_exp_record_status');
            $table->index(['created_by', 'status'], 'idx_exp_creator_status');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->index(['entity_type', 'entity_id', 'created_at'], 'idx_audit_entity_timeline');
        });

        Schema::table('export_logs', function (Blueprint $table) {
            $table->index(['period_id', 'created_at'], 'idx_export_period_created');
        });
    }

    public function down(): void
    {
        Schema::table('export_logs', function (Blueprint $table) {
            $table->dropIndex('idx_export_period_created');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex('idx_audit_entity_timeline');
        });

        Schema::table('explanations', function (Blueprint $table) {
            $table->dropIndex('idx_exp_record_status');
            $table->dropIndex('idx_exp_creator_status');
        });

        Schema::table('shift_records', function (Blueprint $table) {
            $table->dropIndex('idx_shift_period_status');
            $table->dropIndex('idx_shift_period_rest_status');
            $table->dropIndex('idx_shift_export_order');
        });
    }
};
