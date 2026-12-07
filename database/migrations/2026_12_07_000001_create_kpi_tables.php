<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('kpi_teams')) {
            Schema::create('kpi_teams', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->unique()->comment('รหัสทีมนำ (ใช้อ้างอิง ไม่เปลี่ยน)');
                $table->string('name', 50)->comment('ชื่อย่อทีม');
                $table->string('full_name')->nullable()->comment('ชื่อเต็มทีม');
                $table->unsignedSmallInteger('sort_order')->default(0)->comment('ลำดับแสดง');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('kpi_units')) {
            Schema::create('kpi_units', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->unique()->comment('รหัสหน่วยงาน: ตัวเลข=ดึงจาก backoffice, ขึ้นต้น U=เพิ่มเอง');
                $table->string('name')->comment('ชื่อหน่วยงาน');
                $table->unsignedSmallInteger('sort_order')->default(0)->comment('ลำดับแสดง');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('kpi_categories')) {
            Schema::create('kpi_categories', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->unique()->comment('รหัสหมวด (ใช้อ้างอิง ไม่เปลี่ยน)');
                $table->string('name')->comment('ชื่อหมวดตัวชี้วัด');
                $table->unsignedSmallInteger('sort_order')->default(0)->comment('ลำดับแสดง');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('kpi_templates')) {
            Schema::create('kpi_templates', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->unique()->comment('รหัสตัวชี้วัด');
                $table->string('name', 500)->comment('ชื่อตัวชี้วัด');
                $table->text('definition')->nullable()->comment('ความหมาย/นิยาม');
                $table->string('numerator', 500)->nullable()->comment('ตัวตั้ง (A)');
                $table->string('denominator', 500)->nullable()->comment('ตัวหาร (B)');
                $table->unsignedInteger('multiplier')->default(100)->comment('ตัวคูณ 0=นับจำนวน, 100=ร้อยละ, 1000, 100000');
                $table->unsignedTinyInteger('frequency')->default(1)->comment('รอบการส่ง (เดือน) 1,3,6,12');
                $table->string('source_name')->nullable()->comment('แหล่งข้อมูล เช่น HOSxP, HDC, ทะเบียนหน่วยงาน');
                $table->text('note')->nullable()->comment('วิธีบันทึก/หมายเหตุ');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('kpi_items')) {
            Schema::create('kpi_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('budget_year')->comment('ปีงบประมาณ พ.ศ.');
                $table->string('template_code', 30)->comment('อ้างอิง kpi_templates.code');
                $table->string('owner_type', 10)->comment('org=องค์กร, team=ทีมนำ, unit=หน่วยงาน');
                $table->string('owner_code', 30)->comment('ORG, kpi_teams.code หรือ kpi_units.code');
                $table->string('owner_name')->nullable()->comment('ชื่อหน่วยงาน ณ วันที่มอบ');
                $table->string('category_code', 30)->nullable()->comment('อ้างอิง kpi_categories.code');
                $table->string('target_op', 2)->nullable()->comment('เกณฑ์ >=,>,<=,<,= ว่าง=ไม่กำหนดเป้า');
                $table->decimal('target_value', 12, 2)->nullable()->comment('ค่าเป้าหมาย');
                $table->boolean('show_org')->default(false)->comment('1=แสดงในหน้า KPI องค์กร');
                $table->unsignedSmallInteger('sort_order')->default(0)->comment('ลำดับแสดง');
                $table->char('active', 1)->default('Y')->comment('Y=ใช้งาน N=ยกเลิกใช้');
                $table->timestamps();
                $table->softDeletes();

                $table->unique(['budget_year', 'template_code', 'owner_type', 'owner_code'], 'kpi_items_uniq');
                $table->index(['budget_year', 'owner_type', 'owner_code'], 'kpi_items_owner_idx');
            });
        }

        if (!Schema::hasTable('kpi_item_users')) {
            Schema::create('kpi_item_users', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('item_id')->comment('อ้างอิง kpi_items.id');
                $table->unsignedBigInteger('user_id')->comment('ผู้รับผิดชอบ อ้างอิง users.id');
                $table->timestamps();

                $table->unique(['item_id', 'user_id'], 'kpi_item_users_uniq');
                $table->index('user_id', 'kpi_item_users_user_idx');
            });
        }

        if (!Schema::hasTable('kpi_results')) {
            Schema::create('kpi_results', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('item_id')->comment('อ้างอิง kpi_items.id');
                $table->date('period')->comment('วันแรกของรอบ');
                $table->decimal('a_value', 14, 2)->nullable()->comment('ตัวตั้ง');
                $table->decimal('b_value', 14, 2)->nullable()->comment('ตัวหาร');
                $table->decimal('value', 14, 2)->nullable()->comment('ผลที่คำนวณได้ ว่าง=ไม่มีเคส');
                $table->boolean('no_case')->default(false)->comment('1=รอบนี้ไม่มีเคส');
                $table->string('target_op', 2)->nullable()->comment('เกณฑ์ ณ วันที่ยืนยัน');
                $table->decimal('target_value', 12, 2)->nullable()->comment('ค่าเป้า ณ วันที่ยืนยัน');
                $table->text('analysis')->nullable()->comment('สาเหตุและแนวทางพัฒนา');
                $table->string('source_note')->nullable()->comment('ที่มาของข้อมูลรอบนี้');
                $table->date('data_as_of')->nullable()->comment('ข้อมูล ณ วันที่');
                $table->unsignedBigInteger('confirmed_by')->nullable()->comment('ผู้ยืนยัน users.id');
                $table->dateTime('confirmed_at')->nullable()->comment('วันเวลาที่ยืนยัน');
                $table->timestamps();

                $table->unique(['item_id', 'period'], 'kpi_results_uniq');
            });
        }

        if (!Schema::hasTable('kpi_result_logs')) {
            Schema::create('kpi_result_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('item_id')->comment('อ้างอิง kpi_items.id');
                $table->unsignedBigInteger('result_id')->comment('อ้างอิง kpi_results.id (แถวอาจถูกยกเลิกไปแล้ว)');
                $table->string('action', 10)->default('edit')->comment('edit=แก้ไข, cancel=ยกเลิกผล');
                $table->unsignedBigInteger('user_id')->comment('ผู้แก้ไข users.id');
                $table->text('old_data')->comment('ค่าก่อนแก้ (JSON)');
                $table->string('reason', 500)->comment('เหตุผลที่แก้/ยกเลิก');
                $table->timestamps();

                $table->index('result_id', 'kpi_result_logs_result_idx');
                $table->index('item_id', 'kpi_result_logs_item_idx');
            });
        }
    }

    public function down(): void
    {
        foreach (['kpi_result_logs', 'kpi_results', 'kpi_item_users', 'kpi_items', 'kpi_templates', 'kpi_categories', 'kpi_units', 'kpi_teams'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
