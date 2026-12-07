@extends('layouts.app')

@section('title', 'SmartData | ' . $title)

@push('styles')
    <style>
        .dept-hub-header {
            background: #ffffff;
            border-radius: 16px;
            padding: 1.15rem 1.4rem;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
            border: 1px solid #f1f5f9;
            margin-bottom: 1.25rem;
        }
        .dept-hub-card {
            border: 0;
            border-radius: 16px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
            overflow: hidden;
        }

        /* Master-Detail Clinic Hub */
        .ncd-md-sidebar {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        @media (min-width: 992px) {
            .ncd-md-sidebar {
                border-bottom: 0;
                border-right: 1px solid #e2e8f0;
                min-height: 440px;
            }
        }
        .ncd-md-group-label {
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            color: #94a3b8;
            padding: 0.65rem 1rem 0.25rem;
            text-transform: uppercase;
        }
        .ncd-md-clinic-btn {
            width: 100%;
            border: 0;
            border-left: 3px solid transparent;
            background: transparent;
            padding: 0.58rem 0.9rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            text-align: left;
            color: #334155;
            font-size: 0.84rem;
            font-weight: 600;
            transition: all 0.15s ease;
            cursor: pointer;
        }
        .ncd-md-clinic-btn:hover {
            background: #eef2f6;
            color: #0f172a;
        }
        .ncd-md-clinic-btn.active {
            background: #ffffff;
            color: #0f172a;
            border-left-color: var(--clinic-color, #0f766e);
            box-shadow: inset 0 1px 0 #f1f5f9, inset 0 -1px 0 #f1f5f9;
        }
        .ncd-md-count {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.12rem 0.48rem;
            border-radius: 999px;
            background: #e2e8f0;
            color: #475569;
            flex-shrink: 0;
        }
        .ncd-md-clinic-btn.active .ncd-md-count {
            background: var(--clinic-color, #0f766e);
            color: #ffffff;
        }

        /* Mobile / Tablet horizontal clinic strip (< 992px) */
        .ncd-mobile-strip {
            display: flex;
            gap: 0.45rem;
            overflow-x: auto;
            padding: 0.75rem 1rem;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }
        .ncd-mobile-strip::-webkit-scrollbar {
            display: none;
        }
        .ncd-mobile-chip {
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #334155;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 0.38rem 0.8rem;
            border-radius: 999px;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .ncd-mobile-chip.active {
            background: var(--clinic-color, #0f766e);
            border-color: var(--clinic-color, #0f766e);
            color: #ffffff;
        }

        /* Right report panel */
        .ncd-md-detail-head {
            padding: 1.1rem 1.4rem;
            border-bottom: 1px solid #f1f5f9;
            background: #ffffff;
        }
        .ncd-report-row {
            padding: 0.95rem 1.4rem;
            border-bottom: 1px solid #f1f5f9;
            transition: all 0.18s ease;
            text-decoration: none;
        }
        .ncd-report-row:last-child {
            border-bottom: 0;
        }
        .ncd-report-row:hover {
            background-color: #f8fafc;
            transform: translateX(4px);
        }
        .ncd-search-input {
            border-radius: 999px;
            padding-left: 2.1rem;
            font-size: 0.84rem;
            max-width: 260px;
        }
        @media (max-width: 767.98px) {
            .ncd-search-input {
                font-size: 16px;
                max-width: 100%;
                width: 100%;
            }
        }
    </style>
@endpush

@section('content')
    @php
        // โครงสร้างคลินิกแยกกลุ่ม — เพิ่มรายงานใหม่ในแต่ละคลินิกได้ไม่จำกัดในคีย์ 'reports'
        $clinicGroups = [
            [
                'group_title' => 'เบาหวาน · ความดัน · หัวใจ · สมอง',
                'clinics' => [
                    [
                        'code' => '001', 'name' => 'คลินิกเบาหวาน', 'short' => 'เบาหวาน',
                        'icon' => 'fas fa-syringe', 'color' => '#e11d48',
                        'reports' => [
                            ['url' => route('hosxp.ncd.clinic_register', ['clinic_code' => '001']), 'icon' => 'fas fa-address-book', 'label' => 'ทะเบียนผู้ป่วยคลินิกเบาหวาน', 'desc' => 'รายชื่อผู้ป่วยขึ้นทะเบียน สรุปสถานะการรักษา และผู้ป่วยรายใหม่รายเดือน'],
                            ['url' => route('hosxp.ncd.clinic_report', ['clinic_code' => '001']),   'icon' => 'fas fa-chart-bar',    'label' => 'รายงานรับบริการผู้ป่วยคลินิกเบาหวาน', 'desc' => 'สถิติการมารับบริการผู้ป่วยคลินิกเบาหวานแยกตามช่วงวันที่และสิทธิ'],
                            ['url' => route('hosxp.ncd.kpi_dm_hba1c'), 'icon' => 'fas fa-droplet', 'label' => 'เบาหวานควบคุมระดับน้ำตาลได้ดี (HbA1c < 7%)', 'desc' => 'เข็มมุ่ง 2570 (> 45%) · พร้อมรายชื่อเคส HbA1c ≥ 7% ส่งต่อทำ Care Plan', 'badge' => 'SP1.2.01 ★', 'badge_color' => '#e11d48'],
                            ['url' => route('hosxp.ncd.kpi_predm'),    'icon' => 'fas fa-user-shield', 'label' => 'อัตราผู้ป่วยเบาหวานรายใหม่จากกลุ่มเสี่ยง Pre-DM', 'desc' => 'เกณฑ์ ≤ 2.40% · ติดตามกลุ่มเสี่ยง R73 ที่เปลี่ยนเป็นผู้ป่วย DM รายใหม่', 'badge' => 'SP3.1.04', 'badge_color' => '#0284c7'],
                        ],
                    ],
                    [
                        'code' => '002', 'name' => 'คลินิกความดันโลหิตสูง', 'short' => 'ความดัน',
                        'icon' => 'fas fa-heartbeat', 'color' => '#ea580c',
                        'reports' => [
                            ['url' => route('hosxp.ncd.clinic_register', ['clinic_code' => '002']), 'icon' => 'fas fa-address-book', 'label' => 'ทะเบียนผู้ป่วยคลินิกความดันโลหิตสูง', 'desc' => 'รายชื่อผู้ป่วยขึ้นทะเบียน สรุปสถานะการรักษา และผู้ป่วยรายใหม่รายเดือน'],
                            ['url' => route('hosxp.ncd.clinic_report', ['clinic_code' => '002']),   'icon' => 'fas fa-chart-bar',    'label' => 'รายงานรับบริการผู้ป่วยคลินิกความดันโลหิตสูง', 'desc' => 'สถิติการมารับบริการผู้ป่วยคลินิกความดันแยกตามช่วงวันที่และสิทธิ'],
                            ['url' => route('hosxp.ncd.kpi_ht_bp'), 'icon' => 'fas fa-heart-pulse', 'label' => 'ความดันโลหิตสูงควบคุม BP < 140/90 mmHg', 'desc' => 'เกณฑ์ ≥ 60% · กราฟรายเดือนและหมู่บ้านที่พบคุมความดันไม่ได้สูงสุด', 'badge' => 'SP1.2.02', 'badge_color' => '#ea580c'],
                        ],
                    ],
                    [
                        'code' => '029', 'name' => 'คลินิกโรคหัวใจล้มเหลว', 'short' => 'หัวใจล้มเหลว',
                        'icon' => 'fas fa-heart', 'color' => '#db2777',
                        'reports' => [
                            ['url' => route('hosxp.ncd.clinic_register', ['clinic_code' => '029']), 'icon' => 'fas fa-address-book', 'label' => 'ทะเบียนผู้ป่วยคลินิกโรคหัวใจล้มเหลว', 'desc' => 'รายชื่อผู้ป่วยขึ้นทะเบียน สรุปสถานะการรักษา และผู้ป่วยรายใหม่รายเดือน'],
                            ['url' => route('hosxp.ncd.clinic_report', ['clinic_code' => '029']),   'icon' => 'fas fa-chart-bar',    'label' => 'รายงานรับบริการผู้ป่วยคลินิกโรคหัวใจล้มเหลว', 'desc' => 'สถิติการมารับบริการคลินิกโรคหัวใจล้มเหลวแยกตามช่วงวันที่'],
                        ],
                    ],
                    [
                        'code' => '028', 'name' => 'คลินิกโรคหลอดเลือดสมอง', 'short' => 'หลอดเลือดสมอง',
                        'icon' => 'fas fa-head-side-virus', 'color' => '#854d0e',
                        'reports' => [
                            ['url' => route('hosxp.ncd.clinic_register', ['clinic_code' => '028']), 'icon' => 'fas fa-address-book', 'label' => 'ทะเบียนผู้ป่วยคลินิกโรคหลอดเลือดสมอง', 'desc' => 'รายชื่อผู้ป่วยขึ้นทะเบียน สรุปสถานะการรักษา และผู้ป่วยรายใหม่รายเดือน'],
                            ['url' => route('hosxp.ncd.clinic_report', ['clinic_code' => '028']),   'icon' => 'fas fa-chart-bar',    'label' => 'รายงานรับบริการผู้ป่วยคลินิกโรคหลอดเลือดสมอง', 'desc' => 'สถิติการมารับบริการคลินิกโรคหลอดเลือดสมองแยกตามช่วงวันที่'],
                        ],
                    ],
                ],
            ],
            [
                'group_title' => 'โรคไตเรื้อรัง · ฟอกไต',
                'clinics' => [
                    [
                        'code' => '007', 'name' => 'คลินิก CKD', 'short' => 'CKD',
                        'icon' => 'fas fa-circle-nodes', 'color' => '#0d9488',
                        'reports' => [
                            ['url' => route('hosxp.ncd.clinic_register', ['clinic_code' => '007']), 'icon' => 'fas fa-address-book', 'label' => 'ทะเบียนผู้ป่วยคลินิก CKD', 'desc' => 'รายชื่อผู้ป่วยขึ้นทะเบียน สรุปสถานะการรักษา และผู้ป่วยรายใหม่รายเดือน'],
                            ['url' => route('hosxp.ncd.clinic_report', ['clinic_code' => '007']),   'icon' => 'fas fa-chart-bar',    'label' => 'รายงานรับบริการผู้ป่วยคลินิก CKD', 'desc' => 'สถิติการมารับบริการคลินิก CKD แยกตามช่วงวันที่'],
                            ['url' => route('hosxp.ncd.kpi_ckd_egfr'), 'icon' => 'fas fa-vial', 'label' => 'ผู้ป่วย CKD อัตราการลดลงของ eGFR < 5/ปี', 'desc' => 'เกณฑ์ ≥ 66% · เปรียบเทียบค่า eGFR แรกและล่าสุดรายบุคคล', 'badge' => 'SP1.2.03', 'badge_color' => '#0d9488'],
                        ],
                    ],
                    [
                        'code' => '032', 'name' => 'คลินิกโรคไตเรื้อรังระยะ 4-5', 'short' => 'ไตระยะ 4-5',
                        'icon' => 'fas fa-network-wired', 'color' => '#0f766e',
                        'reports' => [
                            ['url' => route('hosxp.ncd.clinic_register', ['clinic_code' => '032']), 'icon' => 'fas fa-address-book', 'label' => 'ทะเบียนผู้ป่วยคลินิกโรคไตเรื้อรังระยะ 4-5', 'desc' => 'รายชื่อผู้ป่วยขึ้นทะเบียนไตระยะ 4-5 สรุปสถานะ และรายใหม่รายเดือน'],
                            ['url' => route('hosxp.ncd.clinic_report', ['clinic_code' => '032']),   'icon' => 'fas fa-chart-bar',    'label' => 'รายงานรับบริการผู้ป่วยคลินิกโรคไตเรื้อรังระยะ 4-5', 'desc' => 'สถิติการมารับบริการคลินิกไตระยะ 4-5 แยกตามช่วงวันที่'],
                        ],
                    ],
                    [
                        'code' => '013', 'name' => 'คลินิกฟอกไต HD', 'short' => 'ฟอกไต HD',
                        'icon' => 'fas fa-procedures', 'color' => '#2563eb',
                        'reports' => [
                            ['url' => route('hosxp.ncd.clinic_register', ['clinic_code' => '013']), 'icon' => 'fas fa-address-book', 'label' => 'ทะเบียนผู้ป่วยคลินิกฟอกไต HD', 'desc' => 'รายชื่อผู้ป่วยขึ้นทะเบียนฟอกเลือดด้วยเครื่องไตเทียม'],
                            ['url' => route('hosxp.ncd.hd_report'),         'icon' => 'fas fa-chart-bar', 'label' => 'รายงานรับบริการผู้ป่วยคลินิกฟอกไต HD', 'desc' => 'สรุปจำนวนครั้งและรายชื่อผู้มารับบริการฟอกไต HD ของโรงพยาบาล'],
                            ['url' => route('hosxp.ncd.hd_private_report'), 'icon' => 'fas fa-hospital',  'label' => 'รายงานรับบริการผู้ป่วยคลินิกฟอกไต HD เอกชน', 'desc' => 'สรุปรายงานผู้ป่วยฟอกไตหน่วยไตเทียมเอกชน'],
                        ],
                    ],
                    [
                        'code' => '014', 'name' => 'คลินิกฟอกไต CAPD', 'short' => 'ฟอกไต CAPD',
                        'icon' => 'fas fa-water', 'color' => '#4f46e5',
                        'reports' => [
                            ['url' => route('hosxp.ncd.clinic_register', ['clinic_code' => '014']), 'icon' => 'fas fa-address-book', 'label' => 'ทะเบียนผู้ป่วยคลินิกฟอกไต CAPD', 'desc' => 'รายชื่อผู้ป่วยล้างไตทางช่องท้อง (CAPD) และสถานะปัจจุบัน'],
                            ['url' => route('hosxp.ncd.clinic_report', ['clinic_code' => '014']),   'icon' => 'fas fa-chart-bar',    'label' => 'รายงานรับบริการผู้ป่วยคลินิกฟอกไต CAPD', 'desc' => 'สถิติการมารับบริการคลินิก CAPD แยกตามช่วงวันที่'],
                        ],
                    ],
                ],
            ],
            [
                'group_title' => 'ทางเดินหายใจ · จิตเวช · ยาเสพติด',
                'clinics' => [
                    [
                        'code' => '009', 'name' => 'คลินิกวัณโรค / Asthma', 'short' => 'วัณโรค / Asthma',
                        'icon' => 'fas fa-lungs', 'color' => '#16a34a',
                        'reports' => [
                            ['url' => route('hosxp.ncd.clinic_register', ['clinic_code' => '009']), 'icon' => 'fas fa-address-book', 'label' => 'ทะเบียนผู้ป่วยคลินิกวัณโรค / Asthma', 'desc' => 'รายชื่อผู้ป่วยขึ้นทะเบียน สรุปสถานะ และรายใหม่รายเดือน'],
                            ['url' => route('hosxp.ncd.clinic_report', ['clinic_code' => '009']),   'icon' => 'fas fa-chart-bar',    'label' => 'รายงานรับบริการผู้ป่วยคลินิกวัณโรค / Asthma', 'desc' => 'สถิติการมารับบริการคลินิกวัณโรค / Asthma แยกตามช่วงวันที่'],
                        ],
                    ],
                    [
                        'code' => '021', 'name' => 'คลินิก COPD', 'short' => 'COPD',
                        'icon' => 'fas fa-lungs', 'color' => '#ca8a04',
                        'reports' => [
                            ['url' => route('hosxp.ncd.clinic_register', ['clinic_code' => '021']), 'icon' => 'fas fa-address-book', 'label' => 'ทะเบียนผู้ป่วยคลินิก COPD', 'desc' => 'รายชื่อผู้ป่วยโรคปอดอุดกั้นเรื้อรัง (COPD) และสถานะปัจจุบัน'],
                            ['url' => route('hosxp.ncd.clinic_report', ['clinic_code' => '021']),   'icon' => 'fas fa-chart-bar',    'label' => 'รายงานรับบริการผู้ป่วยคลินิก COPD', 'desc' => 'สถิติการมารับบริการคลินิก COPD แยกตามช่วงวันที่'],
                        ],
                    ],
                    [
                        'code' => '012', 'name' => 'คลินิกสุขภาพจิต', 'short' => 'สุขภาพจิต',
                        'icon' => 'fas fa-brain', 'color' => '#0891b2',
                        'reports' => [
                            ['url' => route('hosxp.ncd.clinic_register', ['clinic_code' => '012']), 'icon' => 'fas fa-address-book', 'label' => 'ทะเบียนผู้ป่วยคลินิกสุขภาพจิต', 'desc' => 'รายชื่อผู้ป่วยขึ้นทะเบียนสุขภาพจิต สรุปสถานะ และรายใหม่รายเดือน'],
                            ['url' => route('hosxp.ncd.clinic_report', ['clinic_code' => '012']),   'icon' => 'fas fa-chart-bar',    'label' => 'รายงานรับบริการผู้ป่วยคลินิกสุขภาพจิต', 'desc' => 'สถิติการมารับบริการคลินิกสุขภาพจิตแยกตามช่วงวันที่'],
                        ],
                    ],
                    [
                        'code' => '020', 'name' => 'คลินิกบำบัดยาเสพติด', 'short' => 'บำบัดยาเสพติด',
                        'icon' => 'fas fa-capsules', 'color' => '#9333ea',
                        'reports' => [
                            ['url' => route('hosxp.ncd.clinic_register', ['clinic_code' => '020']), 'icon' => 'fas fa-address-book', 'label' => 'ทะเบียนผู้ป่วยคลินิกบำบัดยาเสพติด', 'desc' => 'รายชื่อผู้ป่วยขึ้นทะเบียนบำบัดยาเสพติดและสถานะการติดตาม'],
                            ['url' => route('hosxp.ncd.clinic_report', ['clinic_code' => '020']),   'icon' => 'fas fa-chart-bar',    'label' => 'รายงานรับบริการผู้ป่วยคลินิกบำบัดยาเสพติด', 'desc' => 'สถิติการมารับบริการคลินิกบำบัดยาเสพติดแยกตามช่วงวันที่'],
                        ],
                    ],
                ],
            ],
        ];

        $allClinics = [];
        foreach ($clinicGroups as $grp) {
            foreach ($grp['clinics'] as $cl) {
                $allClinics[] = $cl;
            }
        }
        $defaultClinicCode = '001';
    @endphp

    <div class="container-fluid px-2 px-md-3">
        {{-- Header มาตรฐานเดียวกับทุกแผนก HOSxP --}}
        <div class="dept-hub-header d-flex align-items-center gap-3">
            <div class="rounded-4 d-flex align-items-center justify-content-center flex-shrink-0"
                 style="width: 48px; height: 48px; background: #f59e0b18; color: #d97706; font-size: 1.35rem;">
                <i class="fas fa-heartbeat"></i>
            </div>
            <div>
                <h5 class="text-dark mb-0 fw-bold">{{ $title }}</h5>
                <div class="text-muted small mt-1">ศูนย์รวมตัวชี้วัดยุทธศาสตร์ ทะเบียนผู้ป่วย และรายงานรับบริการคลินิกโรคเรื้อรัง</div>
            </div>
        </div>

        {{-- Master-Detail เลือกคลินิกซ้าย -> ดูรายงานของคลินิกขวา (รองรับเพิ่มรายงานใหม่ได้ไม่จำกัด) --}}
        <div class="card dept-hub-card mb-4">
            <div class="card-header py-3 px-4 border-0 d-flex flex-wrap justify-content-between align-items-center gap-2"
                 style="background: #f8fafc; border-bottom: 1px solid #e2e8f0 !important;">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-clinic-medical text-warning me-2"></i>รายงานแยกตามคลินิกโรคเรื้อรัง ({{ count($allClinics) }} คลินิก)
                </h6>
                <div class="position-relative" style="min-width: 220px;">
                    <i class="fas fa-search text-muted position-absolute top-50 translate-middle-y" style="left: 0.8rem; font-size: 0.78rem;"></i>
                    <input type="search" id="ncdReportSearch" class="form-control form-control-sm ncd-search-input"
                           placeholder="ค้นหาคลินิกหรือรายงาน...">
                </div>
            </div>

            <div class="card-body p-0">
                <div class="row g-0">
                    {{-- ฝั่งซ้าย: รายชื่อคลินิก (Desktop แนวตั้ง / Mobile-iPad แถบเลื่อนแนวนอน) --}}
                    <div class="col-lg-4 col-xl-3 ncd-md-sidebar">
                        {{-- Mobile & Tablet horizontal strip --}}
                        <div class="ncd-mobile-strip d-lg-none" id="ncdMobileStrip">
                            @foreach($allClinics as $c)
                                <button type="button"
                                        class="ncd-mobile-chip {{ $c['code'] === $defaultClinicCode ? 'active' : '' }}"
                                        style="--clinic-color: {{ $c['color'] }};"
                                        data-select-clinic="{{ $c['code'] }}">
                                    <i class="{{ $c['icon'] }}"></i>
                                    <span>{{ $c['short'] }}</span>
                                </button>
                            @endforeach
                        </div>

                        {{-- Desktop vertical grouped list --}}
                        <div class="d-none d-lg-block py-2" id="ncdDesktopList">
                            @foreach($clinicGroups as $grp)
                                <div class="ncd-md-group-label">{{ $grp['group_title'] }}</div>
                                @foreach($grp['clinics'] as $c)
                                    <button type="button"
                                            class="ncd-md-clinic-btn {{ $c['code'] === $defaultClinicCode ? 'active' : '' }}"
                                            style="--clinic-color: {{ $c['color'] }};"
                                            data-select-clinic="{{ $c['code'] }}">
                                        <span class="d-flex align-items-center gap-2 text-truncate">
                                            <span class="d-inline-flex align-items-center justify-content-center rounded-2 flex-shrink-0"
                                                  style="width:26px;height:26px;background:{{ $c['color'] }}18;color:{{ $c['color'] }};font-size:0.78rem;">
                                                <i class="{{ $c['icon'] }}"></i>
                                            </span>
                                            <span class="text-truncate">{{ $c['name'] }}</span>
                                        </span>
                                        <span class="ncd-md-count">{{ count($c['reports']) }}</span>
                                    </button>
                                @endforeach
                            @endforeach
                        </div>
                    </div>

                    {{-- ฝั่งขวา: รายการรายงานของคลินิกที่เลือก (หรือผลการค้นหา) --}}
                    <div class="col-lg-8 col-xl-9 bg-white">
                        @foreach($allClinics as $c)
                            <div class="ncd-clinic-panel {{ $c['code'] === $defaultClinicCode ? '' : 'd-none' }}"
                                 data-clinic-panel="{{ $c['code'] }}">
                                <div class="ncd-md-detail-head d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                                              style="width:40px;height:40px;background:{{ $c['color'] }}18;color:{{ $c['color'] }};font-size:1.05rem;">
                                            <i class="{{ $c['icon'] }}"></i>
                                        </span>
                                        <div>
                                            <h6 class="fw-bold text-dark mb-0">{{ $c['name'] }}</h6>
                                            <div class="text-muted" style="font-size: 0.76rem;">รหัสคลินิก HOSxP: {{ $c['code'] }} · ทั้งหมด {{ count($c['reports']) }} รายงาน</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="list-group list-group-flush">
                                    @foreach($c['reports'] as $rep)
                                        <a href="{{ $rep['url'] }}"
                                           class="ncd-report-row list-group-item list-group-item-action border-0 d-flex justify-content-between align-items-center"
                                           data-search-text="{{ mb_strtolower($c['name'] . ' ' . $rep['label'] . ' ' . ($rep['desc'] ?? '') . ' ' . ($rep['badge'] ?? '')) }}"
                                           data-clinic-name="{{ $c['name'] }}"
                                           data-clinic-color="{{ $c['color'] }}">
                                            <div class="d-flex align-items-center gap-3">
                                                <span class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                                                      style="width:34px;height:34px;background:{{ $rep['badge_color'] ?? $c['color'] }}16;color:{{ $rep['badge_color'] ?? $c['color'] }};font-size:0.88rem;">
                                                    <i class="{{ $rep['icon'] }}"></i>
                                                </span>
                                                <div>
                                                    <div class="small fw-bold text-dark d-flex flex-wrap align-items-center gap-1">
                                                        <span>{{ $rep['label'] }}</span>
                                                        @if(!empty($rep['badge']))
                                                            <span class="badge rounded-pill text-white" style="font-size:0.68rem;background:{{ $rep['badge_color'] ?? $c['color'] }}">{{ $rep['badge'] }}</span>
                                                        @endif
                                                    </div>
                                                    @if(!empty($rep['desc']))
                                                        <div class="text-muted" style="font-size:0.74rem;">{{ $rep['desc'] }}</div>
                                                    @endif
                                                </div>
                                            </div>
                                            <i class="fas fa-chevron-right text-muted ms-2 flex-shrink-0" style="font-size:0.74rem;"></i>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach

                        {{-- โหมดผลการค้นหารวมทุกคลินิก --}}
                        <div id="ncdSearchResults" class="d-none">
                            <div class="ncd-md-detail-head d-flex justify-content-between align-items-center">
                                <div class="small fw-bold text-dark">
                                    <i class="fas fa-search text-primary me-1"></i> ผลการค้นหารายงานทุกคลินิก (<span id="ncdSearchCount">0</span> รายการ)
                                </div>
                                <button type="button" class="btn btn-link btn-sm text-decoration-none p-0" id="ncdSearchClear">ล้างคำค้น</button>
                            </div>
                            <div class="list-group list-group-flush" id="ncdSearchList"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const STORAGE_KEY = 'sd_ncd_active_clinic';
            const buttons = document.querySelectorAll('[data-select-clinic]');
            const panels = document.querySelectorAll('[data-clinic-panel]');
            const searchInput = document.getElementById('ncdReportSearch');
            const searchBox = document.getElementById('ncdSearchResults');
            const searchList = document.getElementById('ncdSearchList');
            const searchCount = document.getElementById('ncdSearchCount');
            const searchClear = document.getElementById('ncdSearchClear');
            let currentCode = sessionStorage.getItem(STORAGE_KEY) || '001';

            function selectClinic(code) {
                const exists = document.querySelector(`[data-clinic-panel="${code}"]`);
                currentCode = exists ? code : '001';
                sessionStorage.setItem(STORAGE_KEY, currentCode);
                searchBox.classList.add('d-none');

                buttons.forEach(btn => {
                    btn.classList.toggle('active', btn.dataset.selectClinic === currentCode);
                });
                panels.forEach(p => {
                    p.classList.toggle('d-none', p.dataset.clinicPanel !== currentCode);
                });
            }

            buttons.forEach(btn => {
                btn.addEventListener('click', () => {
                    if (searchInput && searchInput.value) searchInput.value = '';
                    selectClinic(btn.dataset.selectClinic);
                });
            });

            if (searchInput) {
                searchInput.addEventListener('input', () => {
                    const q = searchInput.value.trim().toLowerCase();
                    if (!q) {
                        selectClinic(currentCode);
                        return;
                    }
                    panels.forEach(p => p.classList.add('d-none'));
                    searchBox.classList.remove('d-none');
                    searchList.innerHTML = '';

                    let count = 0;
                    document.querySelectorAll('[data-clinic-panel] .ncd-report-row').forEach(row => {
                        if ((row.dataset.searchText || '').includes(q)) {
                            const clone = row.cloneNode(true);
                            const titleEl = clone.querySelector('.fw-bold');
                            if (titleEl) {
                                const tag = document.createElement('span');
                                tag.className = 'badge rounded-pill ms-1';
                                tag.style.cssText = `font-size:.66rem;background:${row.dataset.clinicColor}18;color:${row.dataset.clinicColor};`;
                                tag.textContent = row.dataset.clinicName;
                                titleEl.appendChild(tag);
                            }
                            searchList.appendChild(clone);
                            count++;
                        }
                    });
                    searchCount.textContent = count;
                    if (count === 0) {
                        searchList.innerHTML = '<div class="p-4 text-center text-muted small">ไม่พบคลินิกหรือรายงานที่ตรงกับคำค้นหา</div>';
                    }
                });
            }

            searchClear?.addEventListener('click', () => {
                if (searchInput) searchInput.value = '';
                selectClinic(currentCode);
            });

            selectClinic(currentCode);
        })();
    </script>
@endpush
