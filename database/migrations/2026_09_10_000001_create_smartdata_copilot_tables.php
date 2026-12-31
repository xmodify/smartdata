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
        if (!Schema::hasTable('ai_settings')) {
            Schema::create('ai_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key_name', 100)->unique();
                $table->text('key_value')->nullable();
                $table->string('description', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ai_chat_sessions')) {
            Schema::create('ai_chat_sessions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('session_uuid', 64)->unique();
                $table->string('title', 255)->default('การสนทนาใหม่');
                $table->string('target_db', 50)->default('hosxp');
                $table->string('module_code', 50)->default('global')->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ai_chat_messages')) {
            Schema::create('ai_chat_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('session_id')->index();
                $table->string('role', 20); // user, assistant, system
                $table->longText('content');
                $table->string('message_type', 30)->default('text'); // text, sql_query, rag_result
                $table->text('generated_sql')->nullable();
                $table->longText('query_result')->nullable();
                $table->string('target_db', 50)->nullable();
                $table->text('sources')->nullable();
                $table->text('attachments')->nullable()->comment('รูปภาพแนบที่เก็บใน storage/app/private/ai_attachments (JSON)');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ai_knowledge_docs')) {
            Schema::create('ai_knowledge_docs', function (Blueprint $table) {
                $table->id();
                $table->string('title', 255);
                $table->string('category', 100)->default('ทั่วไป');
                $table->string('module_code', 50)->default('global')->index();
                $table->string('filename', 255);
                $table->string('file_path', 255);
                $table->unsignedBigInteger('file_size')->default(0);
                $table->string('file_type', 20);
                $table->string('status', 30)->default('unindexed'); // unindexed, indexing, indexed, failed
                $table->text('error_message')->nullable();
                $table->integer('chunks_count')->default(0);
                $table->string('embedded_model', 100)->nullable();
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ai_knowledge_categories')) {
            Schema::create('ai_knowledge_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 191)->unique()->comment('ชื่อหมวดหมู่ = ประเภทเอกสาร (CPG, ระเบียบ, คู่มือ, SOP ...) — ขอบเขตโมดูลใช้ ai_knowledge_docs.module_code');
                $table->string('description', 255)->nullable()->comment('คำอธิบายหมวดหมู่');
                $table->string('color', 50)->nullable()->default('#10b981')->comment('สีป้าย');
                $table->string('icon', 50)->nullable()->default('fa-folder')->comment('ไอคอน Font Awesome');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ai_knowledge_chunks')) {
            Schema::create('ai_knowledge_chunks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('doc_id')->index();
                $table->integer('chunk_index')->default(0);
                $table->longText('content');
                $table->longText('embedding')->nullable();
                $table->integer('embedding_dim')->nullable();
                $table->integer('page_number')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ai_knowledge_vectors')) {
            Schema::create('ai_knowledge_vectors', function (Blueprint $table) {
                $table->id();
                $table->string('module_code', 50)->index();
                $table->string('domain', 30)->default('hosxp')->index(); // hosxp, backoffice, mysql
                $table->string('source_key', 120)->index(); // table name or section key
                $table->string('title', 255);
                $table->longText('content');
                $table->longText('embedding')->nullable();
                $table->integer('embedding_dim')->nullable();
                $table->string('embed_model', 100)->nullable()->index();
                $table->char('content_hash', 64)->nullable()->comment('sha256 ของ หัวข้อ+เนื้อหา ที่ใช้สร้าง vector — ใช้ข้ามหัวข้อที่ไม่เปลี่ยน');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ai_line_groups')) {
            Schema::create('ai_line_groups', function (Blueprint $table) {
                $table->id();
                $table->string('group_id', 100)->unique();
                $table->string('source_type', 20)->default('group'); // group, room, user
                $table->string('group_name', 255)->nullable();
                $table->string('module_code', 50)->nullable()->index(); // 1 กลุ่ม LINE = 1 โมดูลดองกี้
                $table->tinyInteger('is_active')->default(0)->index();
                $table->timestamp('last_message_at')->nullable();
                $table->integer('message_count')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ai_line_users')) {
            Schema::create('ai_line_users', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->unique();
                $table->string('line_user_id', 100)->nullable()->unique();
                $table->string('line_display_name', 255)->nullable();
                $table->string('active_module_code', 50)->nullable()->index();
                $table->string('link_code', 16)->nullable()->index();
                $table->timestamp('link_expires_at')->nullable();
                $table->timestamp('linked_at')->nullable();
                $table->tinyInteger('is_active')->default(1)->index();
                $table->timestamp('last_message_at')->nullable();
                $table->integer('message_count')->default(0);
                $table->timestamps();
            });
        }

        // Session Pool ของ BMS (HOSxP) — เก็บ bms-session-id ที่ได้จากการเปิดผ่าน HOSxP เพื่อใช้เรียก BMS Cloud AI
        if (!Schema::hasTable('bms_sessions')) {
            Schema::create('bms_sessions', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('session_id', 100)->comment('bms-session-id จาก HOSxP');
                $table->unsignedBigInteger('user_id')->nullable()->comment('ผู้ใช้ SmartData ที่เปิด (ถ้าจับคู่ได้)');
                $table->string('hospital_code', 10)->nullable()->comment('รหัส รพ.');
                $table->string('doctor_code', 20)->nullable()->comment('รหัสผู้ใช้/แพทย์ใน HOSxP');
                $table->string('user_name', 191)->nullable()->comment('ชื่อผู้ใช้ HOSxP');
                $table->string('department', 191)->nullable()->comment('หน่วยงาน');
                $table->string('bms_url', 191)->nullable()->comment('BMS Tunnel URL');
                $table->mediumText('bms_session_code')->nullable()->comment('รหัส session ของ BMS Tunnel');
                $table->dateTime('expires_at')->nullable()->comment('เวลาหมดอายุ');
                $table->enum('is_active', ['Y', 'N'])->default('Y')->comment('สถานะใช้งาน');
                $table->dateTime('last_used_at')->nullable()->comment('ใช้งานล่าสุด (ใช้หมุนเวียนเลือก session)');
                $table->unsignedInteger('use_count')->default(0)->comment('จำนวนครั้งที่ถูกเลือกใช้เรียก AI');
                $table->timestamps();

                $table->unique(['session_id'], 'idx_bms_session_id');
                $table->index(['expires_at'], 'idx_bms_expires_at');
                $table->index(['is_active'], 'idx_bms_is_active');
            });
        }

        // คำถามที่ดองกี้ตอบพลาด/ต้องแก้ — ใช้ปรับปรุงโมดูลและเป็นชุดทดสอบเทียบโมเดล (ไม่เก็บผลลัพธ์ข้อมูล ตาม PDPA)
        if (!Schema::hasTable('ai_failure_logs')) {
            Schema::create('ai_failure_logs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('message_id')->nullable()->comment('ข้อความตอบใน ai_chat_messages (อ้างอิงบริบท)');
                $table->unsignedBigInteger('user_id')->nullable()->comment('ผู้ถาม');
                $table->string('module_code', 50)->nullable()->comment('โมดูลที่ถาม');
                $table->string('kind', 20)->comment('error=SQL ผิดพลาด, refused=ผิดกฎความปลอดภัย, empty=ผลว่าง, repaired=ต้องแก้ SQL, thumbs_down=ผู้ใช้ไม่พอใจ');
                $table->string('provider', 20)->nullable()->comment('gb10/gemini/bms');
                $table->string('model', 100)->nullable()->comment('โมเดลที่ตอบ');
                $table->text('question')->comment('คำถาม (ปิดเลขบัตร/เบอร์โทรแล้ว)');
                $table->text('reason')->nullable()->comment('สาเหตุ/ข้อความ error/หมายเหตุผู้ใช้');
                $table->text('first_sql')->nullable()->comment('SQL แรกที่โมเดลสร้าง');
                $table->text('final_sql')->nullable()->comment('SQL สุดท้ายที่ใช้');
                $table->unsignedTinyInteger('repair_rounds')->default(0)->comment('จำนวนรอบที่ให้โมเดลแก้ SQL');
                $table->unsignedInteger('execution_ms')->nullable()->comment('เวลารัน SQL (ms)');
                $table->text('expected_sql')->nullable()->comment('SQL ที่ถูกต้อง (แอดมินกรอก — ใช้เป็นเฉลยทดสอบโมเดล)');
                $table->enum('status', ['new', 'reviewed', 'fixed', 'ignored'])->default('new')->comment('สถานะการตรวจ');
                $table->text('admin_note')->nullable()->comment('หมายเหตุผู้ดูแล');
                $table->unsignedBigInteger('reviewed_by')->nullable()->comment('ผู้ตรวจ');
                $table->timestamps();

                $table->index(['status', 'created_at'], 'idx_ai_fail_status');
                $table->index(['module_code', 'kind'], 'idx_ai_fail_module_kind');
                $table->index(['message_id'], 'idx_ai_fail_message');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_failure_logs');
        Schema::dropIfExists('bms_sessions');
        Schema::dropIfExists('ai_line_users');
        Schema::dropIfExists('ai_line_groups');
        Schema::dropIfExists('ai_knowledge_vectors');
        Schema::dropIfExists('ai_knowledge_chunks');
        Schema::dropIfExists('ai_knowledge_categories');
        Schema::dropIfExists('ai_knowledge_docs');
        Schema::dropIfExists('ai_chat_messages');
        Schema::dropIfExists('ai_chat_sessions');
        Schema::dropIfExists('ai_settings');
    }
};
