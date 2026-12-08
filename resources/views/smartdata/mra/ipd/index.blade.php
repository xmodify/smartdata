@extends('layouts.module')

@php
    // ดูได้ทุกคนที่มีโมดูล Audit ส่วนปุ่มทำรายการตามสิทธิ์ของ mra.ipd
    $canCreate = auth()->user()->canModule('mra.ipd', 'create');
    $canEdit = auth()->user()->canModule('mra.ipd', 'edit');
    $canDelete = auth()->user()->canModule('mra.ipd', 'delete');
@endphp

@section('title', 'SmartData | Audit เวชระเบียนผู้ป่วยใน (IPD)')

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/datatables/jquery.dataTables.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/datatables/buttons.dataTables.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/flatpickr/flatpickr.min.css') }}">
<style>
    .header-form-controls { display:flex; align-items:center; flex-wrap:wrap; gap:.5rem; }
    .flatpickr-today-button { text-align:center; padding:8px; border-top:1px solid #e6e6e6; font-weight:bold; color:#198754; cursor:pointer; background:#f8f9fa; font-size:.9rem; }
    .flatpickr-today-button:hover { background:#e2e6ea; }
    .mra-header { background:#fff; border-radius:16px; padding:.95rem 1.25rem; box-shadow:0 4px 16px rgba(15,23,42,.04); border:1px solid #edf2f7; margin-bottom:1rem; }
    .mra-icon { width:48px; height:48px; border-radius:14px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:1.3rem; background:var(--module-gradient, #e11d48); }
    .stat-card { border-radius:16px; border:none; }
    .stat-card .val { font-size:1.6rem; font-weight:700; }
    .mra-tab .nav-link { border-radius:10px 10px 0 0; font-weight:600; color:#6c757d; }
    .mra-tab .nav-link.active { color:#e11d48; }
    .table-mra td { vertical-align:middle; font-size:.88rem; }
    .pct-badge { min-width:58px; display:inline-block; text-align:center; }
    @media (max-width: 575.98px) {
        .input-group-date, .input-group-budget { width: 100% !important; }
        .mra-tab { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; }
        .mra-tab::-webkit-scrollbar { display: none; }
        .mra-tab .nav-link { white-space: nowrap; }
    }
</style>
@include('smartdata.mra.partials._form_styles')
@endpush

@php
    $pctClass = fn ($p) => $p === null ? 'bg-secondary' : ($p >= 80 ? 'bg-success' : ($p >= 60 ? 'bg-warning text-dark' : 'bg-danger'));
@endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Header + filter --}}
    <div class="mra-header d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="mra-icon"><i class="fa-solid fa-bed-pulse"></i></div>
            <div>
                <h5 class="mb-0 fw-bold">Internal Audit เวชระเบียนผู้ป่วยใน (IPD)</h5>
                <small class="text-muted">ความสมบูรณ์การบันทึก (MRA) + ความถูกต้องการให้รหัส (Coding Audit)</small>
            </div>
        </div>
        <form action="" method="GET" class="m-0 header-form-controls">
            <span class="me-1 fw-bold text-muted small">วันที่ตรวจ:</span>
            <div class="input-group input-group-sm shadow-sm input-group-date" style="border-radius: 8px; overflow: hidden; width: 160px;">
                <span class="input-group-text bg-white border-end-0 text-primary"><i class="fas fa-calendar-alt"></i></span>
                <input type="text" name="start_date" id="start_date" class="form-control border-start-0 ps-0"
                    value="{{ $start_date }}" placeholder="วันที่เริ่ม" style="font-size: 0.8rem;">
            </div>
            <div class="input-group input-group-sm shadow-sm input-group-date" style="border-radius: 8px; overflow: hidden; width: 160px;">
                <span class="input-group-text bg-white border-end-0 text-primary"><i class="fas fa-calendar-alt"></i></span>
                <input type="text" name="end_date" id="end_date" class="form-control border-start-0 ps-0"
                    value="{{ $end_date }}" placeholder="วันที่สิ้นสุด" style="font-size: 0.8rem;">
            </div>
            <div class="input-group input-group-sm shadow-sm input-group-budget" style="border-radius: 8px; overflow: hidden; width: 250px;">
                <select class="form-select border-end-0" name="budget_year" style="font-size: 0.8rem;">
                    @foreach ($budget_year_select as $row)
                        <option value="{{ $row->LEAVE_YEAR_ID }}" {{ (int) $budget_year === (int) $row->LEAVE_YEAR_ID ? 'selected' : '' }}>
                            {{ $row->LEAVE_YEAR_NAME }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-primary px-3" style="font-size: 0.8rem;">
                    <i class="fas fa-search"></i> ค้นหา
                </button>
            </div>
        </form>
    </div>

    @if (session('success'))
        <div class="alert alert-success py-2">{{ session('success') }}</div>
    @endif

    {{-- Summary cards --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card stat-card shadow-sm p-3">
                <small class="text-muted">จำนวนเคสที่ตรวจ (Pre)</small>
                <div class="val text-primary">{{ number_format($summary['count']) }}</div>
                @if (($summary['post_count'] ?? 0) > 0)
                    <small class="text-muted">ตรวจซ้ำ (Post): <strong class="text-success">{{ number_format($summary['post_count']) }}</strong> เคส</small>
                @endif
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card stat-card shadow-sm p-3">
                <small class="text-muted">ความสมบูรณ์เฉลี่ย (MRA · Pre)</small>
                <div class="val text-success">{{ ($summary['count'] || ($summary['post_count'] ?? 0)) ? $summary['avg_percent'] . '%' : '-' }}</div>
                @if (($summary['post_avg_percent'] ?? null) !== null)
                    @php $mraDiff = round($summary['post_avg_percent'] - $summary['avg_percent'], 2); @endphp
                    <small class="text-success">หลังแก้ (Post): <strong>{{ $summary['post_avg_percent'] }}%</strong>
                        @if ($summary['count'] > 0) ({{ $mraDiff >= 0 ? '+' : '' }}{{ $mraDiff }}%) @endif
                    </small>
                @endif
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card stat-card shadow-sm p-3">
                <small class="text-muted">รหัสโรค/หัตถการถูกต้องเฉลี่ย (Pre)</small>
                <div class="val text-info">{{ $summary['avg_code'] !== null ? $summary['avg_code'] . '%' : '-' }}</div>
                @if (($summary['post_avg_code'] ?? null) !== null || ($summary['adjrw_delta_total'] ?? null) !== null)
                    <small class="text-muted">
                        @if (($summary['post_avg_code'] ?? null) !== null)
                            Post: <strong class="text-info">{{ $summary['post_avg_code'] }}%</strong>
                        @endif
                        @if (($summary['adjrw_delta_total'] ?? null) !== null && abs($summary['adjrw_delta_total']) >= 0.0001)
                            · ΔAdjRW: <strong class="{{ $summary['adjrw_delta_total'] > 0 ? 'text-success' : 'text-danger' }}">{{ $summary['adjrw_delta_total'] > 0 ? '+' : '' }}{{ number_format($summary['adjrw_delta_total'], 4) }}</strong>
                        @endif
                    </small>
                @endif
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card stat-card shadow-sm p-3">
                <small class="text-muted">รอแก้ไข (ส่งคืนหน้างาน)</small>
                <div class="val text-danger">{{ number_format($summary['returned']) }}</div>
            </div>
        </div>
    </div>

    @if ($topFail->isNotEmpty())
        <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
            <h6 class="fw-bold mb-2"><i class="fa-solid fa-triangle-exclamation text-warning me-1"></i>เรื่องที่ไม่ผ่านบ่อย (Top 5)</h6>
            @foreach ($topFail as $f)
                <div class="row g-1 align-items-center mb-1">
                    <div class="col-12 col-md-4 small">{{ $f->section_name }}</div>
                    <div class="col-8 col-md-6">
                        <div class="progress" style="height:10px">
                            <div class="progress-bar bg-danger" style="width: {{ $f->fail_rate }}%"></div>
                        </div>
                    </div>
                    <div class="col-4 col-md-2 small text-muted">{{ $f->fail_rate }}% ({{ $f->fail_count }}/{{ $f->total_count }})</div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Tabs --}}
    <ul class="nav nav-tabs mra-tab" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-audited" type="button">
            <i class="fa-solid fa-clipboard-check me-1"></i>เคสที่ตรวจแล้ว</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-queue" type="button">
            <i class="fa-solid fa-list-check me-1"></i>รอตรวจ <span class="badge bg-primary" id="queuePendingBadge">{{ $queuePendingCount ?? 0 }}</span></button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-search" type="button">
            <i class="fa-solid fa-shuffle me-1"></i>สุ่ม / ค้นหาเคส</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-returned" type="button">
            <i class="fa-solid fa-rotate-left me-1"></i>รอแก้ไข <span class="badge bg-danger">{{ $returned->count() }}</span>
            @if (($returnedUpdatedCount ?? 0) > 0)
                <span class="badge bg-warning text-dark ms-1" title="ตรวจพบการแก้ไขใน HOSxP แล้ว"><i class="fa-solid fa-bell me-1"></i>{{ $returnedUpdatedCount }}</span>
            @endif
        </button></li>
    </ul>

    <div class="tab-content bg-white border border-top-0 rounded-bottom-4 p-3 shadow-sm">

        {{-- เคสที่ตรวจแล้ว --}}
        <div class="tab-pane fade show active" id="tab-audited">
            <div class="table-responsive">
                <table id="tableAudited" class="table table-hover align-middle table-mra mb-0" style="width: 100%">
                    <thead><tr>
                        <th>วันที่ตรวจ</th><th>รอบ</th><th>AN</th><th>HN</th><th>ชื่อผู้ป่วย</th><th>วอร์ด</th><th>แพทย์</th>
                        <th>D/C</th><th class="text-center">MRA %</th><th class="text-center">รหัสถูก %</th>
                        <th>สถานะ</th><th>สถานะ HOSxP</th><th>ผู้ตรวจ</th><th class="no-export"></th>
                    </tr></thead>
                    <tbody>
                    @foreach ($audits as $a)
                        <tr>
                            <td data-order="{{ $a->audit_date }}">{{ DateThai($a->audit_date->format('Y-m-d')) }}</td>
                            <td>
                                @if ($a->audit_stage === 'post')
                                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">Post</span>
                                @else
                                    <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">Pre</span>
                                @endif
                            </td>
                            <td>{{ $a->an }}</td>
                            <td>{{ $a->hn }}</td>
                            <td>{{ $a->patient_name }}</td>
                            <td>{{ $a->ward_name }}</td>
                            <td>{{ $a->doctor_name }}</td>
                            <td data-order="{{ $a->dchdate ? $a->dchdate->format('Y-m-d') : '' }}">{{ $a->dchdate ? DateThai($a->dchdate->format('Y-m-d')) : '-' }}</td>
                            <td class="text-center"><span class="badge pct-badge {{ $pctClass($a->percent_score) }}">{{ $a->percent_score }}</span>
                                <div class="small text-muted">{{ $a->sum_score }}/{{ $a->full_score }}</div>
                                @if ($a->audit_stage === 'post' && $a->parent)
                                    @php $delta = round($a->percent_score - $a->parent->percent_score, 2); @endphp
                                    <div class="small {{ $delta >= 0 ? 'text-success' : 'text-danger' }}">
                                        Pre {{ $a->parent->percent_score }}% ({{ $delta >= 0 ? '+' : '' }}{{ $delta }}%)
                                    </div>
                                @elseif ($a->audit_stage === 'pre' && $a->latestPost)
                                    @php $delta = round($a->latestPost->percent_score - $a->percent_score, 2); @endphp
                                    <div class="small text-success">
                                        Post {{ $a->latestPost->percent_score }}% ({{ $delta >= 0 ? '+' : '' }}{{ $delta }}%)
                                    </div>
                                @endif
                            </td>
                            <td class="text-center"><span class="badge pct-badge {{ $pctClass($a->code_percent) }}">{{ $a->code_percent ?? '-' }}</span>
                                <div class="small text-muted">{{ $a->code_correct }}/{{ $a->code_total }}</div></td>
                            <td>
                                @if ($a->correction_status === 'returned')
                                    <span class="badge bg-danger">รอแก้ไข</span>
                                @elseif ($a->correction_status === 'corrected')
                                    <span class="badge bg-success">แก้ไขแล้ว</span>
                                @else
                                    <span class="badge bg-light text-dark">-</span>
                                @endif
                            </td>
                            <td>@include('smartdata.mra.partials._hosxp_status_cell', ['audit' => $a])</td>
                            <td class="small">{{ $a->auditor_name }}</td>
                            <td class="text-nowrap">
                                @if ($a->audit_stage === 'pre' && $a->correction_status === 'returned')
                                    <a @unless($canCreate) data-mra-deny="ประเมิน" @endunless href="{{ route('mra.ipd.post_form', $a) }}" class="btn btn-sm btn-primary {{ $canCreate ? '' : 'opacity-50' }} btn-open-audit" title="ตรวจซ้ำ (Post-Audit)"><i class="fa-solid fa-arrows-rotate"></i></a>
                                @endif
                                <a href="{{ route('mra.ipd.form', [$a->an, 'audit_id' => $a->id]) }}" class="btn btn-sm btn-outline-primary btn-open-audit" title="{{ $canEdit ? 'แก้ไขใบตรวจนี้' : 'ดูผลตรวจ' }}"><i class="fa-solid {{ $canEdit ? 'fa-pen' : 'fa-eye' }}"></i></a>
                                <form method="POST" action="{{ route('mra.ipd.destroy', $a) }}" class="d-inline form-delete">
                                    @csrf @method('DELETE')
                                    <button @unless($canDelete) data-mra-deny="ลบผลประเมิน" @endunless class="btn btn-sm btn-outline-danger {{ $canDelete ? '' : 'opacity-50' }}"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- รอตรวจ (คิวที่เลือกไว้) --}}
        <div class="tab-pane fade" id="tab-queue">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <select id="filterQueueBatch" class="form-select form-select-sm" style="width:auto;min-width:160px">
                        <option value="">ชุด/รอบทั้งหมด</option>
                        @foreach ($queueBatches ?? [] as $b)
                            <option value="{{ $b }}">{{ $b }}</option>
                        @endforeach
                    </select>
                    <select id="filterQueueStatus" class="form-select form-select-sm" style="width:auto">
                        <option value="">สถานะทั้งหมด</option>
                        <option value="รอตรวจ" selected>เฉพาะรอตรวจ</option>
                        <option value="ตรวจแล้ว">เฉพาะตรวจแล้ว</option>
                    </select>
                    <span class="small text-muted">
                        รอตรวจ <strong class="text-primary">{{ $queuePendingCount ?? 0 }}</strong> เคส
                        · ตรวจแล้ว <strong class="text-success">{{ $queueAuditedCount ?? 0 }}</strong> / {{ ($queueItems ?? collect())->count() }} เคส
                    </span>
                </div>
                @if (($queueAuditedCount ?? 0) > 0 && $canCreate)
                    <form method="POST" action="{{ route('mra.ipd.queue.clear_audited') }}" class="d-inline form-clear-queue">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                            <i class="fa-solid fa-broom me-1"></i>ล้างเคสที่ตรวจแล้วออกจากคิว ({{ $queueAuditedCount }})
                        </button>
                    </form>
                @endif
            </div>
            <div class="table-responsive">
                <table id="tableQueue" class="table table-hover align-middle table-mra mb-0" style="width: 100%">
                    <thead><tr>
                        <th>ชุด/รอบ</th><th>AN</th><th>HN</th><th>ชื่อผู้ป่วย</th><th>Admit</th><th>D/C</th><th>LOS</th>
                        <th>วอร์ด</th><th>แพทย์</th><th>PDX</th><th class="text-end">AdjRW</th><th>สถานะ</th><th>เลือกเข้าคิว</th><th class="no-export"></th>
                    </tr></thead>
                    <tbody>
                    @foreach ($queueItems ?? [] as $q)
                        <tr>
                            <td>{{ $q->batch_name ?: '-' }}</td>
                            <td>{{ $q->an }}</td>
                            <td>{{ $q->hn }}</td>
                            <td>{{ $q->patient_name }}</td>
                            <td data-order="{{ $q->regdate ? $q->regdate->format('Y-m-d') : '' }}">{{ $q->regdate ? DateThai($q->regdate->format('Y-m-d')) : '-' }}</td>
                            <td data-order="{{ $q->dchdate ? $q->dchdate->format('Y-m-d') : '' }}">{{ $q->dchdate ? DateThai($q->dchdate->format('Y-m-d')) : '-' }}</td>
                            <td class="text-center">{{ $q->los ?? '-' }}</td>
                            <td>{{ $q->ward_name }}</td>
                            <td>{{ $q->doctor_name }}</td>
                            <td>{{ $q->pdx }}</td>
                            <td class="text-end">{{ $q->adjrw !== null ? number_format($q->adjrw, 4) : '-' }}</td>
                            <td>
                                @if ($q->status === 'audited')
                                    <span class="badge bg-success">ตรวจแล้ว</span>
                                    @if ($q->audit)
                                        <span class="small text-muted ms-1">{{ $q->audit->percent_score }}%</span>
                                    @endif
                                @else
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">รอตรวจ</span>
                                @endif
                            </td>
                            <td data-order="{{ $q->queued_at ? $q->queued_at->format('Y-m-d H:i:s') : '' }}" class="small">
                                {{ $q->queued_at ? DateThai($q->queued_at->format('Y-m-d')) : '-' }}
                                @if ($q->queued_by_name) <div class="text-muted">{{ $q->queued_by_name }}</div> @endif
                            </td>
                            <td class="text-nowrap">
                                @if ($q->status === 'audited' && $q->audit_id)
                                    <a href="{{ route('mra.ipd.form', [$q->an, 'audit_id' => $q->audit_id]) }}" class="btn btn-sm btn-outline-success btn-open-audit" title="ดู/แก้ไขผลตรวจ">
                                        <i class="fa-solid fa-check me-1"></i>ดูผลตรวจ
                                    </a>
                                @else
                                    <a @unless($canCreate) data-mra-deny="ประเมิน" @endunless href="{{ route('mra.ipd.form', $q->an) }}" class="btn btn-sm btn-primary {{ $canCreate ? '' : 'opacity-50' }} btn-open-audit">
                                        <i class="fa-solid fa-clipboard-list me-1"></i>ประเมิน
                                    </a>
                                @endif
                                @if ($canCreate)
                                    <form method="POST" action="{{ route('mra.ipd.queue.destroy', $q) }}" class="d-inline form-remove-queue">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="นำออกจากคิว"><i class="fa-solid fa-xmark"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- สุ่ม / ค้นหา --}}
        <div class="tab-pane fade" id="tab-search">
            <form id="searchForm" class="row g-2 align-items-end mb-3">
                <div class="col-6 col-md-auto">
                    <label class="form-label small mb-1">จำหน่ายตั้งแต่</label>
                    <div class="input-group input-group-sm shadow-sm input-group-date" style="border-radius: 8px; overflow: hidden; width: 160px;">
                        <span class="input-group-text bg-white border-end-0 text-primary"><i class="fas fa-calendar-alt"></i></span>
                        <input type="text" name="start_date" id="search_start_date" class="form-control border-start-0 ps-0"
                            value="{{ date('Y-m-01') }}" placeholder="วันที่เริ่ม" style="font-size: 0.8rem;">
                    </div>
                </div>
                <div class="col-6 col-md-auto">
                    <label class="form-label small mb-1">ถึง</label>
                    <div class="input-group input-group-sm shadow-sm input-group-date" style="border-radius: 8px; overflow: hidden; width: 160px;">
                        <span class="input-group-text bg-white border-end-0 text-primary"><i class="fas fa-calendar-alt"></i></span>
                        <input type="text" name="end_date" id="search_end_date" class="form-control border-start-0 ps-0"
                            value="{{ date('Y-m-d') }}" placeholder="วันที่สิ้นสุด" style="font-size: 0.8rem;">
                    </div>
                </div>
                <div class="col-auto">
                    <label class="form-label small mb-1">วอร์ด</label>
                    <select name="ward" class="form-select form-select-sm">
                        <option value="">ทั้งหมด</option>
                        @foreach ($wards as $w)
                            <option value="{{ $w->ward }}">{{ $w->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <label class="form-label small mb-1">สถานะชาร์ต (HOSxP)</label>
                    <select name="chart_status" class="form-select form-select-sm">
                        <option value="coded" selected>ลงรหัสโรค (PDX) แล้ว — พร้อมตรวจครบ</option>
                        <option value="wait_coding">ผ่าน HOSxP Audit แล้ว — รอลงรหัสโรค</option>
                        <option value="wait_hosxp_audit">แพทย์สรุปแล้ว — รอ HOSxP Audit</option>
                        <option value="wait_summary">รอแพทย์สรุปชาร์ต</option>
                        <option value="all">ทั้งหมด (ทุกขั้นตอน)</option>
                    </select>
                </div>
                <div class="col-auto">
                    <label class="form-label small mb-1">AN / HN (ค้นหาเจาะจง)</label>
                    <input type="text" name="keyword" class="form-control form-control-sm" placeholder="ไม่บังคับ">
                </div>
                <div class="col-auto">
                    <button type="button" id="btnSearch" class="btn btn-sm btn-primary"><i class="fa-solid fa-magnifying-glass me-1"></i>ค้นหา</button>
                </div>
                <div class="col-auto d-flex align-items-end gap-1">
                    <input type="number" name="n" value="10" min="1" max="200" class="form-control form-control-sm" style="width:80px">
                    <button type="button" id="btnRandom" @unless($canCreate) data-mra-deny="สุ่มเคสเพื่อประเมิน" @endunless class="btn btn-sm btn-warning text-nowrap {{ $canCreate ? '' : 'opacity-50' }}"><i class="fa-solid fa-shuffle me-1"></i>สุ่มเคส (ยังไม่ตรวจ)</button>
                </div>
            </form>
            @if ($canCreate)
                <div id="queueSelectBar" class="d-none align-items-center flex-wrap gap-2 bg-light border rounded-3 px-3 py-2 mb-3">
                    <span class="small fw-semibold text-primary"><i class="fa-solid fa-list-check me-1"></i>เลือกเก็บเข้าคิวรอตรวจ:</span>
                    <button type="button" id="btnSelectAllSearch" class="btn btn-sm btn-outline-secondary">เลือกทั้งหมดที่ยังไม่ตรวจ</button>
                    <input type="text" id="queueBatchName" class="form-control form-control-sm" style="max-width:240px"
                        list="queueBatchDatalist" placeholder="ชื่อชุด/รอบ เช่น ต.ค. 2569 (ไม่บังคับ)">
                    <datalist id="queueBatchDatalist">
                        @foreach ($queueBatches ?? [] as $b)
                            <option value="{{ $b }}"></option>
                        @endforeach
                    </datalist>
                    <button type="button" id="btnSaveToQueue" class="btn btn-sm btn-primary" disabled>
                        <i class="fa-solid fa-bookmark me-1"></i>เก็บเข้าคิวรอตรวจ (<span id="selectedQueueCount">0</span>)
                    </button>
                </div>
            @endif
            <div class="table-responsive">
                <table class="table table-hover align-middle table-mra mb-0" style="width: 100%" id="tableSearch">
                    <thead><tr>
                        <th class="text-center no-export" style="width:34px"><input type="checkbox" id="chkAllSearch" class="form-check-input" title="เลือกทั้งหมดในหน้านี้"></th>
                        <th>AN</th><th>HN</th><th>ชื่อผู้ป่วย</th><th>Admit</th><th>D/C</th><th>LOS</th>
                        <th>วอร์ด</th><th>แพทย์</th><th>สถานะชาร์ต</th><th>PDX</th><th>AdjRW</th><th class="no-export"></th>
                    </tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        {{-- รอแก้ไข --}}
        <div class="tab-pane fade" id="tab-returned">
            @if (($returnedUpdatedCount ?? 0) > 0)
                <div class="alert alert-warning py-2 small mb-3">
                    <i class="fa-solid fa-bell me-1"></i>
                    ตรวจพบ <strong>{{ $returnedUpdatedCount }}</strong> เคสที่มีการอัปเดตผล Audit หรือรหัสโรค/AdjRW ใน HOSxP แล้ว — เปิดดูเทียบในแบบประเมินก่อนกด "แก้ไขแล้ว" ได้
                </div>
            @endif
            <div class="table-responsive">
                <table id="tableReturned" class="table table-hover align-middle table-mra mb-0" style="width: 100%">
                    <thead><tr>
                        <th>ส่งคืนเมื่อ</th><th>AN</th><th>HN</th><th>ชื่อผู้ป่วย</th><th>วอร์ด</th><th>แพทย์</th>
                        <th>ส่งคืนให้</th><th>ข้อความแจ้งแก้ไข</th><th class="text-center">MRA %</th><th>แจ้งเตือน HOSxP</th><th class="no-export"></th>
                    </tr></thead>
                    <tbody>
                    @foreach ($returned as $r)
                        <tr>
                            <td data-order="{{ $r->returned_at }}">{{ $r->returned_at ? DateThai($r->returned_at->format('Y-m-d')) : '-' }}</td>
                            <td>{{ $r->an }}</td>
                            <td>{{ $r->hn }}</td>
                            <td>{{ $r->patient_name }}</td>
                            <td>{{ $r->ward_name }}</td>
                            <td>{{ $r->doctor_name }}</td>
                            <td>{{ $r->returned_to }}</td>
                            <td style="white-space:pre-line">{{ $r->returned_note }}</td>
                            <td class="text-center">{{ $r->percent_score }}</td>
                            <td>@include('smartdata.mra.partials._hosxp_status_cell', ['audit' => $r])</td>
                            <td class="text-nowrap">
                                <a @unless($canCreate) data-mra-deny="ประเมิน" @endunless href="{{ route('mra.ipd.post_form', $r) }}" class="btn btn-sm btn-primary {{ $canCreate ? '' : 'opacity-50' }} btn-open-audit text-nowrap" title="ตรวจซ้ำ Post-Audit (ดึงผล Pre มาแก้ต่อ)"><i class="fa-solid fa-arrows-rotate me-1"></i>ตรวจซ้ำ (Post)</a>
                                <button type="button" class="btn btn-sm btn-outline-secondary btn-copy"
                                    data-text="แจ้งแก้ไขเวชระเบียน AN {{ $r->an }} (HN {{ $r->hn }}) {{ $r->ward_name }}&#10;ถึง: {{ $r->returned_to }}&#10;{{ $r->returned_note }}"
                                    title="คัดลอกข้อความแจ้งแก้ไข"><i class="fa-regular fa-copy"></i></button>
                                <a href="{{ route('mra.ipd.form', [$r->an, 'audit_id' => $r->id]) }}" class="btn btn-sm btn-outline-primary btn-open-audit" title="{{ $canEdit ? 'แก้ไขใบ Pre-Audit' : 'ดูผลตรวจ' }}"><i class="fa-solid {{ $canEdit ? 'fa-pen' : 'fa-eye' }}"></i></a>
                                <form method="POST" action="{{ route('mra.ipd.corrected', $r) }}" class="d-inline">
                                    @csrf @method('PUT')
                                    <button @unless($canEdit) data-mra-deny="แก้ไขผลประเมิน" @endunless class="btn btn-sm btn-outline-success text-nowrap {{ $canEdit ? '' : 'opacity-50' }}" title="ปิดสถานะรอแก้ไขโดยไม่ทำ Post-Audit"><i class="fa-solid fa-check me-1"></i>แก้ไขแล้ว</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/jquery/jquery-3.7.1.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/dataTables.buttons.min.js') }}"></script>
<script src="{{ asset('vendor/jszip/jszip.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/buttons.html5.min.js') }}"></script>
<script src="{{ asset('vendor/flatpickr/flatpickr.min.js') }}"></script>
<script src="{{ asset('vendor/flatpickr/th.js') }}"></script>
@include('layouts.partials._staff_search')
@include('smartdata.mra.partials._form_js')
@include('smartdata.mra.partials._form_modal')
@include('smartdata.mra.partials._no_permission', ['label' => 'ผู้ป่วยใน (IPD)'])
<script>
// ── ปฏิทิน พ.ศ. ตามมาตรฐาน docs/standards/date_picker_standard.md ──
$(document).ready(function () {
    if (typeof flatpickr === 'undefined') return;
    const yearOffset = 543;
    const showBE = (instance, date) => {
        if (!instance.altInput || !date || isNaN(date.getTime())) return;
        instance.altInput.value = `${date.getDate()} ${instance.l10n.months.shorthand[date.getMonth()]} ${date.getFullYear() + yearOffset}`;
    };
    const commonConfig = {
        locale: "th",
        dateFormat: "Y-m-d",
        altInput: true,
        altFormat: "j M Y",
        allowInput: false,
        onReady: function (selectedDates, dateStr, instance) {
            showBE(instance, instance.selectedDates[0] || new Date(instance.input.value));
            const container = instance.calendarContainer;
            if (container && !container.querySelector('.flatpickr-today-button')) {
                const btn = document.createElement("div");
                btn.className = "flatpickr-today-button";
                btn.innerHTML = '<i class="fas fa-calendar-day me-1"></i> วันนี้';
                btn.addEventListener("mousedown", function (e) {
                    e.preventDefault();
                    instance.setDate(new Date(), true);
                    instance.close();
                });
                container.appendChild(btn);
            }
        },
        onChange: function (selectedDates, dateStr, instance) {
            if (selectedDates.length > 0) setTimeout(() => showBE(instance, selectedDates[0]), 10);
        }
    };

    const startPicker = flatpickr("#start_date", commonConfig);
    const endPicker = flatpickr("#end_date", commonConfig);
    flatpickr("#search_start_date", commonConfig);
    flatpickr("#search_end_date", commonConfig);

    $('select[name="budget_year"]').on('change', function () {
        const y = parseInt($(this).val());
        if (isNaN(y)) return;
        setTimeout(() => {
            startPicker.setDate((y - 544) + "-10-01", true);
            endPicker.setDate((y - 543) + "-09-30", true);
        }, 50);
    });
});
</script>
<script>
const dtLang = {
    search: "ค้นหา:", lengthMenu: "แสดง _MENU_ รายการ",
    info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ", infoEmpty: "แสดง 0 ถึง 0 จากทั้งหมด 0 รายการ",
    zeroRecords: "ไม่พบข้อมูลที่ตรงกับการค้นหา", emptyTable: "ไม่มีข้อมูล",
    paginate: { previous: "ก่อนหน้า", next: "ถัดไป" }
};
const dtDom = '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-3"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>';
const excelBtn = (title) => [{ extend: 'excelHtml5', text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
    className: 'btn btn-success', title, exportOptions: { columns: ':not(.no-export)' } }];
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const formUrl = `{{ route('mra.ipd.form', ':an') }}`;
const queueStoreUrl = `{{ route('mra.ipd.queue.store') }}`;
const csrfToken = `{{ csrf_token() }}`;

$(function () {
    $('#tableAudited').DataTable({ dom: dtDom, order: [[0, 'desc']], language: dtLang,
        buttons: excelBtn('ผล Audit เวชระเบียน IPD {{ $start_date }} ถึง {{ $end_date }}') });
    const queueTable = $('#tableQueue').DataTable({ dom: dtDom, order: [[12, 'desc']], language: { ...dtLang, emptyTable: 'ยังไม่มีเคสในคิวรอตรวจ — ไปที่แท็บ "สุ่ม / ค้นหาเคส" เพื่อเลือกเก็บเข้าคิว' },
        buttons: excelBtn('รายการเวชระเบียน IPD รอตรวจ (คิวที่เลือกไว้)') });
    $('#tableReturned').DataTable({ dom: dtDom, order: [[0, 'asc']], language: dtLang,
        buttons: excelBtn('รายการเวชระเบียน IPD รอแก้ไข') });

    function applyQueueFilters() {
        const batch = $('#filterQueueBatch').val();
        const status = $('#filterQueueStatus').val();
        queueTable.column(0).search(batch ? '^' + $.fn.dataTable.util.escapeRegex(batch) + '$' : '', true, false);
        queueTable.column(11).search(status || '', false, false);
        queueTable.draw();
    }
    $('#filterQueueBatch, #filterQueueStatus').on('change', applyQueueFilters);
    applyQueueFilters();

    let queueNeedsReload = false;
    $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
        if (queueNeedsReload && $(e.target).attr('data-bs-target') === '#tab-queue') {
            window.location.hash = '#tab-queue';
            window.location.reload();
            return;
        }
        $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
    });

    const searchHint = 'เลือกเงื่อนไขแล้วกด ค้นหา หรือ สุ่มเคส';
    const selectedAns = new Set();

    function syncQueueSelectionUi() {
        $('#selectedQueueCount').text(selectedAns.size);
        $('#btnSaveToQueue').prop('disabled', selectedAns.size === 0);
        const visibleBoxes = $('#tableSearch tbody input.chk-search-row:not(:disabled)');
        const checkedBoxes = visibleBoxes.filter(':checked');
        $('#chkAllSearch').prop('checked', visibleBoxes.length > 0 && visibleBoxes.length === checkedBoxes.length);
    }

    const searchTable = $('#tableSearch').DataTable({
        dom: dtDom,
        language: { ...dtLang, emptyTable: searchHint },
        buttons: excelBtn('รายการเคสผู้ป่วยใน (HOSxP)'),
        order: [[5, 'desc']],
        pageLength: 25,
        columns: [
            { data: null, orderable: false, searchable: false, className: 'text-center no-export',
              render: r => {
                  const locked = Boolean(r.audit_id || r.queue_id);
                  const checked = !locked && selectedAns.has(String(r.an)) ? 'checked' : '';
                  return `<input type="checkbox" class="form-check-input chk-search-row" data-key="${esc(r.an)}" ${locked ? 'disabled' : checked}>`;
              } },
            { data: 'an', render: d => esc(d) },
            { data: 'hn', render: d => esc(d) },
            { data: 'patient_name', render: d => esc(d) },
            { data: 'regdate', render: sdDtDateThai },
            { data: 'dchdate', render: sdDtDateThai },
            { data: 'los', className: 'text-center', render: d => esc(d) },
            { data: 'ward_name', render: d => esc(d) },
            { data: 'doctor_name', render: d => esc(d) },
            { data: 'chart_stage', render: s => ({
                coded: '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">ลงรหัสแล้ว</span>',
                wait_coding: '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">รอลงรหัสโรค</span>',
                wait_hosxp_audit: '<span class="badge bg-warning text-dark">รอ HOSxP Audit</span>',
                wait_summary: '<span class="badge bg-light text-muted border">รอแพทย์สรุป</span>',
            }[s] || '-') },
            { data: 'pdx', render: d => esc(d) },
            { data: 'adjrw', className: 'text-end', render: (d, t) => (d === null || d === '' || isNaN(Number(d))) ? '-' : (t === 'display' ? Number(d).toFixed(4) : Number(d)) },
            { data: null, orderable: false, searchable: false, className: 'text-nowrap no-export',
              render: r => {
                  const url = formUrl.replace(':an', encodeURIComponent(r.an));
                  if (r.audit_id) {
                      return `<a class="btn btn-sm btn-outline-success btn-open-audit" href="${url}"><i class="fa-solid fa-check me-1"></i>ตรวจแล้ว</a>`;
                  }
                  const qBadge = r.queue_id ? '<span class="badge bg-primary-subtle text-primary border border-primary-subtle me-1">อยู่ในคิว</span>' : '';
                  return `${qBadge}<a class="btn btn-sm btn-primary btn-open-audit @unless($canCreate) opacity-50 @endunless" @unless($canCreate) data-mra-deny="ประเมิน" @endunless href="${url}"><i class="fa-solid fa-clipboard-list me-1"></i>ประเมิน</a>`;
              } },
        ],
    });
    searchTable.on('draw', syncQueueSelectionUi);

    function loadCases(url, isRandom) {
        const $btns = $('#btnSearch, #btnRandom').prop('disabled', true);
        selectedAns.clear();
        $('#chkAllSearch').prop('checked', false);
        searchTable.clear();
        searchTable.settings()[0].oLanguage.sEmptyTable = '<span class="spinner-border spinner-border-sm"></span> กำลังดึงข้อมูลจาก HOSxP...';
        searchTable.draw();
        $.getJSON(url, $('#searchForm').serialize())
            .done(res => {
                searchTable.settings()[0].oLanguage.sEmptyTable = 'ไม่พบเคส';
                // ผลสุ่ม: คงลำดับที่สุ่มได้ / ผลค้นหา: เรียงตามวันจำหน่ายล่าสุด
                searchTable.order(isRandom ? [] : [[5, 'desc']]);
                searchTable.rows.add(res.data).draw();
                $('#queueSelectBar').toggleClass('d-none', !res.data || res.data.length === 0).toggleClass('d-flex', Boolean(res.data && res.data.length > 0));
                syncQueueSelectionUi();
            })
            .fail(xhr => {
                searchTable.settings()[0].oLanguage.sEmptyTable =
                    `<span class="text-danger">${esc(xhr.responseJSON?.message || 'เกิดข้อผิดพลาด')}</span>`;
                searchTable.draw();
            })
            .always(() => $btns.prop('disabled', false));
    }
    $('#btnSearch').on('click', () => loadCases(`{{ route('mra.ipd.search') }}`, false));
    $('#btnRandom').on('click', () => loadCases(`{{ route('mra.ipd.random') }}`, true));

    $('#tableSearch').on('change', 'input.chk-search-row', function () {
        const key = String($(this).data('key'));
        if (this.checked) selectedAns.add(key); else selectedAns.delete(key);
        syncQueueSelectionUi();
    });
    $('#chkAllSearch').on('change', function () {
        const checked = this.checked;
        $('#tableSearch tbody input.chk-search-row:not(:disabled)').each(function () {
            this.checked = checked;
            const key = String($(this).data('key'));
            if (checked) selectedAns.add(key); else selectedAns.delete(key);
        });
        syncQueueSelectionUi();
    });
    $('#btnSelectAllSearch').on('click', function () {
        searchTable.rows().every(function () {
            const r = this.data();
            if (r && !r.audit_id && !r.queue_id) selectedAns.add(String(r.an));
        });
        searchTable.draw(false);
        syncQueueSelectionUi();
    });
    $('#btnSaveToQueue').on('click', function () {
        if (selectedAns.size === 0) return;
        const cases = [];
        searchTable.rows().every(function () {
            const r = this.data();
            if (r && selectedAns.has(String(r.an))) cases.push(r);
        });
        const $btn = $(this).prop('disabled', true);
        fetch(queueStoreUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ batch_name: $('#queueBatchName').val(), cases }),
        })
        .then(async r => ({ ok: r.ok, data: await r.json().catch(() => ({})) }))
        .then(({ ok, data }) => {
            if (!ok || !data.ok) throw new Error(data.message || 'บันทึกคิวไม่สำเร็จ');
            const queuedSet = new Set((data.queued_keys || []).map(String));
            searchTable.rows().every(function () {
                const r = this.data();
                if (r && queuedSet.has(String(r.an))) {
                    r.queue_id = 1;
                    this.invalidate();
                }
            });
            selectedAns.clear();
            searchTable.draw(false);
            $('#queuePendingBadge').text(data.pending_count ?? 0);
            queueNeedsReload = true;
            Swal.fire({
                icon: 'success',
                title: data.message,
                showCancelButton: true,
                confirmButtonText: 'ไปแท็บ รอตรวจ',
                cancelButtonText: 'อยู่หน้านี้ต่อ',
            }).then(res => {
                if (res.isConfirmed) {
                    window.location.hash = '#tab-queue';
                    window.location.reload();
                }
            });
        })
        .catch(err => Swal.fire({ icon: 'warning', title: 'ไม่สามารถบันทึกเข้าคิวได้', text: err.message }))
        .finally(() => { $btn.prop('disabled', selectedAns.size === 0); syncQueueSelectionUi(); });
    });

    $(document).on('submit', '.form-remove-queue', function (e) {
        e.preventDefault();
        const form = this;
        Swal.fire({ icon: 'question', title: 'นำเคสนี้ออกจากคิวรอตรวจ?', showCancelButton: true,
            confirmButtonText: 'นำออก', cancelButtonText: 'ยกเลิก', confirmButtonColor: '#dc3545' })
            .then(r => { if (r.isConfirmed) form.submit(); });
    });

    $(document).on('click', '.btn-copy', function () {
        navigator.clipboard.writeText($(this).data('text')).then(() =>
            Swal.fire({ icon: 'success', title: 'คัดลอกแล้ว', timer: 1200, showConfirmButton: false }));
    });

    $(document).on('submit', '.form-delete', function (e) {
        e.preventDefault();
        const form = this;
        Swal.fire({ icon: 'warning', title: 'ลบผล Audit นี้?', showCancelButton: true,
            confirmButtonText: 'ลบ', cancelButtonText: 'ยกเลิก', confirmButtonColor: '#dc3545' })
            .then(r => { if (r.isConfirmed) form.submit(); });
    });

    if (typeof initMraAuditModal === 'function') {
        initMraAuditModal({ type: 'ipd', searchTable, keyField: 'an' });
    }
});
</script>
@endpush
