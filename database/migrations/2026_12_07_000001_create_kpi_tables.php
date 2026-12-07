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
                $table->unsignedInteger('multiplier')->default(100)->comment('ตัวคูณ 0=นับจำนวน, 1=ค่าตัวเลข/ดัชนี/ระดับ, 100=ร้อยละ, 1000, 100000');
                $table->string('unit_label', 50)->nullable()->comment('หน่วยแสดงผล เช่น บาท, เดือน, ระดับ');
                $table->string('aggregation', 12)->default('auto')->comment('วิธีสรุปสะสม auto,sum,latest,avg');
                $table->boolean('allow_negative')->default(false)->comment('1=อนุญาตค่าติดลบ เช่น EBITDA');
                $table->json('scale_labels')->nullable()->comment('ป้ายระดับ/เกรด เช่น {"1":"D","3":"B","5":"A"}');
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
                $table->unsignedSmallInteger('baseline_year')->nullable()->comment('ปีงบฐานอ้างอิง พ.ศ.');
                $table->decimal('baseline_value', 14, 2)->nullable()->comment('ค่าฐานอ้างอิง');
                $table->string('baseline_note', 255)->nullable()->comment('หมายเหตุค่าฐานอ้างอิง');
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

        if (!Schema::hasTable('kpi_strategic_plans')) {
            Schema::create('kpi_strategic_plans', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->unique()->comment('รหัสแผน เช่น PLAN2570');
                $table->string('name')->comment('ชื่อแผนยุทธศาสตร์');
                $table->unsignedSmallInteger('start_year')->comment('ปีงบเริ่มต้น พ.ศ.');
                $table->unsignedSmallInteger('end_year')->comment('ปีงบสิ้นสุด พ.ศ.');
                $table->text('vision')->comment('วิสัยทัศน์');
                $table->text('long_focus')->nullable()->comment('เข็มมุ่งระยะ 5 ปี');
                $table->string('motto')->nullable()->comment('คำขวัญค่านิยมองค์กร');
                $table->json('values_json')->nullable()->comment('ค่านิยมองค์กร VALUE (JSON)');
                $table->json('core_competencies_json')->nullable()->comment('สมรรถนะหลัก Core Competency (JSON)');
                $table->json('investment_gates_json')->nullable()->comment('เกณฑ์ผ่านประตูลงทุน (JSON)');
                $table->string('sp_code', 30)->default('SP0.0.01')->comment('รหัสตัวชี้วัดความสำเร็จของแผน');
                $table->decimal('target_score', 5, 2)->default(80.00)->comment('เกณฑ์คะแนนความสำเร็จของแผน (%)');
                $table->string('scoring_mode', 20)->default('pass_fail')->comment('วิธีคิดคะแนน pass_fail หรือ proportional');
                $table->char('active', 1)->default('Y')->comment('Y=ใช้งาน N=ปิด');
                $table->timestamps();
                $table->softDeletes();

                $table->index(['start_year', 'end_year'], 'kpi_strategic_plans_years_idx');
            });
        }

        if (!Schema::hasTable('kpi_strategic_plan_years')) {
            Schema::create('kpi_strategic_plan_years', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('plan_id')->comment('อ้างอิง kpi_strategic_plans.id');
                $table->unsignedSmallInteger('budget_year')->comment('ปีงบประมาณ พ.ศ.');
                $table->string('roadmap_title', 150)->nullable()->comment('หัวข้อ Roadmap ประจำปี');
                $table->text('roadmap_detail')->nullable()->comment('รายละเอียด Roadmap ประจำปี');
                $table->decimal('target_score', 5, 2)->nullable()->comment('เกณฑ์คะแนนแผนเฉพาะปีนี้ (ว่าง=ใช้ค่าแผนหลัก)');
                $table->json('strategy_weights_json')->nullable()->comment('น้ำหนักยุทธศาสตร์เฉพาะปีนี้ (JSON map code=>weight)');
                $table->timestamps();

                $table->unique(['plan_id', 'budget_year'], 'kpi_plan_years_uniq');
            });
        }

        if (!Schema::hasTable('kpi_strategic_nodes')) {
            Schema::create('kpi_strategic_nodes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('plan_id')->comment('อ้างอิง kpi_strategic_plans.id');
                $table->unsignedBigInteger('parent_id')->nullable()->comment('โหนดแม่ในตารางเดียวกัน');
                $table->string('node_type', 16)->comment('mission, strategy, goal, tactic');
                $table->string('code', 30)->comment('รหัส เช่น M1, S1, G1, 1.1');
                $table->string('tag', 30)->nullable()->comment('แท็กกลยุทธ์ เช่น ST, WO1, WT, SO, PCT');
                $table->string('name', 500)->comment('ชื่อโหนด');
                $table->text('description')->nullable()->comment('คำอธิบาย/ผลลัพธ์ที่คาดหวัง');
                $table->decimal('weight', 5, 2)->nullable()->comment('น้ำหนักถ่วง (%) สำหรับยุทธศาสตร์');
                $table->string('color', 20)->nullable()->comment('สีประจำยุทธศาสตร์ (hex)');
                $table->unsignedSmallInteger('sort_order')->default(0)->comment('ลำดับแสดง');
                $table->timestamps();
                $table->softDeletes();

                $table->index(['plan_id', 'node_type'], 'kpi_strategic_nodes_plan_type_idx');
                $table->index('parent_id', 'kpi_strategic_nodes_parent_idx');
            });
        }

        if (!Schema::hasTable('kpi_annual_focuses')) {
            Schema::create('kpi_annual_focuses', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('plan_id')->comment('อ้างอิง kpi_strategic_plans.id');
                $table->unsignedSmallInteger('budget_year')->comment('ปีงบประมาณ พ.ศ.');
                $table->string('title', 500)->comment('หัวข้อเข็มมุ่งประจำปี');
                $table->text('description')->nullable()->comment('รายละเอียดเข็มมุ่ง');
                $table->unsignedSmallInteger('sort_order')->default(0)->comment('ลำดับแสดง');
                $table->timestamps();
                $table->softDeletes();

                $table->index(['plan_id', 'budget_year'], 'kpi_annual_focuses_plan_year_idx');
            });
        }

        if (!Schema::hasTable('kpi_strategy_links')) {
            Schema::create('kpi_strategy_links', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tactic_id')->comment('อ้างอิง kpi_strategic_nodes.id (node_type=tactic)');
                $table->unsignedBigInteger('item_id')->comment('อ้างอิง kpi_items.id');
                $table->unsignedBigInteger('annual_focus_id')->nullable()->comment('อ้างอิง kpi_annual_focuses.id (ถ้าเป็นเข็มมุ่ง)');
                $table->string('sp_code', 30)->nullable()->comment('รหัสยุทธศาสตร์ เช่น SP1.2.01');
                $table->string('source_tag', 60)->nullable()->comment('ที่มา เช่น PCT, จากแผน, เกณฑ์ กสธ.');
                $table->decimal('weight', 6, 2)->nullable()->comment('น้ำหนักรายตัวภายในยุทธศาสตร์ (ว่าง=เฉลี่ยเท่ากัน)');
                $table->boolean('is_primary')->default(true)->comment('1=ตัวชี้วัดหลักคิดคะแนนยุทธศาสตร์, 0=ตัวชี้วัดสนับสนุน');
                $table->unsignedSmallInteger('sort_order')->default(0)->comment('ลำดับแสดง');
                $table->timestamps();

                $table->unique(['tactic_id', 'item_id'], 'kpi_strategy_links_uniq');
                $table->index('item_id', 'kpi_strategy_links_item_idx');
                $table->index('annual_focus_id', 'kpi_strategy_links_focus_idx');
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'kpi_strategy_links',
            'kpi_annual_focuses',
            'kpi_strategic_nodes',
            'kpi_strategic_plan_years',
            'kpi_strategic_plans',
            'kpi_result_logs',
            'kpi_results',
            'kpi_item_users',
            'kpi_items',
            'kpi_templates',
            'kpi_categories',
            'kpi_units',
            'kpi_teams',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
