<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('license_programs')) {
            Schema::table('license_programs', function (Blueprint $table) {
                if (!Schema::hasColumn('license_programs', 'ai_provider')) {
                    $table->string('ai_provider', 40)->nullable()->after('github_token')->comment('ผู้ให้บริการ AI เริ่มต้นของโปรแกรม (openai_compatible / onprem)');
                }
                if (!Schema::hasColumn('license_programs', 'ai_api_url')) {
                    $table->string('ai_api_url', 255)->nullable()->after('ai_provider')->comment('Base URL ของ AI Gateway เช่น https://.../llm/v1');
                }
                if (!Schema::hasColumn('license_programs', 'ai_api_key')) {
                    $table->text('ai_api_key')->nullable()->after('ai_api_url')->comment('API Key กลาง (เข้ารหัส Laravel encrypted cast)');
                }
                if (!Schema::hasColumn('license_programs', 'ai_model_fast')) {
                    $table->string('ai_model_fast', 120)->nullable()->after('ai_api_key')->comment('ชื่อโมเดล Fast (SQL/สรุปไว)');
                }
                if (!Schema::hasColumn('license_programs', 'ai_model_deep')) {
                    $table->string('ai_model_deep', 120)->nullable()->after('ai_model_fast')->comment('ชื่อโมเดล Deep (วิเคราะห์เชิงลึก)');
                }
            });
        }

        if (Schema::hasTable('licenses')) {
            Schema::table('licenses', function (Blueprint $table) {
                if (!Schema::hasColumn('licenses', 'ai_provider')) {
                    $table->string('ai_provider', 40)->nullable()->after('notes')->comment('Override ผู้ให้บริการ AI เฉพาะหน่วยงาน (ว่าง = ใช้ค่ากลางโปรแกรม)');
                }
                if (!Schema::hasColumn('licenses', 'ai_api_key')) {
                    $table->text('ai_api_key')->nullable()->after('ai_provider')->comment('API Key เฉพาะหน่วยงาน เข้ารหัส (ว่าง = ใช้คีย์กลางโปรแกรม)');
                }
            });
        }

        if (!Schema::hasTable('license_ai_docs')) {
            Schema::create('license_ai_docs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('program_id')->constrained('license_programs')->cascadeOnDelete()->comment('รหัสโปรแกรมใน license_programs');
                $table->string('title', 255)->comment('ชื่อเอกสารความรู้');
                $table->string('filename', 255)->comment('ชื่อไฟล์ต้นฉบับ');
                $table->string('file_path', 500)->comment('ตำแหน่งไฟล์บน private disk');
                $table->string('file_type', 20)->comment('นามสกุลไฟล์ pdf/docx/txt/md');
                $table->unsignedBigInteger('file_size')->default(0)->comment('ขนาดไฟล์ (bytes)');
                $table->string('status', 20)->default('pending')->index()->comment('สถานะ ready/pending/error');
                $table->unsignedInteger('chunk_count')->default(0)->comment('จำนวนท่อนข้อความทั้งหมด');
                $table->string('embed_model', 120)->nullable()->comment('โมเดล Embedding ที่ใช้สร้าง Vector');
                $table->text('error_message')->nullable()->comment('ข้อความผิดพลาดล่าสุด (ถ้ามี)');
                $table->unsignedBigInteger('uploaded_by')->nullable()->comment('รหัสผู้อัปโหลด');
                $table->timestamps();
                $table->index(['program_id', 'status']);
            });
        }

        if (!Schema::hasTable('license_ai_chunks')) {
            Schema::create('license_ai_chunks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('doc_id')->constrained('license_ai_docs')->cascadeOnDelete()->comment('รหัสเอกสารต้นทาง');
                $table->unsignedBigInteger('program_id')->index()->comment('รหัสโปรแกรม (แยกขอบเขตค้นหาเด็ดขาด)');
                $table->unsignedInteger('chunk_index')->default(0)->comment('ลำดับท่อนข้อความ');
                $table->unsignedInteger('page_number')->nullable()->comment('เลขหน้า (ถ้ามี)');
                $table->mediumText('content')->comment('เนื้อหาท่อนข้อความ');
                $table->longText('embedding')->nullable()->comment('Vector JSON array');
                $table->unsignedInteger('embedding_dim')->nullable()->comment('ขนาดมิติของ Vector');
                $table->string('embed_model', 120)->nullable()->index()->comment('ชื่อโมเดลที่ใช้สร้าง Vector');
                $table->timestamps();
                $table->index(['program_id', 'embed_model']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('license_ai_chunks');
        Schema::dropIfExists('license_ai_docs');

        if (Schema::hasTable('licenses')) {
            Schema::table('licenses', function (Blueprint $table) {
                foreach (['ai_api_key', 'ai_provider'] as $col) {
                    if (Schema::hasColumn('licenses', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('license_programs')) {
            Schema::table('license_programs', function (Blueprint $table) {
                foreach (['ai_model_deep', 'ai_model_fast', 'ai_api_key', 'ai_api_url', 'ai_provider'] as $col) {
                    if (Schema::hasColumn('license_programs', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
