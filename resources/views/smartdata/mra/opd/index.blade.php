@extends('layouts.module')

@php
    // ดูได้ทุกคนที่มีโมดูล Audit ส่วนปุ่มทำรายการตามสิทธิ์ของ mra.opd
    $canCreate = auth()->user()->canModule('mra.opd', 'create');
    $canEdit = auth()->user()->canModule('mra.opd', 'edit');
    $canDelete = auth()->user()->canModule('mra.opd', 'delete');
@endphp

@section('title', 'SmartData | Audit เวชระเบียนผู้ป่วยนอก (OPD/ER)')

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/datatables/jquery.dataTables.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/datatables/buttons.dataTables.min.css') }}">
<style>
    .header-form-controls { display:flex; align-items:center; flex-wrap:wrap; gap:.5rem; }
    .mra-header { background:#fff; border-radius:16px; padding:.95rem 1.25rem; box-shadow:0 4px 16px rgba(15,23,42,.04); border:1px solid #edf2f7; margin-bottom:1rem; }
    .mra-icon { width:48px; height:48px; border-radius:14px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:1.3rem; background:var(--module-gradient, #e11d48); }
    .stat-card { border-radius:16px; border:none; }
    .stat-card .val { font-size:1.6rem; font-weight:700; }
    .mra-tab .nav-link { border-radius:10px 10px 0 0; font-weight:600; color:#6c757d; }
    .mra-tab .nav-link.active { color:#e11d48; }
    .table-mra td { vertical-align:middle; font-size:.88rem; }
    .pct-badge { min-width:58px; display:inline-block; text-align:center; }
    @media (max-width: 575.98px) {
        .input-group-month, .input-group-budget { width: 100% !important; }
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
            <div class="mra-icon"><i class="fa-solid fa-hospital-user"></i></div>
            <div>
                <h5 class="mb-0 fw-bold">Internal Audit เวชระเบียนผู้ป่วยนอก (OPD / ER)</h5>
                <small class="text-muted">ความสมบูรณ์การบันทึก (MRA สปสช. 2563) + ความถูกต้องการให้รหัส (Coding Audit)</small>
            </div>
        </div>
        @include('smartdata.mra.partials._period_filter')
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
                @if (($summary['post_avg_code'] ?? null) !== null)
                    <small class="text-muted">Post: <strong class="text-info">{{ $summary['post_avg_code'] }}%</strong></small>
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
                <span class="badge bg-warning text-dark ms-1" title="ตรวจพบการอัปเดตใน HOSxP แล้ว"><i class="fa-solid fa-bell me-1"></i>{{ $returnedUpdatedCount }}</span>
            @endif
        </button></li>
    </ul>

    <div class="tab-content bg-white border border-top-0 rounded-bottom-4 p-3 shadow-sm">

        {{-- เคสที่ตรวจแล้ว --}}
        <div class="tab-pane fade show active" id="tab-audited">
            <div class="table-responsive">
                <table id="tableAudited" class="table table-hover align-middle table-mra mb-0" style="width: 100%">
                    <thead><tr>
                        <th>วันที่ตรวจ</th><th>รอบ</th><th>VN</th><th>HN</th><th>ชื่อผู้ป่วย</th><th>ประเภท</th><th>แผนก/ห้องตรวจ</th><th>แพทย์</th>
                        <th>วันรับบริการ</th><th class="text-center">MRA %</th><th class="text-center">รหัสถูก %</th>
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
                            <td>{{ $a->vn }}</td>
                            <td>{{ $a->hn }}</td>
                            <td>{{ $a->patient_name }}</td>
                            <td>
                                @if ($a->case_type === 'chronic')
                                    <span class="badge bg-info text-dark">เรื้อรัง</span>
                                @else
                                    <span class="badge bg-light text-dark border">ทั่วไป/ER</span>
                                @endif
                            </td>
                            <td>{{ $a->ward_name }}</td>
                            <td>{{ $a->doctor_name }}</td>
                            <td data-order="{{ $a->regdate ? $a->regdate->format('Y-m-d') : '' }}">{{ $a->regdate ? DateThai($a->regdate->format('Y-m-d')) : '-' }}</td>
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
                                <a @unless($canCreate) data-mra-deny="พิมพ์ OPD Card" @endunless href="{{ route('mra.opd.card', $a->vn) }}" target="_blank" class="btn btn-sm btn-outline-secondary {{ $canCreate ? '' : 'opacity-50' }}" title="พิมพ์ OPD Card"><i class="fa-solid fa-print"></i></a>
                                @if ($a->audit_stage === 'pre' && $a->correction_status === 'returned')
                                    <a @unless($canCreate) data-mra-deny="ประเมิน" @endunless href="{{ route('mra.opd.post_form', $a) }}" class="btn btn-sm btn-primary {{ $canCreate ? '' : 'opacity-50' }} btn-open-audit" title="ตรวจซ้ำ (Post-Audit)"><i class="fa-solid fa-arrows-rotate"></i></a>
                                @endif
                                <a href="{{ route('mra.opd.form', [$a->vn, 'audit_id' => $a->id]) }}" class="btn btn-sm btn-outline-primary btn-open-audit" title="{{ $canEdit ? 'แก้ไขใบตรวจนี้' : 'ดูผลตรวจ' }}"><i class="fa-solid {{ $canEdit ? 'fa-pen' : 'fa-eye' }}"></i></a>
                                <form method="POST" action="{{ route('mra.opd.destroy', $a) }}" class="d-inline form-delete">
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
                    <select id="filterQueueAiRisk" class="form-select form-select-sm" style="width:auto">
                        <option value="">ผลสแกน AI ทั้งหมด</option>
                        <option value="เสี่ยง">🔴 เสี่ยงสูง</option>
                        <option value="สงสัย">🟡 พบจุดสงสัย</option>
                        <option value="ครบ">🟢 น่าจะครบ</option>
                        <option value="ยังไม่สแกน">ยังไม่สแกน</option>
                    </select>
                    <span class="small text-muted">
                        รอตรวจ <strong class="text-primary">{{ $queuePendingCount ?? 0 }}</strong> เคส
                        · ตรวจแล้ว <strong class="text-success">{{ $queueAuditedCount ?? 0 }}</strong> / {{ ($queueItems ?? collect())->count() }} เคส
                    </span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    @if ($canCreate && ($queuePendingCount ?? 0) > 0)
                        <button type="button" id="btnAiScanQueue" class="btn btn-sm btn-outline-primary">
                            <i class="fa-solid fa-wand-magic-sparkles me-1"></i>AI สแกนคิว (รอตรวจ)
                        </button>
                        <button type="button" id="btnAiScanStop" class="btn btn-sm btn-outline-danger d-none">
                            <i class="fa-solid fa-stop me-1"></i>หยุด
                        </button>
                        <span id="aiScanProgress" class="small text-muted d-none"></span>
                    @endif
                    @if (($queueAuditedCount ?? 0) > 0 && $canCreate)
                        <form method="POST" action="{{ route('mra.opd.queue.clear_audited') }}" class="d-inline form-clear-queue">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                <i class="fa-solid fa-broom me-1"></i>ล้างเคสที่ตรวจแล้วออกจากคิว ({{ $queueAuditedCount }})
                            </button>
                        </form>
                    @endif
                </div>
            </div>
            <div class="table-responsive">
                <table id="tableQueue" class="table table-hover align-middle table-mra mb-0" style="width: 100%">
                    <thead><tr>
                        <th>ชุด/รอบ</th><th>VN</th><th>HN</th><th>ชื่อผู้ป่วย</th><th>วันที่รับบริการ</th>
                        <th>แผนก/ห้องตรวจ</th><th>แพทย์</th><th>PDX</th><th>สิทธิ</th><th>สถานะ</th><th>AI คาดการณ์</th><th>เลือกเข้าคิว</th><th class="no-export"></th>
                    </tr></thead>
                    <tbody>
                    @foreach ($queueItems ?? [] as $q)
                        <tr>
                            <td>{{ $q->batch_name ?: '-' }}</td>
                            <td>{{ $q->vn }}</td>
                            <td>{{ $q->hn }}</td>
                            <td>{{ $q->patient_name }}</td>
                            <td data-order="{{ $q->regdate ? $q->regdate->format('Y-m-d') : '' }}">{{ $q->regdate ? DateThai($q->regdate->format('Y-m-d')) : '-' }}</td>
                            <td>{{ $q->ward_name }}</td>
                            <td>{{ $q->doctor_name }}</td>
                            <td>{{ $q->pdx }}</td>
                            <td>{{ $q->pttype_name ?: $q->pttype }}</td>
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
                            <td class="text-nowrap ai-scan-cell" data-queue-id="{{ $q->id }}" data-status="{{ $q->status }}" data-scanned="{{ $q->ai_scanned_at ? '1' : '0' }}" data-order="{{ $q->ai_est_percent !== null ? $q->ai_est_percent : -1 }}">
                                @if ($q->ai_scanned_at)
                                    @php
                                        $riskMap = [
                                            'high'   => ['cls' => 'bg-danger-subtle text-danger border border-danger-subtle', 'lbl' => 'เสี่ยง'],
                                            'medium' => ['cls' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle', 'lbl' => 'สงสัย'],
                                            'low'    => ['cls' => 'bg-success-subtle text-success border border-success-subtle', 'lbl' => 'ครบ'],
                                        ];
                                        $rm = $riskMap[$q->ai_risk] ?? $riskMap['low'];
                                    @endphp
                                    <span class="badge {{ $rm['cls'] }}" title="{{ $q->ai_summary }}">{{ $rm['lbl'] }}</span>
                                    @if ($q->ai_est_percent !== null)
                                        <span class="small fw-semibold ms-1" title="ความสมบูรณ์ที่ AI คาดการณ์ (ยังไม่เป็นคะแนนจริง)">~{{ number_format((float) $q->ai_est_percent, 0) }}%</span>
                                    @endif
                                @else
                                    <span class="text-muted small">ยังไม่สแกน</span>
                                @endif
                            </td>
                            <td data-order="{{ $q->queued_at ? $q->queued_at->format('Y-m-d H:i:s') : '' }}" class="small">
                                {{ $q->queued_at ? DateThai($q->queued_at->format('Y-m-d')) : '-' }}
                                @if ($q->queued_by_name) <div class="text-muted">{{ $q->queued_by_name }}</div> @endif
                            </td>
                            <td class="text-nowrap">
                                <a @unless($canCreate) data-mra-deny="พิมพ์ OPD Card" @endunless href="{{ route('mra.opd.card', $q->vn) }}" target="_blank" class="btn btn-sm btn-outline-secondary {{ $canCreate ? '' : 'opacity-50' }}" title="พิมพ์ OPD Card"><i class="fa-solid fa-print"></i></a>
                                @if ($q->status === 'audited' && $q->audit_id)
                                    <a href="{{ route('mra.opd.form', [$q->vn, 'audit_id' => $q->audit_id]) }}" class="btn btn-sm btn-outline-success btn-open-audit" title="ดู/แก้ไขผลตรวจ">
                                        <i class="fa-solid fa-check me-1"></i>ดูผลตรวจ
                                    </a>
                                @else
                                    <a @unless($canCreate) data-mra-deny="ประเมิน" @endunless href="{{ route('mra.opd.form', $q->vn) }}" class="btn btn-sm btn-primary {{ $canCreate ? '' : 'opacity-50' }} btn-open-audit">
                                        <i class="fa-solid fa-clipboard-list me-1"></i>ประเมิน
                                    </a>
                                @endif
                                @if ($canCreate)
                                    <form method="POST" action="{{ route('mra.opd.queue.destroy', $q) }}" class="d-inline form-remove-queue">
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
                @include('smartdata.mra.partials._search_month', ['label' => 'เดือนที่รับบริการ'])
                <div class="col-auto">
                    <label class="form-label small mb-1">แผนก/ห้องตรวจ</label>
                    <select name="depcode" class="form-select form-select-sm">
                        <option value="">ทั้งหมด</option>
                        @foreach ($departments as $d)
                            <option value="{{ $d->depcode }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <label class="form-label small mb-1">กลุ่มผู้ป่วย</label>
                    <select name="scope" class="form-select form-select-sm">
                        <option value="">ทั้งหมด</option>
                        <option value="er">เฉพาะฉุกเฉิน (ER)</option>
                        <option value="chronic">เฉพาะสมาชิกคลินิกเรื้อรัง</option>
                        <option value="hosxp_audited">เฉพาะลง HOSxP Audit แล้ว</option>
                    </select>
                </div>
                <div class="col-auto">
                    <label class="form-label small mb-1">VN / HN (ค้นหาเจาะจง)</label>
                    <input type="text" name="keyword" class="form-control form-control-sm" placeholder="ไม่บังคับ">
                </div>
                <div class="col-auto">
                    <button type="button" id="btnSearch" class="btn btn-sm btn-primary"><i class="fa-solid fa-magnifying-glass me-1"></i>ค้นหา</button>
                </div>
                @include('smartdata.mra.partials._random_controls')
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
            <div id="randomInfo" class="alert alert-info py-2 small d-none"></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle table-mra mb-0" style="width: 100%" id="tableSearch">
                    <thead><tr>
                        <th class="text-center no-export" style="width:34px"><input type="checkbox" id="chkAllSearch" class="form-check-input" title="เลือกทั้งหมดในหน้านี้"></th>
                        <th>VN</th><th>HN</th><th>ชื่อผู้ป่วย</th><th>วันที่รับบริการ</th>
                        <th>แผนก/ห้องตรวจ</th><th>แพทย์</th><th>PDX</th><th>สิทธิ</th><th class="no-export"></th>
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
                    ตรวจพบ <strong>{{ $returnedUpdatedCount }}</strong> เคสที่มีการอัปเดตผล Audit หรือรหัสโรคใน HOSxP แล้ว — เปิดดูเทียบในแบบประเมินก่อนกด "แก้ไขแล้ว" ได้
                </div>
            @endif
            <div class="table-responsive">
                <table id="tableReturned" class="table table-hover align-middle table-mra mb-0" style="width: 100%">
                    <thead><tr>
                        <th>ส่งคืนเมื่อ</th><th>VN</th><th>HN</th><th>ชื่อผู้ป่วย</th><th>แผนก/ห้องตรวจ</th><th>แพทย์</th>
                        <th>ส่งคืนให้</th><th>ข้อความแจ้งแก้ไข</th><th class="text-center">MRA %</th><th>แจ้งเตือน HOSxP</th><th class="no-export"></th>
                    </tr></thead>
                    <tbody>
                    @foreach ($returned as $r)
                        <tr>
                            <td data-order="{{ $r->returned_at }}">{{ $r->returned_at ? DateThai($r->returned_at->format('Y-m-d')) : '-' }}</td>
                            <td>{{ $r->vn }}</td>
                            <td>{{ $r->hn }}</td>
                            <td>{{ $r->patient_name }}</td>
                            <td>{{ $r->ward_name }}</td>
                            <td>{{ $r->doctor_name }}</td>
                            <td>{{ $r->returned_to }}</td>
                            <td style="white-space:pre-line">{{ $r->returned_note }}</td>
                            <td class="text-center">{{ $r->percent_score }}</td>
                            <td>@include('smartdata.mra.partials._hosxp_status_cell', ['audit' => $r])</td>
                            <td class="text-nowrap">
                                <a @unless($canCreate) data-mra-deny="พิมพ์ OPD Card" @endunless href="{{ route('mra.opd.card', $r->vn) }}" target="_blank" class="btn btn-sm btn-outline-secondary {{ $canCreate ? '' : 'opacity-50' }}" title="พิมพ์ OPD Card"><i class="fa-solid fa-print"></i></a>
                                <a @unless($canCreate) data-mra-deny="ประเมิน" @endunless href="{{ route('mra.opd.post_form', $r) }}" class="btn btn-sm btn-primary {{ $canCreate ? '' : 'opacity-50' }} btn-open-audit text-nowrap" title="ตรวจซ้ำ Post-Audit (ดึงผล Pre มาแก้ต่อ)"><i class="fa-solid fa-arrows-rotate me-1"></i>ตรวจซ้ำ (Post)</a>
                                <button type="button" class="btn btn-sm btn-outline-secondary btn-copy"
                                    data-text="แจ้งแก้ไขเวชระเบียน OPD VN {{ $r->vn }} (HN {{ $r->hn }}) {{ $r->ward_name }}&#10;ถึง: {{ $r->returned_to }}&#10;{{ $r->returned_note }}"
                                    title="คัดลอกข้อความแจ้งแก้ไข"><i class="fa-regular fa-copy"></i></button>
                                <a href="{{ route('mra.opd.form', [$r->vn, 'audit_id' => $r->id]) }}" class="btn btn-sm btn-outline-primary btn-open-audit" title="{{ $canEdit ? 'แก้ไขใบ Pre-Audit' : 'ดูผลตรวจ' }}"><i class="fa-solid {{ $canEdit ? 'fa-pen' : 'fa-eye' }}"></i></a>
                                <form method="POST" action="{{ route('mra.opd.corrected', $r) }}" class="d-inline">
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
@include('layouts.partials._staff_search')
@include('smartdata.mra.partials._form_js')
@include('smartdata.mra.partials._form_modal')
@include('smartdata.mra.partials._no_permission', ['label' => 'ผู้ป่วยนอก (OPD)'])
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
const formUrl = `{{ route('mra.opd.form', ':vn') }}`;
const cardUrl = `{{ route('mra.opd.card', ':vn') }}`;
const queueStoreUrl = `{{ route('mra.opd.queue.store') }}`;
const csrfToken = `{{ csrf_token() }}`;

$(function () {
    $('#tableAudited').DataTable({ dom: dtDom, order: [[0, 'desc']], language: dtLang,
        buttons: excelBtn('ผล Audit เวชระเบียน OPD {{ $period_label }}') });
    const queueTable = $('#tableQueue').DataTable({ dom: dtDom, order: [[11, 'desc']], language: { ...dtLang, emptyTable: 'ยังไม่มีเคสในคิวรอตรวจ — ไปที่แท็บ "สุ่ม / ค้นหาเคส" เพื่อเลือกเก็บเข้าคิว' },
        buttons: excelBtn('รายการเวชระเบียน OPD รอตรวจ (คิวที่เลือกไว้)') });
    $('#tableReturned').DataTable({ dom: dtDom, order: [[0, 'asc']], language: dtLang,
        buttons: excelBtn('รายการเวชระเบียน OPD รอแก้ไข') });

    function applyQueueFilters() {
        const batch = $('#filterQueueBatch').val();
        const status = $('#filterQueueStatus').val();
        const aiRisk = $('#filterQueueAiRisk').val();
        queueTable.column(0).search(batch ? '^' + $.fn.dataTable.util.escapeRegex(batch) + '$' : '', true, false);
        queueTable.column(9).search(status || '', false, false);
        queueTable.column(10).search(aiRisk || '', false, false);
        queueTable.draw();
    }
    $('#filterQueueBatch, #filterQueueStatus, #filterQueueAiRisk').on('change', applyQueueFilters);
    applyQueueFilters();

    // ─── AI สแกนคิวรอตรวจทีละเคส (ไม่บล็อกหน้าจอ & หยุดได้ทันทีด้วย AbortController) ───
    let aiScanStopped = false;
    let aiScanAbort = null;
    const aiRiskBadgeHtml = (risk, est, summary) => {
        const map = {
            high:   ['bg-danger-subtle text-danger border border-danger-subtle', 'เสี่ยง'],
            medium: ['bg-warning-subtle text-warning-emphasis border border-warning-subtle', 'สงสัย'],
            low:    ['bg-success-subtle text-success border border-success-subtle', 'ครบ'],
        };
        const [cls, lbl] = map[risk] || map.low;
        const pct = (est !== null && est !== undefined && !isNaN(Number(est)))
            ? ` <span class="small fw-semibold ms-1" title="ความสมบูรณ์ที่ AI คาดการณ์ (ยังไม่เป็นคะแนนจริง)">~${Math.round(Number(est))}%</span>`
            : '';
        return `<span class="badge ${cls}" title="${esc(summary || '')}">${lbl}</span>${pct}`;
    };
    $('#btnAiScanStop').on('click', () => {
        aiScanStopped = true;
        if (aiScanAbort) {
            aiScanAbort.abort();
        }
        $('#btnAiScanStop').prop('disabled', true);
        $('#aiScanProgress').text('กำลังหยุด...');
    });
    $('#btnAiScanQueue').on('click', async function () {
        const nodes = queueTable.rows({ search: 'applied' }).nodes().toArray();
        const targets = nodes
            .map(tr => tr.querySelector('.ai-scan-cell[data-status="pending"][data-scanned="0"]'))
            .filter(Boolean);
        if (!targets.length) {
            Swal.fire({ icon: 'info', title: 'สแกนครบแล้ว', text: 'ไม่มีเคสรอตรวจที่ยังไม่ได้สแกนในรายการที่กรองอยู่ครับ' });
            return;
        }
        aiScanStopped = false;
        const $btn = $(this).prop('disabled', true);
        const $stop = $('#btnAiScanStop').prop('disabled', false).removeClass('d-none');
        const $prog = $('#aiScanProgress').removeClass('d-none');
        const scanUrlTpl = @json(route('mra.opd.queue.ai_scan', ':id'));
        let done = 0;
        for (const td of targets) {
            if (aiScanStopped) break;
            const id = td.dataset.queueId;
            $prog.text(`กำลังสแกน ${done + 1}/${targets.length}...`);
            td.innerHTML = '<span class="spinner-border spinner-border-sm text-primary"></span> <span class="small text-muted">กำลังตรวจ...</span>';
            aiScanAbort = new AbortController();
            try {
                const res = await fetch(scanUrlTpl.replace(':id', encodeURIComponent(id)), {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    signal: aiScanAbort.signal,
                });
                const j = await res.json().catch(() => ({}));
                if (!res.ok || !j.ok) throw new Error(j.message || `HTTP ${res.status}`);
                td.dataset.scanned = '1';
                td.dataset.order = (j.ai_est_percent !== null && j.ai_est_percent !== undefined) ? String(j.ai_est_percent) : '-1';
                td.innerHTML = aiRiskBadgeHtml(j.ai_risk, j.ai_est_percent, j.ai_summary);
                queueTable.cell(td).invalidate();
            } catch (err) {
                if (err.name === 'AbortError' || aiScanStopped) {
                    td.dataset.scanned = '0';
                    td.innerHTML = '<span class="text-muted small">ยังไม่สแกน</span>';
                    break;
                }
                td.innerHTML = `<span class="badge bg-light text-danger border" title="${esc(err.message)}">ผิดพลาด</span>`;
            }
            done++;
        }
        aiScanAbort = null;
        queueTable.draw(false);
        $btn.prop('disabled', false);
        $stop.prop('disabled', false).addClass('d-none');
        $prog.text(aiScanStopped ? `หยุดแล้ว (${done}/${targets.length})` : `สแกนเสร็จ ${done} เคส`);
    });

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
    const selectedVns = new Set();

    function syncQueueSelectionUi() {
        $('#selectedQueueCount').text(selectedVns.size);
        $('#btnSaveToQueue').prop('disabled', selectedVns.size === 0);
        const visibleBoxes = $('#tableSearch tbody input.chk-search-row:not(:disabled)');
        const checkedBoxes = visibleBoxes.filter(':checked');
        $('#chkAllSearch').prop('checked', visibleBoxes.length > 0 && visibleBoxes.length === checkedBoxes.length);
    }

    const searchTable = $('#tableSearch').DataTable({
        dom: dtDom,
        language: { ...dtLang, emptyTable: searchHint },
        buttons: excelBtn('รายการเคสผู้ป่วยนอก (HOSxP)'),
        order: [[4, 'desc']],
        pageLength: 25,
        columns: [
            { data: null, orderable: false, searchable: false, className: 'text-center no-export',
              render: r => {
                  const locked = Boolean(r.audit_id || r.queue_id);
                  const checked = !locked && selectedVns.has(String(r.vn)) ? 'checked' : '';
                  return `<input type="checkbox" class="form-check-input chk-search-row" data-key="${esc(r.vn)}" ${locked ? 'disabled' : checked}>`;
              } },
            { data: 'vn', render: d => esc(d) },
            { data: 'hn', render: d => esc(d) },
            { data: 'patient_name', render: d => esc(d) },
            { data: 'regdate', render: sdDtDateThai },
            { data: null, render: r => esc(r.ward_name) + (Number(r.is_er) ? ' <span class="badge bg-danger ms-1">ER</span>' : '') },
            { data: 'doctor_name', render: d => esc(d) },
            { data: null, render: r => esc(r.pdx) + (Number(r.is_hosxp_audited) ? ' <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">HOSxP Audit</span>' : '') },
            { data: 'pttype_name', render: (d, t, r) => esc(d || r.pttype) },
            { data: null, orderable: false, searchable: false, className: 'text-nowrap no-export',
              render: r => {
                  const url = formUrl.replace(':vn', encodeURIComponent(r.vn));
                  const card = `<a class="btn btn-sm btn-outline-secondary me-1 @unless($canCreate) opacity-50 @endunless" @unless($canCreate) data-mra-deny="พิมพ์ OPD Card" @endunless target="_blank" title="พิมพ์ OPD Card" href="${cardUrl.replace(':vn', encodeURIComponent(r.vn))}"><i class="fa-solid fa-print"></i></a>`;
                  if (r.audit_id) {
                      return `${card}<a class="btn btn-sm btn-outline-success btn-open-audit" href="${url}"><i class="fa-solid fa-check me-1"></i>ตรวจแล้ว</a>`;
                  }
                  const qBadge = r.queue_id
                      ? '<span class="badge bg-primary-subtle text-primary border border-primary-subtle">อยู่ในคิว</span>'
                      : '<span class="badge bg-light text-muted border">รอเลือกเข้าคิว</span>';
                  return `${card}${qBadge}`;
              } },
        ],
    });
    searchTable.on('draw', syncQueueSelectionUi);

    function loadCases(url, isRandom) {
        const $btns = $('#btnSearch, #btnRandom').prop('disabled', true);
        selectedVns.clear();
        $('#chkAllSearch').prop('checked', false);
        searchTable.clear();
        $('#randomInfo').addClass('d-none');
        searchTable.settings()[0].oLanguage.sEmptyTable = '<span class="spinner-border spinner-border-sm"></span> กำลังดึงข้อมูลจาก HOSxP...';
        searchTable.draw();
        $.getJSON(url, $('#searchForm').serialize())
            .done(res => {
                searchTable.settings()[0].oLanguage.sEmptyTable = 'ไม่พบเคส';
                searchTable.order(isRandom ? [] : [[4, 'desc']]);
                searchTable.rows.add(res.data).draw();
                if (res.sample) {
                    const s = res.sample, num = v => Number(v).toLocaleString();
                    $('#randomInfo').removeClass('d-none').text(
                        `เคสทั้งหมดใน ${$('#searchMonth option:selected').text()} ตามเงื่อนไข ${num(s.total)} เคส · ${s.percent}% = ${num(s.target)} เคส · สุ่มได้ ${num(res.data.length)} เคส (เฉพาะที่ยังไม่ตรวจและไม่อยู่ในคิว)`
                        + (s.capped ? ' — เกินจำนวนสูงสุดต่อครั้ง' : ''));
                }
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
    $('#btnSearch').on('click', () => loadCases(`{{ route('mra.opd.search') }}`, false));
    $('#btnRandom').on('click', () => loadCases(`{{ route('mra.opd.random') }}`, true));

    $('#tableSearch').on('change', 'input.chk-search-row', function () {
        const key = String($(this).data('key'));
        if (this.checked) selectedVns.add(key); else selectedVns.delete(key);
        syncQueueSelectionUi();
    });
    $('#chkAllSearch').on('change', function () {
        const checked = this.checked;
        $('#tableSearch tbody input.chk-search-row:not(:disabled)').each(function () {
            this.checked = checked;
            const key = String($(this).data('key'));
            if (checked) selectedVns.add(key); else selectedVns.delete(key);
        });
        syncQueueSelectionUi();
    });
    $('#btnSelectAllSearch').on('click', function () {
        searchTable.rows().every(function () {
            const r = this.data();
            if (r && !r.audit_id && !r.queue_id) selectedVns.add(String(r.vn));
        });
        searchTable.draw(false);
        syncQueueSelectionUi();
    });
    $('#btnSaveToQueue').on('click', function () {
        if (selectedVns.size === 0) return;
        const cases = [];
        searchTable.rows().every(function () {
            const r = this.data();
            if (r && selectedVns.has(String(r.vn))) cases.push(r);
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
                if (r && queuedSet.has(String(r.vn))) {
                    r.queue_id = 1;
                    this.invalidate();
                }
            });
            selectedVns.clear();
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
        .finally(() => { $btn.prop('disabled', selectedVns.size === 0); syncQueueSelectionUi(); });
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
        initMraAuditModal({ type: 'opd', searchTable, keyField: 'vn' });
    }
});
</script>
@endpush
