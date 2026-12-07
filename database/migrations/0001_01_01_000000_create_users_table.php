<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');

                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->string('username')->unique();
                $table->string('role')->default('user');
                $table->enum('active', ['Y', 'N'])->default('Y');
                $table->rememberToken();
                $table->char('allow_hosxp_report', 1)->default('N');
                $table->char('allow_asset', 1)->default('N');
                $table->char('allow_warehouse', 1)->default('N');
                $table->char('allow_personnel', 1)->default('N');
                $table->char('allow_incident', 1)->default('N');
                $table->char('allow_skpcard', 1)->default('N');
                $table->char('allow_lend', 1)->default('N');
                $table->char('allow_mra', 1)->default('N');
                $table->char('allow_moph_alert', 1)->default('N');
                $table->char('allow_copilot', 1)->default('N');
                $table->unsignedBigInteger('hr_person_id')->nullable()->comment('รหัสบุคลากรใน backoffice.hrd_person');
                $table->string('position_name')->nullable()->comment('ตำแหน่ง (คัดลอกจากระบบบุคลากร)');
                $table->unsignedInteger('department_id')->nullable()->comment('รหัสหน่วยงานย่อยใน backoffice');
                $table->string('department_name')->nullable()->comment('หน่วยงาน (คัดลอกจากระบบบุคลากร)');
                $table->string('person_type_name')->nullable()->comment('ประเภทบุคลากร');
                $table->string('hr_status_name')->nullable()->comment('สถานะการทำงาน');
                $table->string('profession_code', 30)->nullable()->comment('วิชาชีพ ตาม config/professions.php');
                $table->boolean('profession_is_manual')->default(false)->comment('ผู้ดูแลกำหนดวิชาชีพเอง (ห้ามเขียนทับเมื่อดึงข้อมูล)');
                $table->dateTime('hr_synced_at')->nullable()->comment('ดึงข้อมูลบุคลากรล่าสุดเมื่อ');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (!Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
