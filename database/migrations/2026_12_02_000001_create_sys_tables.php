<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sys_var')) {
            Schema::create('sys_var', function (Blueprint $table) {
                $table->string('sys_name')->primary();
                $table->string('sys_name_th')->nullable();
                $table->text('sys_value')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('sys_modules')) {
            Schema::create('sys_modules', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name', 150);
                $table->string('short_name', 80)->nullable();
                $table->string('description', 255)->nullable();
                $table->string('group_code', 30)->default('operations')->index(); // analytics, operations, admin
                $table->string('icon', 80)->default('fas fa-cube');
                $table->string('color', 30)->default('#0268c7');
                $table->string('entry_route', 120)->nullable();
                $table->text('ai_system_prompt')->nullable();
                $table->string('ai_target_db', 50)->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('sys_sub_modules')) {
            Schema::create('sys_sub_modules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('module_id')->constrained('sys_modules')->cascadeOnDelete();
                $table->string('code', 80)->unique();
                $table->string('group_label', 100)->nullable();
                $table->string('name', 150);
                $table->string('icon', 80)->default('fas fa-circle');
                $table->string('route_name', 120)->nullable();
                $table->json('route_params')->nullable();
                $table->string('active_pattern', 180)->nullable();
                $table->boolean('open_new_tab')->default(false);
                $table->boolean('has_crud')->default(false);
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('sys_user_modules')) {
            Schema::create('sys_user_modules', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->foreignId('module_id')->constrained('sys_modules')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['user_id', 'module_id']);
            });
        }

        if (!Schema::hasTable('sys_user_sub_modules')) {
            Schema::create('sys_user_sub_modules', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->foreignId('sub_module_id')->constrained('sys_sub_modules')->cascadeOnDelete();
                $table->boolean('can_create')->default(false);
                $table->boolean('can_edit')->default(false);
                $table->boolean('can_delete')->default(false);
                $table->timestamps();
                $table->unique(['user_id', 'sub_module_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sys_user_sub_modules');
        Schema::dropIfExists('sys_user_modules');
        Schema::dropIfExists('sys_sub_modules');
        Schema::dropIfExists('sys_modules');
        Schema::dropIfExists('sys_var');
    }
};
