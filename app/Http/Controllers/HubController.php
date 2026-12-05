<?php

namespace App\Http\Controllers;

use App\Models\AiSetting;
use App\Models\SysModule;
use App\Services\Ai\Modules\ModuleAgentRegistry;
use App\Services\PermissionService;
use Illuminate\Http\Request;

class HubController extends Controller
{
    /**
     * Main App Launcher (Hub) after login — displays accessible main modules grouped by category.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $modules = PermissionService::getAccessibleModules($user);
        $groupMeta = SysModule::groupLabels();

        $groupedModules = [];
        foreach (['analytics', 'operations', 'admin'] as $groupKey) {
            $items = $modules->where('group_code', $groupKey)->values();
            if ($items->isNotEmpty()) {
                $groupedModules[$groupKey] = [
                    'meta' => $groupMeta[$groupKey],
                    'modules' => $items,
                ];
            }
        }

        // Build flat searchable sub-module index for instant Quick Search across allowed modules
        $searchItems = [];
        foreach ($modules as $mod) {
            foreach ($mod->activeSubModules as $sub) {
                $url = $sub->getUrl();
                if ($url === '#') {
                    continue;
                }
                $searchItems[] = [
                    'name' => $sub->name,
                    'module_name' => $mod->short_name ?: $mod->name,
                    'module_code' => $mod->code,
                    'group_label' => $sub->group_label ?? '',
                    'icon' => $sub->icon,
                    'color' => $mod->color,
                    'url' => $url,
                    'open_new_tab' => (bool) $sub->open_new_tab,
                ];
            }
        }

        $donkeyModules = collect();
        if (AiSetting::isCopilotEnabled() && $user->hasAccessCopilot()) {
            $registry = app(ModuleAgentRegistry::class);
            if ($hospAgent = $registry->resolve('hospital_info')) {
                $donkeyModules->push($hospAgent->uiConfig());
            }
            foreach ($modules as $mod) {
                if ($agent = $registry->resolve($mod->code)) {
                    $donkeyModules->push($agent->uiConfig());
                }
            }
        }

        return view('hub.index', [
            'groupedModules' => $groupedModules,
            'totalModules' => $modules->count(),
            'searchItems' => $searchItems,
            'donkeyModules' => $donkeyModules,
        ]);
    }

    /**
     * HOSxP Module Landing Page — 13 Clinical Department Cards (filtered by user permissions).
     */
    public function hosxpOverview(Request $request)
    {
        $user = $request->user();

        $allServices = [
            ['code' => 'hosxp.opd', 'route' => 'hosxp.opd.index', 'label' => 'ผู้ป่วยนอก (OPD)', 'desc' => 'สถิติรับบริการ Telehealth และเวลารอคอย', 'icon' => 'fa-user-nurse', 'color' => '#4e73df'],
            ['code' => 'hosxp.ipd', 'route' => 'hosxp.ipd.index', 'label' => 'ผู้ป่วยใน (IPD)', 'desc' => 'ยอดครองเตียง ความรุนแรง และ Re-Admit', 'icon' => 'fa-bed-pulse', 'color' => '#1cc88a'],
            ['code' => 'hosxp.lr', 'route' => 'hosxp.lr.index', 'label' => 'ห้องคลอด (LR)', 'desc' => 'ข้อมูลบริการผู้คลอดและทารกแรกเกิด', 'icon' => 'fa-baby-carriage', 'color' => '#ec4899'],
            ['code' => 'hosxp.icu', 'route' => 'hosxp.icu.index', 'label' => 'ผู้ป่วยวิกฤต (ICU)', 'desc' => 'สถิติผู้ป่วยวิกฤตและการครองเตียง ICU', 'icon' => 'fa-heart-pulse', 'color' => '#e74a3b'],
            ['code' => 'hosxp.er', 'route' => 'hosxp.er.index', 'label' => 'อุบัติเหตุ-ฉุกเฉิน (ER)', 'desc' => 'EMS หัตถการ รอ Admit 2 ชม. Re-visit', 'icon' => 'fa-truck-medical', 'color' => '#dc2626'],
            ['code' => 'hosxp.phar', 'route' => 'hosxp.phar.index', 'label' => 'เภสัชกรรม', 'desc' => 'มูลค่ายา Warfarin DUE สมุนไพร เวรดึก', 'icon' => 'fa-pills', 'color' => '#d97706'],
            ['code' => 'hosxp.physic', 'route' => 'hosxp.physic.index', 'label' => 'กายภาพบำบัด', 'desc' => 'สถิติบริการ มูลค่า และ 20 อันดับโรค', 'icon' => 'fa-walking', 'color' => '#ea580c'],
            ['code' => 'hosxp.operation', 'route' => 'hosxp.operation.index', 'label' => 'ห้องผ่าตัด (OR)', 'desc' => 'สถิติการผ่าตัดและหัตถการห้องผ่าตัด', 'icon' => 'fa-procedures', 'color' => '#db2777'],
            ['code' => 'hosxp.hmed', 'route' => 'hosxp.hmed.index', 'label' => 'แพทย์แผนไทย', 'desc' => 'สถิติบริการ หัตถการแพทย์แผนไทย', 'icon' => 'fa-leaf', 'color' => '#10b981'],
            ['code' => 'hosxp.dent', 'route' => 'hosxp.dent.index', 'label' => 'ทันตกรรม', 'desc' => 'สถิติบริการ มูลค่า และกลุ่มโรคฟัน', 'icon' => 'fa-tooth', 'color' => '#6366f1'],
            ['code' => 'hosxp.ncd', 'route' => 'hosxp.ncd.index', 'label' => 'คลินิกโรคเรื้อรัง (NCD)', 'desc' => 'ทะเบียนคลินิก DM/HT/HD และรายงาน', 'icon' => 'fa-clipboard-list', 'color' => '#f59e0b'],
            ['code' => 'hosxp.pcu', 'route' => 'hosxp.pcu.index', 'label' => 'งานเชิงรุก (PCU)', 'desc' => 'บริการปฐมภูมิและ 10 อันดับโรคชุมชน', 'icon' => 'fa-hand-holding-heart', 'color' => '#14b8a6'],
            ['code' => 'hosxp.ct_scan', 'route' => 'hosxp.ct_scan.index', 'label' => 'CT Scan', 'desc' => 'รายการส่งตรวจ CT Scan และพิมพ์ใบสรุป', 'icon' => 'fa-x-ray', 'color' => '#0891b2'],
            ['code' => 'hosxp.lab', 'route' => 'hosxp.lab.anywhere', 'label' => 'ห้องปฏิบัติการ (Lab)', 'desc' => 'Lab Anywhere และส่งตรวจไทรอยด์', 'icon' => 'fa-vial', 'color' => '#2563eb'],
        ];

        $services = array_values(array_filter($allServices, fn ($s) => $user->canModule($s['code'], 'view')));

        $quickLinks = array_values(array_filter([
            ['code' => 'hosxp.stats', 'route' => 'hosxp.stats.index', 'label' => 'ศูนย์รวมข้อมูลและสถิติ / รง.506', 'icon' => 'fa-chart-bar', 'color' => '#0268c7'],
            ['code' => 'hosxp.refer', 'route' => 'hosxp.refer.index', 'label' => 'รายงานรับ-ส่งต่อ (Refer)', 'icon' => 'fa-ambulance', 'color' => '#059669'],
            ['code' => 'hosxp.death', 'route' => 'hosxp.death.index', 'label' => 'รายงานการเสียชีวิต', 'icon' => 'fa-file-medical-alt', 'color' => '#dc2626'],
            ['code' => 'hosxp.diagnosis.opd', 'route' => 'hosxp.diagnosis.index', 'params' => ['category' => 'opd'], 'label' => 'รายโรคสำคัญ (OPD/IPD/Refer/IC)', 'icon' => 'fa-virus', 'color' => '#7c3aed'],
            ['code' => 'hosxp.setting', 'route' => 'hosxp.setting.index', 'label' => 'ข้อมูลพื้นฐาน HOSxP', 'icon' => 'fa-database', 'color' => '#475569'],
        ], fn ($item) => $user->canModule($item['code'], 'view')));

        return view('hosxp.overview', compact('services', 'quickLinks'));
    }

    /**
     * Realtime Dashboards Hub Page.
     */
    public function dashboardHub(Request $request)
    {
        $user = $request->user();

        $dashboards = array_values(array_filter([
            [
                'code' => 'dashboard.ipd_wait_dch',
                'title' => 'ผู้ป่วยในรอสรุป Chart',
                'description' => 'ติดตามสถานะ Chart ผู้ป่วยในที่จำหน่ายแล้วรอแพทย์สรุปผลและลงรหัสโรค แยกตามวอร์ดและแพทย์เจ้าของไข้',
                'route' => 'ipd.wait_dchsummary',
                'icon' => 'fa-file-invoice',
                'color' => '#dc2626',
                'badge' => 'IPD Monitor',
            ],
            [
                'code' => 'dashboard.oapp',
                'title' => 'ตารางนัดหมายผู้ป่วย (OAPP)',
                'description' => 'ตรวจสอบปริมาณผู้ป่วยนัดหมายล่วงหน้าในแต่ละคลินิกและรายวัน เพื่อวางแผนจัดอัตรากำลังหน้างาน',
                'route' => 'dashboard.oapp',
                'icon' => 'fa-calendar-days',
                'color' => '#2563eb',
                'badge' => 'OPD Appointment',
            ],
            [
                'code' => 'dashboard.backup_hosxp',
                'title' => 'สถานะสำรองข้อมูล HOSxP',
                'description' => 'ตรวจสอบความสมบูรณ์ ขนาดไฟล์ และเวลาล่าสุดของการสำรองฐานข้อมูล HOSxP อัตโนมัติ',
                'route' => 'mophnotify.backup_hosxp',
                'icon' => 'fa-hard-drive',
                'color' => '#059669',
                'badge' => 'System Health',
            ],
        ], fn ($d) => $user->canModule($d['code'], 'view')));

        return view('dashboard.hub', compact('dashboards'));
    }

    /**
     * MRA Module Ready-State Page (OPD / IPD).
     */
    public function mraPage(string $type)
    {
        $type = strtolower($type) === 'ipd' ? 'ipd' : 'opd';
        return view('smartdata.mra.index', compact('type'));
    }
}
