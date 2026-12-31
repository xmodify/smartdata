<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mra_criteria')) {
            Schema::create('mra_criteria', function (Blueprint $table) {
                $table->id();
                $table->string('audit_type', 10)->comment('ipd / opd');
                $table->string('case_type', 20)->nullable()->comment('general / chronic (OPD)');
                $table->string('section_code', 30)->comment('รหัสเรื่อง/หมวด');
                $table->string('section_name')->comment('ชื่อเรื่อง/หมวด');
                $table->unsignedSmallInteger('section_order')->default(0)->comment('ลำดับเรื่อง');
                $table->boolean('is_required_all')->default(true)->comment('1=บังคับประเมินทุกราย (ห้าม NA ทั้งเรื่อง)');
                $table->unsignedSmallInteger('item_no')->comment('ลำดับข้อ');
                $table->string('item_label', 500)->comment('ข้อความเกณฑ์');
                $table->text('item_note')->nullable()->comment('คำอธิบาย/ข้อยกเว้นตามคู่มือ');
                $table->boolean('allow_na')->default(false)->comment('1=ข้อนี้ให้ NA ได้ตามคู่มือ');
                $table->unsignedSmallInteger('na_requires_item')->nullable()->comment('NA ได้เมื่อข้อลำดับนี้ผ่าน');
                $table->unsignedTinyInteger('max_score')->default(1)->comment('คะแนนเต็มต่อข้อ');
                $table->char('active', 1)->default('Y')->comment('Y=ใช้งาน N=ปิด');
                $table->timestamps();

                $table->unique(['audit_type', 'section_code', 'item_no'], 'mra_criteria_uniq');
            });
        }

        if (!Schema::hasTable('mra_sections')) {
            Schema::create('mra_sections', function (Blueprint $table) {
                $table->id();
                $table->string('audit_type', 10)->comment('ipd / opd');
                $table->string('case_type', 20)->nullable()->comment('general / chronic (OPD)');
                $table->string('section_code', 30)->comment('รหัสเรื่อง/หมวด (Content)');
                $table->unsignedSmallInteger('section_order')->default(0)->comment('ลำดับตามแบบฟอร์ม');
                $table->string('section_name')->comment('ชื่อเรื่อง');
                $table->string('section_desc', 500)->nullable()->comment('คำอธิบายภาษาไทย');
                $table->boolean('is_required_all')->default(true)->comment('1=ประเมินทุกราย (ห้าม NA ทั้งเรื่อง)');
                $table->unsignedTinyInteger('max_deduct')->default(0)->comment('หักคะแนนได้สูงสุด (เช่น Nurses note = 1)');
                $table->string('deduct_label')->nullable()->comment('เงื่อนไขการหักคะแนน');
                $table->unsignedTinyInteger('max_bonus')->default(0)->comment('เพิ่มคะแนนได้สูงสุด (เช่น OPD History / Treatment / Follow up = 1)');
                $table->string('bonus_label')->nullable()->comment('เงื่อนไขการเพิ่มคะแนน');
                $table->text('doc_guide')->nullable()->comment('เอกสารที่ใช้ประเมิน / กรณีระบุ No');
                $table->char('active', 1)->default('Y')->comment('Y=ใช้งาน N=ปิด');
                $table->timestamps();

                $table->unique(['audit_type', 'section_code'], 'mra_sections_uniq');
            });
        }

        if (!Schema::hasTable('mra_audits')) {
            Schema::create('mra_audits', function (Blueprint $table) {
                $table->id();
                $table->string('audit_type', 10)->comment('ipd / opd');
                $table->string('case_type', 20)->nullable()->comment('general / chronic (OPD)');

                // อ้างอิง HOSxP (snapshot ณ วันที่ตรวจ)
                $table->string('an', 20)->nullable()->comment('AN (IPD)');
                $table->string('vn', 20)->nullable()->comment('VN (OPD)');
                $table->string('hn', 20)->comment('HN');
                $table->string('patient_name')->nullable()->comment('ชื่อผู้ป่วย');
                $table->date('regdate')->nullable()->comment('วันที่ admit / วันที่รับบริการ');
                $table->date('dchdate')->nullable()->comment('วันที่จำหน่าย');
                $table->string('ward', 10)->nullable()->comment('รหัสวอร์ด/แผนก');
                $table->string('ward_name')->nullable()->comment('ชื่อวอร์ด/แผนก');
                $table->integer('los')->nullable()->comment('วันนอน');
                $table->string('doctor_code', 20)->nullable()->comment('รหัสแพทย์ผู้สรุป');
                $table->string('doctor_name')->nullable()->comment('ชื่อแพทย์ผู้สรุป');
                $table->string('pttype', 10)->nullable()->comment('สิทธิ');
                $table->string('pdx', 10)->nullable()->comment('PDX เดิม');
                $table->string('drg', 10)->nullable()->comment('DRG เดิม');
                $table->decimal('adjrw', 10, 4)->nullable()->comment('AdjRW เดิม');
                $table->decimal('adjrw_after', 10, 4)->nullable()->comment('AdjRW หลังแก้ไข (ผู้ตรวจประเมิน)');

                // รอบ/ขั้นตอน (เผื่อ Pre/Post ในเฟสถัดไป)
                $table->string('audit_stage', 10)->default('pre')->comment('pre / post');
                $table->unsignedBigInteger('parent_audit_id')->nullable()->comment('อ้างอิง Pre-Audit');

                // ผู้ตรวจ
                $table->dateTime('audit_date')->comment('วันที่ตรวจ');
                $table->unsignedBigInteger('auditor_id')->nullable()->comment('ผู้ตรวจ');
                $table->string('auditor_name')->nullable()->comment('ชื่อผู้ตรวจ');

                // คะแนนความสมบูรณ์ (MRA)
                $table->unsignedSmallInteger('full_score')->default(0)->comment('คะแนนเต็ม');
                $table->unsignedSmallInteger('sum_score')->default(0)->comment('คะแนนที่ได้');
                $table->decimal('percent_score', 5, 2)->default(0)->comment('ร้อยละความสมบูรณ์');

                // คะแนนรหัสโรค (Coding Audit)
                $table->unsignedSmallInteger('code_total')->default(0)->comment('จำนวนรหัสที่ประเมิน');
                $table->unsignedSmallInteger('code_correct')->default(0)->comment('จำนวนรหัสที่ถูกต้อง');
                $table->decimal('code_percent', 5, 2)->nullable()->comment('ร้อยละความถูกต้องรหัส');

                $table->text('remark')->nullable()->comment('หมายเหตุ');

                // ประเมินในภาพรวม (Overall finding)
                $table->boolean('filing_nonstandard')->default(false)->comment('การจัดเรียงเวชระเบียนไม่เป็นไปตามมาตรฐาน');
                $table->boolean('sheet_unidentified')->default(false)->comment('มีเอกสารที่ไม่มีชื่อผู้ป่วย/HN/AN');
                $table->string('overall_finding', 20)->nullable()->comment('inadequate / no_issue / issue');
                $table->string('overall_note', 500)->nullable()->comment('ระบุปัญหา (กรณี issue)');

                // การส่งคืนแก้ไข
                $table->string('correction_status', 20)->default('none')->comment('none / returned / corrected');
                $table->string('returned_to')->nullable()->comment('ส่งคืนให้ (แพทย์/พยาบาล/ทีมรหัส)');
                $table->text('returned_note')->nullable()->comment('ข้อความแจ้งแก้ไข');
                $table->dateTime('returned_at')->nullable()->comment('วันที่ส่งคืน');
                $table->dateTime('corrected_at')->nullable()->comment('วันที่แก้ไขแล้ว');

                $table->timestamps();

                $table->index(['audit_type', 'an']);
                $table->index(['audit_type', 'vn']);
                $table->index('dchdate');
                $table->index('correction_status');
                $table->foreign('auditor_id')->references('id')->on('users')->nullOnDelete();
                $table->foreign('parent_audit_id')->references('id')->on('mra_audits')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('mra_audit_details')) {
            Schema::create('mra_audit_details', function (Blueprint $table) {
                $table->id();
                $table->foreignId('audit_id')->constrained('mra_audits')->cascadeOnDelete();
                $table->foreignId('criteria_id')->constrained('mra_criteria');
                $table->string('section_code', 30)->comment('รหัสเรื่อง');
                $table->string('result', 10)->comment('pass / fail / na');
                $table->unsignedTinyInteger('score')->default(0);
                $table->string('remark', 500)->nullable();
                $table->timestamps();

                $table->index(['audit_id', 'section_code']);
            });
        }

        if (!Schema::hasTable('mra_audit_sections')) {
            Schema::create('mra_audit_sections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('audit_id')->constrained('mra_audits')->cascadeOnDelete();
                $table->string('section_code', 30)->comment('รหัสเรื่อง');
                $table->string('status', 10)->default('assessed')->comment('assessed / na / missing / no');
                $table->unsignedSmallInteger('full_score')->default(0)->comment('คะแนนเต็มของเรื่อง');
                $table->unsignedSmallInteger('raw_score')->default(0)->comment('คะแนนก่อนหัก/เพิ่ม');
                $table->unsignedTinyInteger('bonus')->default(0)->comment('คะแนนที่เพิ่ม');
                $table->unsignedTinyInteger('deduct')->default(0)->comment('คะแนนที่หัก');
                $table->unsignedSmallInteger('score')->default(0)->comment('คะแนนที่ได้');
                $table->string('remark', 500)->nullable();
                $table->timestamps();

                $table->index(['audit_id', 'section_code']);
            });
        }

        if (!Schema::hasTable('mra_audit_codes')) {
            Schema::create('mra_audit_codes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('audit_id')->constrained('mra_audits')->cascadeOnDelete();
                $table->string('code_type', 10)->comment('pdx / sdx / proc');
                $table->string('original_code', 10)->nullable()->comment('รหัสเดิมใน HOSxP');
                $table->string('expected_code', 10)->nullable()->comment('รหัสที่ควรเป็น');
                $table->string('result', 10)->comment('correct / wrong / under / over');
                $table->string('remark', 500)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('mra_queue')) {
            Schema::create('mra_queue', function (Blueprint $table) {
                $table->id();
                $table->string('audit_type', 10)->comment('ipd / opd');
                $table->string('batch_name', 120)->nullable()->comment('ชื่อชุด/รอบการสุ่ม เช่น ต.ค. 2569');
                $table->string('an', 20)->nullable()->comment('AN (IPD)');
                $table->string('vn', 20)->nullable()->comment('VN (OPD)');
                $table->string('hn', 20)->comment('HN');
                $table->string('patient_name')->nullable()->comment('ชื่อผู้ป่วย');
                $table->date('regdate')->nullable()->comment('วันที่ admit / วันที่รับบริการ');
                $table->date('dchdate')->nullable()->comment('วันที่จำหน่าย (IPD)');
                $table->integer('los')->nullable()->comment('วันนอน (IPD)');
                $table->string('ward', 10)->nullable()->comment('รหัสวอร์ด/แผนก');
                $table->string('ward_name')->nullable()->comment('ชื่อวอร์ด/แผนก');
                $table->string('doctor_code', 20)->nullable()->comment('รหัสแพทย์');
                $table->string('doctor_name')->nullable()->comment('ชื่อแพทย์');
                $table->string('pttype', 10)->nullable()->comment('สิทธิ');
                $table->string('pttype_name')->nullable()->comment('ชื่อสิทธิ');
                $table->string('pdx', 10)->nullable()->comment('PDX');
                $table->decimal('adjrw', 10, 4)->nullable()->comment('AdjRW (IPD)');
                $table->string('status', 20)->default('pending')->comment('pending / audited');
                $table->unsignedBigInteger('audit_id')->nullable()->comment('อ้างอิงผลตรวจใน mra_audits');
                $table->unsignedBigInteger('queued_by')->nullable()->comment('ผู้เลือกเข้าคิว');
                $table->string('queued_by_name')->nullable()->comment('ชื่อผู้เลือกเข้าคิว');
                $table->timestamp('queued_at')->nullable()->comment('วันที่เลือกเข้าคิว');
                $table->string('ai_risk', 16)->nullable()->comment('ผล AI Pre-Screen: low / medium / high');
                $table->decimal('ai_est_percent', 5, 2)->nullable()->comment('ร้อยละความสมบูรณ์ที่ AI คาดการณ์ (~%)');
                $table->string('ai_summary', 500)->nullable()->comment('สรุปสั้น ๆ จาก AI Pre-Screen (De-identified)');
                $table->longText('ai_result')->nullable()->comment('JSON ผลร่าง AI สำหรับ prefill ในแบบประเมิน (De-identified)');
                $table->timestamp('ai_scanned_at')->nullable()->comment('วันเวลาที่ AI สแกนล่าสุด');
                $table->timestamps();

                $table->index(['audit_type', 'status']);
                $table->index(['audit_type', 'batch_name']);
                $table->unique(['audit_type', 'an'], 'mra_queue_ipd_uniq');
                $table->unique(['audit_type', 'vn'], 'mra_queue_opd_uniq');
                $table->foreign('audit_id')->references('id')->on('mra_audits')->nullOnDelete();
                $table->foreign('queued_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('mra_card_logs')) {
            Schema::create('mra_card_logs', function (Blueprint $table) {
                $table->comment('ประวัติการเปิดใบ OPD Card เพื่อพิมพ์ (PDPA)');
                $table->id();
                $table->string('vn', 20)->comment('VN ที่เปิดใบ');
                $table->string('hn', 20)->nullable()->comment('HN ของผู้ป่วย');
                $table->unsignedBigInteger('user_id')->comment('ผู้เปิดใบ');
                $table->string('user_name')->nullable()->comment('ชื่อผู้เปิดใบ ณ เวลานั้น');
                $table->string('ip_address', 45)->nullable()->comment('IP เครื่องที่เปิด');
                $table->dateTime('opened_at')->comment('วันเวลาที่เปิด');
                $table->index('vn');
                $table->index('opened_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mra_card_logs');
        Schema::dropIfExists('mra_queue');
        Schema::dropIfExists('mra_audit_codes');
        Schema::dropIfExists('mra_audit_sections');
        Schema::dropIfExists('mra_audit_details');
        Schema::dropIfExists('mra_audits');
        Schema::dropIfExists('mra_sections');
        Schema::dropIfExists('mra_criteria');
    }
};
