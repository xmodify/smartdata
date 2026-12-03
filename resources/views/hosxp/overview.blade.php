@extends('layouts.module')

@section('title', 'SmartData | สถานการณ์วันนี้ (Live)')

@php
    $dateThai = DateThai($selectedDate);
@endphp

@section('content')
<div class="container-fluid px-1 px-md-2">

    <!-- Header Card with Live Icon, Ticking Date/Time & Standard Thai Flatpickr -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 p-md-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-4 d-flex align-items-center justify-content-center text-white shadow-sm position-relative"
                     style="width: 50px; height: 50px; background: var(--module-gradient); flex-shrink: 0;">
                    <i class="fas fa-tower-broadcast fa-lg"></i>
                    <span class="live-corner-dot" title="LIVE"></span>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h4 class="fw-bold mb-0 text-dark">สถานการณ์บริการวันนี้</h4>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2 text-muted small mt-1">
                        <span class="d-inline-flex align-items-center gap-1 fw-semibold text-primary">
                            <i class="far fa-clock"></i>
                            <span id="liveThaiDateTime">กำลังโหลดเวลา...</span>
                        </span>
                        @if(!$isToday)
                            <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2">
                                กำลังดูข้อมูลวันที่: {{ $dateThai }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <form method="GET" action="{{ route('hosxp.overview') }}" id="overviewDateForm" class="d-flex flex-wrap align-items-center gap-2">
                <div class="input-group input-group-sm shadow-xs" style="width: 175px;">
                    <span class="input-group-text bg-white border-end-0 text-primary"><i class="fas fa-calendar-alt"></i></span>
                    <input type="text" id="overview_date" name="date" value="{{ $selectedDate }}"
                           class="form-control border-start-0 fw-semibold bg-white" placeholder="เลือกวันที่" readonly>
                </div>
                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-bold shadow-xs" onclick="window.location.reload()">
                    <i class="fas fa-sync-alt me-1"></i>รีเฟรช
                </button>
            </form>
        </div>
    </div>

    @if($dbError)
        <div class="alert alert-warning border-0 shadow-sm rounded-4 mb-4">
            <i class="fas fa-triangle-exclamation me-2"></i>ไม่สามารถเชื่อมต่อฐานข้อมูล HOSxP ได้ในขณะนี้: <span class="small">{{ $dbError }}</span>
        </div>
    @endif

    <!-- 1. Top KPI Summary Strip (4 Cards) -->
    <div class="row g-3 mb-4">
        <!-- Card 1: ผู้รับบริการวันนี้ -->
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 kpi-card">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-bold">ผู้รับบริการวันนี้</span>
                        <span class="kpi-icon" style="background: #dbeafe; color: #0268c7;">
                            <i class="fas fa-users"></i>
                        </span>
                    </div>
                    <div class="fs-2 fw-bolder text-dark lh-1 mb-2">{{ number_format($kpi['total_visits']) }}</div>
                    <div class="small text-muted">
                        OPD <strong class="text-primary">{{ number_format($kpi['opd_visits']) }}</strong>
                        &bull; ER <strong class="text-danger">{{ number_format($kpi['er_visits']) }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Admit | Discharge -->
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 kpi-card">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-bold">Admit | Discharge</span>
                        <span class="kpi-icon" style="background: #dcfce7; color: #16a34a;">
                            <i class="fas fa-right-left"></i>
                        </span>
                    </div>
                    <div class="fs-2 fw-bolder text-dark lh-1 mb-2">
                        <span class="text-danger">{{ number_format($kpi['admit_today']) }}</span>
                        <span class="text-muted fs-4 fw-light mx-1">|</span>
                        <span class="text-success">{{ number_format($kpi['discharge_today']) }}</span>
                    </div>
                    <div class="small text-muted">
                        Admit <strong class="text-danger">{{ number_format($kpi['admit_today']) }}</strong>
                        &bull; Discharge <strong class="text-success">{{ number_format($kpi['discharge_today']) }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3: Refer Out | Refer In -->
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 kpi-card">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-bold">Refer Out | Refer In</span>
                        <span class="kpi-icon" style="background: #fee2e2; color: #dc2626;">
                            <i class="fas fa-ambulance"></i>
                        </span>
                    </div>
                    <div class="fs-2 fw-bolder text-dark lh-1 mb-2">
                        <span class="text-danger">{{ number_format($kpi['refer_out_today']) }}</span>
                        <span class="text-muted fs-4 fw-light mx-1">|</span>
                        <span class="text-info-emphasis">{{ number_format($kpi['refer_in_today']) }}</span>
                    </div>
                    <div class="small text-muted">
                        ส่งออก <strong class="text-danger">{{ number_format($kpi['refer_out_today']) }}</strong>
                        &bull; รับเข้า <strong class="text-info-emphasis">{{ number_format($kpi['refer_in_today']) }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 4: OPD Waiting Time -->
        <div class="col-6 col-xl-3">
            @php
                $waitTotalMin = $kpi['opd_wait_avg_min'] !== null ? (int) round($kpi['opd_wait_avg_min']) : null;
                $waitH = $waitTotalMin !== null ? intdiv($waitTotalMin, 60) : 0;
                $waitM = $waitTotalMin !== null ? ($waitTotalMin % 60) : 0;

                $docTotalMin = $kpi['opd_doctor_wait_min'] !== null ? (int) round($kpi['opd_doctor_wait_min']) : 0;
                $docH = intdiv($docTotalMin, 60);
                $docM = $docTotalMin % 60;
                $docWaitText = $docH > 0 ? "{$docH} ชม. {$docM} นาที" : "{$docM} นาที";
            @endphp
            <div class="card border-0 shadow-sm rounded-4 h-100 kpi-card">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-bold">OPD Waiting Time</span>
                        <span class="kpi-icon" style="background: #ffedd5; color: #ea580c;">
                            <i class="fas fa-stopwatch"></i>
                        </span>
                    </div>
                    <div class="fs-3 fw-bolder text-dark lh-1 mb-2">
                        @if($waitTotalMin !== null)
                            <span class="{{ $waitTotalMin > 90 ? 'text-danger' : ($waitTotalMin > 60 ? 'text-warning-emphasis' : 'text-success') }}">
                                @if($waitH > 0)
                                    {{ $waitH }} <span class="fs-6 fw-semibold text-muted">ชม.</span> {{ $waitM }} <span class="fs-6 fw-semibold text-muted">นาที</span>
                                @else
                                    {{ $waitM }} <span class="fs-6 fw-semibold text-muted">นาที</span>
                                @endif
                            </span>
                        @else
                            <span class="text-muted">&mdash;</span>
                        @endif
                    </div>
                    <div class="small text-muted">
                        @if($kpi['opd_wait_cases'] > 0)
                            รอพบแพทย์ <strong class="text-dark">{{ $docWaitText }}</strong>
                            &bull; {{ number_format($kpi['opd_wait_cases']) }} ราย
                        @else
                            ยังไม่มีข้อมูลครบขั้นตอน
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Per-Room 24h Crowding Heatmap Table (from opd_dep_queue, Red Gradient, Fixed 24h) -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 rounded-top-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-fire-flame-curved text-danger me-2"></i>ความแออัดห้องตรวจ OPD รายชั่วโมง ({{ $dateThai }})
                </h6>
                <div class="text-muted" style="font-size: 0.74rem;">ข้อมูลจากตาราง <code>opd_dep_queue</code> (00:00–23:00 น.) &bull; ไล่เฉดสีแดงตามความหนาแน่น</div>
            </div>

            <!-- Monochrome Red Crowding Legend -->
            <div class="d-inline-flex align-items-center gap-1" style="font-size: 0.72rem;">
                <span class="text-muted me-1">น้อย</span>
                <span class="legend-swatch red-1" title="1-5 ราย"></span>
                <span class="legend-swatch red-2" title="6-15 ราย"></span>
                <span class="legend-swatch red-3" title="16-25 ราย"></span>
                <span class="legend-swatch red-4" title="26-40 ราย"></span>
                <span class="legend-swatch red-5" title="41-60 ราย"></span>
                <span class="legend-swatch red-6" title="มากกว่า 60 ราย"></span>
                <span class="text-muted ms-1">แออัดมาก</span>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive heatmap-scroll-box">
                <table class="table align-middle mb-0 heatmap-table">
                    <thead>
                        <tr>
                            <th class="sticky-col text-dark fw-bold" style="min-width: 195px;">ห้องตรวจ / จุดบริการ OPD</th>
                            @foreach($hours as $h)
                                <th class="text-center hour-col {{ $currentHour === $h ? 'current-hour-th' : '' }}">
                                    <div>{{ sprintf('%02d', $h) }}</div>
                                    @if($currentHour === $h)
                                        <span class="now-pill">ตอนนี้</span>
                                    @endif
                                </th>
                            @endforeach
                            <th class="text-center fw-bold" style="min-width: 66px;">รวม</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Row 1: Total Arrivals per Hour -->
                        <tr class="row-total">
                            <td class="sticky-col bg-white">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fas fa-users text-primary" style="width: 16px; text-align: center;"></i>
                                    <span class="small fw-bolder text-dark">{{ $totalHourlyRow['label'] }}</span>
                                </div>
                            </td>
                            @foreach($hours as $h)
                                @php $tVal = $totalHourlyRow['hours'][$h] ?? 0; @endphp
                                <td class="text-center fw-bold text-dark {{ $currentHour === $h ? 'current-hour-td' : '' }}"
                                    style="background: #ffffff;">
                                    {{ $tVal > 0 ? number_format($tVal) : '·' }}
                                </td>
                            @endforeach
                            <td class="text-center fw-bolder bg-light text-dark">
                                {{ number_format($totalHourlyRow['total']) }}
                            </td>
                        </tr>

                        <!-- Per-Room Rows from opd_dep_queue -->
                        @forelse($roomRows as $room)
                            <tr>
                                <td class="sticky-col bg-white">
                                    <span class="small fw-semibold text-dark text-truncate d-block" style="max-width: 180px;" title="{{ $room['label'] }} ({{ $room['depcode'] }})">
                                        {{ $room['label'] }}
                                    </span>
                                </td>
                                @foreach($hours as $h)
                                    @php
                                        $val = $room['hours'][$h] ?? 0;
                                        if ($val <= 0) {
                                            $lvl = 0;
                                        } elseif ($val <= 5) {
                                            $lvl = 1;
                                        } elseif ($val <= 15) {
                                            $lvl = 2;
                                        } elseif ($val <= 25) {
                                            $lvl = 3;
                                        } elseif ($val <= 40) {
                                            $lvl = 4;
                                        } elseif ($val <= 60) {
                                            $lvl = 5;
                                        } else {
                                            $lvl = 6;
                                        }
                                    @endphp
                                    <td class="text-center heat-cell red-{{ $lvl }} {{ $currentHour === $h ? 'current-hour-td' : '' }}"
                                        title="{{ $room['label'] }} เวลา {{ sprintf('%02d:00–%02d:59', $h, $h) }} น. : {{ number_format($val) }} ราย">
                                        {{ $val > 0 ? number_format($val) : '·' }}
                                    </td>
                                @endforeach
                                <td class="text-center fw-bold bg-light text-dark">
                                    {{ number_format($room['total_vns']) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="26" class="text-center py-4 text-muted small">
                                    ยังไม่มีข้อมูลคิวห้องตรวจ (<code>opd_dep_queue</code>) ในวันที่เลือก
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 3. Active IPD Patients by Ward Cards (Clickable -> Modal, excluding Wards 06/07/09) -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-0 text-dark">
                <i class="fas fa-bed-pulse text-success me-2"></i>ผู้ป่วยในที่กำลัง Admit ปัจจุบัน (แยกตามหอผู้ป่วย)
            </h5>
            <p class="text-muted small mb-0">คลิกที่การ์ดแต่ละตึกเพื่อดูรายชื่อผู้ป่วยใน เตียง แพทย์เจ้าของไข้ และวันนอน</p>
        </div>
        <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-3 py-2 fw-bold">
            กำลัง Admit รวม {{ number_format($kpi['active_ipd_total']) }} ราย ({{ count($wards) }} ตึก)
        </span>
    </div>

    <div class="row g-3">
        @forelse($wards as $w)
            @php
                $occ = $w['occupancy_rate'];
                if ($w['admit_count'] === 0) {
                    $statusColor = '#94a3b8';
                    $badgeBg = '#f1f5f9';
                    $badgeText = '#64748b';
                    $statusLabel = 'ว่าง';
                } elseif ($occ >= 90) {
                    $statusColor = '#dc2626';
                    $badgeBg = '#fee2e2';
                    $badgeText = '#b91c1c';
                    $statusLabel = $occ > 100 ? 'เกินเตียง' : 'หนาแน่นมาก';
                } elseif ($occ >= 70) {
                    $statusColor = '#ea580c';
                    $badgeBg = '#ffedd5';
                    $badgeText = '#c2410c';
                    $statusLabel = 'ค่อนข้างแน่น';
                } else {
                    $statusColor = '#16a34a';
                    $badgeBg = '#dcfce7';
                    $badgeText = '#15803d';
                    $statusLabel = 'ปกติ';
                }
                $barWidth = min(100, max(0, $occ));
            @endphp
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 h-100 ward-card"
                     role="button"
                     tabindex="0"
                     data-ward="{{ $w['ward'] }}"
                     data-ward-name="{{ $w['name'] }}"
                     onclick="openWardPatientsModal('{{ $w['ward'] }}', '{{ addslashes($w['name']) }}')">
                    <div class="ward-top-strip" style="background: {{ $statusColor }};"></div>
                    <div class="card-body p-3 p-md-4 d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <div class="min-w-0">
                                <div class="text-muted" style="font-size: 0.7rem;">รหัสตึก {{ $w['ward'] }}</div>
                                <h6 class="fw-bold text-dark mb-0 text-truncate" title="{{ $w['name'] }}">{{ $w['name'] }}</h6>
                            </div>
                            <span class="badge rounded-pill px-2 py-1 flex-shrink-0" style="background: {{ $badgeBg }}; color: {{ $badgeText }}; font-size: 0.7rem;">
                                {{ $statusLabel }}
                            </span>
                        </div>

                        <div class="d-flex align-items-baseline justify-content-between my-2">
                            <div>
                                <span class="fs-2 fw-bolder" style="color: {{ $statusColor }};">{{ number_format($w['admit_count']) }}</span>
                                <span class="text-muted small fw-semibold ms-1">ราย</span>
                            </div>
                            <div class="text-end small text-muted">
                                @if($w['bed_qty'] > 0)
                                    <span>{{ number_format($w['bed_qty']) }} เตียง</span>
                                    <div class="fw-bold" style="color: {{ $statusColor }};">{{ number_format($occ, 1) }}%</div>
                                @else
                                    <span>ไม่ระบุเตียง</span>
                                @endif
                            </div>
                        </div>

                        <div class="progress rounded-pill mb-3" style="height: 7px; background: #e2e8f0;">
                            <div class="progress-bar rounded-pill" style="width: {{ $barWidth }}%; background: {{ $statusColor }};"></div>
                        </div>

                        <div class="d-flex align-items-center justify-content-between small text-muted mt-auto pt-2 border-top">
                            <div class="d-flex align-items-center gap-2">
                                <span title="ชาย"><i class="fas fa-mars text-primary"></i> {{ $w['male_count'] }}</span>
                                <span title="หญิง"><i class="fas fa-venus text-danger"></i> {{ $w['female_count'] }}</span>
                                @if($w['admit_today'] > 0)
                                    <span class="badge bg-success-subtle text-success rounded-pill">+{{ $w['admit_today'] }} วันนี้</span>
                                @endif
                            </div>
                            <span class="fw-bold text-primary" style="font-size: 0.75rem;">
                                รายชื่อ <i class="fas fa-chevron-right ms-1"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                    ไม่พบข้อมูลหอผู้ป่วยในขณะนี้
                </div>
            </div>
        @endforelse
    </div>

</div>

<!-- Modal: Admitted IPD Patients List in Selected Ward -->
<div class="modal fade" id="wardPatientsModal" tabindex="-1" aria-labelledby="wardPatientsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header text-white border-0 py-3 px-4" style="background: var(--module-gradient);">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="wardPatientsModalLabel">
                        <i class="fas fa-bed-pulse me-2"></i>รายชื่อผู้ป่วยในกำลัง Admit
                    </h5>
                    <div class="small opacity-75" id="wardModalSubtitle">กำลังโหลดข้อมูล...</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4 bg-light">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div class="input-group input-group-sm" style="max-width: 340px;">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                        <input type="text" id="wardPatientSearch" class="form-control border-start-0" placeholder="ค้นหา เตียง, HN, AN, ชื่อ, แพทย์...">
                    </div>
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fw-bold" id="wardPatientCountBadge">0 ราย</span>
                </div>

                <div id="wardModalLoading" class="text-center py-5">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="text-muted small">กำลังดึงรายชื่อผู้ป่วยจาก HOSxP...</div>
                </div>

                <div id="wardModalError" class="alert alert-danger d-none rounded-3 small"></div>

                <div id="wardModalTableWrap" class="table-responsive bg-white rounded-3 shadow-xs border d-none">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 75px;">เตียง</th>
                                <th>AN / HN</th>
                                <th>ชื่อ-นามสกุล</th>
                                <th class="text-center">เพศ / อายุ</th>
                                <th>สิทธิการรักษา</th>
                                <th>วัน-เวลา Admit</th>
                                <th class="text-center">วันนอน</th>
                                <th>แพทย์เจ้าของไข้</th>
                                <th>วินิจฉัยแรกรับ</th>
                            </tr>
                        </thead>
                        <tbody id="wardPatientsTbody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-white border-top py-2 px-4">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">ปิดหน้าต่าง</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/flatpickr/flatpickr.min.css') }}">
<style>
    .flatpickr-today-button {
        border-top: 1px solid #e6e6e6;
        padding: 8px;
        text-align: center;
        cursor: pointer;
        color: #0268c7;
        font-weight: bold;
        font-size: 0.9rem;
        transition: background 0.2s;
        border-radius: 0 0 12px 12px;
    }

    .flatpickr-today-button:hover {
        background: #f8f9fc;
        color: #004b99;
    }

    .live-dot-red {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #dc2626;
        display: inline-block;
        animation: livePulseRed 1.6s infinite;
    }

    .live-corner-dot {
        position: absolute;
        top: -3px;
        right: -3px;
        width: 13px;
        height: 13px;
        border-radius: 50%;
        background: #ef4444;
        border: 2px solid #ffffff;
        animation: livePulseRed 1.6s infinite;
    }

    @keyframes livePulseRed {
        0% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.75); }
        70% { box-shadow: 0 0 0 8px rgba(220, 38, 38, 0); }
        100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
    }

    .kpi-card {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .kpi-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08) !important;
    }

    .kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
    }

    /* ─── Monochrome Red Crowding Heatmap Table ───────── */
    .heatmap-scroll-box {
        height: 440px;
        overflow-y: auto;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border-radius: 0 0 1rem 1rem;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 #f8fafc;
        position: relative;
    }

    .heatmap-scroll-box::-webkit-scrollbar {
        width: 8px;
        height: 8px;
    }

    .heatmap-scroll-box::-webkit-scrollbar-track {
        background: #f8fafc;
    }

    .heatmap-scroll-box::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 99px;
    }

    .heatmap-scroll-box::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }

    .heatmap-table {
        font-size: 0.78rem;
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
    }

    .heatmap-table thead th {
        position: sticky;
        top: 0;
        z-index: 6;
        font-weight: 700;
        padding: 0.55rem 0.3rem;
        white-space: nowrap;
        background: #f1f5f9 !important;
        color: #475569;
        border-bottom: 1px solid #cbd5e1;
        box-shadow: 0 2px 4px rgba(15, 23, 42, 0.05);
    }

    .heatmap-table thead th.sticky-col {
        z-index: 9;
        left: 0;
        background: #f1f5f9 !important;
    }

    .heatmap-table thead th.current-hour-th {
        z-index: 7;
    }

    .heatmap-table tbody td {
        border-bottom: 1px solid #f1f5f9;
        padding: 0.48rem 0.25rem;
    }

    .heatmap-table .sticky-col {
        position: sticky;
        left: 0;
        z-index: 3;
        padding-left: 1rem !important;
        padding-right: 0.75rem !important;
        box-shadow: 2px 0 6px rgba(15, 23, 42, 0.04);
    }

    @media (max-width: 767.98px) {
        .heatmap-scroll-box {
            height: min(400px, 56dvh);
        }

        .heatmap-table thead th.sticky-col,
        .heatmap-table tbody td.sticky-col {
            min-width: 145px !important;
            max-width: 155px;
            padding-left: 0.65rem !important;
            padding-right: 0.5rem !important;
        }

        .heatmap-table tbody td.sticky-col .text-truncate {
            max-width: 132px !important;
        }
    }

    .heatmap-table .hour-col {
        min-width: 34px;
        font-size: 0.72rem;
    }

    .heatmap-table .heat-cell {
        font-weight: 700;
        cursor: default;
        border-right: 1px solid rgba(255, 255, 255, 0.65);
    }

    .heatmap-table .row-total td {
        border-bottom: 2px solid #e2e8f0;
    }

    /* Red Monochrome Gradient Scale (0 = empty -> 6 = severe crowding) */
    .red-0 { background-color: #ffffff !important; color: #cbd5e1 !important; font-weight: 400 !important; }
    .red-1 { background-color: #fff1f2 !important; color: #881337 !important; }
    .red-2 { background-color: #ffe4e6 !important; color: #9f1239 !important; }
    .red-3 { background-color: #fecdd3 !important; color: #881337 !important; }
    .red-4 { background-color: #fda4af !important; color: #4c0519 !important; }
    .red-5 { background-color: #f43f5e !important; color: #ffffff !important; }
    .red-6 { background-color: #be123c !important; color: #ffffff !important; }

    .legend-swatch {
        display: inline-block;
        width: 18px;
        height: 14px;
        border-radius: 4px;
        border: 1px solid rgba(15, 23, 42, 0.08);
    }

    .current-hour-th {
        background: #fee2e2 !important;
        color: #b91c1c !important;
        border-top: 2px solid #dc2626 !important;
        border-left: 1.5px solid #dc2626 !important;
        border-right: 1.5px solid #dc2626 !important;
    }

    .current-hour-td {
        border-left: 1.5px solid rgba(220, 38, 38, 0.55) !important;
        border-right: 1.5px solid rgba(220, 38, 38, 0.55) !important;
    }

    .now-pill {
        display: inline-block;
        font-size: 0.58rem;
        background: #dc2626;
        color: #ffffff;
        padding: 0 5px;
        border-radius: 99px;
        font-weight: 700;
        line-height: 1.35;
    }

    /* ─── Ward Cards ──────────────────────────────────── */
    .ward-card {
        overflow: hidden;
        cursor: pointer;
        transition: transform 0.22s ease, box-shadow 0.22s ease;
    }

    .ward-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 14px 30px rgba(15, 23, 42, 0.11) !important;
    }

    .ward-top-strip {
        height: 5px;
        width: 100%;
    }
</style>
@endpush

@push('scripts')
<script src="{{ asset('vendor/flatpickr/flatpickr.min.js') }}"></script>
<script src="{{ asset('vendor/flatpickr/th.js') }}"></script>
<script>
    // 1. Real-time ticking Thai Date & Clock
    (function startLiveClock() {
        const el = document.getElementById('liveThaiDateTime');
        if (!el) return;
        const thaiDays = ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'];
        const thaiMonths = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        const pad = n => String(n).padStart(2, '0');

        function tick() {
            const now = new Date();
            const dayName = thaiDays[now.getDay()];
            const d = now.getDate();
            const m = thaiMonths[now.getMonth()];
            const y = now.getFullYear() + 543;
            const timeStr = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
            el.textContent = `วัน${dayName}ที่ ${d} ${m} ${y} • ${timeStr} น.`;
        }
        tick();
        setInterval(tick, 1000);
    })();

    // 2. Standard SmartData Thai Flatpickr (Buddhist Era + Today button)
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof flatpickr !== 'undefined') {
            const yearOffset = 543;
            const form = document.getElementById('overviewDateForm');

            function formatThaiBE(date, instance) {
                const day = date.getDate();
                const month = instance.l10n.months.shorthand[date.getMonth()];
                const year = date.getFullYear() + yearOffset;
                return `${day} ${month} ${year}`;
            }

            flatpickr('#overview_date', {
                locale: 'th',
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'j M Y',
                maxDate: 'today',
                allowInput: false,
                onReady: function (selectedDates, dateStr, instance) {
                    const date = instance.selectedDates[0] || new Date(instance.input.value);
                    if (instance.altInput && date && !isNaN(date.getTime())) {
                        instance.altInput.value = formatThaiBE(date, instance);
                    }
                    const container = instance.calendarContainer;
                    if (container && !container.querySelector('.flatpickr-today-button')) {
                        const btn = document.createElement('div');
                        btn.className = 'flatpickr-today-button';
                        btn.innerHTML = '<i class="fas fa-calendar-day me-1"></i> วันนี้';
                        btn.addEventListener('mousedown', function (e) {
                            e.preventDefault();
                            instance.setDate(new Date(), true);
                            instance.close();
                        });
                        container.appendChild(btn);
                    }
                },
                onChange: function (selectedDates, dateStr, instance) {
                    if (instance.altInput && selectedDates.length > 0) {
                        const date = selectedDates[0];
                        setTimeout(() => {
                            instance.altInput.value = formatThaiBE(date, instance);
                            if (form) form.submit();
                        }, 10);
                    }
                }
            });
        }
    });

    // 3. Ward Patients Modal
    let currentWardPatients = [];

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function renderWardPatientsTable(list) {
        const tbody = document.getElementById('wardPatientsTbody');
        const countBadge = document.getElementById('wardPatientCountBadge');
        countBadge.textContent = `${list.length.toLocaleString('th-TH')} ราย`;

        if (list.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">ไม่พบรายชื่อผู้ป่วยในที่กำลัง Admit</td></tr>';
            return;
        }

        tbody.innerHTML = list.map(p => `
            <tr>
                <td class="text-center">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1 fw-bold">
                        ${escapeHtml(p.bedno)}
                    </span>
                </td>
                <td>
                    <div class="fw-bold text-dark">AN: ${escapeHtml(p.an)}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">HN: ${escapeHtml(p.hn)}</div>
                </td>
                <td class="fw-bold text-dark">${escapeHtml(p.fullname)}</td>
                <td class="text-center text-nowrap">
                    <span class="badge ${p.sex === 'ชาย' ? 'bg-info-subtle text-info-emphasis' : 'bg-danger-subtle text-danger'} rounded-pill">
                        ${escapeHtml(p.sex)}
                    </span>
                    <span class="ms-1 text-dark fw-semibold">${escapeHtml(p.age_y)} ปี</span>
                </td>
                <td class="text-muted">${escapeHtml(p.pttype_name)}</td>
                <td class="text-nowrap">
                    <div>${escapeHtml(p.regdate_thai)}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">${escapeHtml(p.regtime)} น.</div>
                </td>
                <td class="text-center">
                    <span class="badge ${p.los_days >= 7 ? 'bg-warning-subtle text-warning-emphasis' : 'bg-light text-dark border'} rounded-pill px-2">
                        ${p.los_days} วัน
                    </span>
                </td>
                <td>${escapeHtml(p.doctor_name)}</td>
                <td class="text-muted" style="max-width: 220px;">${escapeHtml(p.prediag)}</td>
            </tr>
        `).join('');
    }

    function openWardPatientsModal(wardCode, wardName) {
        const modalEl = document.getElementById('wardPatientsModal');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

        document.getElementById('wardPatientsModalLabel').innerHTML = `<i class="fas fa-bed-pulse me-2"></i>${escapeHtml(wardName)} (รหัส ${escapeHtml(wardCode)})`;
        document.getElementById('wardModalSubtitle').textContent = 'รายชื่อผู้ป่วยในที่กำลัง Admit ปัจจุบัน (confirm_discharge = N)';
        document.getElementById('wardPatientSearch').value = '';
        document.getElementById('wardModalLoading').classList.remove('d-none');
        document.getElementById('wardModalError').classList.add('d-none');
        document.getElementById('wardModalTableWrap').classList.add('d-none');
        document.getElementById('wardPatientCountBadge').textContent = '...';

        modal.show();

        const url = @json(url('/hosxp/ward')) + '/' + encodeURIComponent(wardCode) + '/patients';
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(data => {
                document.getElementById('wardModalLoading').classList.add('d-none');
                if (!data.success) {
                    const errEl = document.getElementById('wardModalError');
                    errEl.textContent = data.message || 'ไม่สามารถโหลดข้อมูลได้';
                    errEl.classList.remove('d-none');
                    return;
                }
                currentWardPatients = data.patients || [];
                renderWardPatientsTable(currentWardPatients);
                document.getElementById('wardModalTableWrap').classList.remove('d-none');
            })
            .catch(() => {
                document.getElementById('wardModalLoading').classList.add('d-none');
                const errEl = document.getElementById('wardModalError');
                errEl.textContent = 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์';
                errEl.classList.remove('d-none');
            });
    }

    document.getElementById('wardPatientSearch')?.addEventListener('input', function (e) {
        const q = e.target.value.trim().toLowerCase();
        if (!q) {
            renderWardPatientsTable(currentWardPatients);
            return;
        }
        const filtered = currentWardPatients.filter(p =>
            (p.bedno || '').toLowerCase().includes(q) ||
            (p.an || '').toLowerCase().includes(q) ||
            (p.hn || '').toLowerCase().includes(q) ||
            (p.fullname || '').toLowerCase().includes(q) ||
            (p.doctor_name || '').toLowerCase().includes(q) ||
            (p.pttype_name || '').toLowerCase().includes(q) ||
            (p.prediag || '').toLowerCase().includes(q)
        );
        renderWardPatientsTable(filtered);
    });
</script>
@endpush
