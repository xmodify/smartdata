@extends('layouts.module')

@section('title', 'จัดการคำขอเบิกเงินสวัสดิการ')

@push('styles')
    @include('smartdata.welfare.partials._styles')
@endpush

@section('content')
@php
    $canCreate = auth()->user()->canModule('welfare.claims', 'create');
    $canEdit   = auth()->user()->canModule('welfare.claims', 'edit');
    $canDelete = auth()->user()->canModule('welfare.claims', 'delete');
@endphp
<div class="container-fluid px-2 px-md-3 py-2">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>{{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Header --}}
    <div class="welfare-header-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="fw-bold mb-1 text-dark">
                    <i class="fas fa-file-invoice-dollar me-2" style="color:#0f766e;"></i>จัดการคำขอเบิกเงินสวัสดิการ
                </h5>
                <div class="text-muted small">
                    ระบบที่ 1: อนุมัติคำขอเบิกของเจ้าหน้าที่ (เบิกจ่ายไม่ต้องคืน) ตัดยอดลงสมุดบัญชีรับ-จ่ายอัตโนมัติ และแจ้งเตือนผ่าน MOPH Alert
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @include('smartdata.welfare.partials._notification_bell')
                @if($canCreate)
                    <button type="button" class="btn btn-sm text-white fw-semibold px-3 shadow-sm"
                            style="background:#0f766e; border-radius:9px;"
                            onclick="openCreateClaimModal()">
                        <i class="fas fa-plus-circle me-1"></i> สร้างคำขอเบิกแทน จนท.
                    </button>
                @endif
            </div>
        </div>

        <hr class="my-3 opacity-25">

        <form action="{{ route('welfare.claims') }}" method="GET" class="welfare-filter-controls m-0">
            <input type="hidden" name="status" value="{{ $status_filter }}">
            <div class="input-group input-group-sm shadow-sm welfare-date-group">
                <span class="input-group-text bg-white border-end-0" style="color:#0f766e;"><i class="fas fa-calendar-alt"></i></span>
                <input type="text" name="start_date" id="start_date" class="form-control border-start-0 ps-0" value="{{ $start_date }}" style="font-size:0.8rem;">
            </div>
            <div class="input-group input-group-sm shadow-sm welfare-date-group">
                <span class="input-group-text bg-white border-end-0" style="color:#0f766e;"><i class="fas fa-calendar-alt"></i></span>
                <input type="text" name="end_date" id="end_date" class="form-control border-start-0 ps-0" value="{{ $end_date }}" style="font-size:0.8rem;">
            </div>
            <div class="input-group input-group-sm shadow-sm welfare-budget-group">
                <select class="form-select border-end-0" name="budget_year" style="font-size:0.8rem;">
                    @foreach($budget_year_select as $row)
                        <option value="{{ $row->LEAVE_YEAR_ID }}" {{ (int) $budget_year === (int) $row->LEAVE_YEAR_ID ? 'selected' : '' }}>
                            {{ $row->LEAVE_YEAR_NAME }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="btn text-white px-3" style="background:#0f766e; font-size:0.8rem;">
                    <i class="fas fa-search"></i> ค้นหา
                </button>
            </div>
        </form>
    </div>

    {{-- KPI Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">รอพิจารณา</div>
                <div class="fs-4 fw-bold text-warning mt-1">{{ $stats['pending'] }} <span class="fs-6 fw-normal text-muted">คำขอ</span></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">อนุมัติแล้วรอจ่าย</div>
                <div class="fs-4 fw-bold text-info mt-1">{{ $stats['approved'] }} <span class="fs-6 fw-normal text-muted">คำขอ</span></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">จ่ายเบิกแล้ว ({{ $stats['paid_count'] }} รายการ)</div>
                <div class="fs-4 fw-bold text-success mt-1">{{ number_format($stats['paid_total'], 2) }} <span class="fs-6 fw-normal text-muted">บาท</span></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">ไม่อนุมัติ</div>
                <div class="fs-4 fw-bold text-danger mt-1">{{ $stats['rejected'] }} <span class="fs-6 fw-normal text-muted">คำขอ</span></div>
            </div>
        </div>
    </div>

    {{-- Filter Chips --}}
    <div class="welfare-chip-strip mb-3">
        @php
            $baseParams = ['start_date' => $start_date, 'end_date' => $end_date, 'budget_year' => $budget_year];
            $chips = [
                'all'      => ['label' => 'ทั้งหมด', 'icon' => 'fa-layer-group'],
                'pending'  => ['label' => 'รอพิจารณา (' . $stats['pending'] . ')', 'icon' => 'fa-hourglass-half'],
                'approved' => ['label' => 'อนุมัติรอจ่าย (' . $stats['approved'] . ')', 'icon' => 'fa-check'],
                'paid'     => ['label' => 'จ่ายเงินแล้ว (' . $stats['paid_count'] . ')', 'icon' => 'fa-circle-check'],
                'rejected' => ['label' => 'ไม่อนุมัติ', 'icon' => 'fa-times-circle'],
            ];
        @endphp
        @foreach($chips as $key => $chip)
            <a href="{{ route('welfare.claims', array_merge($baseParams, ['status' => $key])) }}"
               class="welfare-chip {{ $status_filter === $key ? 'active' : '' }}">
                <i class="fas {{ $chip['icon'] }}"></i> {{ $chip['label'] }}
            </a>
        @endforeach
    </div>

    {{-- Table --}}
    <div class="card border-0 shadow-sm" style="border-radius:16px;">
        <div class="card-body p-3 p-md-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="tableWelfareClaims" style="width:100%">
                    <thead>
                        <tr>
                            <th>เลขที่ / วันที่ยื่น</th>
                            <th>ผู้ขอเบิก / แผนก</th>
                            <th>ประเภทสวัสดิการ / รายละเอียด</th>
                            <th class="text-end">ขอเบิก / อนุมัติ</th>
                            <th class="text-center">สถานะ</th>
                            <th class="text-center" style="min-width:170px;">ดำเนินการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($claims as $claim)
                            @php
                                $claimPayload = [
                                    'id'               => $claim->id,
                                    'claim_no'         => $claim->claim_no,
                                    'account_id'       => $claim->account_id,
                                    'requester_name'   => $claim->requester_name,
                                    'requested_amount' => (float) $claim->requested_amount,
                                    'approved_amount'  => $claim->approved_amount !== null ? (float) $claim->approved_amount : (float) $claim->requested_amount,
                                ];
                            @endphp
                            <tr>
                                <td data-order="{{ $claim->claim_date->format('Y-m-d') }}-{{ $claim->id }}">
                                    <div class="fw-bold" style="color:#0f766e;">{{ $claim->claim_no }}</div>
                                    <div class="text-muted small">{{ DateThai($claim->claim_date->format('Y-m-d')) }}</div>
                                    @if($claim->requested_by_self)
                                        <span class="badge bg-light text-secondary border" style="font-size:0.68rem;">จนท.ยื่นเอง</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $claim->requester_name }}</div>
                                    <div class="text-muted small">
                                        {{ $claim->requester_position ?: '' }}
                                        {{ $claim->requester_department ? ' · ' . $claim->requester_department : '' }}
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 mb-1">
                                        {{ $claim->category?->name ?? 'เบิกสวัสดิการทั่วไป' }}
                                    </span>
                                    <div class="text-muted small">{{ $claim->purpose }}</div>
                                </td>
                                <td class="text-end">
                                    <div class="small text-muted">ขอ: {{ number_format((float)$claim->requested_amount, 2) }}</div>
                                    <div class="fw-bold text-dark">
                                        อนุมัติ: {{ $claim->approved_amount !== null ? number_format((float)$claim->approved_amount, 2) : '-' }}
                                    </div>
                                    @if($claim->paid_date)
                                        <div class="text-success" style="font-size:0.72rem;">จ่าย: {{ DateThai($claim->paid_date->format('Y-m-d')) }}</div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @php $hasPassbookTx = $claim->transactions->isNotEmpty(); @endphp
                                    <span class="badge {{ $claim->statusBadgeClass() }} px-2.5 py-1.5" style="border-radius:8px; font-size:0.75rem;">
                                        {{ $claim->statusLabel() }}
                                    </span>
                                    <div class="mt-1">
                                        @if($hasPassbookTx)
                                            <a href="{{ route('welfare.index') }}" class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 text-decoration-none" style="font-size:0.68rem;">
                                                <i class="fas fa-check-circle me-1"></i>ลงสมุดบัญชีแล้ว
                                            </a>
                                        @elseif(in_array($claim->status, ['pending', 'approved', 'paid'], true))
                                            <span class="badge bg-light text-muted border" style="font-size:0.68rem;">ยังไม่ลงสมุดบัญชี</span>
                                        @endif
                                    </div>
                                    @if($claim->status === 'rejected' && $claim->approval_note)
                                        <div class="text-danger mt-1" style="font-size:0.7rem;" title="{{ $claim->approval_note }}">
                                            {{ \Illuminate\Support\Str::limit($claim->approval_note, 28) }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex flex-wrap justify-content-center gap-1">
                                        <a href="{{ route('welfare.claims.print', $claim->id) }}" target="_blank"
                                           class="btn btn-outline-secondary btn-sm py-0.5 px-2" title="พิมพ์ใบขอเบิก A4">
                                            <i class="fas fa-print"></i>
                                        </a>
                                        @if($canEdit && $claim->status === 'pending')
                                            <button type="button" class="btn btn-success btn-sm py-0.5 px-2"
                                                    onclick='openApproveClaimModal(@json($claimPayload))' title="ปรับสถานะอนุมัติ / ลงสมุดบัญชี">
                                                <i class="fas fa-check me-1"></i>อนุมัติ
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm py-0.5 px-2"
                                                    onclick='openRejectClaimModal(@json($claimPayload))' title="ไม่อนุมัติ">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        @endif
                                        @if($canEdit && ($claim->status === 'approved' || ($claim->status === 'paid' && !$hasPassbookTx)))
                                            <button type="button" class="btn btn-primary btn-sm py-0.5 px-2"
                                                    onclick='openPayClaimModal(@json($claimPayload))' title="สร้างรายการรายจ่ายเข้าสมุดบัญชีรับ-จ่ายจากคำขอเบิกนี้">
                                                <i class="fas fa-book-medical me-1"></i>ลงรายจ่ายเข้าสมุดบัญชี
                                            </button>
                                        @endif
                                        @if($canDelete && in_array($claim->status, ['pending', 'approved', 'paid'], true))
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-0.5 px-2"
                                                    onclick='openCancelClaimModal(@json($claimPayload))' title="ยกเลิก">
                                                <i class="fas fa-ban"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal 1: สร้างคำขอเบิกแทนเจ้าหน้าที่ --}}
<div class="modal fade" id="createClaimModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold" style="color:#0f766e;"><i class="fas fa-plus-circle me-2"></i>สร้างคำขอเบิกเงินสวัสดิการให้เจ้าหน้าที่</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('welfare.claims.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 position-relative">
                            <label class="form-label small fw-semibold">ค้นหาเจ้าหน้าที่ รพ.</label>
                            <input type="text" id="claimStaffSearchInput" class="form-control" placeholder="พิมพ์ชื่อ-สกุล / CID / กลุ่มงาน อย่างน้อย 2 ตัวอักษร..." autocomplete="off">
                            <div id="claimStaffSearchResults" class="list-group staff-search-results" style="display:none;"></div>
                            <input type="hidden" name="requester_user_id" id="claim_req_user_id">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">ชื่อ-สกุล ผู้ขอเบิก <span class="text-danger">*</span></label>
                            <input type="text" name="requester_name" id="claim_req_name" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">เลขบัตรประชาชน 13 หลัก (MOPH Alert)</label>
                            <input type="text" name="requester_cid" id="claim_req_cid" class="form-control" maxlength="20">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold">ตำแหน่ง</label>
                            <input type="text" name="requester_position" id="claim_req_pos" class="form-control">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold">กลุ่มงาน / แผนก</label>
                            <input type="text" name="requester_department" id="claim_req_dept" class="form-control">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold">เบอร์โทรศัพท์</label>
                            <input type="text" name="requester_phone" id="claim_req_phone" class="form-control">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold">ประเภทสวัสดิการที่เบิก</label>
                            <select name="category_id" class="form-select">
                                <option value="">-- เลือกประเภท --</option>
                                @foreach($claimCategories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label small fw-semibold">จำนวนเงินขอเบิก (บาท) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="1" name="requested_amount" class="form-control fw-bold" required>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label small fw-semibold">วันที่ยื่นขอเบิก <span class="text-danger">*</span></label>
                            <input type="text" name="claim_date" id="create_claim_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">บัญชีรับ-จ่ายสวัสดิการ</label>
                            <select name="account_id" class="form-select">
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" {{ $acc->is_default ? 'selected' : '' }}>{{ $acc->account_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">รายละเอียด / เหตุผลการขอเบิก <span class="text-danger">*</span></label>
                            <textarea name="purpose" rows="2" class="form-control" required placeholder="เช่น เบิกค่าเยี่ยมไข้ผู้ป่วยใน / เบิกค่าสวัสดิการคลอดบุตร / พวงหรีดช่วยงานฌาปนกิจ"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn text-white px-4" style="background:#0f766e;">บันทึกคำขอเบิก</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 2: อนุมัติคำขอเบิก --}}
<div class="modal fade" id="approveClaimModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-success"><i class="fas fa-check-circle me-2"></i>อนุมัติคำขอเบิก <span id="approveClaimNo"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="approveClaimForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="alert alert-light border small mb-3">
                        ผู้ขอเบิก: <strong id="approveClaimRequester"></strong> · ยอดขอเบิก: <strong id="approveClaimReqAmt"></strong> บาท
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">ยอดอนุมัติจริง (บาท) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="1" name="approved_amount" id="approve_claim_amount" class="form-control fw-bold text-success" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">สมุดบัญชีรับ-จ่าย <span class="text-danger">*</span></label>
                            <select name="account_id" id="approve_claim_account" class="form-select" required>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->account_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">หมายเหตุการอนุมัติ</label>
                            <input type="text" name="approval_note" class="form-control" placeholder="เช่น ผอ.อนุมัติตามสิทธิ์สวัสดิการ">
                        </div>
                        <div class="col-12">
                            <div class="p-3 bg-light rounded-3 border">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="approve_claim_pay_now" name="pay_now" value="1" checked onchange="toggleClaimPayBox()">
                                    <label class="form-check-label fw-bold small" for="approve_claim_pay_now">จ่ายเงินทันทีและลงรายจ่ายในสมุดบัญชีรับ-จ่ายอัตโนมัติ</label>
                                </div>
                                <div class="row g-2" id="claimPayDateBox">
                                    <div class="col-5">
                                        <label class="form-label small mb-1">วันที่จ่ายเงิน</label>
                                        <input type="text" name="paid_date" id="approve_claim_paid_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
                                    </div>
                                    <div class="col-3">
                                        <label class="form-label small mb-1">เวลา</label>
                                        <input type="time" name="paid_time" class="form-control form-control-sm px-1" value="{{ date('H:i') }}">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small mb-1">เลขที่อ้างอิง</label>
                                        <input type="text" name="ref_no" class="form-control form-control-sm">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-success px-4">ยืนยันอนุมัติ</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 3: จ่ายเงินคำขอเบิก --}}
<div class="modal fade" id="payClaimModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-primary"><i class="fas fa-book-medical me-2"></i>ลงรายจ่ายเข้าสมุดบัญชีรับ-จ่าย <span id="payClaimNo"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="payClaimForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="alert alert-info border-0 small mb-3">
                        ผู้ขอเบิก: <strong id="payClaimRequester"></strong> · ยอดจ่ายลงสมุดบัญชี: <strong id="payClaimAmount"></strong> บาท
                    </div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">สมุดบัญชีรับ-จ่าย</label>
                            <select name="account_id" id="pay_claim_account" class="form-select" required>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->account_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">วันที่จ่ายเงิน</label>
                            <input type="text" name="paid_date" id="pay_claim_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">เวลาที่จ่ายเงิน</label>
                            <input type="time" name="paid_time" class="form-control" value="{{ date('H:i') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">เลขที่อ้างอิง / ใบสำคัญ</label>
                            <input type="text" name="ref_no" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary px-4">ยืนยันลงรายจ่ายเข้าสมุดบัญชี</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 4: ไม่อนุมัติ --}}
<div class="modal fade" id="rejectClaimModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-danger">ไม่อนุมัติคำขอเบิก <span id="rejectClaimNo"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="rejectClaimForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <label class="form-label small fw-semibold">เหตุผลที่ไม่อนุมัติ <span class="text-danger">*</span></label>
                    <textarea name="approval_note" rows="3" class="form-control" required></textarea>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ปิด</button>
                    <button type="submit" class="btn btn-danger px-4">ยืนยันไม่อนุมัติ</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 5: ยกเลิก --}}
<div class="modal fade" id="cancelClaimModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-secondary">ยกเลิกคำขอเบิก <span id="cancelClaimNo"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="cancelClaimForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <label class="form-label small fw-semibold">เหตุผลที่ยกเลิก <span class="text-danger">*</span></label>
                    <textarea name="cancelled_reason" rows="2" class="form-control" required></textarea>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ปิด</button>
                    <button type="submit" class="btn btn-secondary px-4">ยืนยันยกเลิก</button>
                </div>
            </form>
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
@include('smartdata.welfare.partials._flatpickr_thai')
<script>
let clStartPicker, clEndPicker, clCreatePicker, clApprovePaidPicker, clPayPicker;
const fmtB = n => Number(n || 0).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

function openCreateClaimModal() {
    document.querySelector('#createClaimModal form').reset();
    document.getElementById('claim_req_user_id').value = '';
    if (clCreatePicker) clCreatePicker.setDate(new Date(), true);
    new bootstrap.Modal(document.getElementById('createClaimModal')).show();
}
function toggleClaimPayBox() {
    document.getElementById('claimPayDateBox').style.display = document.getElementById('approve_claim_pay_now').checked ? '' : 'none';
}
function openApproveClaimModal(c) {
    document.getElementById('approveClaimForm').action = `{{ route('welfare.claims.approve', ':id') }}`.replace(':id', c.id);
    document.getElementById('approveClaimNo').textContent = c.claim_no;
    document.getElementById('approveClaimRequester').textContent = c.requester_name;
    document.getElementById('approveClaimReqAmt').textContent = fmtB(c.requested_amount);
    document.getElementById('approve_claim_amount').value = c.requested_amount;
    if (c.account_id) document.getElementById('approve_claim_account').value = c.account_id;
    document.getElementById('approve_claim_pay_now').checked = true;
    toggleClaimPayBox();
    if (clApprovePaidPicker) clApprovePaidPicker.setDate(new Date(), true);
    new bootstrap.Modal(document.getElementById('approveClaimModal')).show();
}
function openPayClaimModal(c) {
    document.getElementById('payClaimForm').action = `{{ route('welfare.claims.pay', ':id') }}`.replace(':id', c.id);
    document.getElementById('payClaimNo').textContent = c.claim_no;
    document.getElementById('payClaimRequester').textContent = c.requester_name;
    document.getElementById('payClaimAmount').textContent = fmtB(c.approved_amount);
    if (c.account_id) document.getElementById('pay_claim_account').value = c.account_id;
    if (clPayPicker) clPayPicker.setDate(new Date(), true);
    new bootstrap.Modal(document.getElementById('payClaimModal')).show();
}
function openRejectClaimModal(c) {
    document.getElementById('rejectClaimForm').action = `{{ route('welfare.claims.reject', ':id') }}`.replace(':id', c.id);
    document.getElementById('rejectClaimNo').textContent = c.claim_no;
    new bootstrap.Modal(document.getElementById('rejectClaimModal')).show();
}
function openCancelClaimModal(c) {
    document.getElementById('cancelClaimForm').action = `{{ route('welfare.claims.cancel', ':id') }}`.replace(':id', c.id);
    document.getElementById('cancelClaimNo').textContent = c.claim_no;
    new bootstrap.Modal(document.getElementById('cancelClaimModal')).show();
}

$(document).ready(function() {
    clStartPicker = makeWelfareThaiPicker('#start_date');
    clEndPicker = makeWelfareThaiPicker('#end_date');
    clCreatePicker = makeWelfareThaiPicker('#create_claim_date');
    clApprovePaidPicker = makeWelfareThaiPicker('#approve_claim_paid_date');
    clPayPicker = makeWelfareThaiPicker('#pay_claim_date');

    $('select[name="budget_year"]').on('change', function() {
        const y = parseInt($(this).val(), 10);
        if (!isNaN(y)) {
            if (clStartPicker) clStartPicker.setDate((y - 544) + '-10-01', true);
            if (clEndPicker) clEndPicker.setDate((y - 543) + '-09-30', true);
        }
    });

    const input = document.getElementById('claimStaffSearchInput');
    const box = document.getElementById('claimStaffSearchResults');
    let timer = null;
    if (input && box) {
        input.addEventListener('input', function() {
            clearTimeout(timer);
            const q = this.value.trim();
            if (q.length < 2) { box.style.display = 'none'; return; }
            timer = setTimeout(() => {
                fetch(`{{ route('welfare.loans.search_staff') }}?q=${encodeURIComponent(q)}`)
                    .then(r => r.json())
                    .then(rows => {
                        box.innerHTML = '';
                        if (!rows.length) { box.style.display = 'none'; return; }
                        rows.forEach(item => {
                            const b = document.createElement('button');
                            b.type = 'button';
                            b.className = 'list-group-item list-group-item-action text-start';
                            b.innerHTML = `<div class="fw-semibold">${item.name}</div><div class="text-muted small">${item.position || '-'} · ${item.department || '-'}</div>`;
                            b.onclick = () => {
                                document.getElementById('claim_req_user_id').value = item.user_id || '';
                                document.getElementById('claim_req_name').value = item.name || '';
                                document.getElementById('claim_req_cid').value = item.cid || '';
                                document.getElementById('claim_req_pos').value = item.position || '';
                                document.getElementById('claim_req_dept').value = item.department || '';
                                document.getElementById('claim_req_phone').value = item.phone || '';
                                input.value = item.name || '';
                                box.style.display = 'none';
                            };
                            box.appendChild(b);
                        });
                        box.style.display = 'block';
                    }).catch(() => { box.style.display = 'none'; });
            }, 250);
        });
        document.addEventListener('click', e => { if (!input.contains(e.target) && !box.contains(e.target)) box.style.display = 'none'; });
    }

    $('#tableWelfareClaims').DataTable({
        dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-2"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
        buttons: [{
            extend: 'excelHtml5',
            text: '<i class="fa-solid fa-file-excel"></i> Excel',
            className: 'btn btn-success',
            title: 'ทะเบียนเบิกสวัสดิการ_ปีงบ_{{ $budget_year }}'
        }],
        order: [[0, 'desc']],
        language: {
            search: "ค้นหา:",
            lengthMenu: "แสดง _MENU_ รายการ",
            info: "แสดง _START_ ถึง _END_ จาก _TOTAL_ รายการ",
            infoEmpty: "ไม่มีรายการ",
            zeroRecords: "ไม่พบข้อมูลที่ค้นหา",
            emptyTable: "ยังไม่มีคำขอเบิกเงินสวัสดิการในช่วงที่เลือก",
            paginate: { previous: "ก่อนหน้า", next: "ถัดไป" }
        },
        pageLength: 15
    });
});
</script>
@endpush
