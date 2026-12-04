<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurants', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 190);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('restaurant_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('restaurant_id')->constrained('restaurants')->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['user_id', 'restaurant_id']);
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('att_code', 30)->unique();
            $table->string('emp_code', 30)->nullable()->index();
            $table->string('full_name', 190);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('shift_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('label', 190)->nullable();
            $table->integer('sort_order')->default(100);
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('auto_created')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_codes');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('restaurant_user');
        Schema::dropIfExists('restaurants');
    }
};
