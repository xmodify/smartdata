<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ─── Authentication Routes ────────────────────────────────────────────
Route::get('/login', [App\Http\Controllers\Auth\LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [App\Http\Controllers\Auth\LoginController::class, 'login'])->middleware('throttle:10,1');
Route::post('/logout', [App\Http\Controllers\Auth\LoginController::class, 'logout'])->name('logout');

// OTP & 2FA Login Routes
Route::post('/login/send-otp', [App\Http\Controllers\Auth\LoginController::class, 'sendOtp'])->middleware('throttle:5,1')->name('login.send_otp');
Route::post('/login/verify-otp-passwordless', [App\Http\Controllers\Auth\LoginController::class, 'verifyOtpPasswordless'])->middleware('throttle:10,1')->name('login.verify_otp_passwordless');
Route::get('/login/verify-2fa', [App\Http\Controllers\Auth\LoginController::class, 'show2faForm'])->name('login.verify_2fa');
Route::post('/login/verify-2fa', [App\Http\Controllers\Auth\LoginController::class, 'verify2fa'])->middleware('throttle:10,1');

// Provider ID OAuth Login Routes
Route::get('/login/provider-id', [App\Http\Controllers\Auth\LoginController::class, 'redirectToProviderId'])->name('login.provider_id');
Route::get('/login/provider-id/callback', [App\Http\Controllers\Auth\LoginController::class, 'handleProviderIdCallback'])->name('login.provider_id.callback');

// HOSxP → SmartData: รับ bms-session-id (ตั้งใน HOSxP Dashboard Setting)
Route::get('/bms/launch', [App\Http\Controllers\Admin\BmsSessionController::class, 'launch'])->middleware('throttle:30,1')->name('bms.launch');

Route::get('/register', [App\Http\Controllers\Auth\RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [App\Http\Controllers\Auth\RegisterController::class, 'register'])->middleware('throttle:5,1');

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');
});

// ─── Public Routes (Task Scheduler / Citizen QR / License API) ────────
Route::post('/moph-notify/night', [App\Http\Controllers\MophNotify\ServiceController::class, 'service_night'])->middleware('throttle:15,1');
Route::post('/moph-notify/morning', [App\Http\Controllers\MophNotify\ServiceController::class, 'service_morning'])->middleware('throttle:15,1');
Route::post('/moph-notify/afternoon', [App\Http\Controllers\MophNotify\ServiceController::class, 'service_afternoon'])->middleware('throttle:15,1');
Route::match(['get', 'post'], '/moph-notify/replication', [App\Http\Controllers\MophNotify\ReplicationController::class, 'check'])->middleware('throttle:15,1');
Route::match(['get', 'post'], '/moph-notify/backup_hosxp', [App\Http\Controllers\MophNotify\BackupController::class, 'check'])->middleware('throttle:15,1');
Route::match(['get', 'post'], '/moph-notify/audit_emr', [App\Http\Controllers\MophNotify\AuditEmrController::class, 'check'])->middleware('throttle:15,1');
Route::get('/mophnotify/backup_hosxp', [App\Http\Controllers\MophNotify\BackupController::class, 'index'])->middleware('throttle:30,1')->name('mophnotify.backup_hosxp');
Route::get('/dashboard/oapp', [App\Http\Controllers\Dashboard\OappController::class, 'index'])->middleware('throttle:60,1')->name('dashboard.oapp');
// สรุปยอดผู้ป่วยในรอสรุป Chart (สาธารณะ — ตัวเลขรวม/รายแพทย์เท่านั้น ไม่มี HN/AN/รหัสโรค)
Route::get('/dashboard/ipd_wait_dchsummary/summary', [App\Http\Controllers\Dashboard\IpdWaitDchSummaryController::class, 'summary'])
    ->middleware('throttle:60,1')
    ->name('ipd.wait_dchsummary.summary');

// Queue Routes (สาธารณะ คนไข้สแกน QR Code ดูได้เลย ไม่ต้อง Login)
Route::get('/hosxp/queue/status/{vn}', [App\Http\Controllers\Hosxp\QueueController::class, 'showStatus'])->middleware('throttle:60,1')->name('hosxp.queue.status');
Route::get('/api/hosxp/queue/{vn}', [App\Http\Controllers\Hosxp\QueueController::class, 'getStatusApi'])->middleware('throttle:60,1')->name('hosxp.queue.api');

// หน้าจอทีวีแสดงสถานการณ์บริการวันนี้ (สาธารณะ — ตัวเลขรวมเท่านั้น ไม่มี HN/AN/ชื่อผู้ป่วย)
Route::get('/hosxp/tv', [App\Http\Controllers\Hosxp\OverviewController::class, 'tv'])->middleware('throttle:60,1')->name('hosxp.tv');
Route::get('/hosxp/tv/data', [App\Http\Controllers\Hosxp\OverviewController::class, 'tvData'])->middleware('throttle:60,1')->name('hosxp.tv.data');

// Customer Complain Routes (สาธารณะ ประชาชนใช้งานโดยไม่ต้อง Login)
Route::get('/customer-complain', [App\Http\Controllers\Smartdata\CustomerComplainController::class, 'create'])->name('customer_complain.create');
Route::post('/customer-complain', [App\Http\Controllers\Smartdata\CustomerComplainController::class, 'store'])->middleware('throttle:15,1')->name('customer_complain.store');
Route::get('/customer-complain/qrcode', [App\Http\Controllers\Smartdata\CustomerComplainController::class, 'qrcode'])->middleware('throttle:30,1')->name('customer_complain.qrcode');

// License Verification & Central AI Vector Search API
Route::match(['get', 'post'], '/license/verify', [App\Http\Controllers\Admin\LicenseController::class, 'verify'])->middleware('throttle:30,1')->name('license.verify');
Route::post('/license/request', [App\Http\Controllers\Admin\LicenseController::class, 'requestActivation'])->middleware('throttle:10,1')->name('license.request');
Route::post('/license/ai/search', [App\Http\Controllers\Admin\LicenseAiController::class, 'publicSearch'])->middleware('throttle:30,1')->name('license.ai.search');

// ─── Authenticated Routes (Protected by RBAC Module Middleware) ───────
Route::middleware(['auth'])->group(function () {
    // App Launcher (Hub)
    Route::get('/dashboard', [App\Http\Controllers\HubController::class, 'index'])->name('dashboard');
    Route::get('/hub', [App\Http\Controllers\HubController::class, 'index'])->name('hub.index');

    // Profile Routes
    Route::put('/profile/password', [App\Http\Controllers\ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // ─── Realtime Monitors (merged into HOSxP; keep legacy URLs working) ──
    Route::get('/dashboards', function (\Illuminate\Http\Request $request) {
        $hosxp = \App\Services\PermissionService::getAccessibleModules($request->user())->firstWhere('code', 'hosxp');
        return redirect($hosxp ? $hosxp->resolved_entry_url : route('dashboard'));
    })
        ->middleware('module.access:hosxp,view')
        ->name('dashboard.hub');

    Route::middleware(['module.access:dashboard.ipd_wait_dch,view'])->group(function () {
        Route::get('/dashboard/ipd_wait_dchsummary', [App\Http\Controllers\Dashboard\IpdWaitDchSummaryController::class, 'ipd_non_dchsummary'])->name('ipd.wait_dchsummary');
        Route::get('/dashboard/ipd_wait_dchsummary/diags/{an}', [App\Http\Controllers\Dashboard\IpdWaitDchSummaryController::class, 'get_diags'])->name('ipd.wait_dchsummary.diags');
    });

    // ─── Module 1: รายงานข้อมูลบริการ HOSxP ───────────────────────────
    Route::get('/hosxp', [App\Http\Controllers\Hosxp\OverviewController::class, 'index'])
        ->middleware('module.access:hosxp.overview,view')
        ->name('hosxp.overview');
    Route::get('/hosxp/ward/{ward}/patients', [App\Http\Controllers\Hosxp\OverviewController::class, 'wardPatients'])
        ->middleware('module.access:hosxp.overview,view')
        ->name('hosxp.overview.ward_patients');
    Route::get('/hosxp/waiting-time/departments', [App\Http\Controllers\Hosxp\OverviewController::class, 'waitingTimeDepartments'])
        ->middleware('module.access:hosxp.overview,view')
        ->name('hosxp.overview.waiting_time_departments');
    Route::get('/hosxp/waiting-time/cases', [App\Http\Controllers\Hosxp\OverviewController::class, 'waitingTimeCases'])
        ->middleware('module.access:hosxp.overview,view')
        ->name('hosxp.overview.waiting_time_cases');

    Route::prefix('hosxp/stats')->middleware('module.access:hosxp.stats,view')->group(function () {
        Route::get('/', [App\Http\Controllers\Hosxp\StatsController::class, 'index'])->name('hosxp.stats.index');
        Route::get('/top20-opd', [App\Http\Controllers\Hosxp\StatsController::class, 'top20_opd'])->name('hosxp.stats.top20_opd');
        Route::get('/top20-ipd', [App\Http\Controllers\Hosxp\StatsController::class, 'top20_ipd'])->name('hosxp.stats.top20_ipd');
        Route::get('/group-506', [App\Http\Controllers\Hosxp\StatsController::class, 'group_506'])->name('hosxp.stats.group_506');
    });

    Route::prefix('hosxp/opd')->middleware('module.access:hosxp.opd,view')->group(function () {
        Route::get('/', [App\Http\Controllers\Hosxp\OpdController::class, 'hub'])->name('hosxp.opd.index');
        Route::get('/service', [App\Http\Controllers\Hosxp\OpdController::class, 'index'])->name('hosxp.opd.service');
        Route::get('/wait-time', [App\Http\Controllers\Hosxp\OpdController::class, 'waitTime'])->name('hosxp.opd.wait_time');
        Route::get('/telehealth', [App\Http\Controllers\Hosxp\OpdController::class, 'telehealth'])->name('hosxp.opd.telehealth');
        Route::get('/kpi/wait-120', [App\Http\Controllers\Hosxp\StrategicKpiReportController::class, 'opdWait120'])->name('hosxp.opd.kpi_wait_120');
    });

    Route::prefix('hosxp/lab')->middleware('module.access:hosxp.lab,view')->group(function () {
        Route::get('/', [App\Http\Controllers\Hosxp\LabController::class, 'index'])->name('hosxp.lab.index');
        Route::get('/thyroid', [App\Http\Controllers\Hosxp\LabController::class, 'thyroid'])->name('hosxp.lab.thyroid');
        Route::get('/thyroid/patients', [App\Http\Controllers\Hosxp\LabController::class, 'thyroid_patients'])->name('hosxp.lab.thyroid.patients');
        Route::get('/anywhere', [App\Http\Controllers\Hosxp\LabController::class, 'anywhere'])->name('hosxp.lab.anywhere');
        Route::get('/anywhere/patients', [App\Http\Controllers\Hosxp\LabController::class, 'anywhere_patients'])->name('hosxp.lab.anywhere.patients');
    });

    Route::prefix('hosxp/ipd')->middleware('module.access:hosxp.ipd,view')->group(function () {
        Route::get('/', [App\Http\Controllers\Hosxp\IpdController::class, 'hub'])->name('hosxp.ipd.index');
        Route::get('/service', [App\Http\Controllers\Hosxp\IpdController::class, 'index'])->name('hosxp.ipd.service');
        Route::get('/severity', [App\Http\Controllers\Hosxp\IpdController::class, 'severity'])->name('hosxp.ipd.severity');
        Route::get('/readmit', [App\Http\Controllers\Hosxp\IpdController::class, 'readmit'])->name('hosxp.ipd.readmit');
        Route::get('/kpi/cmi', [App\Http\Controllers\Hosxp\StrategicKpiReportController::class, 'ipdCmi'])->name('hosxp.ipd.kpi_cmi');
        Route::get('/kpi/acsc', [App\Http\Controllers\Hosxp\StrategicKpiReportController::class, 'ipdAcsc'])->name('hosxp.ipd.kpi_acsc');
        Route::get('/kpi/sepsis', [App\Http\Controllers\Hosxp\StrategicKpiReportController::class, 'ipdSepsis'])->name('hosxp.ipd.kpi_sepsis');
    });

    Route::prefix('hosxp/icu')->middleware('module.access:hosxp.icu,view')->group(function () {
        Route::get('/', [App\Http\Controllers\Hosxp\IcuController::class, 'index'])->name('hosxp.icu.index');
    });

    Route::prefix('hosxp/lr')->middleware('module.access:hosxp.lr,view')->group(function () {
        Route::get('/', [App\Http\Controllers\Hosxp\LrController::class, 'index'])->name('hosxp.lr.index');
    });

    Route::prefix('hosxp/operation')->middleware('module.access:hosxp.operation,view')->group(function () {
        Route::get('/', [App\Http\Controllers\Hosxp\OperationController::class, 'index'])->name('hosxp.operation.index');
    });

    Route::prefix('hosxp/physic')->middleware('module.access:hosxp.physic,view')->group(function () {
        Route::get('/', [App\Http\Controllers\Hosxp\PhysicController::class, 'index'])->name('hosxp.physic.index');
        Route::get('/service-stats', [App\Http\Controllers\Hosxp\PhysicController::class, 'service_stats'])->name('hosxp.physic.service_stats');
        Route::get('/top20-diag', [App\Http\Controllers\Hosxp\PhysicController::class, 'top20_diag'])->name('hosxp.physic.top20_diag');
        Route::get('/service-value', [App\Http\Controllers\Hosxp\PhysicController::class, 'service_value'])->name('hosxp.physic.service_value');
        Route::get('/shift-compare', [App\Http\Controllers\Hosxp\PhysicController::class, 'shift_compare'])->name('hosxp.physic.shift_compare');
        Route::get('/service-roi', [App\Http\Controllers\Hosxp\PhysicController::class, 'service_roi'])->name('hosxp.physic.service_roi');
        Route::get('/therapist-workload', [App\Http\Controllers\Hosxp\PhysicController::class, 'therapist_workload'])->name('hosxp.physic.therapist_workload');
        Route::get('/patient-retention', [App\Http\Controllers\Hosxp\PhysicController::class, 'patient_retention'])->name('hosxp.physic.patient_retention');
        Route::get('/ipd-imc', [App\Http\Controllers\Hosxp\PhysicController::class, 'ipd_imc'])->name('hosxp.physic.ipd_imc');
    });

    Route::prefix('hosxp/hmed')->middleware('module.access:hosxp.hmed,view')->group(function () {
        Route::get('/', [App\Http\Controllers\Hosxp\HmedController::class, 'index'])->name('hosxp.hmed.index');
        Route::get('/service-stats', [App\Http\Controllers\Hosxp\HmedController::class, 'service_stats'])->name('hosxp.hmed.service_stats');
        Route::get('/top20-diag', [App\Http\Controllers\Hosxp\HmedController::class, 'top20_diag'])->name('hosxp.hmed.top20_diag');
        Route::get('/service-value', [App\Http\Controllers\Hosxp\HmedController::class, 'service_value'])->name('hosxp.hmed.service_value');
        Route::get('/shift-compare', [App\Http\Controllers\Hosxp\HmedController::class, 'shift_compare'])->name('hosxp.hmed.shift_compare');
        Route::get('/service-roi', [App\Http\Controllers\Hosxp\HmedController::class, 'service_roi'])->name('hosxp.hmed.service_roi');
        Route::get('/provider-workload', [App\Http\Controllers\Hosxp\HmedController::class, 'provider_workload'])->name('hosxp.hmed.provider_workload');
        Route::get('/patient-retention', [App\Http\Controllers\Hosxp\HmedController::class, 'patient_retention'])->name('hosxp.hmed.patient_retention');
    });

    Route::prefix('hosxp/dent')->middleware('module.access:hosxp.dent,view')->group(function () {
        Route::get('/', [App\Http\Controllers\Hosxp\DentController::class, 'index'])->name('hosxp.dent.index');
        Route::get('/service-stats', [App\Http\Controllers\Hosxp\DentController::class, 'service_stats'])->name('hosxp.dent.service_stats');
        Route::get('/top20-diag', [App\Http\Controllers\Hosxp\DentController::class, 'top20_diag'])->name('hosxp.dent.top20_diag');
        Route::get('/service-value', [App\Http\Controllers\Hosxp\DentController::class, 'service_value'])->name('hosxp.dent.service_value');
        Route::get('/shift-compare', [App\Http\Controllers\Hosxp\DentController::class, 'shift_compare'])->name('hosxp.dent.shift_compare');
        Route::get('/service-roi', [App\Http\Controllers\Hosxp\DentController::class, 'service_roi'])->name('hosxp.dent.service_roi');
        Route::get('/provider-workload', [App\Http\Controllers\Hosxp\DentController::class, 'provider_workload'])->name('hosxp.dent.provider_workload');
        Route::get('/patient-retention', [App\Http\Controllers\Hosxp\DentController::class, 'patient_retention'])->name('hosxp.dent.patient_retention');
    });

    Route::prefix('hosxp/phar')->middleware('module.access:hosxp.phar,view')->group(function () {
        Route::get('/', [App\Http\Controllers\Hosxp\PharController::class, 'index'])->name('hosxp.phar.index');
        Route::get('/top20-value', [App\Http\Controllers\Hosxp\PharController::class, 'top20_value'])->name('hosxp.phar.top20_value');
        Route::get('/prescription-count', [App\Http\Controllers\Hosxp\PharController::class, 'prescription_count'])->name('hosxp.phar.prescription_count');
        Route::get('/top20-diag', [App\Http\Controllers\Hosxp\PharController::class, 'top20_diag'])->name('hosxp.phar.top20_diag');
        Route::get('/warfarin', [App\Http\Controllers\Hosxp\PharController::class, 'warfarin'])->name('hosxp.phar.warfarin');
        Route::get('/metformin', [App\Http\Controllers\Hosxp\PharController::class, 'metformin'])->name('hosxp.phar.metformin');
        Route::get('/due', [App\Http\Controllers\Hosxp\PharController::class, 'due'])->name('hosxp.phar.due');
        Route::get('/antiviral', [App\Http\Controllers\Hosxp\PharController::class, 'antiviral'])->name('hosxp.phar.antiviral');
        Route::get('/antiviral/pdf', [App\Http\Controllers\Hosxp\PharController::class, 'antiviral_pdf'])->name('hosxp.phar.antiviral.pdf');
        Route::get('/hd', [App\Http\Controllers\Hosxp\PharController::class, 'hd'])->name('hosxp.phar.hd');
        Route::get('/esrd', [App\Http\Controllers\Hosxp\PharController::class, 'esrd'])->name('hosxp.phar.esrd');
        Route::get('/herbal', [App\Http\Controllers\Hosxp\PharController::class, 'herbal'])->name('hosxp.phar.herbal');
        Route::get('/opoh', [App\Http\Controllers\Hosxp\PharController::class, 'opoh'])->name('hosxp.phar.opoh');
        Route::get('/opoh/patients', [App\Http\Controllers\Hosxp\PharController::class, 'opoh_patients'])->name('hosxp.phar.opoh.patients');
        Route::get('/dmht', [App\Http\Controllers\Hosxp\PharController::class, 'dmht'])->name('hosxp.phar.dmht');
        Route::get('/allergy-pcu', [App\Http\Controllers\Hosxp\PharController::class, 'allergyPcu'])->name('hosxp.phar.allergy_pcu');
        Route::get('/night-shift', [App\Http\Controllers\Hosxp\PharController::class, 'nightShift'])->name('hosxp.phar.night_shift');
        Route::get('/custom-drug', [App\Http\Controllers\Hosxp\PharController::class, 'customDrug'])->name('hosxp.phar.custom_drug');
        Route::get('/custom-drug/export', [App\Http\Controllers\Hosxp\PharController::class, 'customDrugExport'])->name('hosxp.phar.custom_drug_export');
        Route::get('/kpi/med-error', [App\Http\Controllers\Hosxp\StrategicKpiReportController::class, 'pharMedError'])->name('hosxp.phar.kpi_med_error');
    });

    Route::prefix('hosxp/ncd')->middleware('module.access:hosxp.ncd,view')->group(function () {
        Route::get('/', [App\Http\Controllers\Hosxp\NcdController::class, 'index'])->name('hosxp.ncd.index');
        Route::get('/hd-report', [App\Http\Controllers\Hosxp\NcdController::class, 'hd_report'])->name('hosxp.ncd.hd_report');
        Route::get('/hd-private-report', [App\Http\Controllers\Hosxp\NcdController::class, 'hd_private_report'])->name('hosxp.ncd.hd_private_report');
        Route::get('/register/{clinic_code}', [App\Http\Controllers\Hosxp\NcdController::class, 'clinic_register'])->name('hosxp.ncd.clinic_register');
        Route::get('/report/{clinic_code}', [App\Http\Controllers\Hosxp\NcdController::class, 'clinic_report'])->name('hosxp.ncd.clinic_report');
        Route::get('/kpi/dm-hba1c', [App\Http\Controllers\Hosxp\StrategicKpiReportController::class, 'ncdDmHba1c'])->name('hosxp.ncd.kpi_dm_hba1c');
        Route::get('/kpi/ht-bp', [App\Http\Controllers\Hosxp\StrategicKpiReportController::class, 'ncdHtBp'])->name('hosxp.ncd.kpi_ht_bp');
        Route::get('/kpi/ckd-egfr', [App\Http\Controllers\Hosxp\StrategicKpiReportController::class, 'ncdCkdEgfr'])->name('hosxp.ncd.kpi_ckd_egfr');
        Route::get('/kpi/predm', [App\Http\Controllers\Hosxp\StrategicKpiReportController::class, 'ncdPredm'])->name('hosxp.ncd.kpi_predm');
    });

    Route::prefix('hosxp/pcu')->middleware('module.access:hosxp.pcu,view')->group(function () {
        Route::get('/', [App\Http\Controllers\Hosxp\PcuController::class, 'index'])->name('hosxp.pcu.index');
        Route::get('/top10-illness', [App\Http\Controllers\Hosxp\PcuController::class, 'top10_illness'])->name('hosxp.pcu.top10_illness');
        Route::get('/top10-illness/export', [App\Http\Controllers\Hosxp\PcuController::class, 'export_top10_illness'])->name('hosxp.pcu.top10_illness.export');
    });

    Route::prefix('hosxp/ct_scan')->middleware('module.access:hosxp.ct_scan,view')->group(function () {
        Route::get('/', [App\Http\Controllers\Hosxp\CtScanController::class, 'index'])->name('hosxp.ct_scan.index');
        Route::get('/print', [App\Http\Controllers\Hosxp\CtScanController::class, 'print'])->name('hosxp.ct_scan.print');
    });

    Route::prefix('hosxp/er')->middleware('module.access:hosxp.er,view')->group(function () {
        Route::get('/', [App\Http\Controllers\Hosxp\ErController::class, 'hub'])->name('hosxp.er.index');
        Route::get('/service', [App\Http\Controllers\Hosxp\ErController::class, 'index'])->name('hosxp.er.service');
        Route::get('/procedure', [App\Http\Controllers\Hosxp\ErController::class, 'procedure'])->name('hosxp.er.procedure');
        Route::get('/ems', [App\Http\Controllers\Hosxp\ErController::class, 'ems'])->name('hosxp.er.ems');
        Route::get('/wait-admit-2h', [App\Http\Controllers\Hosxp\ErController::class, 'wait_admit_2h'])->name('hosxp.er.wait_admit_2h');
        Route::get('/revisit-48h', [App\Http\Controllers\Hosxp\ErController::class, 'revisit_48h'])->name('hosxp.er.revisit_48h');
        Route::get('/top20', [App\Http\Controllers\Hosxp\ErController::class, 'top20'])->name('hosxp.er.top20');
        Route::get('/non-doctor', [App\Http\Controllers\Hosxp\ErController::class, 'non_doctor'])->name('hosxp.er.non_doctor');
        Route::get('/kpi/ems-critical', [App\Http\Controllers\Hosxp\StrategicKpiReportController::class, 'erEmsCritical'])->name('hosxp.er.kpi_ems_critical');
        Route::get('/kpi/stroke', [App\Http\Controllers\Hosxp\StrategicKpiReportController::class, 'erStroke'])->name('hosxp.er.kpi_stroke');
        Route::get('/kpi/stemi', [App\Http\Controllers\Hosxp\StrategicKpiReportController::class, 'erStemi'])->name('hosxp.er.kpi_stemi');
        Route::get('/accident-19', [App\Http\Controllers\Hosxp\StrategicKpiReportController::class, 'erAccident19'])->name('hosxp.er.accident_19');
        Route::get('/kpi/head-injury', [App\Http\Controllers\Hosxp\StrategicKpiReportController::class, 'erHeadInjury'])->name('hosxp.er.kpi_head_injury');
        Route::get('/kpi/er-death', [App\Http\Controllers\Hosxp\StrategicKpiReportController::class, 'erDeath'])->name('hosxp.er.kpi_er_death');
    });

    Route::prefix('hosxp/refer')->middleware('module.access:hosxp.refer,view')->group(function () {
        Route::get('/', [App\Http\Controllers\Hosxp\ReferController::class, 'hub'])->name('hosxp.refer.index');
        Route::get('/refer-out', [App\Http\Controllers\Hosxp\ReferController::class, 'index'])->name('hosxp.refer.refer_out');
        Route::get('/refer-in', [App\Http\Controllers\Hosxp\ReferController::class, 'refer_in'])->name('hosxp.refer.refer_in');
        Route::get('/refer-out-4h', [App\Http\Controllers\Hosxp\ReferController::class, 'refer_out_4h'])->name('hosxp.refer.refer_out_4h');
        Route::get('/refer-out-24h', [App\Http\Controllers\Hosxp\ReferController::class, 'refer_out_24h'])->name('hosxp.refer.refer_out_24h');
        Route::get('/refer-out-top20', [App\Http\Controllers\Hosxp\ReferController::class, 'refer_out_top20'])->name('hosxp.refer.refer_out_top20');
        Route::get('/kpi/refer-back', [App\Http\Controllers\Hosxp\StrategicKpiReportController::class, 'referBack'])->name('hosxp.refer.kpi_refer_back');
    });

    Route::prefix('hosxp/death')->middleware('module.access:hosxp.death,view')->group(function () {
        Route::get('/', [App\Http\Controllers\Hosxp\DeathController::class, 'hub'])->name('hosxp.death.index');
        Route::get('/report', [App\Http\Controllers\Hosxp\DeathController::class, 'index'])->name('hosxp.death.report');
        Route::get('/death-top20', [App\Http\Controllers\Hosxp\DeathController::class, 'death_top20'])->name('hosxp.death.death_top20');
    });

    Route::middleware('module.access:hosxp.diagnosis.*,view')->group(function () {
        Route::get('/hosxp/diagnosis', [App\Http\Controllers\Hosxp\DiagnosisController::class, 'index'])->name('hosxp.diagnosis.index');
        Route::match(['get', 'post'], '/hosxp/diagnosis/{type}', [App\Http\Controllers\Hosxp\DiagnosisController::class, 'report'])->name('hosxp.diagnosis.report');
    });

    Route::middleware('module.access:hosxp.setting,view')->group(function () {
        Route::get('/hosxp_setting', [App\Http\Controllers\Hosxp\HosxpSettingController::class, 'index'])->name('hosxp.setting.index');
        Route::get('/hosxp_setting/data/{tab}', [App\Http\Controllers\Hosxp\HosxpSettingController::class, 'data'])->name('hosxp.setting.data');
        Route::get('/hosxp_setting/export/{tab}', [App\Http\Controllers\Hosxp\HosxpSettingController::class, 'export'])->name('hosxp.setting.export');
    });

    // ─── Module 2: รายงานงานสนับสนุน BackOffice ────────────────────────
    Route::middleware('module.access:backoffice.hrd,view')->group(function () {
        Route::get('/backoffice/hrd', [App\Http\Controllers\Backoffice\HrdController::class, 'index'])->name('backoffice.hrd.index');
    });

    Route::middleware('module.access:backoffice.hrd.checkin,view')->group(function () {
        Route::get('/backoffice/hrd/checkin', [App\Http\Controllers\Backoffice\HrdController::class, 'checkin'])->name('backoffice.hrd.checkin');
        Route::get('/backoffice/hrd/pdf/summary/{id}', [App\Http\Controllers\Backoffice\HrdController::class, 'checkin_indiv_pdf'])->name('backoffice.hrd.pdf.summary');
        Route::get('/backoffice/hrd/pdf/detail/{id}', [App\Http\Controllers\Backoffice\HrdController::class, 'checkin_indiv_detail_pdf'])->name('backoffice.hrd.pdf.detail');
    });

    Route::prefix('backoffice/salary')->middleware('module.access:backoffice.salary,view')->group(function () {
        Route::get('/', [App\Http\Controllers\Backoffice\SalaryController::class, 'index'])->name('backoffice.salary.index');
        Route::get('/person/{id}', [App\Http\Controllers\Backoffice\SalaryController::class, 'personDetail'])->name('backoffice.salary.person_detail');
        Route::get('/monthly-slip/{personId}/{yearId}/{monthId}', [App\Http\Controllers\Backoffice\SalaryController::class, 'monthlySlip'])->name('backoffice.salary.monthly_slip');
        Route::get('/slip/{salaryAllId}', [App\Http\Controllers\Backoffice\SalaryController::class, 'slipDetail'])->name('backoffice.salary.slip_detail');
    });

    Route::middleware('module.access:backoffice.asset,view')->group(function () {
        Route::get('/backoffice/asset', [App\Http\Controllers\Backoffice\AssetController::class, 'index'])->name('backoffice.asset.index');
        Route::get('/backoffice/asset/{decline_id}', [App\Http\Controllers\Backoffice\AssetController::class, 'show'])->name('backoffice.asset.show');
        Route::get('/backoffice/asset/{decline_id}/pdf', [App\Http\Controllers\Backoffice\AssetController::class, 'pdf'])->name('backoffice.asset.pdf');
        Route::get('/backoffice/asset/software/{article_id}', [App\Http\Controllers\Backoffice\AssetController::class, 'getSoftware'])->name('backoffice.asset.software');
    });

    Route::prefix('backoffice/warehouse')->middleware('module.access:backoffice.warehouse,view')->group(function () {
        Route::get('/', [App\Http\Controllers\Backoffice\WarehouseController::class, 'index'])->name('backoffice.warehouse.index');
        Route::get('/request/{type}/{id}', [App\Http\Controllers\Backoffice\WarehouseController::class, 'requestDetail'])->name('backoffice.warehouse.request_detail');
        Route::get('/item/{type}/{id}', [App\Http\Controllers\Backoffice\WarehouseController::class, 'itemDetail'])->name('backoffice.warehouse.item_detail');
        Route::get('/item-departments/{type}/{id}', [App\Http\Controllers\Backoffice\WarehouseController::class, 'itemDepartments'])->name('backoffice.warehouse.item_departments');
        Route::get('/department-items/{type}', [App\Http\Controllers\Backoffice\WarehouseController::class, 'departmentItems'])->name('backoffice.warehouse.department_items');
        Route::get('/disbursed-items/{type}', [App\Http\Controllers\Backoffice\WarehouseController::class, 'disbursedItems'])->name('backoffice.warehouse.disbursed_items');
        Route::get('/receives/{type}', [App\Http\Controllers\Backoffice\WarehouseController::class, 'receivesList'])->name('backoffice.warehouse.receives_list');
        Route::get('/receive/{type}/{id}', [App\Http\Controllers\Backoffice\WarehouseController::class, 'receiveDetail'])->name('backoffice.warehouse.receive_detail');
        Route::get('/rpst-detail/{id}', [App\Http\Controllers\Backoffice\WarehouseController::class, 'rpstDetail'])->name('backoffice.warehouse.rpst_detail');
        Route::get('/rpst-item-breakdown', [App\Http\Controllers\Backoffice\WarehouseController::class, 'rpstItemBreakdown'])->name('backoffice.warehouse.rpst_item_breakdown');
        Route::get('/export-reorder', [App\Http\Controllers\Backoffice\WarehouseController::class, 'exportReorder'])->name('backoffice.warehouse.export_reorder');
        Route::post('/upload-moph-f5', [App\Http\Controllers\Backoffice\WarehouseController::class, 'uploadMophF5'])
            ->middleware('module.access:backoffice.warehouse,edit')
            ->name('backoffice.warehouse.upload_moph_f5');
        Route::get('/moph-f5-table-data/{file}', [App\Http\Controllers\Backoffice\WarehouseController::class, 'mophF5TableData'])->name('backoffice.warehouse.moph_f5_table_data');
    });

    Route::prefix('backoffice/incident')->group(function () {
        Route::middleware('module.access:backoffice.incident,view')->group(function () {
            Route::get('/', [App\Http\Controllers\Backoffice\IncidentController::class, 'index'])->name('backoffice.incident.index');
            Route::get('/program_detail/{id}', [App\Http\Controllers\Backoffice\IncidentController::class, 'program_detail'])->name('backoffice.incident.program_detail');
            Route::get('/matrix_detail/{type}_{consequence}_{likelihood}', [App\Http\Controllers\Backoffice\IncidentController::class, 'matrix_detail'])->name('backoffice.incident.matrix_detail');
            Route::get('/table_detail', [App\Http\Controllers\Backoffice\IncidentController::class, 'table_detail'])->name('backoffice.incident.table_detail');
        });

        Route::get('/med_error', [App\Http\Controllers\Backoffice\IncidentController::class, 'med_error'])
            ->middleware('module.access:backoffice.incident.med_error,view')
            ->name('backoffice.incident.med_error');

        Route::middleware('module.access:backoffice.incident.nrls_dataset,view')->group(function () {
            Route::get('/nrls_dataset', [App\Http\Controllers\Backoffice\IncidentController::class, 'nrls_dataset'])->name('backoffice.incident.nrls_dataset');
            Route::get('/nrls_dataset_export', [App\Http\Controllers\Backoffice\IncidentController::class, 'nrls_dataset_export'])->name('backoffice.incident.nrls_dataset_export');
        });

        Route::middleware('module.access:backoffice.incident.nrls,view')->group(function () {
            Route::get('/nrls', [App\Http\Controllers\Backoffice\IncidentController::class, 'nrls'])->name('backoffice.incident.nrls');
            Route::get('/nrls_export', [App\Http\Controllers\Backoffice\IncidentController::class, 'nrls_export'])->name('backoffice.incident.nrls_export');
        });

        Route::middleware('module.access:backoffice.incident.nrls_edit,view')->group(function () {
            Route::get('/nrls_edit', [App\Http\Controllers\Backoffice\IncidentController::class, 'nrls_edit'])->name('backoffice.incident.nrls_edit');
            Route::get('/nrls_editexport', [App\Http\Controllers\Backoffice\IncidentController::class, 'nrls_editexport'])->name('backoffice.incident.nrls_editexport');
        });

        Route::middleware('module.access:backoffice.incident.rca,view')->group(function () {
            Route::get('/rca', [App\Http\Controllers\Backoffice\IncidentController::class, 'rca'])->name('backoffice.incident.rca');
            Route::get('/rca/detail/{id}', [App\Http\Controllers\Backoffice\IncidentController::class, 'rca_detail'])->name('backoffice.incident.rca.detail');
            Route::get('/rca/print/{id}', [App\Http\Controllers\Backoffice\IncidentController::class, 'rca_print'])->name('backoffice.incident.rca.print');
            Route::get('/rca/file/{filename}', [App\Http\Controllers\Backoffice\IncidentController::class, 'rca_file'])->name('backoffice.incident.rca.file');
            Route::get('/rca/search_person', [App\Http\Controllers\Backoffice\IncidentController::class, 'search_person'])->name('backoffice.incident.rca.search_person');
        });
        Route::post('/rca/save', [App\Http\Controllers\Backoffice\IncidentController::class, 'save_rca'])
            ->middleware('module.access:backoffice.incident.rca,edit')
            ->name('backoffice.incident.rca.save');
    });

    // ─── Module 4: ระบบบัตรสังฆะประชาร่วมใจ (SKP Card) ────────────────
    Route::get('/skpcard', [App\Http\Controllers\Smartdata\SkpcardController::class, 'index'])
        ->middleware('module.access:skpcard.index,view')
        ->name('skpcard.index');
    Route::get('/skpcard/create', [App\Http\Controllers\Smartdata\SkpcardController::class, 'create'])
        ->middleware('module.access:skpcard.index,create')
        ->name('skpcard.create');
    Route::post('/skpcard', [App\Http\Controllers\Smartdata\SkpcardController::class, 'store'])
        ->middleware('module.access:skpcard.index,create')
        ->name('skpcard.store');
    Route::match(['put', 'patch'], '/skpcard/{skpcard}', [App\Http\Controllers\Smartdata\SkpcardController::class, 'update'])
        ->middleware('module.access:skpcard.index,edit')
        ->name('skpcard.update');
    Route::delete('/skpcard/{skpcard}', [App\Http\Controllers\Smartdata\SkpcardController::class, 'destroy'])
        ->middleware('module.access:skpcard.index,delete')
        ->name('skpcard.destroy');

    // ─── Module 5: ระบบศูนย์ยืม-คืนอุปกรณ์ (Lend Center) ───────────────
    Route::prefix('lend')->group(function () {
        Route::get('/', [App\Http\Controllers\Smartdata\LendController::class, 'index'])->middleware('module.access:lend.index,view')->name('lend.index');
        Route::get('/search-patient', [App\Http\Controllers\Smartdata\LendController::class, 'searchPatient'])->middleware(['module.access:lend.index,view', 'throttle:60,1'])->name('lend.search_patient');
        Route::get('/create', [App\Http\Controllers\Smartdata\LendController::class, 'create'])->middleware('module.access:lend.index,create')->name('lend.create');
        Route::post('/', [App\Http\Controllers\Smartdata\LendController::class, 'store'])->middleware('module.access:lend.index,create')->name('lend.store');

        Route::get('/settings', [App\Http\Controllers\Smartdata\LendItemController::class, 'index'])->middleware('module.access:lend.settings,view')->name('lend.settings');
        Route::post('/settings', [App\Http\Controllers\Smartdata\LendItemController::class, 'store'])->middleware('module.access:lend.settings,manage')->name('lend.settings.store');
        Route::put('/settings/{id}', [App\Http\Controllers\Smartdata\LendItemController::class, 'update'])->middleware('module.access:lend.settings,manage')->name('lend.settings.update');
        Route::put('/settings/{id}/toggle', [App\Http\Controllers\Smartdata\LendItemController::class, 'toggleActive'])->middleware('module.access:lend.settings,manage')->name('lend.settings.toggle');

        Route::put('/{id}', [App\Http\Controllers\Smartdata\LendController::class, 'update'])->middleware('module.access:lend.index,edit')->name('lend.update');
        Route::put('/{id}/return', [App\Http\Controllers\Smartdata\LendController::class, 'processReturn'])->middleware('module.access:lend.index,edit')->name('lend.process_return');
        Route::put('/{id}/cancel', [App\Http\Controllers\Smartdata\LendController::class, 'cancel'])->middleware('module.access:lend.index,delete')->name('lend.cancel');
        Route::get('/{id}/print', [App\Http\Controllers\Smartdata\LendController::class, 'printForm'])->middleware('module.access:lend.index,view')->name('lend.print');
    });

    // ─── Shared Hospital Staff Search (Standard across all modules) ────
    Route::get('/staff/search', [App\Http\Controllers\StaffSearchController::class, 'search'])
        ->name('staff.search');

    // ─── Module 5.5: ระบบสวัสดิการโรงพยาบาล (Welfare Fund — 2 Systems) ───
    Route::prefix('welfare')->group(function () {
        // ─── ระบบที่ 1: สมุดบัญชีรับ-จ่าย และเบิกเงินสวัสดิการ ───
        Route::get('/', [App\Http\Controllers\Smartdata\WelfareController::class, 'index'])
            ->middleware('module.access:welfare.index,view')
            ->name('welfare.index');
        Route::post('/transactions', [App\Http\Controllers\Smartdata\WelfareController::class, 'storeTransaction'])
            ->middleware('module.access:welfare.index,create')
            ->name('welfare.transactions.store');
        Route::put('/transactions/{id}', [App\Http\Controllers\Smartdata\WelfareController::class, 'updateTransaction'])
            ->middleware('module.access:welfare,view')
            ->name('welfare.transactions.update');
        Route::delete('/transactions/{id}', [App\Http\Controllers\Smartdata\WelfareController::class, 'destroyTransaction'])
            ->middleware('module.access:welfare,view')
            ->name('welfare.transactions.destroy');
        Route::post('/transactions/{id}/restore', [App\Http\Controllers\Smartdata\WelfareController::class, 'restoreTransaction'])
            ->middleware('module.access:welfare,view')
            ->name('welfare.transactions.restore');
        Route::get('/transaction-logs', [App\Http\Controllers\Smartdata\WelfareController::class, 'transactionLogs'])
            ->middleware('module.access:welfare,view')
            ->name('welfare.transaction_logs');

        // จัดการคำขอเบิกสวัสดิการทั้งหมด (ผู้รับผิดชอบเงินสวัสดิการ)
        Route::get('/claims', [App\Http\Controllers\Smartdata\WelfareClaimController::class, 'index'])
            ->middleware('module.access:welfare.claims,view')
            ->name('welfare.claims');
        Route::post('/claims', [App\Http\Controllers\Smartdata\WelfareClaimController::class, 'store'])
            ->middleware('module.access:welfare.claims,create')
            ->name('welfare.claims.store');
        Route::put('/claims/{id}', [App\Http\Controllers\Smartdata\WelfareClaimController::class, 'update'])
            ->middleware('module.access:welfare.claims,edit')
            ->name('welfare.claims.update');
        Route::put('/claims/{id}/approve', [App\Http\Controllers\Smartdata\WelfareClaimController::class, 'approve'])
            ->middleware('module.access:welfare.claims,edit')
            ->name('welfare.claims.approve');
        Route::put('/claims/{id}/pay', [App\Http\Controllers\Smartdata\WelfareClaimController::class, 'pay'])
            ->middleware('module.access:welfare.claims,edit')
            ->name('welfare.claims.pay');
        Route::post('/claims/{id}/return', [App\Http\Controllers\Smartdata\WelfareClaimController::class, 'returnRefund'])
            ->middleware('module.access:welfare.claims,edit')
            ->name('welfare.claims.return');
        Route::post('/claims/{id}/undo-return', [App\Http\Controllers\Smartdata\WelfareClaimController::class, 'undoLastReturn'])
            ->middleware('module.access:welfare.claims,edit')
            ->name('welfare.claims.undo_return');
        Route::put('/claims/{id}/reject', [App\Http\Controllers\Smartdata\WelfareClaimController::class, 'reject'])
            ->middleware('module.access:welfare.claims,edit')
            ->name('welfare.claims.reject');
        Route::put('/claims/{id}/cancel', [App\Http\Controllers\Smartdata\WelfareClaimController::class, 'cancel'])
            ->middleware('module.access:welfare.claims,delete')
            ->name('welfare.claims.cancel');

        // ขอเบิกสวัสดิการ / รายการของฉัน (จนท. ทุกคนในระบบมีสิทธิ์เบิก)
        Route::get('/my-claims', [App\Http\Controllers\Smartdata\WelfareClaimController::class, 'myClaims'])
            ->middleware('module.access:welfare.my_claims,view')
            ->name('welfare.my_claims');
        Route::post('/my-claims', [App\Http\Controllers\Smartdata\WelfareClaimController::class, 'storeMyClaim'])
            ->middleware('module.access:welfare.my_claims,view')
            ->name('welfare.my_claims.store');
        Route::put('/my-claims/{id}', [App\Http\Controllers\Smartdata\WelfareClaimController::class, 'updateMyClaim'])
            ->middleware('module.access:welfare.my_claims,view')
            ->name('welfare.my_claims.update');
        Route::put('/my-claims/{id}/cancel', [App\Http\Controllers\Smartdata\WelfareClaimController::class, 'cancelMyClaim'])
            ->middleware('module.access:welfare.my_claims,view')
            ->name('welfare.my_claims.cancel');
        Route::get('/claims/{id}/print', [App\Http\Controllers\Smartdata\WelfareClaimController::class, 'printForm'])
            ->middleware('module.access:welfare,view')
            ->name('welfare.claims.print');

        // ─── ระบบที่ 2: สมุดบัญชีเงินยืม และทะเบียนยืม-คืนเงิน ───
        Route::get('/loan-book', [App\Http\Controllers\Smartdata\WelfareController::class, 'loanBook'])
            ->middleware('module.access:welfare.loan_book,view')
            ->name('welfare.loan_book');
        Route::post('/loan-book/transactions', [App\Http\Controllers\Smartdata\WelfareController::class, 'storeLoanBookTransaction'])
            ->middleware('module.access:welfare.loan_book,create')
            ->name('welfare.loan_book.transactions.store');

        // ─── ระบบที่ 3: สมุดบัญชีเงินสด และโอนระหว่างบัญชี ───
        Route::get('/cash-book', [App\Http\Controllers\Smartdata\WelfareController::class, 'cashBook'])
            ->middleware('module.access:welfare.cash_book,view')
            ->name('welfare.cash_book');
        Route::post('/cash-book/transactions', [App\Http\Controllers\Smartdata\WelfareController::class, 'storeCashBookTransaction'])
            ->middleware('module.access:welfare.cash_book,create')
            ->name('welfare.cash_book.transactions.store');
        Route::post('/transfers', [App\Http\Controllers\Smartdata\WelfareController::class, 'storeTransfer'])
            ->middleware('module.access:welfare,view')
            ->name('welfare.transfers.store');
        Route::delete('/transfers/{transferGroup}', [App\Http\Controllers\Smartdata\WelfareController::class, 'destroyTransfer'])
            ->middleware('module.access:welfare,view')
            ->name('welfare.transfers.destroy');

        // จัดการยืม-คืนทั้งหมด (ผู้รับผิดชอบเงินสวัสดิการ)
        Route::get('/loans', [App\Http\Controllers\Smartdata\WelfareLoanController::class, 'index'])
            ->middleware('module.access:welfare.loans,view')
            ->name('welfare.loans');
        Route::get('/loans/due-print', [App\Http\Controllers\Smartdata\WelfareLoanController::class, 'printDue'])
            ->middleware('module.access:welfare.loans,view')
            ->name('welfare.loans.due_print');
        Route::get('/loans/search-staff', [App\Http\Controllers\Smartdata\WelfareLoanController::class, 'searchStaff'])
            ->middleware('module.access:welfare,view')
            ->name('welfare.loans.search_staff');
        Route::post('/loans', [App\Http\Controllers\Smartdata\WelfareLoanController::class, 'store'])
            ->middleware('module.access:welfare.loans,create')
            ->name('welfare.loans.store');
        Route::put('/loans/{id}', [App\Http\Controllers\Smartdata\WelfareLoanController::class, 'update'])
            ->middleware('module.access:welfare.loans,edit')
            ->name('welfare.loans.update');
        Route::put('/loans/{id}/approve', [App\Http\Controllers\Smartdata\WelfareLoanController::class, 'approve'])
            ->middleware('module.access:welfare.loans,edit')
            ->name('welfare.loans.approve');
        Route::put('/loans/{id}/disburse', [App\Http\Controllers\Smartdata\WelfareLoanController::class, 'disburse'])
            ->middleware('module.access:welfare.loans,edit')
            ->name('welfare.loans.disburse');
        Route::put('/loans/{id}/reject', [App\Http\Controllers\Smartdata\WelfareLoanController::class, 'reject'])
            ->middleware('module.access:welfare.loans,edit')
            ->name('welfare.loans.reject');
        Route::post('/loans/{id}/repay', [App\Http\Controllers\Smartdata\WelfareLoanController::class, 'repay'])
            ->middleware('module.access:welfare.loans,edit')
            ->name('welfare.loans.repay');
        Route::post('/loans/{id}/close', [App\Http\Controllers\Smartdata\WelfareLoanController::class, 'closeAccount'])
            ->middleware('module.access:welfare.loans,edit')
            ->name('welfare.loans.close');
        Route::post('/loans/{id}/undo-repayment', [App\Http\Controllers\Smartdata\WelfareLoanController::class, 'undoLastRepayment'])
            ->middleware('module.access:welfare.loans,edit')
            ->name('welfare.loans.undo_repayment');
        Route::put('/loans/{id}/cancel', [App\Http\Controllers\Smartdata\WelfareLoanController::class, 'cancel'])
            ->middleware('module.access:welfare.loans,delete')
            ->name('welfare.loans.cancel');
        Route::post('/loans/{id}/remind', [App\Http\Controllers\Smartdata\WelfareLoanController::class, 'sendReminder'])
            ->middleware('module.access:welfare.loans,edit')
            ->name('welfare.loans.remind');

        // ยื่นคำขอยืม / รายการของฉัน (ทุกคนเข้าดูประวัติและสถานะคิวได้; การกดยื่นคุมด้วยคิวใน welfare.loan_queues)
        Route::get('/my-loans', [App\Http\Controllers\Smartdata\WelfareLoanController::class, 'myLoans'])
            ->middleware('module.access:welfare.my_loans,view')
            ->name('welfare.my_loans');
        Route::post('/my-loans', [App\Http\Controllers\Smartdata\WelfareLoanController::class, 'storeMyLoan'])
            ->middleware('module.access:welfare.my_loans,view')
            ->name('welfare.my_loans.store');
        Route::put('/my-loans/{id}/cancel', [App\Http\Controllers\Smartdata\WelfareLoanController::class, 'cancelMyLoan'])
            ->middleware('module.access:welfare.my_loans,view')
            ->name('welfare.my_loans.cancel');

        // จัดการคิวและผู้มีสิทธิ์ยืมเงิน (สำหรับผู้รับผิดชอบ)
        Route::get('/loan-queues', [App\Http\Controllers\Smartdata\WelfareLoanQueueController::class, 'index'])
            ->middleware('module.access:welfare.loan_queues,view')
            ->name('welfare.loan_queues');
        Route::put('/loan-queues/mode', [App\Http\Controllers\Smartdata\WelfareLoanQueueController::class, 'updateMode'])
            ->middleware('module.access:welfare.loan_queues,edit')
            ->name('welfare.loan_queues.mode');
        Route::post('/loan-queues', [App\Http\Controllers\Smartdata\WelfareLoanQueueController::class, 'store'])
            ->middleware('module.access:welfare.loan_queues,create')
            ->name('welfare.loan_queues.store');
        Route::put('/loan-queues/{id}', [App\Http\Controllers\Smartdata\WelfareLoanQueueController::class, 'update'])
            ->middleware('module.access:welfare.loan_queues,edit')
            ->name('welfare.loan_queues.update');
        Route::put('/loan-queues/{id}/status', [App\Http\Controllers\Smartdata\WelfareLoanQueueController::class, 'updateStatus'])
            ->middleware('module.access:welfare.loan_queues,edit')
            ->name('welfare.loan_queues.status');
        Route::post('/loan-queues/{id}/notify', [App\Http\Controllers\Smartdata\WelfareLoanQueueController::class, 'notify'])
            ->middleware('module.access:welfare.loan_queues,edit')
            ->name('welfare.loan_queues.notify');
        Route::delete('/loan-queues/{id}', [App\Http\Controllers\Smartdata\WelfareLoanQueueController::class, 'destroy'])
            ->middleware('module.access:welfare.loan_queues,delete')
            ->name('welfare.loan_queues.destroy');

        // พิมพ์ใบยืม A4 (ผู้รับผิดชอบหรือเจ้าของรายการยืม)
        Route::get('/loans/{id}/print', [App\Http\Controllers\Smartdata\WelfareLoanController::class, 'printForm'])
            ->middleware('module.access:welfare,view')
            ->name('welfare.loans.print');

        // แจ้งเตือนในโมดูล
        Route::post('/notifications/{id}/read', [App\Http\Controllers\Smartdata\WelfareController::class, 'markNotificationRead'])
            ->middleware('module.access:welfare,view')
            ->name('welfare.notifications.read');
        Route::post('/notifications/read-all', [App\Http\Controllers\Smartdata\WelfareController::class, 'markAllNotificationsRead'])
            ->middleware('module.access:welfare,view')
            ->name('welfare.notifications.read_all');

        // ตั้งค่าสวัสดิการ
        Route::get('/settings', [App\Http\Controllers\Smartdata\WelfareSettingController::class, 'index'])
            ->middleware('module.access:welfare.settings,view')
            ->name('welfare.settings');
        Route::put('/settings/general', [App\Http\Controllers\Smartdata\WelfareSettingController::class, 'updateGeneral'])
            ->middleware('module.access:welfare.settings,manage')
            ->name('welfare.settings.general');
        Route::put('/settings/loan-plans', [App\Http\Controllers\Smartdata\WelfareSettingController::class, 'updateLoanPlans'])
            ->middleware('module.access:welfare.settings,manage')
            ->name('welfare.settings.loan_plans');
        Route::post('/settings/accounts', [App\Http\Controllers\Smartdata\WelfareSettingController::class, 'storeAccount'])
            ->middleware('module.access:welfare.settings,manage')
            ->name('welfare.settings.accounts.store');
        Route::put('/settings/accounts/{id}', [App\Http\Controllers\Smartdata\WelfareSettingController::class, 'updateAccount'])
            ->middleware('module.access:welfare.settings,manage')
            ->name('welfare.settings.accounts.update');
        Route::post('/settings/categories', [App\Http\Controllers\Smartdata\WelfareSettingController::class, 'storeCategory'])
            ->middleware('module.access:welfare.settings,manage')
            ->name('welfare.settings.categories.store');
        Route::put('/settings/categories/{id}', [App\Http\Controllers\Smartdata\WelfareSettingController::class, 'updateCategory'])
            ->middleware('module.access:welfare.settings,manage')
            ->name('welfare.settings.categories.update');
        Route::post('/settings/officers', [App\Http\Controllers\Smartdata\WelfareSettingController::class, 'storeOfficer'])
            ->middleware('module.access:welfare.settings,manage')
            ->name('welfare.settings.officers.store');
        Route::put('/settings/officers/{id}', [App\Http\Controllers\Smartdata\WelfareSettingController::class, 'updateOfficer'])
            ->middleware('module.access:welfare.settings,manage')
            ->name('welfare.settings.officers.update');
        Route::delete('/settings/officers/{id}', [App\Http\Controllers\Smartdata\WelfareSettingController::class, 'destroyOfficer'])
            ->middleware('module.access:welfare.settings,manage')
            ->name('welfare.settings.officers.destroy');
    });

    // ─── Module 6: ระบบรับเรื่องร้องเรียน/ความคิดเห็น ──────────────────
    Route::get('/customer-complain/index', [App\Http\Controllers\Smartdata\CustomerComplainController::class, 'index'])
        ->middleware('module.access:complain.index,view')
        ->name('customer_complain.index');

    // ─── Module 7: ระบบแจ้งเตือนบุคลากร (MOPH Alert) ──────────────────
    Route::get('/mophalert/hrd', [App\Http\Controllers\MophAlert\HrdAlertController::class, 'index'])
        ->middleware('module.access:moph_alert.hrd,view')
        ->name('mophalert.hrd.index');
    Route::post('/mophalert/hrd/send', [App\Http\Controllers\MophAlert\HrdAlertController::class, 'send'])
        ->middleware('module.access:moph_alert.hrd,create')
        ->name('mophalert.hrd.send');
    Route::get('/mophalert/history', [App\Http\Controllers\MophAlert\HrdAlertController::class, 'history'])
        ->middleware('module.access:moph_alert.history,view')
        ->name('mophalert.history');

    // ─── Module 8: ระบบ Audit เวชระเบียน (MRA) ────────────────────────
    Route::prefix('mra/opd')->group(function () {
        $c = App\Http\Controllers\Mra\MraOpdController::class;
        Route::get('/', [$c, 'index'])->middleware('module.access:mra.opd,view')->name('mra.opd');
        Route::get('/search', [$c, 'search'])->middleware('module.access:mra.opd,view')->name('mra.opd.search');
        Route::get('/random', [$c, 'random'])->middleware('module.access:mra.opd,create')->name('mra.opd.random');
        Route::post('/queue', [$c, 'storeQueue'])->middleware('module.access:mra.opd,create')->name('mra.opd.queue.store');
        Route::post('/queue/clear-audited', [$c, 'clearAuditedQueue'])->middleware('module.access:mra.opd,create')->name('mra.opd.queue.clear_audited');
        Route::post('/queue/{queue}/ai-scan', [$c, 'aiScanQueue'])->middleware('module.access:mra.opd,create')->name('mra.opd.queue.ai_scan');
        Route::delete('/queue/{queue}', [$c, 'destroyQueue'])->middleware('module.access:mra.opd,create')->name('mra.opd.queue.destroy');
        Route::get('/form/{vn}', [$c, 'form'])->middleware('module.access:mra.opd,view')->name('mra.opd.form');
        Route::get('/card/{vn}', [$c, 'card'])->middleware(['module.access:mra.opd,create', 'throttle:20,1,mracard', 'throttle:200,1440,mracardday'])->whereNumber('vn')->name('mra.opd.card');
        Route::get('/post-form/{audit}', [$c, 'postForm'])->middleware('module.access:mra.opd,create')->name('mra.opd.post_form');
        Route::post('/{audit}/post', [$c, 'storePost'])->middleware('module.access:mra.opd,create')->name('mra.opd.post_store');
        Route::post('/ai-assist/{vn}', [$c, 'aiAssist'])->middleware('module.access:mra.opd,view')->name('mra.opd.ai_assist');
        Route::post('/', [$c, 'store'])->middleware('module.access:mra.opd,create')->name('mra.opd.store');
        Route::put('/{audit}', [$c, 'update'])->middleware('module.access:mra.opd,edit')->name('mra.opd.update');
        Route::put('/{audit}/corrected', [$c, 'markCorrected'])->middleware('module.access:mra.opd,edit')->name('mra.opd.corrected');
        Route::delete('/{audit}', [$c, 'destroy'])->middleware('module.access:mra.opd,delete')->name('mra.opd.destroy');
    });
    Route::prefix('mra/ipd')->group(function () {
        $c = App\Http\Controllers\Mra\MraIpdController::class;
        Route::get('/', [$c, 'index'])->middleware('module.access:mra.ipd,view')->name('mra.ipd');
        Route::get('/search', [$c, 'search'])->middleware('module.access:mra.ipd,view')->name('mra.ipd.search');
        Route::get('/random', [$c, 'random'])->middleware('module.access:mra.ipd,create')->name('mra.ipd.random');
        Route::post('/queue', [$c, 'storeQueue'])->middleware('module.access:mra.ipd,create')->name('mra.ipd.queue.store');
        Route::post('/queue/clear-audited', [$c, 'clearAuditedQueue'])->middleware('module.access:mra.ipd,create')->name('mra.ipd.queue.clear_audited');
        Route::post('/queue/{queue}/ai-scan', [$c, 'aiScanQueue'])->middleware('module.access:mra.ipd,create')->name('mra.ipd.queue.ai_scan');
        Route::delete('/queue/{queue}', [$c, 'destroyQueue'])->middleware('module.access:mra.ipd,create')->name('mra.ipd.queue.destroy');
        Route::get('/form/{an}', [$c, 'form'])->middleware('module.access:mra.ipd,view')->name('mra.ipd.form');
        Route::get('/post-form/{audit}', [$c, 'postForm'])->middleware('module.access:mra.ipd,create')->name('mra.ipd.post_form');
        Route::post('/{audit}/post', [$c, 'storePost'])->middleware('module.access:mra.ipd,create')->name('mra.ipd.post_store');
        Route::post('/ai-assist/{an}', [$c, 'aiAssist'])->middleware('module.access:mra.ipd,view')->name('mra.ipd.ai_assist');
        Route::post('/', [$c, 'store'])->middleware('module.access:mra.ipd,create')->name('mra.ipd.store');
        Route::put('/{audit}', [$c, 'update'])->middleware('module.access:mra.ipd,edit')->name('mra.ipd.update');
        Route::put('/{audit}/corrected', [$c, 'markCorrected'])->middleware('module.access:mra.ipd,edit')->name('mra.ipd.corrected');
        Route::delete('/{audit}', [$c, 'destroy'])->middleware('module.access:mra.ipd,delete')->name('mra.ipd.destroy');
    });
    Route::view('/mra/manual', 'smartdata.mra.manual')
        ->middleware('module.access:mra.manual,view')
        ->name('mra.manual');

    // ─── Smart KPI (docs/kpi/design.md) ────────────────────────────────
    Route::prefix('kpi')->group(function () {
        $c = App\Http\Controllers\Kpi\KpiController::class;
        $s = App\Http\Controllers\Kpi\KpiSettingController::class;
        $st = App\Http\Controllers\Kpi\KpiStrategyController::class;

        Route::get('/', [$c, 'mine'])->middleware('module.access:kpi.mine,view')->name('kpi.mine');
        Route::get('/strategy', [$st, 'index'])->middleware('module.access:kpi.strategy,view')->name('kpi.strategy');
        Route::view('/manual', 'smartdata.kpi.manual')->middleware('module.access:kpi.manual,view')->name('kpi.manual');
        Route::get('/org', [$c, 'org'])->middleware('module.access:kpi.org,view')->name('kpi.org');
        Route::get('/teams', [$c, 'teams'])->middleware('module.access:kpi.team,view')->name('kpi.teams');
        Route::get('/teams/{code}', [$c, 'team'])->middleware('module.access:kpi.team,view')->name('kpi.team');
        Route::get('/units', [$c, 'unit'])->middleware('module.access:kpi.unit,view')->name('kpi.unit');
        Route::get('/items/{item}', [$c, 'show'])->middleware('module.access:kpi,view')->name('kpi.show');
        // สิทธิ์กรอกตรวจใน Controller: ผู้รับผิดชอบ KPI นั้น หรือผู้ดูแล KPI
        Route::post('/items/{item}/results/batch', [$c, 'storeBatch'])->middleware('module.access:kpi,view')->name('kpi.results.batch');
        Route::post('/items/{item}/results', [$c, 'storeResult'])->middleware('module.access:kpi,view')->name('kpi.results.store');
        Route::delete('/items/{item}/results/{result}', [$c, 'destroyResult'])->middleware('module.access:kpi,view')->name('kpi.results.destroy');

        Route::prefix('settings')->group(function () use ($s, $st) {
            Route::get('/', [$s, 'index'])->middleware('module.access:kpi.settings,view')->name('kpi.settings');
            Route::get('/items/create', [$s, 'createItem'])->middleware('module.access:kpi.settings,create')->name('kpi.settings.items.create');
            Route::post('/items', [$s, 'storeItem'])->middleware('module.access:kpi.settings,create')->name('kpi.settings.items.store');
            Route::post('/copy-year', [$s, 'copyYear'])->middleware('module.access:kpi.settings,create')->name('kpi.settings.copy');
            Route::get('/import/template', [$s, 'importTemplate'])->middleware('module.access:kpi.settings,view')->name('kpi.settings.import.template');
            Route::post('/import', [$s, 'import'])->middleware('module.access:kpi.settings,create')->name('kpi.settings.import');
            Route::post('/notify', [$s, 'notifyPending'])->middleware('module.access:kpi.settings,edit')->name('kpi.settings.notify');
            Route::post('/items/{item}/notify', [$s, 'notifyItem'])->middleware('module.access:kpi.settings,edit')->name('kpi.settings.items.notify');
            Route::get('/items/{item}/edit', [$s, 'editItem'])->middleware('module.access:kpi.settings,edit')->name('kpi.settings.items.edit');
            Route::put('/items/{item}', [$s, 'updateItem'])->middleware('module.access:kpi.settings,edit')->name('kpi.settings.items.update');
            Route::delete('/items/{item}', [$s, 'destroyItem'])->middleware('module.access:kpi.settings,delete')->name('kpi.settings.items.destroy');
            Route::post('/teams', [$s, 'saveTeam'])->middleware('module.access:kpi.settings,create')->name('kpi.settings.teams.store');
            Route::put('/teams/{team}', [$s, 'saveTeam'])->middleware('module.access:kpi.settings,edit')->name('kpi.settings.teams.update');
            Route::delete('/teams/{team}', [$s, 'destroyTeam'])->middleware('module.access:kpi.settings,delete')->name('kpi.settings.teams.destroy');
            Route::post('/units', [$s, 'saveUnit'])->middleware('module.access:kpi.settings,create')->name('kpi.settings.units.store');
            Route::post('/units/import', [$s, 'importUnits'])->middleware('module.access:kpi.settings,create')->name('kpi.settings.units.import');
            Route::put('/units/{unit}', [$s, 'saveUnit'])->middleware('module.access:kpi.settings,edit')->name('kpi.settings.units.update');
            Route::delete('/units/{unit}', [$s, 'destroyUnit'])->middleware('module.access:kpi.settings,delete')->name('kpi.settings.units.destroy');
            Route::post('/categories', [$s, 'saveCategory'])->middleware('module.access:kpi.settings,create')->name('kpi.settings.categories.store');
            Route::put('/categories/{category}', [$s, 'saveCategory'])->middleware('module.access:kpi.settings,edit')->name('kpi.settings.categories.update');
            Route::delete('/categories/{category}', [$s, 'destroyCategory'])->middleware('module.access:kpi.settings,delete')->name('kpi.settings.categories.destroy');

            // แผนยุทธศาสตร์ รพ. (5 ปี + โหนด 4 ชั้น + เข็มมุ่งรายปี + ผูก KPI)
            Route::post('/strategy/import-huataphan', [$st, 'importHuataphan'])->middleware('module.access:kpi.settings,create')->name('kpi.settings.strategy.import');
            Route::post('/strategy/plans', [$st, 'savePlan'])->middleware('module.access:kpi.settings,create')->name('kpi.settings.strategy.plans.store');
            Route::put('/strategy/plans/{plan}', [$st, 'savePlan'])->middleware('module.access:kpi.settings,edit')->name('kpi.settings.strategy.plans.update');
            Route::post('/strategy/nodes', [$st, 'saveNode'])->middleware('module.access:kpi.settings,create')->name('kpi.settings.strategy.nodes.store');
            Route::put('/strategy/nodes/{node}', [$st, 'saveNode'])->middleware('module.access:kpi.settings,edit')->name('kpi.settings.strategy.nodes.update');
            Route::delete('/strategy/nodes/{node}', [$st, 'destroyNode'])->middleware('module.access:kpi.settings,delete')->name('kpi.settings.strategy.nodes.destroy');
            Route::post('/strategy/focuses', [$st, 'saveFocus'])->middleware('module.access:kpi.settings,create')->name('kpi.settings.strategy.focuses.store');
            Route::put('/strategy/focuses/{focus}', [$st, 'saveFocus'])->middleware('module.access:kpi.settings,edit')->name('kpi.settings.strategy.focuses.update');
            Route::delete('/strategy/focuses/{focus}', [$st, 'destroyFocus'])->middleware('module.access:kpi.settings,delete')->name('kpi.settings.strategy.focuses.destroy');
            Route::post('/strategy/links', [$st, 'saveLink'])->middleware('module.access:kpi.settings,create')->name('kpi.settings.strategy.links.store');
            Route::put('/strategy/links/{link}', [$st, 'saveLink'])->middleware('module.access:kpi.settings,edit')->name('kpi.settings.strategy.links.update');
            Route::delete('/strategy/links/{link}', [$st, 'destroyLink'])->middleware('module.access:kpi.settings,delete')->name('kpi.settings.strategy.links.destroy');
        });
    });

    // ─── Module-Aware AI Copilot (Embedded Across All Modules) ────────
    Route::prefix('ai')->group(function () {
        Route::get('/chat', [App\Http\Controllers\Ai\ChatController::class, 'index'])->name('ai.chat');
        Route::post('/chat/message', [App\Http\Controllers\Ai\ChatController::class, 'sendMessage'])->name('ai.chat.message');
Route::post('/chat/stream', [App\Http\Controllers\Ai\ChatController::class, 'streamMessage'])->name('ai.chat.stream');
Route::get('/line-link/status', [App\Http\Controllers\Ai\LineLinkController::class, 'status'])->name('ai.line_link.status');
Route::post('/line-link/generate', [App\Http\Controllers\Ai\LineLinkController::class, 'generate'])->name('ai.line_link.generate');
Route::post('/line-link/unlink', [App\Http\Controllers\Ai\LineLinkController::class, 'unlink'])->name('ai.line_link.unlink');
        Route::post('/chat/feedback', [App\Http\Controllers\Ai\ChatController::class, 'feedback'])->name('ai.chat.feedback');
        Route::get('/attachments/{message}/{index}', [App\Http\Controllers\Ai\ChatController::class, 'showAttachment'])->whereNumber(['message', 'index'])->name('ai.attachments.show');
        Route::post('/chat/session/new', [App\Http\Controllers\Ai\ChatController::class, 'newSession'])->name('ai.chat.session.new');
        Route::match(['DELETE', 'POST'], '/chat/sessions/clear-all', [App\Http\Controllers\Ai\ChatController::class, 'clearAllSessions'])->name('ai.chat.session.clear_all');
        Route::get('/chat/session/{uuid}', [App\Http\Controllers\Ai\ChatController::class, 'loadSession'])->name('ai.chat.session.load');
        Route::match(['DELETE', 'POST'], '/chat/session/{uuid}', [App\Http\Controllers\Ai\ChatController::class, 'deleteSession'])->name('ai.chat.session.delete');

        // Legacy /ai/knowledge redirects to Admin AI Knowledge (for Admin) or Hub (training-only for AI)
        Route::get('/knowledge', function () {
            if (auth()->user()->canModule('admin.ai_knowledge', 'view')) {
                return redirect()->route('admin.ai.knowledge');
            }
            return redirect()->route('dashboard')->with('warning', 'ฐานความรู้เอกสารใช้สำหรับผู้ดูแลระบบนำเข้าเพื่อฝึก AI Copilot');
        })->name('ai.knowledge.index');
        Route::get('/knowledge/{id}/view', [App\Http\Controllers\Ai\KnowledgeController::class, 'view'])
            ->middleware('module.access:admin.ai_knowledge,view')
            ->name('ai.knowledge.view');
        Route::get('/knowledge/{id}/download', [App\Http\Controllers\Ai\KnowledgeController::class, 'download'])
            ->middleware('module.access:admin.ai_knowledge,view')
            ->name('ai.knowledge.download');
    });

    // ─── Module 9: ผู้ดูแลระบบ (System Admin) ─────────────────────────
    Route::middleware(['admin'])->group(function () {
        // ผู้ดูแลโปรแกรมเห็น System Monitor, ผู้ดูแลระบบไปหน้าจัดการผู้ใช้
        Route::get('/admin', function () {
            return auth()->user()->isSuperAdmin()
                ? app()->call([app(App\Http\Controllers\Admin\MonitorController::class), 'index'])
                : redirect()->route('admin.users.index');
        })->name('admin.dashboard');

        // Server Monitor (ดูสถานะ + Acknowledge ได้ทั้งผู้ดูแลระบบและผู้ดูแลโปรแกรม; แก้ตั้งค่า/Token เฉพาะผู้ดูแลโปรแกรม)
        Route::prefix('admin/servers')->group(function () {
            Route::get('/', [App\Http\Controllers\Admin\ServerMonitorController::class, 'index'])->name('admin.servers.index');
            Route::get('/{host}', [App\Http\Controllers\Admin\ServerMonitorController::class, 'show'])->whereNumber('host')->name('admin.servers.show');
            Route::get('/{host}/metrics', [App\Http\Controllers\Admin\ServerMonitorController::class, 'metrics'])->whereNumber('host')->name('admin.servers.metrics');
            Route::get('/{host}/history-summary', [App\Http\Controllers\Admin\ServerMonitorController::class, 'historySummary'])->whereNumber('host')->name('admin.servers.history-summary');
            Route::post('/alerts/{alert}/ack', [App\Http\Controllers\Admin\ServerMonitorController::class, 'acknowledgeAlert'])->whereNumber('alert')->name('admin.servers.alerts.ack');

            Route::middleware('super_admin')->group(function () {
                Route::post('/', [App\Http\Controllers\Admin\ServerMonitorController::class, 'store'])->name('admin.servers.store');
                Route::put('/{host}', [App\Http\Controllers\Admin\ServerMonitorController::class, 'update'])->whereNumber('host')->name('admin.servers.update');
                Route::post('/{host}/rotate-token', [App\Http\Controllers\Admin\ServerMonitorController::class, 'rotateToken'])->whereNumber('host')->name('admin.servers.rotate_token');
                Route::post('/{host}/maintenance', [App\Http\Controllers\Admin\ServerMonitorController::class, 'setMaintenance'])->whereNumber('host')->name('admin.servers.maintenance');
                Route::delete('/{host}', [App\Http\Controllers\Admin\ServerMonitorController::class, 'destroy'])->whereNumber('host')->name('admin.servers.destroy');
                Route::put('/settings', [App\Http\Controllers\Admin\ServerMonitorController::class, 'updateSettings'])->name('admin.servers.settings.update');
                Route::post('/test-alert', [App\Http\Controllers\Admin\ServerMonitorController::class, 'testAlert'])->name('admin.servers.test_alert');
                Route::get('/agent/download/{target}', [App\Http\Controllers\Admin\ServerMonitorController::class, 'downloadAgent'])
                    ->whereIn('target', ['linux-zip', 'windows-zip', 'linux', 'windows', 'install-sh', 'install-ps1', 'service'])
                    ->name('admin.servers.agent.download');
            });
        });

        // Users & Module Access
        Route::post('/admin/users/hr-sync', [App\Http\Controllers\Admin\UserController::class, 'hrSyncAll'])->name('admin.users.hr_sync_all');
        Route::post('/admin/users/{user}/hr-sync', [App\Http\Controllers\Admin\UserController::class, 'hrSync'])->name('admin.users.hr_sync');
        Route::put('/admin/users/{user}/reset-password', [App\Http\Controllers\Admin\UserController::class, 'resetPassword'])->name('admin.users.reset_password');
        Route::resource('/admin/users', App\Http\Controllers\Admin\UserController::class)->names([
            'index' => 'admin.users.index',
            'create' => 'admin.users.create',
            'store' => 'admin.users.store',
            'show' => 'admin.users.show',
            'edit' => 'admin.users.edit',
            'update' => 'admin.users.update',
            'destroy' => 'admin.users.destroy',
        ]);

        Route::middleware('super_admin')->group(function () {
            // System Monitor & Operations
            Route::get('/admin/monitor', [App\Http\Controllers\Admin\MonitorController::class, 'index'])->name('admin.monitor.index');
            Route::post('/admin/monitor/run-task/{task}', [App\Http\Controllers\Admin\MonitorController::class, 'runTask'])->name('admin.monitor.run_task');
            Route::post('/admin/monitor/backup/run', [App\Http\Controllers\Admin\MonitorController::class, 'backupRun'])->name('admin.monitor.backup.run');
            Route::post('/admin/monitor/backup/restore/{filename}', [App\Http\Controllers\Admin\MonitorController::class, 'backupRestore'])->name('admin.monitor.backup.restore');
            Route::get('/admin/monitor/backup/download/{filename}', [App\Http\Controllers\Admin\MonitorController::class, 'backupDownload'])->name('admin.monitor.backup.download');
            Route::delete('/admin/monitor/backup/delete/{filename}', [App\Http\Controllers\Admin\MonitorController::class, 'backupDelete'])->name('admin.monitor.backup.delete');
            Route::post('/admin/monitor/log/clear', [App\Http\Controllers\Admin\MonitorController::class, 'clearLog'])->name('admin.monitor.log.clear');

            // System Structure & Integrations
            Route::get('/admin/system', [App\Http\Controllers\Admin\StructureController::class, 'index'])->name('admin.system.index');
            Route::post('/admin/git-pull', [App\Http\Controllers\Admin\StructureController::class, 'gitPull'])->name('admin.git_pull');
            Route::post('/admin/upgrade-structure', [App\Http\Controllers\Admin\StructureController::class, 'upgrade'])->name('admin.upgrade_structure');
            Route::get('/admin/version/check', [App\Http\Controllers\Admin\StructureController::class, 'checkVersionUpdate'])->name('admin.version.check');

            Route::post('/admin/moph-notify', [App\Http\Controllers\Admin\StructureController::class, 'store_moph_notify'])->name('admin.moph_notify.store');
            Route::put('/admin/moph-notify/{mophNotify}', [App\Http\Controllers\Admin\StructureController::class, 'update_moph_notify'])->name('admin.moph_notify.update');
            Route::delete('/admin/moph-notify/{mophNotify}', [App\Http\Controllers\Admin\StructureController::class, 'destroy_moph_notify'])->name('admin.moph_notify.destroy');

            Route::post('/admin/moph-alert', [App\Http\Controllers\Admin\StructureController::class, 'store_moph_alert'])->name('admin.moph_alert.store');
            Route::put('/admin/moph-alert/{mophAlert}', [App\Http\Controllers\Admin\StructureController::class, 'update_moph_alert'])->name('admin.moph_alert.update');
            Route::delete('/admin/moph-alert/{mophAlert}', [App\Http\Controllers\Admin\StructureController::class, 'destroy_moph_alert'])->name('admin.moph_alert.destroy');
            Route::post('/admin/moph-alert/test', [App\Http\Controllers\Admin\StructureController::class, 'test_moph_alert'])->name('admin.moph_alert.test');

            Route::post('/admin/telegram-notify', [App\Http\Controllers\Admin\StructureController::class, 'store_telegram_notify'])->name('admin.telegram_notify.store');
            Route::put('/admin/telegram-notify/{telegramNotify}', [App\Http\Controllers\Admin\StructureController::class, 'update_telegram_notify'])->name('admin.telegram_notify.update');
            Route::delete('/admin/telegram-notify/{telegramNotify}', [App\Http\Controllers\Admin\StructureController::class, 'destroy_telegram_notify'])->name('admin.telegram_notify.destroy');

            Route::put('/admin/provider-id/{providerId}', [App\Http\Controllers\Admin\StructureController::class, 'update_provider_id'])->name('admin.provider_id.update');

            Route::post('/admin/aopod', [App\Http\Controllers\Admin\StructureController::class, 'update_aopod'])->name('admin.aopod.update');
            Route::post('/admin/aopod/fetch', [App\Http\Controllers\Admin\StructureController::class, 'fetch_aopod'])->name('admin.aopod.fetch');
            Route::post('/admin/aopod/test', [App\Http\Controllers\Admin\StructureController::class, 'test_aopod'])->name('admin.aopod.test');
        });

        // Admin AI Engine & RAG Knowledge Base
        Route::prefix('admin/ai')->group(function () {
            Route::middleware('super_admin')->group(function () {
                Route::get('/settings', [App\Http\Controllers\Admin\AiSettingController::class, 'index'])->name('admin.ai.settings');
                Route::get('/bms-sessions', [App\Http\Controllers\Admin\BmsSessionController::class, 'index'])->name('admin.ai.bms_sessions');
                Route::post('/bms-sessions/sync', [App\Http\Controllers\Admin\BmsSessionController::class, 'sync'])->name('admin.ai.bms_sessions.sync');
                Route::post('/bms-sessions/purge', [App\Http\Controllers\Admin\BmsSessionController::class, 'purge'])->name('admin.ai.bms_sessions.purge');
                Route::delete('/bms-sessions/{id}', [App\Http\Controllers\Admin\BmsSessionController::class, 'destroy'])->name('admin.ai.bms_sessions.destroy');
                Route::get('/failures', [App\Http\Controllers\Admin\AiFailureController::class, 'index'])->name('admin.ai.failures');
                Route::put('/failures/{id}', [App\Http\Controllers\Admin\AiFailureController::class, 'update'])->name('admin.ai.failures.update');
                Route::delete('/failures/{id}', [App\Http\Controllers\Admin\AiFailureController::class, 'destroy'])->name('admin.ai.failures.destroy');
                Route::get('/schema-explorer', [App\Http\Controllers\Admin\SchemaExplorerController::class, 'index'])->name('admin.ai.schema_explorer');
                Route::get('/schema-explorer/tables', [App\Http\Controllers\Admin\SchemaExplorerController::class, 'tables'])->name('admin.ai.schema_explorer.tables');
                Route::get('/schema-explorer/columns', [App\Http\Controllers\Admin\SchemaExplorerController::class, 'columns'])->name('admin.ai.schema_explorer.columns');
                Route::post('/schema-explorer/ask', [App\Http\Controllers\Admin\SchemaExplorerController::class, 'ask'])->name('admin.ai.schema_explorer.ask');
                Route::post('/settings', [App\Http\Controllers\Admin\AiSettingController::class, 'update'])->name('admin.ai.settings.update');
                Route::post('/settings/test', [App\Http\Controllers\Admin\AiSettingController::class, 'testConnection'])->name('admin.ai.settings.test');
                Route::post('/settings/test-web-search', [App\Http\Controllers\Admin\AiSettingController::class, 'testWebSearch'])->name('admin.ai.settings.test_web_search');
                Route::post('/settings/gb10-models', [App\Http\Controllers\Admin\AiSettingController::class, 'getGb10Models'])->name('admin.ai.settings.gb10_models');
                Route::get('/settings/go-status', [App\Http\Controllers\Admin\AiSettingController::class, 'goStatus'])->name('admin.ai.settings.go_status');
                Route::post('/settings/go-manage', [App\Http\Controllers\Admin\AiSettingController::class, 'manageGoService'])->name('admin.ai.settings.go_manage');
                Route::post('/line-groups/test', [App\Http\Controllers\Admin\AiSettingController::class, 'testLineConnection'])->name('admin.ai.line_groups.test');
                Route::post('/line-groups', [App\Http\Controllers\Admin\AiSettingController::class, 'storeLineGroup'])->name('admin.ai.line_groups.store');
                Route::put('/line-groups/{id}', [App\Http\Controllers\Admin\AiSettingController::class, 'updateLineGroup'])->name('admin.ai.line_groups.update');
                Route::delete('/line-groups/{id}', [App\Http\Controllers\Admin\AiSettingController::class, 'destroyLineGroup'])->name('admin.ai.line_groups.destroy');
                Route::put('/line-users/{id}', [App\Http\Controllers\Admin\AiSettingController::class, 'toggleLineUser'])->name('admin.ai.line_users.toggle');
                Route::delete('/line-users/{id}', [App\Http\Controllers\Admin\AiSettingController::class, 'destroyLineUser'])->name('admin.ai.line_users.destroy');
            });

            Route::get('/knowledge', [App\Http\Controllers\Admin\AiKnowledgeController::class, 'index'])->name('admin.ai.knowledge');
            Route::post('/knowledge/upload', [App\Http\Controllers\Admin\AiKnowledgeController::class, 'upload'])->name('admin.ai.knowledge.upload');
            Route::post('/knowledge/{id}/embed', [App\Http\Controllers\Admin\AiKnowledgeController::class, 'embed'])->name('admin.ai.knowledge.embed');
            Route::delete('/knowledge/{id}', [App\Http\Controllers\Admin\AiKnowledgeController::class, 'destroy'])->name('admin.ai.knowledge.destroy');
            Route::post('/knowledge/schema-docs-refresh', [App\Http\Controllers\Admin\AiKnowledgeController::class, 'refreshSchemaDocs'])->name('admin.ai.knowledge.schema_docs_refresh');
            Route::post('/knowledge/schema-reindex/{module}', [App\Http\Controllers\Admin\AiKnowledgeController::class, 'reindexSchema'])->name('admin.ai.knowledge.schema_reindex');
            Route::post('/knowledge/test-search', [App\Http\Controllers\Admin\AiKnowledgeController::class, 'testSearch'])->name('admin.ai.knowledge.test_search');

        });

        Route::middleware('super_admin')->group(function () {
            // License System (Super Admin only - verified in Controller + PermissionService)
            Route::prefix('admin/licenses')->group(function () {
                Route::get('/', [App\Http\Controllers\Admin\LicenseController::class, 'index'])->name('license.index');
                Route::post('/programs', [App\Http\Controllers\Admin\LicenseController::class, 'storeProgram'])->name('license.programs.store');
                Route::put('/programs/{id}', [App\Http\Controllers\Admin\LicenseController::class, 'updateProgram'])->name('license.programs.update');
                Route::delete('/programs/{id}', [App\Http\Controllers\Admin\LicenseController::class, 'destroyProgram'])->name('license.programs.destroy');
                Route::post('/programs/{program_id}/modules', [App\Http\Controllers\Admin\LicenseController::class, 'storeModule'])->name('license.programs.modules.store');
                Route::delete('/modules/{id}', [App\Http\Controllers\Admin\LicenseController::class, 'destroyModule'])->name('license.modules.destroy');
                Route::post('/', [App\Http\Controllers\Admin\LicenseController::class, 'storeLicense'])->name('license.store');
                Route::put('/{id}', [App\Http\Controllers\Admin\LicenseController::class, 'updateLicense'])->name('license.update');
                Route::delete('/{id}', [App\Http\Controllers\Admin\LicenseController::class, 'destroyLicense'])->name('license.destroy');

                // Central AI & Key + Vector Docs per Program (Phase 1 + Phase 2)
                Route::post('/ai/programs/{id}', [App\Http\Controllers\Admin\LicenseAiController::class, 'saveProgramAi'])->name('license.ai.program.save');
                Route::post('/ai/programs/{id}/models', [App\Http\Controllers\Admin\LicenseAiController::class, 'listProgramModels'])->name('license.ai.program.models');
                Route::post('/ai/programs/{id}/test', [App\Http\Controllers\Admin\LicenseAiController::class, 'testProgramAi'])->name('license.ai.program.test');
                Route::post('/ai/programs/{id}/docs', [App\Http\Controllers\Admin\LicenseAiController::class, 'uploadDoc'])->name('license.ai.docs.upload');
                Route::post('/ai/programs/{id}/test-search', [App\Http\Controllers\Admin\LicenseAiController::class, 'testSearch'])->name('license.ai.docs.test_search');
                Route::post('/ai/licenses/{id}', [App\Http\Controllers\Admin\LicenseAiController::class, 'saveLicenseAi'])->name('license.ai.license.save');
                Route::post('/ai/docs/{docId}/reindex', [App\Http\Controllers\Admin\LicenseAiController::class, 'reindexDoc'])->name('license.ai.docs.reindex');
                Route::delete('/ai/docs/{docId}', [App\Http\Controllers\Admin\LicenseAiController::class, 'deleteDoc'])->name('license.ai.docs.delete');
            });

            Route::get('/debug-log', function () {
                $logPath = storage_path('logs/laravel.log');
                if (!file_exists($logPath)) {
                    return 'No log file found.';
                }
                try {
                    $file = new SplFileObject($logPath, 'r');
                    $file->seek(PHP_INT_MAX);
                    $last_line = $file->key();
                    $start = max(0, $last_line - 150);
                    $content = '';
                    for ($i = $start; $i < $last_line; $i++) {
                        $file->seek($i);
                        $content .= $file->current();
                    }
                    return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
                } catch (\Exception $e) {
                    return 'Error reading log: ' . $e->getMessage();
                }
            });
        });
    });
});

// Internal loopback callback from Go AI microservice (verified via GO_AI_TOKEN Bearer / loopback IP)
Route::post('/ai-internal/context', [App\Http\Controllers\Ai\InternalContextController::class, 'show'])->name('ai.internal.context');
