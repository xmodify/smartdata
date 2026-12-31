<?php

namespace Database\Seeders;

use App\Models\SysModule;
use App\Models\SysSubModule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ModuleRegistrySeeder extends Seeder
{
    public function run(): void
    {
        if (!Schema::hasTable('sys_modules') || !Schema::hasTable('sys_sub_modules')) {
            return;
        }

        $this->seedModulesAndSubModules();
        $this->migrateLegacyUserModules();
    }

    public function seedModulesAndSubModules(): void
    {
        // Snapshot legacy `dashboard` module permissions before moving its sub-modules to `hosxp` / `admin`
        $legacyDashboard = SysModule::where('code', 'dashboard')->first();
        $legacyDashUserIds = [];
        $legacyDashSubByUser = [];
        if ($legacyDashboard && Schema::hasTable('sys_user_modules')) {
            $legacyDashUserIds = DB::table('sys_user_modules')
                ->where('module_id', $legacyDashboard->id)
                ->pluck('user_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (Schema::hasTable('sys_user_sub_modules')) {
                $legacyDashSubIds = SysSubModule::where('module_id', $legacyDashboard->id)
                    ->pluck('code', 'id');

                if ($legacyDashSubIds->isNotEmpty()) {
                    $rows = DB::table('sys_user_sub_modules')
                        ->whereIn('sub_module_id', $legacyDashSubIds->keys()->all())
                        ->get(['user_id', 'sub_module_id']);
                    foreach ($rows as $row) {
                        $code = $legacyDashSubIds->get($row->sub_module_id);
                        if ($code) {
                            $legacyDashSubByUser[(int) $row->user_id][] = $code;
                        }
                    }
                }
            }
        }

        $modules = [
            // ─── Group 1: Analytics & Dashboards ─────────────────────────
            [
                'code' => 'hosxp',
                'name' => 'รายงานข้อมูลบริการ HOSxP',
                'short_name' => 'HOSxP',
                'description' => 'รายงานสถิติและข้อมูลบริการผู้ป่วยทุกแผนก รายโรคสำคัญ และข้อมูลพื้นฐาน HOSxP',
                'group_code' => 'analytics',
                'icon' => 'fas fa-hospital-user',
                'color' => '#0268c7',
                'entry_route' => 'hosxp.overview',
                'ai_target_db' => 'hosxp',
                'ai_system_prompt' => 'คุณคือดองกี้ AI ผู้ช่วยประจำโมดูลรายงานและข้อมูลบริการ HOSxP ของโรงพยาบาล เชี่ยวชาญด้านข้อมูลผู้ป่วยนอก (OPD), ผู้ป่วยใน (IPD), ฉุกเฉิน (ER), เภสัชกรรม, Lab, รหัสโรค ICD-10, กลุ่มโรค 506, Refer และมาตรฐาน CPG ของโรงพยาบาล',
                'sort_order' => 10,
                'sub_modules' => [
                    ['code' => 'hosxp.overview', 'group_label' => 'ภาพรวมและสถิติ', 'name' => 'สถานการณ์วันนี้', 'icon' => 'fas fa-tower-broadcast', 'route_name' => 'hosxp.overview', 'active_pattern' => 'hosxp.overview', 'sort_order' => 1],
                    ['code' => 'dashboard.oapp', 'group_label' => 'ภาพรวมและสถิติ', 'name' => 'ตารางนัดหมายผู้ป่วย', 'icon' => 'fas fa-calendar-days', 'route_name' => 'dashboard.oapp', 'active_pattern' => 'dashboard.oapp*', 'open_new_tab' => true, 'sort_order' => 2],
                    ['code' => 'dashboard.ipd_wait_dch', 'group_label' => 'ภาพรวมและสถิติ', 'name' => 'ผู้ป่วยในรอสรุป Chart', 'icon' => 'fas fa-file-invoice', 'route_name' => 'ipd.wait_dchsummary', 'active_pattern' => 'ipd.wait_dchsummary*', 'open_new_tab' => true, 'sort_order' => 3],
                    ['code' => 'hosxp.stats', 'group_label' => 'ภาพรวมและสถิติ', 'name' => 'สถิติกลุ่มโรค', 'icon' => 'fas fa-chart-bar', 'route_name' => 'hosxp.stats.index', 'active_pattern' => 'hosxp.stats.*', 'sort_order' => 4],
                    ['code' => 'hosxp.refer', 'group_label' => 'ภาพรวมและสถิติ', 'name' => 'รับ-ส่ง Refer', 'icon' => 'fas fa-ambulance', 'route_name' => 'hosxp.refer.index', 'active_pattern' => 'hosxp.refer.*', 'sort_order' => 5],
                    ['code' => 'hosxp.death', 'group_label' => 'ภาพรวมและสถิติ', 'name' => 'การเสียชีวิต Death', 'icon' => 'fas fa-file-medical-alt', 'route_name' => 'hosxp.death.index', 'active_pattern' => 'hosxp.death.*', 'sort_order' => 6],

                    ['code' => 'hosxp.opd', 'group_label' => 'งานบริการผู้ป่วย', 'name' => 'ผู้ป่วยนอก (OPD)', 'icon' => 'fas fa-user-nurse', 'route_name' => 'hosxp.opd.index', 'active_pattern' => 'hosxp.opd.*', 'sort_order' => 10],
                    ['code' => 'hosxp.ipd', 'group_label' => 'งานบริการผู้ป่วย', 'name' => 'ผู้ป่วยใน (IPD)', 'icon' => 'fas fa-bed-pulse', 'route_name' => 'hosxp.ipd.index', 'active_pattern' => 'hosxp.ipd.*', 'sort_order' => 11],
                    ['code' => 'hosxp.er', 'group_label' => 'งานบริการผู้ป่วย', 'name' => 'อุบัติเหตุ-ฉุกเฉิน (ER)', 'icon' => 'fas fa-truck-medical', 'route_name' => 'hosxp.er.index', 'active_pattern' => 'hosxp.er.*', 'sort_order' => 12],
                    ['code' => 'hosxp.icu', 'group_label' => 'งานบริการผู้ป่วย', 'name' => 'ผู้ป่วยวิกฤต (ICU)', 'icon' => 'fas fa-heart-pulse', 'route_name' => 'hosxp.icu.index', 'active_pattern' => 'hosxp.icu.*', 'sort_order' => 13],
                    ['code' => 'hosxp.lr', 'group_label' => 'งานบริการผู้ป่วย', 'name' => 'ห้องคลอด (LR)', 'icon' => 'fas fa-baby-carriage', 'route_name' => 'hosxp.lr.index', 'active_pattern' => 'hosxp.lr.*', 'sort_order' => 14],
                    ['code' => 'hosxp.operation', 'group_label' => 'งานบริการผู้ป่วย', 'name' => 'ห้องผ่าตัด (OR)', 'icon' => 'fas fa-procedures', 'route_name' => 'hosxp.operation.index', 'active_pattern' => 'hosxp.operation.*', 'sort_order' => 15],
                    ['code' => 'hosxp.ncd', 'group_label' => 'งานบริการผู้ป่วย', 'name' => 'คลินิกโรคเรื้อรัง (NCD)', 'icon' => 'fas fa-clipboard-list', 'route_name' => 'hosxp.ncd.index', 'active_pattern' => 'hosxp.ncd.*', 'sort_order' => 16],

                    ['code' => 'hosxp.phar', 'group_label' => 'สนับสนุนการรักษา', 'name' => 'เภสัชกรรม', 'icon' => 'fas fa-pills', 'route_name' => 'hosxp.phar.index', 'active_pattern' => 'hosxp.phar.*', 'sort_order' => 20],
                    ['code' => 'hosxp.lab', 'group_label' => 'สนับสนุนการรักษา', 'name' => 'ห้องปฏิบัติการ (Lab)', 'icon' => 'fas fa-vial', 'route_name' => 'hosxp.lab.index', 'active_pattern' => 'hosxp.lab.*', 'sort_order' => 21],
                    ['code' => 'hosxp.ct_scan', 'group_label' => 'สนับสนุนการรักษา', 'name' => 'CT Scan', 'icon' => 'fas fa-x-ray', 'route_name' => 'hosxp.ct_scan.index', 'active_pattern' => 'hosxp.ct_scan.*', 'sort_order' => 22],
                    ['code' => 'hosxp.dent', 'group_label' => 'สนับสนุนการรักษา', 'name' => 'ทันตกรรม', 'icon' => 'fas fa-tooth', 'route_name' => 'hosxp.dent.index', 'active_pattern' => 'hosxp.dent.*', 'sort_order' => 23],
                    ['code' => 'hosxp.physic', 'group_label' => 'สนับสนุนการรักษา', 'name' => 'กายภาพบำบัด', 'icon' => 'fas fa-walking', 'route_name' => 'hosxp.physic.index', 'active_pattern' => 'hosxp.physic.*', 'sort_order' => 24],
                    ['code' => 'hosxp.hmed', 'group_label' => 'สนับสนุนการรักษา', 'name' => 'แพทย์แผนไทย', 'icon' => 'fas fa-leaf', 'route_name' => 'hosxp.hmed.index', 'active_pattern' => 'hosxp.hmed.*', 'sort_order' => 25],
                    ['code' => 'hosxp.pcu', 'group_label' => 'สนับสนุนการรักษา', 'name' => 'งานเชิงรุก (PCU)', 'icon' => 'fas fa-hand-holding-heart', 'route_name' => 'hosxp.pcu.index', 'active_pattern' => 'hosxp.pcu.*', 'sort_order' => 26],

                    ['code' => 'hosxp.diagnosis.opd', 'group_label' => 'รายโรคสำคัญ', 'name' => 'รายโรคสำคัญ OPD', 'icon' => 'fas fa-virus', 'route_name' => 'hosxp.diagnosis.index', 'route_params' => ['category' => 'opd'], 'active_pattern' => 'hosxp.diagnosis.index', 'sort_order' => 40],
                    ['code' => 'hosxp.diagnosis.ipd', 'group_label' => 'รายโรคสำคัญ', 'name' => 'รายโรคสำคัญ IPD', 'icon' => 'fas fa-procedures', 'route_name' => 'hosxp.diagnosis.index', 'route_params' => ['category' => 'ipd'], 'active_pattern' => 'hosxp.diagnosis.index', 'sort_order' => 41],
                    ['code' => 'hosxp.diagnosis.refer', 'group_label' => 'รายโรคสำคัญ', 'name' => 'รายโรคสำคัญ Refer', 'icon' => 'fas fa-truck-medical', 'route_name' => 'hosxp.diagnosis.index', 'route_params' => ['category' => 'refer'], 'active_pattern' => 'hosxp.diagnosis.index', 'sort_order' => 42],
                    ['code' => 'hosxp.diagnosis.ic', 'group_label' => 'รายโรคสำคัญ', 'name' => 'โรคเฝ้าระวังระบบ IC', 'icon' => 'fas fa-shield-virus', 'route_name' => 'hosxp.diagnosis.index', 'route_params' => ['category' => 'ic'], 'active_pattern' => 'hosxp.diagnosis.index', 'sort_order' => 43],

                    ['code' => 'hosxp.setting', 'group_label' => 'ข้อมูลพื้นฐาน', 'name' => 'ข้อมูลพื้นฐาน HOSxP', 'icon' => 'fas fa-database', 'route_name' => 'hosxp.setting.index', 'active_pattern' => 'hosxp.setting.*', 'sort_order' => 50],
                ],
            ],
            [
                'code' => 'hr_payroll',
                'name' => 'บุคลากรและการเงิน',
                'short_name' => 'บุคลากร-การเงิน',
                'description' => 'งานบุคลากร (HRD) การลงเวลาปฏิบัติงาน เงินเดือน และค่าตอบแทนบุคลากร',
                'group_code' => 'analytics',
                'icon' => 'fas fa-users-gear',
                'color' => '#059669',
                'entry_route' => 'backoffice.hrd.index',
                'ai_target_db' => 'backoffice',
                'ai_system_prompt' => 'คุณคือดองกี้ AI ผู้ช่วยประจำโมดูลบุคลากรและการเงินของโรงพยาบาล เชี่ยวชาญด้านข้อมูลกำลังคน (HRD) การลงเวลา การลา เงินเดือน และค่าตอบแทน',
                'sort_order' => 20,
                'sub_modules' => [
                    ['code' => 'backoffice.hrd', 'group_label' => 'บุคลากรและการเงิน', 'name' => 'งานบุคลากร (HRD)', 'icon' => 'fas fa-id-card', 'route_name' => 'backoffice.hrd.index', 'active_pattern' => 'backoffice.hrd.index', 'sort_order' => 1],
                    ['code' => 'backoffice.salary', 'group_label' => 'บุคลากรและการเงิน', 'name' => 'เงินเดือน-ค่าตอบแทน', 'icon' => 'fas fa-money-bill-wave', 'route_name' => 'backoffice.salary.index', 'active_pattern' => 'backoffice.salary.*', 'sort_order' => 2],
                    ['code' => 'backoffice.hrd.checkin', 'group_label' => 'บุคลากรและการเงิน', 'name' => 'การลงเวลาปฏิบัติงาน', 'icon' => 'fas fa-clock', 'route_name' => 'backoffice.hrd.checkin', 'active_pattern' => 'backoffice.hrd.checkin|backoffice.hrd.pdf.*', 'sort_order' => 3],
                ],
            ],
            [
                'code' => 'warehouse',
                'name' => 'ระบบคลังและเบิกจ่าย',
                'short_name' => 'ระบบคลัง',
                'description' => 'คลังพัสดุ คลังยา การเบิก-จ่าย รพ.สต. จุดสั่งซื้อ และส่งออก/อัปโหลด MOPH F5',
                'group_code' => 'analytics',
                'icon' => 'fas fa-warehouse',
                'color' => '#ea580c',
                'entry_route' => 'backoffice.warehouse.index',
                'ai_target_db' => 'backoffice',
                'ai_system_prompt' => 'คุณคือดองกี้ AI ผู้ช่วยประจำโมดูลระบบคลังและเบิกจ่ายของโรงพยาบาล เชี่ยวชาญด้านสต็อกคลังพัสดุ คลังยา การเบิกจ่าย รพ.สต. Reorder Point และมาตรฐานข้อมูล MOPH F5',
                'sort_order' => 22,
                'sub_modules' => [
                    ['code' => 'backoffice.warehouse', 'group_label' => 'คลังพัสดุและยา', 'name' => 'ระบบคลังและเบิกจ่าย / MOPH F5', 'icon' => 'fas fa-warehouse', 'route_name' => 'backoffice.warehouse.index', 'active_pattern' => 'backoffice.warehouse.*', 'has_crud' => true, 'sort_order' => 1],
                ],
            ],
            [
                'code' => 'asset',
                'name' => 'งานทรัพย์สินและครุภัณฑ์',
                'short_name' => 'ทรัพย์สิน',
                'description' => 'ทะเบียนครุภัณฑ์ ค่าเสื่อมราคา รายการซอฟต์แวร์ และพิมพ์รายงานทรัพย์สิน PDF',
                'group_code' => 'analytics',
                'icon' => 'fas fa-boxes-stacked',
                'color' => '#4f46e5',
                'entry_route' => 'backoffice.asset.index',
                'ai_target_db' => 'backoffice',
                'ai_system_prompt' => 'คุณคือดองกี้ AI ผู้ช่วยประจำโมดูลงานทรัพย์สินและครุภัณฑ์ของโรงพยาบาล เชี่ยวชาญด้านทะเบียนครุภัณฑ์ การคำนวณค่าเสื่อมราคา การจำหน่าย และการตรวจสอบซอฟต์แวร์',
                'sort_order' => 24,
                'sub_modules' => [
                    ['code' => 'backoffice.asset', 'group_label' => 'ทะเบียนทรัพย์สิน', 'name' => 'งานทรัพย์สิน/ครุภัณฑ์', 'icon' => 'fas fa-boxes-stacked', 'route_name' => 'backoffice.asset.index', 'active_pattern' => 'backoffice.asset.*', 'sort_order' => 1],
                ],
            ],
            [
                'code' => 'incident',
                'name' => 'บริหารความเสี่ยงและอุบัติการณ์',
                'short_name' => 'อุบัติการณ์',
                'description' => 'รายงานอุบัติการณ์ Med Error ชุดข้อมูล NRLS และระบบวิเคราะห์สาเหตุ RCA',
                'group_code' => 'analytics',
                'icon' => 'fas fa-triangle-exclamation',
                'color' => '#dc2626',
                'entry_route' => 'backoffice.incident.index',
                'ai_target_db' => 'backoffice',
                'ai_system_prompt' => 'คุณคือดองกี้ AI ผู้ช่วยประจำโมดูลบริหารความเสี่ยงและอุบัติการณ์ (RM) ของโรงพยาบาล เชี่ยวชาญด้านระดับความรุนแรง A-I, Med Error, การส่งออก NRLS และการวิเคราะห์สาเหตุรากเหง้า (RCA) ตามมาตรฐาน HA',
                'sort_order' => 26,
                'sub_modules' => [
                    ['code' => 'backoffice.incident', 'group_label' => 'รายงานอุบัติการณ์', 'name' => 'ภาพรวมอุบัติการณ์', 'icon' => 'fas fa-chart-pie', 'route_name' => 'backoffice.incident.index', 'active_pattern' => 'backoffice.incident.index|backoffice.incident.program_detail|backoffice.incident.matrix_detail|backoffice.incident.table_detail', 'sort_order' => 1],
                    ['code' => 'backoffice.incident.med_error', 'group_label' => 'รายงานอุบัติการณ์', 'name' => 'รายงาน Med Error', 'icon' => 'fas fa-pills', 'route_name' => 'backoffice.incident.med_error', 'active_pattern' => 'backoffice.incident.med_error*', 'sort_order' => 2],
                    ['code' => 'backoffice.incident.nrls', 'group_label' => 'ส่งออกข้อมูล NRLS', 'name' => 'ส่งออก NRLS', 'icon' => 'fas fa-file-export', 'route_name' => 'backoffice.incident.nrls', 'active_pattern' => 'backoffice.incident.nrls|backoffice.incident.nrls_export', 'sort_order' => 10],
                    ['code' => 'backoffice.incident.nrls_dataset', 'group_label' => 'ส่งออกข้อมูล NRLS', 'name' => 'ชุดข้อมูล NRLS Dataset', 'icon' => 'fas fa-database', 'route_name' => 'backoffice.incident.nrls_dataset', 'active_pattern' => 'backoffice.incident.nrls_dataset*', 'sort_order' => 11],
                    ['code' => 'backoffice.incident.nrls_edit', 'group_label' => 'ส่งออกข้อมูล NRLS', 'name' => 'ตรวจสอบ/แก้ไข NRLS', 'icon' => 'fas fa-pen-to-square', 'route_name' => 'backoffice.incident.nrls_edit', 'active_pattern' => 'backoffice.incident.nrls_edit*', 'sort_order' => 12],
                    ['code' => 'backoffice.incident.rca', 'group_label' => 'วิเคราะห์สาเหตุ (RCA)', 'name' => 'บันทึกและติดตาม RCA', 'icon' => 'fas fa-magnifying-glass-chart', 'route_name' => 'backoffice.incident.rca', 'active_pattern' => 'backoffice.incident.rca*', 'has_crud' => true, 'sort_order' => 20],
                ],
            ],

            [
                'code' => 'kpi',
                'name' => 'ระบบตัวชี้วัด (Smart KPI)',
                'short_name' => 'Smart KPI',
                'description' => 'บันทึกและติดตามตัวชี้วัดระดับองค์กร ทีมนำ และหน่วยงาน พร้อมนิยามและแหล่งที่มาของข้อมูล',
                'group_code' => 'analytics',
                'icon' => 'fas fa-bullseye',
                'color' => '#0e7490',
                'entry_route' => 'kpi.mine',
                'ai_target_db' => 'mysql',
                'ai_system_prompt' => 'คุณคือดองกี้ AI ผู้ช่วยประจำระบบตัวชี้วัด Smart KPI ของโรงพยาบาล ช่วยสรุปผลตัวชี้วัด ตัวที่ไม่ผ่านเกณฑ์ ตัวที่ค้างส่ง และอธิบายนิยามตัวชี้วัด',
                'sort_order' => 28,
                'sub_modules' => [
                    ['code' => 'kpi.mine', 'group_label' => 'บันทึกผล', 'name' => 'งานของฉัน', 'icon' => 'fas fa-list-check', 'route_name' => 'kpi.mine', 'active_pattern' => 'kpi.mine', 'sort_order' => 1],
                    ['code' => 'kpi.strategy', 'group_label' => 'ทิศทางองค์กร', 'name' => 'แผนยุทธศาสตร์ รพ.', 'icon' => 'fas fa-compass', 'route_name' => 'kpi.strategy', 'active_pattern' => 'kpi.strategy', 'sort_order' => 5],
                    ['code' => 'kpi.org', 'group_label' => 'ติดตามผล', 'name' => 'KPI องค์กร', 'icon' => 'fas fa-hospital', 'route_name' => 'kpi.org', 'active_pattern' => 'kpi.org', 'sort_order' => 10],
                    ['code' => 'kpi.team', 'group_label' => 'ติดตามผล', 'name' => 'KPI ทีมนำ', 'icon' => 'fas fa-people-group', 'route_name' => 'kpi.teams', 'active_pattern' => 'kpi.team|kpi.teams', 'sort_order' => 11],
                    ['code' => 'kpi.unit', 'group_label' => 'ติดตามผล', 'name' => 'KPI หน่วยงาน', 'icon' => 'fas fa-sitemap', 'route_name' => 'kpi.unit', 'active_pattern' => 'kpi.unit', 'sort_order' => 12],
                    ['code' => 'kpi.settings', 'group_label' => 'ตั้งค่า', 'name' => 'ตั้งค่า', 'icon' => 'fas fa-sliders', 'route_name' => 'kpi.settings', 'active_pattern' => 'kpi.settings*', 'has_crud' => true, 'sort_order' => 20],
                    ['code' => 'kpi.manual', 'group_label' => 'ช่วยเหลือ', 'name' => 'คู่มือการใช้งาน', 'icon' => 'fas fa-book-open', 'route_name' => 'kpi.manual', 'active_pattern' => 'kpi.manual*', 'has_crud' => false, 'sort_order' => 30],
                ],
            ],

            // ─── Group 2: Standalone Operational CRUD Apps ───────────────
            [
                'code' => 'skpcard',
                'name' => 'ระบบบัตรสังฆะประชาร่วมใจ',
                'short_name' => 'บัตรสังฆะฯ',
                'description' => 'บันทึกทะเบียนซื้อบัตร แก้ไข ลบข้อมูล และสรุปสถิติรายได้บัตรสังฆะประชาร่วมใจ',
                'group_code' => 'operations',
                'icon' => 'fas fa-address-card',
                'color' => '#d97706',
                'entry_route' => 'skpcard.index',
                'ai_target_db' => 'mysql',
                'ai_system_prompt' => 'คุณคือดองกี้ AI ผู้ช่วยประจำระบบบัตรสังฆะประชาร่วมใจ เชี่ยวชาญด้านข้อมูลทะเบียนบัตร สิทธิประโยชน์ เงื่อนไขราคาบัตร และรายงานสรุปรายได้',
                'sort_order' => 40,
                'sub_modules' => [
                    ['code' => 'skpcard.index', 'group_label' => 'จัดการข้อมูลบัตร', 'name' => 'ทะเบียนบัตรและสถิติรายได้', 'icon' => 'fas fa-id-badge', 'route_name' => 'skpcard.index', 'active_pattern' => 'skpcard.*', 'has_crud' => true, 'sort_order' => 1],
                ],
            ],
            [
                'code' => 'lend',
                'name' => 'ระบบศูนย์ยืม-คืนอุปกรณ์',
                'short_name' => 'ศูนย์ยืม-คืน',
                'description' => 'บันทึกการยืม-รับคืนอุปกรณ์การแพทย์ ติดตามรายการค้างส่ง พิมพ์ใบยืม และตั้งค่าอุปกรณ์',
                'group_code' => 'operations',
                'icon' => 'fas fa-hand-holding-medical',
                'color' => '#0284c7',
                'entry_route' => 'lend.index',
                'ai_target_db' => 'mysql',
                'ai_system_prompt' => 'คุณคือดองกี้ AI ผู้ช่วยประจำศูนย์ยืม-คืนอุปกรณ์การแพทย์ เชี่ยวชาญด้านระเบียบการยืม-คืน สถานะอุปกรณ์ค้างส่ง และการติดตามอุปกรณ์',
                'sort_order' => 50,
                'sub_modules' => [
                    ['code' => 'lend.index', 'group_label' => 'ปฏิบัติงานยืม-คืน', 'name' => 'รายการยืม-คืนอุปกรณ์', 'icon' => 'fas fa-clipboard-check', 'route_name' => 'lend.index', 'active_pattern' => 'lend.index|lend.create|lend.print', 'has_crud' => true, 'sort_order' => 1],
                    ['code' => 'lend.settings', 'group_label' => 'ตั้งค่าศูนย์ยืม-คืน', 'name' => 'ตั้งค่ารายการอุปกรณ์', 'icon' => 'fas fa-sliders', 'route_name' => 'lend.settings', 'active_pattern' => 'lend.settings*', 'has_crud' => true, 'sort_order' => 2],
                ],
            ],
            [
                'code' => 'welfare',
                'name' => 'ระบบสวัสดิการโรงพยาบาล',
                'short_name' => 'สวัสดิการ',
                'description' => 'แยก 2 ระบบ: สมุดบัญชีรับ-จ่ายและเบิกสวัสดิการ (จนท.ทุกคนเบิกได้) และสมุดบัญชีเงินยืม (คุมคิวผู้มีสิทธิ์ยืมในตั้งค่าระบบ) พร้อมพิมพ์ใบเบิก/ใบยืมและแจ้งเตือน MOPH Alert',
                'group_code' => 'operations',
                'icon' => 'fas fa-hand-holding-dollar',
                'color' => '#0f766e',
                'entry_route' => 'welfare.my_claims',
                'ai_target_db' => 'mysql',
                'ai_system_prompt' => 'คุณคือดองกี้ AI ผู้ช่วยประจำระบบสวัสดิการโรงพยาบาล เชี่ยวชาญด้านสมุดบัญชีรับ-จ่ายสวัสดิการ การเบิกสวัสดิการเจ้าหน้าที่ สมุดบัญชีเงินยืม ทะเบียนยืม-คืน ดอกเบี้ยและงวดผ่อนชำระ',
                'sort_order' => 55,
                'sub_modules' => [
                    ['code' => 'welfare.my_claims', 'group_label' => 'สำหรับเจ้าหน้าที่', 'name' => 'ขอเบิกสวัสดิการ', 'icon' => 'fas fa-hand-holding-heart', 'route_name' => 'welfare.my_claims', 'active_pattern' => 'welfare.my_claims*', 'has_crud' => false, 'sort_order' => 1],
                    ['code' => 'welfare.my_loans', 'group_label' => 'สำหรับเจ้าหน้าที่', 'name' => 'ขอยืมสวัสดิการ', 'icon' => 'fas fa-file-signature', 'route_name' => 'welfare.my_loans', 'active_pattern' => 'welfare.my_loans*', 'has_crud' => false, 'sort_order' => 2],

                    ['code' => 'welfare.claims', 'group_label' => 'สำหรับผู้รับผิดชอบ', 'name' => 'จัดการคำขอเบิกเงิน', 'icon' => 'fas fa-file-invoice-dollar', 'route_name' => 'welfare.claims', 'active_pattern' => 'welfare.claims*', 'has_crud' => true, 'sort_order' => 10],
                    ['code' => 'welfare.loans', 'group_label' => 'สำหรับผู้รับผิดชอบ', 'name' => 'จัดการคำขอยืม-คืนเงิน', 'icon' => 'fas fa-money-check-dollar', 'route_name' => 'welfare.loans', 'active_pattern' => 'welfare.loans*', 'has_crud' => true, 'sort_order' => 11],
                    ['code' => 'welfare.loan_queues', 'group_label' => 'สำหรับผู้รับผิดชอบ', 'name' => 'จัดการคิวขอยืมเงิน', 'icon' => 'fas fa-list-ol', 'route_name' => 'welfare.loan_queues', 'active_pattern' => 'welfare.loan_queues*', 'has_crud' => true, 'sort_order' => 12],

                    ['code' => 'welfare.index', 'group_label' => 'สมุดบัญชี', 'name' => 'สมุดบัญชีรับ-จ่าย', 'icon' => 'fas fa-book-open', 'route_name' => 'welfare.index', 'active_pattern' => 'welfare.index', 'has_crud' => true, 'sort_order' => 20],
                    ['code' => 'welfare.loan_book', 'group_label' => 'สมุดบัญชี', 'name' => 'สมุดบัญชีเงินยืม', 'icon' => 'fas fa-vault', 'route_name' => 'welfare.loan_book', 'active_pattern' => 'welfare.loan_book', 'has_crud' => true, 'sort_order' => 22],
                    ['code' => 'welfare.cash_book', 'group_label' => 'สมุดบัญชี', 'name' => 'สมุดบัญชีเงินสด', 'icon' => 'fas fa-wallet', 'route_name' => 'welfare.cash_book', 'active_pattern' => 'welfare.cash_book', 'has_crud' => true, 'sort_order' => 21],

                    ['code' => 'welfare.settings', 'group_label' => 'ตั้งค่า', 'name' => 'ตั้งค่าระบบ', 'icon' => 'fas fa-sliders', 'route_name' => 'welfare.settings', 'active_pattern' => 'welfare.settings*', 'has_crud' => true, 'sort_order' => 30],
                ],
            ],
            [
                'code' => 'complain',
                'name' => 'ระบบรับเรื่องร้องเรียน/ความคิดเห็น',
                'short_name' => 'ข้อร้องเรียน',
                'description' => 'จัดการรายการคำชม ข้อเสนอแนะ ข้อร้องเรียนจากผู้รับบริการ และพิมพ์ QR Code รับความคิดเห็น',
                'group_code' => 'operations',
                'icon' => 'fas fa-comment-dots',
                'color' => '#0d9488',
                'entry_route' => 'customer_complain.index',
                'ai_target_db' => 'mysql',
                'ai_system_prompt' => 'คุณคือดองกี้ AI ผู้ช่วยประจำระบบรับฟังความคิดเห็นและข้อร้องเรียนผู้รับบริการ ช่วยสรุปประเด็นข้อร้องเรียน แนวโน้มความพึงพอใจ และแนวทางการตอบสนองตามมาตรฐานโรงพยาบาล',
                'sort_order' => 60,
                'sub_modules' => [
                    ['code' => 'complain.index', 'group_label' => 'จัดการความคิดเห็น', 'name' => 'รายการความคิดเห็น/ร้องเรียน', 'icon' => 'fas fa-comments', 'route_name' => 'customer_complain.index', 'active_pattern' => 'customer_complain.index', 'sort_order' => 1],
                    ['code' => 'complain.qrcode', 'group_label' => 'ช่องทางรับเรื่อง', 'name' => 'QR Code ฟอร์มรับความคิดเห็น', 'icon' => 'fas fa-qrcode', 'route_name' => 'customer_complain.qrcode', 'active_pattern' => 'customer_complain.qrcode', 'open_new_tab' => true, 'sort_order' => 2],
                ],
            ],
            [
                'code' => 'moph_alert',
                'name' => 'ประชาสัมพันธ์เจ้าหน้าที่ (MOPH Alert)',
                'short_name' => 'ประชาสัมพันธ์',
                'description' => 'ส่งข่าวประชาสัมพันธ์และแจ้งเตือนถึงเจ้าหน้าที่รายบุคคล รายหน่วยงาน หรือทั้ง รพ. ผ่าน LINE OA และแอปหมอพร้อม',
                'group_code' => 'operations',
                'icon' => 'fas fa-bullhorn',
                'color' => '#16a34a',
                'entry_route' => 'mophalert.hrd.index',
                'ai_target_db' => 'mysql',
                'ai_system_prompt' => 'คุณคือดองกี้ AI ผู้ช่วยประจำระบบประชาสัมพันธ์เจ้าหน้าที่ (MOPH Alert) ช่วยร่างข้อความประกาศที่เป็นทางการ กระชับ และชัดเจนสำหรับส่งประชาสัมพันธ์และแจ้งเตือนเจ้าหน้าที่โรงพยาบาล',
                'sort_order' => 70,
                'sub_modules' => [
                    ['code' => 'moph_alert.hrd', 'group_label' => 'ประชาสัมพันธ์', 'name' => 'ส่งประกาศ / แจ้งเตือน', 'icon' => 'fas fa-paper-plane', 'route_name' => 'mophalert.hrd.index', 'active_pattern' => 'mophalert.hrd.*', 'has_crud' => true, 'sort_order' => 1],
                    ['code' => 'moph_alert.history', 'group_label' => 'ประชาสัมพันธ์', 'name' => 'ประวัติการส่ง', 'icon' => 'fas fa-history', 'route_name' => 'mophalert.history', 'active_pattern' => 'mophalert.history*', 'has_crud' => false, 'sort_order' => 2],
                ],
            ],
            [
                'code' => 'mra',
                'name' => 'ระบบ Audit เวชระเบียน (MRA)',
                'short_name' => 'Audit MRA',
                'description' => 'ตรวจสอบและประเมินคุณภาพความสมบูรณ์ของเวชระเบียนผู้ป่วยนอก (OPD) และผู้ป่วยใน (IPD)',
                'group_code' => 'operations',
                'icon' => 'fas fa-folder-open',
                'color' => '#e11d48',
                'entry_route' => 'mra.opd',
                'ai_target_db' => 'hosxp',
                'ai_system_prompt' => 'คุณคือดองกี้ AI ผู้ช่วยประจำระบบตรวจสอบคุณภาพเวชระเบียน (Medical Record Audit - MRA) เชี่ยวชาญเกณฑ์ประเมินความสมบูรณ์เวชระเบียน OPD/IPD ของ สปสช. และมาตรฐาน HA',
                'sort_order' => 80,
                'sub_modules' => [
                    ['code' => 'mra.opd', 'group_label' => 'ประเมินเวชระเบียน', 'name' => 'Audit ผู้ป่วยนอก (OPD)', 'icon' => 'fas fa-hospital-user', 'route_name' => 'mra.opd', 'active_pattern' => 'mra.opd*', 'has_crud' => true, 'sort_order' => 1],
                    ['code' => 'mra.ipd', 'group_label' => 'ประเมินเวชระเบียน', 'name' => 'Audit ผู้ป่วยใน (IPD)', 'icon' => 'fas fa-bed-pulse', 'route_name' => 'mra.ipd', 'active_pattern' => 'mra.ipd*', 'has_crud' => true, 'sort_order' => 2],
                    ['code' => 'mra.manual', 'group_label' => 'ประเมินเวชระเบียน', 'name' => 'คู่มือการใช้งาน', 'icon' => 'fas fa-book-open', 'route_name' => 'mra.manual', 'active_pattern' => 'mra.manual*', 'has_crud' => false, 'sort_order' => 3],
                ],
            ],

            // ─── Group 3: Administration ─────────────────────────────────
            [
                'code' => 'admin',
                'name' => 'ผู้ดูแลระบบ (System Admin)',
                'short_name' => 'System Admin',
                'description' => 'จัดการผู้ใช้งาน สิทธิ์โมดูล ตั้งค่าระบบ/API เฝ้าระวังระบบ ฐานความรู้ AI (RAG) และลิขสิทธิ์',
                'group_code' => 'admin',
                'icon' => 'fas fa-shield-halved',
                'color' => '#334155',
                'entry_route' => 'admin.users.index',
                'ai_target_db' => 'mysql',
                'ai_system_prompt' => 'คุณคือดองกี้ AI ผู้ช่วยประจำผู้ดูแลระบบ SmartData ช่วยวิเคราะห์สถานะระบบ การตั้งค่า AI/RAG โครงสร้างสิทธิ์ผู้ใช้ และการแก้ปัญหาเชิงเทคนิค',
                'sort_order' => 90,
                'sub_modules' => [
                    ['code' => 'admin.users', 'group_label' => 'ผู้ดูแลระบบ', 'name' => 'จัดการผู้ใช้งานและสิทธิ์', 'icon' => 'fas fa-users-cog', 'route_name' => 'admin.users.index', 'active_pattern' => 'admin.users.*', 'sort_order' => 1],
                    ['code' => 'admin.ai_knowledge', 'group_label' => 'ผู้ดูแลระบบ', 'name' => 'ฐานความรู้ AI (RAG & Vector)', 'icon' => 'fas fa-book-medical', 'route_name' => 'admin.ai.knowledge', 'active_pattern' => 'admin.ai.knowledge*', 'sort_order' => 2],
                    ['code' => 'admin.servers', 'group_label' => 'ผู้ดูแลระบบ', 'name' => 'Server Monitor', 'icon' => 'fas fa-server', 'route_name' => 'admin.servers.index', 'active_pattern' => 'admin.servers.*', 'sort_order' => 3],
                    ['code' => 'dashboard.backup_hosxp', 'group_label' => 'ผู้ดูแลระบบ', 'name' => 'สถานะ Backup HOSxP', 'icon' => 'fas fa-hard-drive', 'route_name' => 'mophnotify.backup_hosxp', 'active_pattern' => 'mophnotify.backup_hosxp', 'open_new_tab' => true, 'sort_order' => 4],

                    ['code' => 'admin.system', 'group_label' => 'ผู้ดูแลโปรแกรม', 'name' => 'ตั้งค่าระบบและ API', 'icon' => 'fas fa-server', 'route_name' => 'admin.system.index', 'active_pattern' => 'admin.system.*', 'sort_order' => 10],
                    ['code' => 'admin.monitor', 'group_label' => 'ผู้ดูแลโปรแกรม', 'name' => 'System Monitor & Backup', 'icon' => 'fas fa-desktop', 'route_name' => 'admin.monitor.index', 'active_pattern' => 'admin.monitor.*|admin.dashboard', 'sort_order' => 11],
                    ['code' => 'admin.ai_settings', 'group_label' => 'ผู้ดูแลโปรแกรม', 'name' => 'ตั้งค่า AI Engine (On-Premise)', 'icon' => 'fas fa-robot', 'route_name' => 'admin.ai.settings', 'active_pattern' => 'admin.ai.settings*', 'sort_order' => 12],
                    ['code' => 'admin.ai_bms_sessions', 'group_label' => 'ผู้ดูแลโปรแกรม', 'name' => 'BMS Session (HOSxP)', 'icon' => 'fas fa-shield-alt', 'route_name' => 'admin.ai.bms_sessions', 'active_pattern' => 'admin.ai.bms_sessions*', 'sort_order' => 13],
                    ['code' => 'admin.ai_failures', 'group_label' => 'ผู้ดูแลโปรแกรม', 'name' => 'คำถามที่ดองกี้ตอบพลาด', 'icon' => 'fas fa-bug', 'route_name' => 'admin.ai.failures', 'active_pattern' => 'admin.ai.failures*', 'sort_order' => 14],
                    ['code' => 'admin.ai_schema_explorer', 'group_label' => 'ผู้ดูแลโปรแกรม', 'name' => 'Schema Explorer (3 DB)', 'icon' => 'fas fa-database', 'route_name' => 'admin.ai.schema_explorer', 'active_pattern' => 'admin.ai.schema_explorer*', 'sort_order' => 15],
                    ['code' => 'admin.licenses', 'group_label' => 'ผู้ดูแลโปรแกรม', 'name' => 'License System', 'icon' => 'fas fa-key', 'route_name' => 'license.index', 'active_pattern' => 'license.*', 'sort_order' => 16],
                ],
            ],
        ];

        foreach ($modules as $modData) {
            $subModules = $modData['sub_modules'];
            unset($modData['sub_modules']);

            $existing = SysModule::where('code', $modData['code'])->first();
            if ($existing) {
                if (!empty($existing->ai_system_prompt)) {
                    unset($modData['ai_system_prompt']);
                }
                $existing->update($modData);
                $module = $existing;
            } else {
                $module = SysModule::create($modData);
            }

            foreach ($subModules as $subData) {
                $subData['module_id'] = $module->id;
                $subData['open_new_tab'] = $subData['open_new_tab'] ?? false;
                $subData['has_crud'] = $subData['has_crud'] ?? false;
                $subData['route_params'] = $subData['route_params'] ?? null;

                SysSubModule::updateOrCreate(
                    ['code' => $subData['code']],
                    $subData
                );
            }
        }

        // Remove obsolete admin.roles, admin.dashboard & dashboard.overview sub-modules
        $obsoleteSubs = SysSubModule::whereIn('code', ['admin.roles', 'admin.dashboard', 'dashboard.overview'])->pluck('id')->all();
        if (!empty($obsoleteSubs)) {
            if (Schema::hasTable('sys_user_sub_modules')) {
                DB::table('sys_user_sub_modules')->whereIn('sub_module_id', $obsoleteSubs)->delete();
            }
            SysSubModule::whereIn('id', $obsoleteSubs)->delete();
        }

        // Safely retire legacy `dashboard` main module without losing user access to moved HOSxP monitors
        if ($legacyDashboard) {
            $hosxpMod = SysModule::where('code', 'hosxp')->first();
            $movedMonitorSubIds = SysSubModule::whereIn('code', ['dashboard.ipd_wait_dch', 'dashboard.oapp'])
                ->pluck('id', 'code');

            if ($hosxpMod && !empty($legacyDashUserIds) && Schema::hasTable('sys_user_modules') && Schema::hasTable('sys_user_sub_modules')) {
                $existingHosxpUserIds = DB::table('sys_user_modules')
                    ->where('module_id', $hosxpMod->id)
                    ->whereIn('user_id', $legacyDashUserIds)
                    ->pluck('user_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
                $existingHosxpUserSet = array_flip($existingHosxpUserIds);

                $hosxpSubIds = SysSubModule::where('module_id', $hosxpMod->id)
                    ->whereNotIn('code', ['dashboard.ipd_wait_dch', 'dashboard.oapp'])
                    ->pluck('id')
                    ->all();

                $restrictedHosxpUsers = !empty($hosxpSubIds)
                    ? array_flip(
                        DB::table('sys_user_sub_modules')
                            ->whereIn('user_id', $existingHosxpUserIds ?: [0])
                            ->whereIn('sub_module_id', $hosxpSubIds)
                            ->distinct()
                            ->pluck('user_id')
                            ->map(fn ($id) => (int) $id)
                            ->all()
                    )
                    : [];

                $now = now();
                foreach ($legacyDashUserIds as $userId) {
                    $hadExplicitDashSubs = isset($legacyDashSubByUser[$userId]);
                    $monitorCodes = $hadExplicitDashSubs
                        ? array_values(array_intersect($legacyDashSubByUser[$userId], ['dashboard.ipd_wait_dch', 'dashboard.oapp']))
                        : ['dashboard.ipd_wait_dch', 'dashboard.oapp'];

                    if (empty($monitorCodes)) {
                        continue;
                    }

                    if (!isset($existingHosxpUserSet[$userId])) {
                        // Dashboard-only user on production: grant hosxp restricted to only those monitors
                        DB::table('sys_user_modules')->insertOrIgnore([
                            'user_id' => $userId,
                            'module_id' => $hosxpMod->id,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                        foreach ($monitorCodes as $code) {
                            $subId = $movedMonitorSubIds->get($code);
                            if ($subId) {
                                DB::table('sys_user_sub_modules')->insertOrIgnore([
                                    'user_id' => $userId,
                                    'sub_module_id' => $subId,
                                    'can_create' => 0,
                                    'can_edit' => 0,
                                    'can_delete' => 0,
                                    'created_at' => $now,
                                    'updated_at' => $now,
                                ]);
                            }
                        }
                    } elseif (isset($restrictedHosxpUsers[$userId])) {
                        // Already restricted inside hosxp: preserve access to the monitors they could previously view
                        foreach ($monitorCodes as $code) {
                            $subId = $movedMonitorSubIds->get($code);
                            if ($subId) {
                                DB::table('sys_user_sub_modules')->insertOrIgnore([
                                    'user_id' => $userId,
                                    'sub_module_id' => $subId,
                                    'can_create' => 0,
                                    'can_edit' => 0,
                                    'can_delete' => 0,
                                    'created_at' => $now,
                                    'updated_at' => $now,
                                ]);
                            }
                        }
                    }
                    // Unrestricted hosxp users automatically get all sub-modules including the moved monitors.
                }
            }

            if (Schema::hasTable('sys_user_modules')) {
                DB::table('sys_user_modules')->where('module_id', $legacyDashboard->id)->delete();
            }
            if ($legacyDashboard->subModules()->count() === 0) {
                $legacyDashboard->delete();
            }
        }

        // Remove legacy combined backoffice module if any
        $legacyBackoffice = SysModule::where('code', 'backoffice')->first();
        if ($legacyBackoffice && $legacyBackoffice->subModules()->count() === 0) {
            $legacyBackoffice->delete();
        }
    }

    /**
     * One-time safe migration of existing users' allow_* columns into sys_user_modules.
     */
    public function migrateLegacyUserModules(): void
    {
        if (!Schema::hasTable('users') || !Schema::hasTable('sys_user_modules')) {
            return;
        }

        $modByCode = SysModule::all()->keyBy('code');
        $users = User::where('role', '!=', 'admin')->get();

        foreach ($users as $user) {
            // Skip users who already have sys_user_modules configured
            if (DB::table('sys_user_modules')->where('user_id', $user->id)->exists()) {
                continue;
            }

            $codes = ['complain'];

            if (($user->allow_hosxp_report ?? 'N') === 'Y') {
                $codes[] = 'hosxp';
            }
            if (($user->allow_personnel ?? 'N') === 'Y') {
                $codes[] = 'hr_payroll';
            }
            if (($user->allow_warehouse ?? 'N') === 'Y' || ($user->allow_asset ?? 'N') === 'Y') {
                $codes[] = 'warehouse';
            }
            if (($user->allow_asset ?? 'N') === 'Y') {
                $codes[] = 'asset';
            }
            if (($user->allow_incident ?? 'N') === 'Y') {
                $codes[] = 'incident';
            }
            if (($user->allow_skpcard ?? 'N') === 'Y') {
                $codes[] = 'skpcard';
            }
            if (($user->allow_lend ?? 'N') === 'Y') {
                $codes[] = 'lend';
            }
            if (($user->allow_moph_alert ?? 'N') === 'Y') {
                $codes[] = 'moph_alert';
            }
            if (($user->allow_mra ?? 'N') === 'Y') {
                $codes[] = 'mra';
            }

            $now = now();
            foreach (array_unique($codes) as $code) {
                $mod = $modByCode->get($code);
                if (!$mod) {
                    continue;
                }

                DB::table('sys_user_modules')->insertOrIgnore([
                    'user_id' => $user->id,
                    'module_id' => $mod->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
