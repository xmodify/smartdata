<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('welfare_accounts')) {
            Schema::create('welfare_accounts', function (Blueprint $table) {
                $table->id();
                $table->string('bank_name', 120)->comment('ชื่อธนาคาร');
                $table->string('account_name', 200)->comment('ชื่อบัญชีสวัสดิการ');
                $table->string('account_no', 60)->nullable()->comment('เลขที่บัญชี');
                $table->enum('account_scope', ['general', 'loan', 'cash'])->default('general')->index()->comment('general=สมุดบัญชีรับ-จ่าย loan=สมุดบัญชีเงินยืม cash=สมุดบัญชีเงินสด');
                $table->decimal('opening_balance', 14, 2)->default(0)->comment('ยอดยกมาตั้งต้น');
                $table->date('opening_date')->nullable()->comment('วันที่ยอดยกมา');
                $table->boolean('is_default')->default(false)->comment('บัญชีหลัก');
                $table->char('active', 1)->default('Y')->comment('Y=ใช้งาน N=ปิด');
                $table->text('note')->nullable()->comment('หมายเหตุ');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('welfare_categories')) {
            Schema::create('welfare_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150)->comment('ชื่อหมวดหมู่');
                $table->enum('type', ['income', 'expense'])->comment('ประเภท income=รายรับ expense=รายจ่าย');
                $table->string('system_code', 40)->nullable()->unique()->comment('รหัสหมวดระบบกันลบ');
                $table->integer('sort_order')->default(0)->comment('ลำดับแสดง');
                $table->char('active', 1)->default('Y')->comment('Y=ใช้งาน N=ปิด');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('welfare_officers')) {
            Schema::create('welfare_officers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index()->comment('User ID ในระบบ');
                $table->string('cid', 20)->nullable()->index()->comment('เลขบัตรประชาชน 13 หลัก (ใช้ส่ง MOPH Alert)');
                $table->string('full_name', 200)->comment('ชื่อ-สกุล ผู้รับผิดชอบ');
                $table->string('position', 200)->nullable()->comment('ตำแหน่ง');
                $table->string('phone', 30)->nullable()->comment('เบอร์โทรศัพท์');
                $table->boolean('is_primary')->default(false)->comment('ผู้รับผิดชอบหลัก (แสดงในแบบฟอร์มพิมพ์)');
                $table->boolean('notify_in_app')->default(true)->comment('รับแจ้งเตือนในโมดูล');
                $table->boolean('notify_moph_alert')->default(true)->comment('รับแจ้งเตือน MOPH Alert');
                $table->char('active', 1)->default('Y')->comment('Y=ใช้งาน N=ปิด');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('welfare_loans')) {
            Schema::create('welfare_loans', function (Blueprint $table) {
                $table->id();
                $table->string('loan_no', 40)->unique()->comment('เลขที่ใบยืม');
                $table->unsignedBigInteger('account_id')->nullable()->index()->comment('บัญชีที่ใช้จ่ายเงินยืม');

                // ข้อมูลผู้ยืม
                $table->unsignedBigInteger('borrower_user_id')->nullable()->index()->comment('User ID ผู้ยืม');
                $table->string('borrower_cid', 20)->nullable()->index()->comment('เลขบัตรประชาชนผู้ยืม');
                $table->string('borrower_name', 200)->comment('ชื่อ-สกุลผู้ยืม');
                $table->string('borrower_position', 200)->nullable()->comment('ตำแหน่งผู้ยืม');
                $table->string('borrower_department', 200)->nullable()->comment('กลุ่มงาน/แผนก');
                $table->string('borrower_phone', 30)->nullable()->comment('เบอร์โทรผู้ยืม');

                // ข้อมูลผู้ค้ำประกัน (ถ้ามี)
                $table->string('guarantor_name', 200)->nullable()->comment('ชื่อผู้ค้ำประกัน');
                $table->string('guarantor_position', 200)->nullable()->comment('ตำแหน่งผู้ค้ำประกัน');

                // ยอดเงิน ดอกเบี้ย และงวดชำระ (เก็บ snapshot ไว้ในสัญญา)
                $table->decimal('requested_amount', 14, 2)->comment('จำนวนเงินที่ขอยืม');
                $table->decimal('approved_amount', 14, 2)->nullable()->comment('จำนวนเงินที่อนุมัติจริง');
                $table->boolean('has_interest')->default(false)->comment('คิดดอกเบี้ยหรือไม่');
                $table->string('interest_type', 30)->default('none')->comment('none / flat_per_month / flat_per_year / flat_fixed');
                $table->decimal('interest_rate', 6, 3)->default(0)->comment('อัตราดอกเบี้ย (%)');
                $table->unsignedSmallInteger('installments')->default(1)->comment('จำนวนงวดที่ผ่อนคืน');
                $table->decimal('interest_amount', 14, 2)->default(0)->comment('ดอกเบี้ยรวมทั้งสัญญา');
                $table->decimal('interest_discount', 14, 2)->default(0)->comment('ส่วนลดดอกเบี้ยกรณีปิดบัญชีก่อนกำหนด');
                $table->decimal('total_payable', 14, 2)->default(0)->comment('ยอดต้องคืนรวมทั้งหมด (ต้น+ดอก)');
                $table->decimal('installment_amount', 14, 2)->default(0)->comment('ค่างวดโดยประมาณต่องวด');
                $table->decimal('returned_amount', 14, 2)->default(0)->comment('ยอดที่รับคืนสะสม');

                // วันที่และรายละเอียด
                $table->date('loan_date')->index()->comment('วันที่ยื่นคำขอยืม');
                $table->date('disbursed_date')->nullable()->comment('วันที่จ่ายเงินจริง');
                $table->date('first_due_date')->nullable()->comment('วันครบกำหนดชำระงวดแรก');
                $table->date('due_date')->nullable()->index()->comment('วันกำหนดคืนงวดสุดท้าย');
                $table->timestamp('returned_at')->nullable()->comment('วันเวลาที่คืนครบ');
                $table->boolean('closed_early')->default(false)->comment('ปิดบัญชีก่อนกำหนดหรือไม่');
                $table->text('purpose')->comment('วัตถุประสงค์/เหตุผลการยืม');
                $table->string('repayment_note', 255)->nullable()->comment('วิธีส่งคืน');

                // สถานะและการดำเนินการ
                $table->string('status', 20)->default('pending')->index()->comment('pending/approved/borrowed/partial/returned/rejected/cancelled');
                $table->boolean('requested_by_self')->default(false)->comment('ผู้ยืมยื่นเองหรือไม่');
                $table->unsignedBigInteger('created_by')->nullable()->comment('ผู้บันทึก');
                $table->unsignedBigInteger('approved_by')->nullable()->comment('ผู้อนุมัติ/บันทึกผล');
                $table->timestamp('approved_at')->nullable()->comment('วันเวลาอนุมัติ/ปฏิเสธ');
                $table->text('approval_note')->nullable()->comment('หมายเหตุการอนุมัติ/เหตุผลไม่อนุมัติ');
                $table->unsignedBigInteger('disbursed_by')->nullable()->comment('ผู้จ่ายเงิน');
                $table->unsignedBigInteger('cancelled_by')->nullable()->comment('ผู้ยกเลิก');
                $table->timestamp('cancelled_at')->nullable()->comment('วันเวลายกเลิก');
                $table->text('cancelled_reason')->nullable()->comment('เหตุผลยกเลิก');

                // การแจ้งเตือนครบกำหนด
                $table->timestamp('last_reminded_at')->nullable()->comment('วันเวลาแจ้งเตือนครบกำหนดล่าสุด');
                $table->string('last_remind_type', 30)->nullable()->comment('upcoming / overdue');
                $table->text('note')->nullable()->comment('หมายเหตุเพิ่มเติม');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('welfare_loan_installments')) {
            Schema::create('welfare_loan_installments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('loan_id')->index()->comment('สัญญายืมเงิน');
                $table->unsignedSmallInteger('installment_no')->comment('งวดที่');
                $table->date('due_date')->index()->comment('วันครบกำหนดชำระของงวด');
                $table->decimal('principal_due', 14, 2)->default(0)->comment('เงินต้นของงวด');
                $table->decimal('interest_due', 14, 2)->default(0)->comment('ดอกเบี้ยของงวด');
                $table->decimal('total_due', 14, 2)->default(0)->comment('ยอดรวมที่ต้องชำระของงวด');
                $table->decimal('paid_amount', 14, 2)->default(0)->comment('ยอดที่ชำระแล้วในงวดนี้');
                $table->date('paid_date')->nullable()->comment('วันที่ชำระงวดครบ');
                $table->string('status', 20)->default('pending')->index()->comment('pending/partial/paid/closed');
                $table->timestamp('last_reminded_at')->nullable()->comment('วันเวลาแจ้งเตือนงวดนี้ล่าสุด');
                $table->string('last_remind_type', 30)->nullable()->comment('upcoming / overdue');
                $table->string('note', 255)->nullable()->comment('หมายเหตุงวด');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('welfare_claims')) {
            Schema::create('welfare_claims', function (Blueprint $table) {
                $table->id();
                $table->string('claim_no', 40)->unique()->comment('เลขที่ใบเบิกสวัสดิการ');
                $table->unsignedBigInteger('account_id')->nullable()->index()->comment('สมุดบัญชีรับ-จ่ายที่ใช้เบิก');
                $table->unsignedBigInteger('category_id')->nullable()->index()->comment('หมวดหมู่สวัสดิการที่เบิก');

                // ข้อมูลผู้ขอเบิก
                $table->unsignedBigInteger('requester_user_id')->nullable()->index()->comment('User ID ผู้ขอเบิก');
                $table->string('requester_cid', 20)->nullable()->index()->comment('CID ผู้ขอเบิก');
                $table->string('requester_name', 200)->comment('ชื่อ-สกุล ผู้ขอเบิก');
                $table->string('requester_position', 200)->nullable()->comment('ตำแหน่ง');
                $table->string('requester_department', 200)->nullable()->comment('กลุ่มงาน/แผนก');
                $table->string('requester_phone', 30)->nullable()->comment('เบอร์โทรศัพท์');

                // ยอดเงินและรายละเอียดการเบิก
                $table->decimal('requested_amount', 14, 2)->comment('จำนวนเงินที่ขอเบิก');
                $table->decimal('approved_amount', 14, 2)->nullable()->comment('จำนวนเงินที่อนุมัติจริง');
                $table->date('claim_date')->index()->comment('วันที่ยื่นขอเบิก');
                $table->date('paid_date')->nullable()->comment('วันที่จ่ายเงินจริง');
                $table->text('purpose')->comment('รายละเอียด/เหตุผลการขอเบิก');

                // สถานะและการดำเนินการ
                $table->string('status', 20)->default('pending')->index()->comment('pending/approved/paid/rejected/cancelled');
                $table->string('claim_type', 20)->default('outright')->index()->comment('outright=เบิกจ่ายขาด / refundable=เบิกแบบต้องคืน');
                $table->decimal('returned_amount', 14, 2)->default(0)->comment('ยอดที่รับคืนแล้ว (เบิกแบบต้องคืน)');
                $table->timestamp('returned_at')->nullable()->comment('วันเวลาที่คืนครบ');
                $table->boolean('requested_by_self')->default(false)->comment('ผู้ขอเบิกยื่นเองหรือไม่');
                $table->unsignedBigInteger('created_by')->nullable()->comment('ผู้บันทึก');
                $table->unsignedBigInteger('approved_by')->nullable()->comment('ผู้พิจารณาอนุมัติ');
                $table->timestamp('approved_at')->nullable()->comment('วันเวลาอนุมัติ/ปฏิเสธ');
                $table->text('approval_note')->nullable()->comment('หมายเหตุอนุมัติ/เหตุผลไม่อนุมัติ');
                $table->unsignedBigInteger('paid_by')->nullable()->comment('ผู้จ่ายเงิน');
                $table->unsignedBigInteger('cancelled_by')->nullable()->comment('ผู้ยกเลิก');
                $table->timestamp('cancelled_at')->nullable()->comment('วันเวลายกเลิก');
                $table->text('cancelled_reason')->nullable()->comment('เหตุผลยกเลิก');
                $table->text('note')->nullable()->comment('หมายเหตุเพิ่มเติม');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('welfare_transactions')) {
            Schema::create('welfare_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('account_id')->index()->comment('บัญชีสวัสดิการ');
                $table->unsignedBigInteger('category_id')->nullable()->index()->comment('หมวดหมู่รับ-จ่าย');
                $table->unsignedBigInteger('loan_id')->nullable()->index()->comment('เชื่อมรายการยืม (ถ้ามี)');
                $table->unsignedBigInteger('claim_id')->nullable()->index()->comment('เชื่อมรายการเบิกสวัสดิการ (ถ้ามี)');
                $table->string('transfer_group', 40)->nullable()->index()->comment('รหัสอ้างอิงคู่โอนระหว่างบัญชี');
                $table->unsignedBigInteger('counterpart_account_id')->nullable()->comment('บัญชีคู่โอน (ต้นทาง/ปลายทาง)');
                $table->date('tx_date')->index()->comment('วันที่ทำรายการ');
                $table->time('tx_time')->nullable()->comment('เวลาทำรายการ');
                $table->enum('tx_type', ['income', 'expense'])->index()->comment('income=รายรับ expense=รายจ่าย');
                $table->decimal('amount', 14, 2)->comment('จำนวนเงิน');
                $table->decimal('principal_amount', 14, 2)->nullable()->comment('ส่วนเงินต้น (กรณีรับคืนเงินยืม)');
                $table->decimal('interest_part', 14, 2)->nullable()->comment('ส่วนดอกเบี้ย (กรณีรับคืนเงินยืม)');
                $table->unsignedSmallInteger('installment_no')->nullable()->comment('งวดที่ (กรณีรับคืนเงินยืม)');
                $table->string('repayment_batch', 40)->nullable()->index()->comment('รหัสชุดรับคืนเงินยืม (เงินต้น+ดอกเบี้ยที่รับพร้อมกัน)');
                $table->string('title', 255)->comment('รายการ');
                $table->string('ref_no', 80)->nullable()->comment('เลขที่ใบสำคัญ/อ้างอิง');
                $table->text('note')->nullable()->comment('หมายเหตุ');
                $table->unsignedBigInteger('created_by')->nullable()->comment('ผู้บันทึก');
                $table->timestamps();
                $table->softDeletes()->comment('วันเวลาที่ลบ (soft delete) เพื่อเก็บประวัติและกู้คืนได้');
            });
        }

        if (!Schema::hasTable('welfare_transaction_logs')) {
            Schema::create('welfare_transaction_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('transaction_id')->index()->comment('รายการบัญชีที่ถูกแก้ไข/ลบ');
                $table->string('action', 20)->index()->comment('update / delete / restore');
                $table->json('old_values')->nullable()->comment('ค่าก่อนเปลี่ยน');
                $table->json('new_values')->nullable()->comment('ค่าหลังเปลี่ยน');
                $table->unsignedBigInteger('user_id')->nullable()->index()->comment('ผู้กระทำ');
                $table->timestamp('created_at')->nullable()->index()->comment('วันเวลาที่กระทำ');
            });
        }

        if (!Schema::hasTable('welfare_notifications')) {
            Schema::create('welfare_notifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('recipient_user_id')->nullable()->index()->comment('User ID ผู้รับแจ้งเตือน');
                $table->string('recipient_cid', 20)->nullable()->index()->comment('CID ผู้รับแจ้งเตือน');
                $table->string('recipient_name', 200)->nullable()->comment('ชื่อผู้รับแจ้งเตือน');
                $table->string('recipient_role', 20)->default('borrower')->index()->comment('borrower / officer');
                $table->unsignedBigInteger('loan_id')->nullable()->index()->comment('รายการยืมที่เกี่ยวข้อง');
                $table->unsignedBigInteger('claim_id')->nullable()->index()->comment('รายการเบิกสวัสดิการที่เกี่ยวข้อง');
                $table->string('event_type', 40)->index()->comment('ประเภทเหตุการณ์แจ้งเตือน');
                $table->string('title', 255)->comment('หัวข้อแจ้งเตือน');
                $table->text('message')->comment('รายละเอียดแจ้งเตือน');
                $table->boolean('is_read')->default(false)->index()->comment('อ่านแล้วหรือยัง');
                $table->timestamp('read_at')->nullable()->comment('วันเวลาที่อ่าน');
                $table->string('moph_alert_status', 20)->default('skipped')->comment('skipped / sent / failed');
                $table->timestamp('moph_alert_sent_at')->nullable()->comment('วันเวลาส่ง MOPH Alert');
                $table->text('moph_alert_error')->nullable()->comment('ข้อความ error จาก MOPH Alert');
                $table->unsignedBigInteger('created_by')->nullable()->comment('ผู้กระทำ');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('welfare_settings')) {
            Schema::create('welfare_settings', function (Blueprint $table) {
                $table->id();
                $table->string('setting_key', 80)->unique()->comment('คีย์การตั้งค่า');
                $table->text('setting_value')->nullable()->comment('ค่าที่ตั้งไว้');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('welfare_loan_queues')) {
            Schema::create('welfare_loan_queues', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index()->comment('User ID ผู้มีสิทธิ์ยืม');
                $table->string('cid', 20)->nullable()->index()->comment('CID ใช้จับคู่ผู้ใช้และส่ง MOPH Alert');
                $table->string('full_name', 200)->comment('ชื่อ-สกุล เจ้าหน้าที่');
                $table->string('position', 200)->nullable()->comment('ตำแหน่ง');
                $table->string('department', 200)->nullable()->comment('กลุ่มงาน/แผนก');
                $table->unsignedInteger('queue_no')->default(1)->index()->comment('ลำดับคิว');
                $table->string('status', 20)->default('waiting')->index()->comment('waiting/open/used/suspended');
                $table->unsignedBigInteger('loan_id')->nullable()->index()->comment('คำขอยืมที่ใช้สิทธิ์คิวนี้');
                $table->timestamp('notified_at')->nullable()->comment('วันเวลาแจ้งเตือนเปิดสิทธิ์ล่าสุด');
                $table->unsignedSmallInteger('notify_count')->default(0)->comment('จำนวนครั้งที่ส่งแจ้งเตือน');
                $table->string('last_moph_status', 20)->nullable()->comment('sent/failed/skipped');
                $table->string('note', 500)->nullable()->comment('หมายเหตุ');
                $table->timestamp('opened_at')->nullable()->comment('วันเวลาเปิดสิทธิ์');
                $table->timestamp('used_at')->nullable()->comment('วันเวลาใช้สิทธิ์ยื่นคำขอ');
                $table->unsignedBigInteger('created_by')->nullable()->comment('ผู้เพิ่มคิว');
                $table->unsignedBigInteger('updated_by')->nullable()->comment('ผู้แก้ไขล่าสุด');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('welfare_loan_queues');
        Schema::dropIfExists('welfare_notifications');
        Schema::dropIfExists('welfare_transaction_logs');
        Schema::dropIfExists('welfare_transactions');
        Schema::dropIfExists('welfare_claims');
        Schema::dropIfExists('welfare_loan_installments');
        Schema::dropIfExists('welfare_loans');
        Schema::dropIfExists('welfare_officers');
        Schema::dropIfExists('welfare_categories');
        Schema::dropIfExists('welfare_accounts');
        Schema::dropIfExists('welfare_settings');
    }
};
