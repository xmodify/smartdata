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
        if (!Schema::hasTable('moph_notify')) {
            Schema::create('moph_notify', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('client_id')->nullable();
                $table->string('secret')->nullable();
                $table->char('active', 1)->default('Y');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('telegram_notify')) {
            Schema::create('telegram_notify', function (Blueprint $table) {
                $table->string('name')->primary();
                $table->string('name_th')->nullable();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telegram_notify');
        Schema::dropIfExists('moph_notify');
    }
};
