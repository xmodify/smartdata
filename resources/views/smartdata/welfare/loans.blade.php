@extends('layouts.module')

@section('title', 'จัดการยืม-คืนเงินสวัสดิการ')

@push('styles')
    @include('smartdata.welfare.partials._styles')
@endpush

@section('content')
@php
    $canCreate = auth()->user()->canModule('welfare.loans', 'create');
    $canEdit   = auth()->user()->canModule('welfare.loans', 'edit');
    $canDelete = auth()->user()->canModule('welfare.loans', 'delete');
    $defaultHasInterest = ($settings['enable_interest'] ?? '0') === '1';
    $defaultIntType     = $settings['interest_type'] ?? 'flat_per_month';
    $defaultIntRate     = (float) ($settings['default_interest_rate'] ?? 0);
    $defaultInst        = (int) ($settings['default_installments'] ?? 1);
    $maxInst            = (int) ($settings['max_installments'] ?? 12);
    $dueDay             = (int) ($settings['installment_due_day'] ?? 25);
    $suggestedFirstDue  = \App\Models\WelfareLoan::suggestFirstDueDate(now()->toDateString(), $dueDay);
    // บังคับเลือกแผนเงินยืม: ซ่อนตัวเลือก "กำหนดเอง"
    $requirePlan        = ($settings['require_loan_plan'] ?? '0') === '1' && !empty($loanPlans);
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

    {{-- Header & Filter --}}
    <div class="welfare-header-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="fw-bold mb-1 text-dark">
                    <i class="fas fa-money-check-dollar me-2" style="color:#0f766e;"></i>จัดการยืม-คืนเงินสวัสดิการเจ้าหน้าที่
                </h5>
                <div class="text-muted small">
                    พิจารณาอนุมัติ/ระบุยอดอนุมัติจริง จ่ายเงินลงสมุดบัญชีอัตโนมัติ รับคืนเป็นงวด พิมพ์ใบยืม และส่งแจ้งเตือน MOPH Alert
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @include('smartdata.welfare.partials._notification_bell')
                <a href="{{ route('welfare.loans.due_print') }}" target="_blank" rel="noopener"
                   class="btn btn-sm btn-outline-secondary fw-semibold px-3" style="border-radius:9px;">
                    <i class="fas fa-print me-1"></i> พิมพ์รายชื่อหักเงิน
                </a>
                @if($canCreate)
                    <button type="button" class="btn btn-sm text-white fw-semibold px-3 shadow-sm"
                            style="background:#0f766e; border-radius:9px;"
                            onclick="openCreateLoanModal()">
                        <i class="fas fa-plus-circle me-1"></i> สร้างคำขอยืมแทน จนท.
                    </button>
                @endif
            </div>
        </div>

        <hr class="my-3 opacity-25">

        <form action="{{ route('welfare.loans') }}" method="GET" class="welfare-filter-controls m-0">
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
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small fw-semibold">รอพิจารณา</div>
                        <div class="fs-4 fw-bold text-warning mt-1">{{ $stats['pending'] }} <span class="fs-6 fw-normal text-muted">คำขอ</span></div>
                        @if($stats['approved'] > 0)
                            <div class="text-info small">อนุมัติแล้วรอจ่าย {{ $stats['approved'] }}</div>
                        @endif
                    </div>
                    <div class="welfare-kpi-icon bg-warning bg-opacity-10 text-warning"><i class="fas fa-hourglass-half"></i></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small fw-semibold">กำลังยืม / ค้างรับ</div>
                        <div class="fs-4 fw-bold text-primary mt-1">{{ number_format($stats['active_remaining'], 2) }}</div>
                        <div class="text-muted small">{{ $stats['active_count'] }} สัญญาที่ยังไม่ปิดยอด</div>
                    </div>
                    <div class="welfare-kpi-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-hand-holding-dollar"></i></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small fw-semibold">เกินกำหนดคืน</div>
                        <div class="fs-4 fw-bold text-danger mt-1">{{ $stats['overdue'] }} <span class="fs-6 fw-normal text-muted">สัญญา</span></div>
                        <div class="text-muted small">ควรส่งแจ้งเตือนติดตาม</div>
                    </div>
                    <div class="welfare-kpi-icon bg-danger bg-opacity-10 text-danger"><i class="fas fa-triangle-exclamation"></i></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small fw-semibold">คืนครบแล้ว</div>
                        <div class="fs-4 fw-bold text-success mt-1">{{ $stats['returned'] }} <span class="fs-6 fw-normal text-muted">สัญญา</span></div>
                        @if($stats['rejected'] > 0)
                            <div class="text-muted small">ไม่อนุมัติ {{ $stats['rejected'] }}</div>
                        @endif
                    </div>
                    <div class="welfare-kpi-icon bg-success bg-opacity-10 text-success"><i class="fas fa-circle-check"></i></div>
                </div>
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
                'approved' => ['label' => 'อนุมัติแล้วรอจ่าย (' . $stats['approved'] . ')', 'icon' => 'fa-check'],
                'active'   => ['label' => 'กำลังยืม (' . $stats['active_count'] . ')', 'icon' => 'fa-money-bill-transfer'],
                'overdue'  => ['label' => 'เกินกำหนด (' . $stats['overdue'] . ')', 'icon' => 'fa-exclamation-circle'],
                'returned' => ['label' => 'คืนครบแล้ว (' . $stats['returned'] . ')', 'icon' => 'fa-check-double'],
                'rejected' => ['label' => 'ไม่อนุมัติ', 'icon' => 'fa-times-circle'],
            ];
        @endphp
        @foreach($chips as $key => $chip)
            <a href="{{ route('welfare.loans', array_merge($baseParams, ['status' => $key])) }}"
               class="welfare-chip {{ $status_filter === $key ? 'active' : '' }}">
                <i class="fas {{ $chip['icon'] }}"></i> {{ $chip['label'] }}
            </a>
        @endforeach
    </div>

    {{-- Loans Table --}}
    <div class="card border-0 shadow-sm" style="border-radius:16px;">
        <div class="card-body p-3 p-md-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="tableWelfareLoans" style="width:100%">
                    <thead>
                        <tr>
                            <th>เลขที่ / วันที่ยื่น</th>
                            <th>ผู้ยืม / แผนก</th>
                            <th class="text-end">ขอยืม / อนุมัติ</th>
                            <th class="text-end">รวมต้องคืน / ค้างชำระ</th>
                            <th>งวดถัดไป / ครบกำหนด</th>
                            <th class="text-center">สถานะ</th>
                            <th class="text-center" style="min-width:210px;">ดำเนินการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($loans as $loan)
                            @php
                                $remaining = $loan->remainingBalance();
                                $instRows = $loan->installmentRows;
                                $paidInstCount = $instRows->whereIn('status', ['paid', 'closed'])->count();
                                $nextInst = $loan->nextUnpaidInstallment();
                                $unmaturedInt = $loan->unmaturedInterest();
                                $maxIntDiscount = max(0.0, round((float) $loan->interest_amount - (float) $loan->interest_discount, 2));

                                $scheduleRows = $instRows->map(fn($r) => [
                                    'no'        => $r->installment_no,
                                    'due_thai'  => $r->due_date ? DateThai($r->due_date->format('Y-m-d')) : '-',
                                    'principal' => (float) $r->principal_due,
                                    'interest'  => (float) $r->interest_due,
                                    'total'     => (float) $r->total_due,
                                    'paid'      => (float) $r->paid_amount,
                                    'remain'    => $r->remainingAmount(),
                                    'status'    => $r->statusLabel(),
                                    'badge'     => $r->statusBadgeClass(),
                                ])->values();

                                // รายการรับคืนล่าสุด (transactions เรียงล่าสุดก่อนจาก controller) ใช้กับปุ่มยกเลิกการรับคืน
                                $lastRepayTx = $loan->transactions->where('tx_type', 'income')->sortByDesc('id')->first();
                                $loanPayload = [
                                    'id'                 => $loan->id,
                                    'loan_no'            => $loan->loan_no,
                                    'account_id'         => $loan->account_id,
                                    'borrower_name'      => $loan->borrower_name,
                                    'borrower_position'  => $loan->borrower_position,
                                    'borrower_department'=> $loan->borrower_department,
                                    'requested_amount'   => (float) $loan->requested_amount,
                                    'approved_amount'    => $loan->approved_amount !== null ? (float) $loan->approved_amount : (float) $loan->requested_amount,
                                    'has_interest'       => (bool) $loan->has_interest,
                                    'interest_type'      => $loan->interest_type,
                                    'interest_rate'      => (float) $loan->interest_rate,
                                    'installments'       => (int) $loan->installments,
                                    'interest_amount'    => (float) $loan->interest_amount,
                                    'total_payable'      => $loan->effectiveTotalPayable(),
                                    'installment_amount' => (float) $loan->installment_amount,
                                    'returned_amount'    => (float) $loan->returned_amount,
                                    'remaining'          => $remaining,
                                    'unmatured_interest' => $unmaturedInt,
                                    'max_int_discount'   => $maxIntDiscount,
                                    'next_inst_no'       => $nextInst?->installment_no,
                                    'next_inst_remain'   => $nextInst ? $nextInst->remainingAmount() : (float) $loan->installment_amount,
                                    'next_inst_due'      => $nextInst?->due_date ? DateThai($nextInst->due_date->format('Y-m-d')) : null,
                                    'first_due_date'     => $loan->first_due_date?->format('Y-m-d'),
                                    'due_date'           => $loan->due_date?->format('Y-m-d'),
                                    'purpose'            => $loan->purpose,
                                    'closed_early'       => (bool) $loan->closed_early,
                                    'status'             => $loan->status,
                                    'borrower_phone'     => $loan->borrower_phone,
                                    'guarantor_name'     => $loan->guarantor_name,
                                    'guarantor_position' => $loan->guarantor_position,
                                    'loan_date'          => $loan->loan_date?->format('Y-m-d'),
                                    'repayment_note'     => $loan->repayment_note,
                                    'note'               => $loan->note,
                                    'last_repay_amount'  => $lastRepayTx ? (float) $lastRepayTx->amount : null,
                                    'last_repay_date'    => $lastRepayTx?->tx_date ? DateThai($lastRepayTx->tx_date->format('Y-m-d')) : null,
                                    'last_repay_title'   => $lastRepayTx?->title,
                                ];
                            @endphp
                            <tr class="{{ $loan->isOverdue() ? 'overdue-row' : '' }}">
                                <td data-order="{{ $loan->loan_date->format('Y-m-d') }}-{{ $loan->id }}">
                                    <div class="fw-bold" style="color:#0f766e;">{{ $loan->loan_no }}</div>
                                    <div class="text-muted small">{{ DateThai($loan->loan_date->format('Y-m-d')) }}</div>
                                    @if($loan->requested_by_self)
                                        <span class="badge bg-light text-secondary border" style="font-size:0.68rem;">ผู้ยืมยื่นเอง</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $loan->borrower_name }}</div>
                                    <div class="text-muted small">
                                        {{ $loan->borrower_position ?: '' }}
                                        {{ $loan->borrower_department ? ' · ' . $loan->borrower_department : '' }}
                                    </div>
                                    <div class="text-muted text-truncate" style="max-width:240px; font-size:0.76rem;" title="{{ $loan->purpose }}">
                                        เหตุผล: {{ $loan->purpose }}
                                    </div>
                                </td>
                                <td class="text-end">
                                    <div class="small text-muted">ขอ: {{ number_format((float)$loan->requested_amount, 2) }}</div>
                                    @if($loan->approved_amount !== null)
                                        <div class="fw-bold text-dark">อนุมัติ: {{ number_format((float)$loan->approved_amount, 2) }}</div>
                                    @else
                                        <div class="small text-muted">อนุมัติ: -</div>
                                    @endif
                                    @if($loan->has_interest)
                                        <div class="text-info" style="font-size:0.72rem;">
                                            {{ $loan->interestSummary() }} ({{ $loan->installments }} งวด)
                                        </div>
                                    @else
                                        <div class="text-muted" style="font-size:0.72rem;">ปลอดดอกเบี้ย ({{ $loan->installments }} งวด)</div>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="fw-semibold">{{ number_format($loan->effectiveTotalPayable(), 2) }}</div>
                                    @if(in_array($loan->status, ['borrowed', 'partial'], true))
                                        <div class="fw-bold {{ $loan->isOverdue() ? 'text-danger' : 'text-primary' }} small">
                                            ค้าง {{ number_format($remaining, 2) }}
                                        </div>
                                        @if((float)$loan->returned_amount > 0)
                                            <div class="text-success" style="font-size:0.72rem;">คืนแล้ว {{ number_format((float)$loan->returned_amount, 2) }}</div>
                                        @endif
                                    @elseif($loan->status === 'returned')
                                        <div class="text-success small fw-semibold">คืนครบแล้ว</div>
                                    @endif
                                </td>
                                <td>
                                    @if($nextInst)
                                        <div class="small fw-semibold {{ $nextInst->isOverdue() ? 'text-danger' : 'text-dark' }}">
                                            งวด {{ $nextInst->installment_no }}/{{ $loan->installments }}: {{ DateThai($nextInst->due_date->format('Y-m-d')) }}
                                        </div>
                                        <div class="text-muted" style="font-size:0.74rem;">
                                            ค่างวด {{ number_format($nextInst->remainingAmount(), 2) }} บ.
                                        </div>
                                    @elseif($loan->due_date)
                                        <div class="{{ $loan->isOverdue() ? 'text-danger fw-bold' : '' }}">
                                            {{ DateThai($loan->due_date->format('Y-m-d')) }}
                                        </div>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                    @if($loan->disbursed_date)
                                        <div class="text-muted" style="font-size:0.72rem;">จ่าย: {{ DateThai($loan->disbursed_date->format('Y-m-d')) }}</div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @php $hasDisburseTx = $loan->transactions->where('tx_type', 'expense')->isNotEmpty(); @endphp
                                    <span class="badge {{ $loan->statusBadgeClass() }} px-2.5 py-1.5" style="border-radius:8px; font-size:0.75rem;">
                                        {{ $loan->statusLabel() }}
                                    </span>
                                    @php $intStatus = $loan->interestTransferStatus(); @endphp
                                    @if($intStatus)
                                        <div class="mt-1"><span class="badge border {{ $intStatus['class'] }}" style="font-size:0.68rem;"><i class="fas fa-right-left me-1"></i>{{ $intStatus['label'] }}</span></div>
                                    @endif
                                    <div class="mt-1">
                                        @if($hasDisburseTx)
                                            <a href="{{ route('welfare.loan_book') }}" class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 text-decoration-none" style="font-size:0.68rem;">
                                                <i class="fas fa-check-circle me-1"></i>ลงสมุดบัญชีแล้ว
                                            </a>
                                        @elseif(in_array($loan->status, ['pending', 'approved'], true))
                                            <span class="badge bg-light text-muted border" style="font-size:0.68rem;">ยังไม่ลงสมุดบัญชี</span>
                                        @endif
                                    </div>
                                    @if($loan->status === 'rejected' && $loan->approval_note)
                                        <div class="text-danger mt-1" style="font-size:0.7rem;" title="{{ $loan->approval_note }}">
                                            {{ \Illuminate\Support\Str::limit($loan->approval_note, 28) }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex flex-wrap justify-content-center gap-1">
                                        <a href="{{ route('welfare.loans.print', $loan->id) }}" target="_blank"
                                           class="btn btn-outline-secondary btn-sm py-0.5 px-2" title="พิมพ์ใบยืม A4">
                                            <i class="fas fa-print"></i>
                                        </a>

                                        @if($instRows->isNotEmpty())
                                            <button type="button" class="btn btn-outline-info btn-sm py-0.5 px-2"
                                                    onclick='openOfficerScheduleModal(@json($loan->loan_no), @json($loan->borrower_name), @json($scheduleRows))'
                                                    title="ดูตารางงวดผ่อนชำระ">
                                                <i class="fas fa-calendar-check me-1"></i>งวด {{ $paidInstCount }}/{{ $instRows->count() }}
                                            </button>
                                        @endif

                                        @if($canEdit && $loan->status === 'pending')
                                            <button type="button" class="btn btn-success btn-sm py-0.5 px-2"
                                                    onclick='openApproveModal(@json($loanPayload))' title="อนุมัติ / กำหนดงวดและดอกเบี้ย">
                                                <i class="fas fa-check me-1"></i>อนุมัติ/กำหนดงวด
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm py-0.5 px-2"
                                                    onclick='openRejectModal(@json($loanPayload))' title="ไม่อนุมัติ">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        @endif

                                        @if($canEdit && $loan->status === 'approved')
                                            <button type="button" class="btn btn-primary btn-sm py-0.5 px-2"
                                                    onclick='openDisburseModal(@json($loanPayload))' title="สร้างรายการรายจ่ายเข้าสมุดบัญชีเงินยืมจากคำขอยืมนี้">
                                                <i class="fas fa-book-medical me-1"></i>ลงรายจ่ายเข้าสมุดบัญชี
                                            </button>
                                        @endif

                                        @if($canEdit && in_array($loan->status, ['borrowed', 'partial'], true))
                                            <button type="button" class="btn text-white btn-sm py-0.5 px-2" style="background:#0f766e;"
                                                    onclick='openRepayModal(@json($loanPayload))' title="รับชำระงวด / จ่ายเกินโปะงวดถัดไป">
                                                <i class="fas fa-rotate-left me-1"></i>รับงวด/จ่ายเกิน
                                            </button>
                                            <button type="button" class="btn btn-dark btn-sm py-0.5 px-2"
                                                    onclick='openCloseAccountModal(@json($loanPayload))' title="ปิดบัญชีเงินยืมทั้งหมด">
                                                <i class="fas fa-flag-checkered me-1"></i>ปิดบัญชี
                                            </button>
                                            <form action="{{ route('welfare.loans.remind', $loan->id) }}" method="POST" class="m-0"
                                                  onsubmit="return confirm('ส่งแจ้งเตือนในโมดูล + MOPH Alert ไปยังผู้ยืมใช่หรือไม่?');">
                                                @csrf
                                                <button type="submit" class="btn btn-outline-warning btn-sm py-0.5 px-2" title="ส่งแจ้งเตือน MOPH Alert">
                                                    <i class="fas fa-bell"></i>
                                                </button>
                                            </form>
                                        @endif

                                        @if($canEdit && $loan->status === 'approved')
                                            <button type="button" class="btn btn-outline-success btn-sm py-0.5 px-2"
                                                    onclick='openApproveModal(@json($loanPayload), true)' title="แก้ไขยอดอนุมัติ / งวด / ดอกเบี้ย (ยังไม่จ่ายเงิน)">
                                                <i class="fas fa-sliders me-1"></i>แก้เงื่อนไข
                                            </button>
                                        @endif
                                        @if($canEdit && !in_array($loan->status, ['rejected', 'cancelled'], true))
                                            <button type="button" class="btn btn-outline-primary btn-sm py-0.5 px-2"
                                                    onclick='openEditLoanModal(@json($loanPayload))' title="แก้ไขข้อมูลคำขอยืม">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                        @endif

                                        @if($canEdit && in_array($loan->status, ['partial', 'returned'], true) && ($lastRepayTx || $loan->closed_early))
                                            <button type="button" class="btn btn-outline-danger btn-sm py-0.5 px-2"
                                                    onclick='openUndoRepayModal(@json($loanPayload))'
                                                    title="{{ $loan->closed_early ? 'ยกเลิกการปิดบัญชี (กรณีบันทึกผิด)' : 'ยกเลิกการรับคืนครั้งล่าสุด (กรณีบันทึกผิด)' }}">
                                                <i class="fas fa-arrow-rotate-left"></i>
                                            </button>
                                        @endif

                                        @if($canDelete && in_array($loan->status, ['pending', 'approved', 'borrowed'], true) && (float)$loan->returned_amount <= 0)
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-0.5 px-2"
                                                    onclick='openCancelLoanModal(@json($loanPayload))' title="ยกเลิกรายการ">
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

{{-- Modal 1: ผู้รับผิดชอบสร้างคำขอยืมให้เจ้าหน้าที่ --}}
<div class="modal fade" id="createLoanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold" style="color:#0f766e;">
                    <i class="fas fa-file-circle-plus me-2"></i>สร้างคำขอยืมเงินสวัสดิการให้เจ้าหน้าที่
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('welfare.loans.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 position-relative">
                            <label class="form-label small fw-semibold">ค้นหาเจ้าหน้าที่ รพ.</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="fas fa-search" style="color:#0f766e;"></i></span>
                                <input type="text" id="staffSearchInput" class="form-control" placeholder="คลิกหรือพิมพ์ชื่อ-สกุล / เลขบัตร / กลุ่มงาน..." autocomplete="off">
                                <button type="button" class="btn btn-outline-secondary" id="staffSearchClear" style="display:none;" title="ล้างคำค้นหา"><i class="fas fa-times"></i></button>
                            </div>
                            <div id="staffSearchResults" class="list-group staff-search-results" style="display:none;"></div>
                            <input type="hidden" name="borrower_user_id" id="create_borrower_user_id">
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">ชื่อ-สกุล ผู้ยืม <span class="text-danger">*</span></label>
                            <input type="text" name="borrower_name" id="create_borrower_name" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">เลขบัตรประชาชน 13 หลัก (สำหรับ MOPH Alert & Login)</label>
                            <input type="text" name="borrower_cid" id="create_borrower_cid" class="form-control" maxlength="20" placeholder="เช่น 134xxxxxxxxxx">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold">ตำแหน่ง</label>
                            <input type="text" name="borrower_position" id="create_borrower_position" class="form-control">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold">กลุ่มงาน / แผนก</label>
                            <input type="text" name="borrower_department" id="create_borrower_department" class="form-control">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold">เบอร์โทรศัพท์</label>
                            <input type="text" name="borrower_phone" id="create_borrower_phone" class="form-control">
                        </div>

                        @if(!empty($loanPlans))
                            <div class="col-12">
                                <label class="form-label small fw-semibold">แผนเงินยืม</label>
                                <select name="loan_plan" id="create_loan_plan" class="form-select" onchange="applyLoanPlanToForm('create')" {{ $requirePlan ? 'required' : '' }}>
                                    <option value="">{{ $requirePlan ? '-- เลือกแผนเงินยืม --' : '-- กำหนดเอง --' }}</option>
                                    @foreach($loanPlans as $plan)
                                        <option value="{{ $plan['id'] }}">{{ $plan['name'] }} (ดอกเบี้ย {{ number_format($plan['interest_amount'], 2) }} บ. ชำระงวดสุดท้าย)</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold">จำนวนเงินที่ขอยืม (บาท) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="1" name="requested_amount" id="create_req_amount" class="form-control fw-bold" required oninput="updateCreateLoanPreview()">
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label small fw-semibold">จำนวนงวดส่งคืน (1-{{ $maxInst }})</label>
                            <input type="number" min="1" max="{{ $maxInst }}" name="installments" id="create_installments" class="form-control" value="{{ $defaultInst }}" oninput="updateCreateLoanPreview()">
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label small fw-semibold">บัญชีที่เบิกจ่าย</label>
                            <select name="account_id" class="form-select">
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" {{ $acc->is_default ? 'selected' : '' }}>{{ $acc->account_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12">
                            <div class="interest-preview-box small" id="createLoanPreview">
                                <div class="d-flex flex-wrap justify-content-between gap-2">
                                    <span>เงื่อนไขดอกเบี้ยระบบ: <strong>{{ $defaultHasInterest ? \App\Models\WelfareLoan::interestTypeLabel($defaultIntType) . ' ' . number_format($defaultIntRate, 2) . '%' : 'ปลอดดอกเบี้ย (0%)' }}</strong></span>
                                    <span>รวมต้องคืนโดยประมาณ: <strong class="text-dark" id="createPreviewTotal">0.00</strong> บาท (<span id="createPreviewInst">0.00</span> บาท/งวด)</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-md-4">
                            <label class="form-label small fw-semibold">วันที่ยื่นคำขอ <span class="text-danger">*</span></label>
                            <input type="text" name="loan_date" id="create_loan_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label small fw-semibold">วันกำหนดส่งคืน</label>
                            <input type="text" name="due_date" id="create_due_date" class="form-control" placeholder="เลือกวันครบกำหนด">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold">วิธีส่งคืน</label>
                            <input type="text" name="repayment_note" class="form-control" placeholder="เช่น คืนครั้งเดียว / หักเงินเดือน">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">วัตถุประสงค์ / เหตุผลการยืม <span class="text-danger">*</span></label>
                            <textarea name="purpose" rows="2" class="form-control" required placeholder="ระบุเหตุผลความจำเป็นในการยืมเงินสวัสดิการ"></textarea>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">ผู้ค้ำประกัน (ถ้ามี)</label>
                            <input type="text" name="guarantor_name" class="form-control" placeholder="ไม่บังคับ">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">ตำแหน่งผู้ค้ำประกัน (ถ้ามี)</label>
                            <input type="text" name="guarantor_position" class="form-control" placeholder="ไม่บังคับ">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn text-white px-4" style="background:#0f766e;">
                        <i class="fas fa-save me-1"></i> บันทึกคำขอยืม
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 2: อนุมัติคำขอยืม (ระบุยอดอนุมัติจริง + ปรับดอกเบี้ย/งวด + จ่ายเงินทันทีได้) --}}
<div class="modal fade" id="approveLoanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-success">
                    <i class="fas fa-check-circle me-2"></i><span id="approveModalTitle">พิจารณาอนุมัติคำขอยืม</span> <span id="approveLoanNo"></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="approveLoanForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="alert alert-light border small mb-3">
                        ผู้ยืม: <strong id="approveBorrowerName"></strong> · ยอดที่ขอยืม: <strong id="approveRequestedText"></strong> บาท
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">จำนวนเงินที่อนุมัติจริง (บาท) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="1" name="approved_amount" id="approve_amount" class="form-control fw-bold text-success" required oninput="updateApprovePreview()">
                            <div class="form-text">ระบุยอดตามที่ ผอ. อนุมัติจริง (น้อยกว่าหรือเท่ากับยอดที่ขอยืมได้)</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">บัญชีธนาคารที่จ่ายเงิน <span class="text-danger">*</span></label>
                            <select name="account_id" id="approve_account_id" class="form-select" required>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->account_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if(!empty($loanPlans))
                            <div class="col-12">
                                <label class="form-label small fw-semibold">แผนเงินยืม</label>
                                <select name="loan_plan" id="approve_loan_plan" class="form-select" onchange="applyLoanPlanToForm('approve')" {{ $requirePlan ? 'required' : '' }}>
                                    <option value="">{{ $requirePlan ? '-- เลือกแผนเงินยืม --' : '-- กำหนดเงื่อนไขเอง --' }}</option>
                                    @foreach($loanPlans as $plan)
                                        <option value="{{ $plan['id'] }}">{{ $plan['name'] }} (ดอกเบี้ย {{ number_format($plan['interest_amount'], 2) }} บ. ชำระงวดสุดท้าย)</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="approve_has_interest" name="has_interest" value="1" onchange="toggleApproveInterestFields(); updateApprovePreview();">
                                <label class="form-check-label fw-semibold small" for="approve_has_interest">คิดดอกเบี้ยสำหรับสัญญานี้</label>
                            </div>
                        </div>

                        <div class="col-12 col-md-5 approve-interest-field">
                            <label class="form-label small fw-semibold">รูปแบบดอกเบี้ย</label>
                            <select name="interest_type" id="approve_interest_type" class="form-select" onchange="updateApprovePreview()">
                                <option value="flat_per_month">ร้อยละต่อเดือน (Flat Rate)</option>
                                <option value="flat_per_year">ร้อยละต่อปี (Flat Rate)</option>
                                <option value="flat_fixed">ร้อยละคงที่ต่อสัญญา</option>
                                <option value="fixed_amount_last">ดอกเบี้ยคงที่ (บาท) ชำระงวดสุดท้าย</option>
                                <option value="fixed_amount_even">ดอกเบี้ยคงที่ (บาท) เฉลี่ยทุกงวด</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3 approve-interest-field approve-rate-field">
                            <label class="form-label small fw-semibold">อัตราดอกเบี้ย (%)</label>
                            <input type="number" step="0.01" min="0" max="100" name="interest_rate" id="approve_interest_rate" class="form-control" oninput="updateApprovePreview()">
                        </div>
                        <div class="col-6 col-md-3 approve-interest-field approve-fixed-field">
                            <label class="form-label small fw-semibold">ดอกเบี้ย (บาท)</label>
                            <input type="number" step="0.01" min="0" name="interest_fixed_amount" id="approve_interest_fixed" class="form-control" oninput="updateApprovePreview()">
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label small fw-semibold">จำนวนงวดส่งคืน <span class="text-danger">*</span></label>
                            <input type="number" min="1" max="60" name="installments" id="approve_installments" class="form-control" value="1" required oninput="updateApprovePreview()">
                        </div>

                        <div class="col-12">
                            <div class="interest-preview-box small">
                                <div class="row text-center g-2">
                                    <div class="col-4">
                                        <div class="text-muted">ดอกเบี้ยรวม</div>
                                        <div class="fw-bold text-dark" id="approvePreviewInterest">0.00 บาท</div>
                                    </div>
                                    <div class="col-4">
                                        <div class="text-muted">ยอดต้องคืนทั้งหมด</div>
                                        <div class="fw-bold" style="color:#0f766e;" id="approvePreviewTotal">0.00 บาท</div>
                                    </div>
                                    <div class="col-4">
                                        <div class="text-muted">ค่างวดโดยประมาณ</div>
                                        <div class="fw-bold text-primary" id="approvePreviewInst">0.00 บาท/งวด</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">วันครบกำหนดชำระงวดแรก <span class="text-danger">*</span></label>
                            <input type="text" name="first_due_date" id="approve_first_due_date" class="form-control" value="{{ $suggestedFirstDue }}">
                            <div class="form-text">ระบบจะสร้างตารางงวดรายเดือนทุกวันที่ {{ $dueDay === 31 ? 'สิ้นเดือน' : $dueDay }} อัตโนมัติ</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">หมายเหตุการอนุมัติ</label>
                            <input type="text" name="approval_note" class="form-control" placeholder="เช่น ผอ.อนุมัติตามเสนอ">
                        </div>

                        <div class="col-12">
                            <div class="p-3 bg-light rounded-3 border">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="approve_disburse_now" name="disburse_now" value="1" checked onchange="toggleDisburseDateBox()">
                                    <label class="form-check-label fw-bold small text-dark" for="approve_disburse_now">
                                        จ่ายเงินทันทีและบันทึกรายจ่ายลงสมุดบัญชีอัตโนมัติ
                                    </label>
                                </div>
                                <div class="row g-2" id="approveDisburseBox">
                                    <div class="col-5">
                                        <label class="form-label small mb-1">วันที่จ่ายเงิน</label>
                                        <input type="text" name="disbursed_date" id="approve_disbursed_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
                                    </div>
                                    <div class="col-3">
                                        <label class="form-label small mb-1">เวลา</label>
                                        <input type="time" name="disbursed_time" class="form-control form-control-sm px-1" value="{{ date('H:i') }}">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small mb-1">เลขที่อ้างอิง/สลิป</label>
                                        <input type="text" name="ref_no" class="form-control form-control-sm" placeholder="(ถ้ามี)">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-success px-4">
                        <i class="fas fa-check me-1"></i> ยืนยันอนุมัติ
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 3: จ่ายเงิน (สำหรับรายการที่อนุมัติรอจ่าย) --}}
<div class="modal fade" id="disburseLoanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-primary">
                    <i class="fas fa-book-medical me-2"></i>ลงรายจ่ายเข้าสมุดบัญชีเงินยืม <span id="disburseLoanNo"></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="disburseLoanForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="alert alert-info border-0 small mb-3">
                        ผู้ยืม: <strong id="disburseBorrowerName"></strong><br>
                        ยอดจ่ายตามอนุมัติ: <strong id="disburseAmountText"></strong> บาท (จะถูกบันทึกเป็นรายจ่ายในสมุดบัญชีเงินยืมอัตโนมัติ)
                    </div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">บัญชีเงินยืมที่เบิกจ่าย</label>
                            <select name="account_id" id="disburse_account_id" class="form-select" required>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->account_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">วันที่จ่ายเงิน <span class="text-danger">*</span></label>
                            <input type="text" name="disbursed_date" id="disburse_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-3">
                            <label class="form-label small fw-semibold">เวลา</label>
                            <input type="time" name="disbursed_time" class="form-control px-1" value="{{ date('H:i') }}">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">กำหนดส่งคืน</label>
                            <input type="text" name="due_date" id="disburse_due_date" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">เลขที่อ้างอิง/สลิป</label>
                            <input type="text" name="ref_no" class="form-control" placeholder="(ถ้ามี)">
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

{{-- Modal 4: บันทึกรับคืนเงิน --}}
<div class="modal fade" id="repayLoanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold" style="color:#0f766e;">
                    <i class="fas fa-rotate-left me-2"></i>บันทึกรับคืนเงินยืม <span id="repayLoanNo"></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="repayLoanForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-light border small mb-3">
                        ผู้ยืม: <strong id="repayBorrowerName"></strong><br>
                        <div id="repayNextInstInfo" class="text-primary fw-semibold mt-1"></div>
                        ยอดคงเหลือค้างชำระรวม: <strong class="text-danger fs-6" id="repayRemainingText"></strong> บาท
                        <div class="mt-2 d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-outline-primary btn-sm py-0.5" id="btnFillInstRepay">ชำระงวดถัดไป</button>
                            <button type="button" class="btn btn-outline-success btn-sm py-0.5" id="btnFillFullRepay">ชำระเต็มคงเหลือ</button>
                        </div>
                        <div class="text-muted mt-2" style="font-size:0.74rem;">
                            <i class="fas fa-info-circle me-1"></i>สามารถกรอกยอดมากกว่าค่างวดเพื่อ<strong>จ่ายเกิน / โปะงวดถัดไป</strong>ได้ ระบบจะตัดงวดปัจจุบันและทบไปลดงวดถัดไปอัตโนมัติ
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-sm-5">
                            <label class="form-label small fw-semibold">จำนวนเงินที่รับคืน (บาท) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="paid_amount" id="repay_paid_amount" class="form-control fw-bold text-success" required>
                        </div>
                        <div class="col-7 col-sm-4">
                            <label class="form-label small fw-semibold">วันที่รับคืน <span class="text-danger">*</span></label>
                            <input type="text" name="tx_date" id="repay_tx_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-5 col-sm-3">
                            <label class="form-label small fw-semibold">เวลา</label>
                            <input type="time" name="tx_time" class="form-control px-1" value="{{ date('H:i') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">รับเข้าบัญชีธนาคาร <span class="text-danger">*</span></label>
                            <select name="account_id" id="repay_account_id" class="form-select" required>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->account_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 repay-interest-box">
                            <label class="form-label small fw-semibold">บัญชีรับดอกเบี้ย <span class="text-muted fw-normal">(ดอกเบี้ยสะสมในสมุดเงินยืม แล้วโอนมาบัญชีนี้ หมวด "ดอกเบี้ยเงินยืมสวัสดิการ" เมื่อชำระครบ)</span></label>
                            <select name="interest_account_id" id="repay_interest_account_id" class="form-select">
                                @foreach($interestAccounts as $acc)
                                    <option value="{{ $acc->id }}">[{{ $acc->scopeLabel() }}] {{ $acc->account_name }}</option>
                                @endforeach
                            </select>
                            <div class="form-text" id="repayInterestHint"></div>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">เลขที่อ้างอิง / ใบเสร็จ</label>
                            <input type="text" name="ref_no" class="form-control" placeholder="(ถ้ามี)">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">หมายเหตุ</label>
                            <input type="text" name="note" class="form-control" placeholder="เช่น โอนเข้าบัญชี / หักเงินเดือน">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn text-white px-4" style="background:#0f766e;">
                        <i class="fas fa-check me-1"></i> บันทึกรับคืนและลงบัญชี
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 5: ไม่อนุมัติ --}}
<div class="modal fade" id="rejectLoanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-danger">
                    <i class="fas fa-times-circle me-2"></i>บันทึกไม่อนุมัติคำขอยืม <span id="rejectLoanNo"></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="rejectLoanForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <p class="small text-muted mb-2">ผู้ยืม: <strong id="rejectBorrowerName" class="text-dark"></strong></p>
                    <label class="form-label small fw-semibold">เหตุผลที่ไม่อนุมัติ <span class="text-danger">*</span></label>
                    <textarea name="approval_note" rows="3" class="form-control" required placeholder="ระบุเหตุผล (ระบบจะแจ้งให้ผู้ยืมทราบในโมดูลและ MOPH Alert)"></textarea>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ปิด</button>
                    <button type="submit" class="btn btn-danger px-4">ยืนยันไม่อนุมัติ</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 6: ยกเลิกรายการ --}}
<div class="modal fade" id="cancelLoanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-secondary">
                    <i class="fas fa-ban me-2"></i>ยกเลิกรายการยืม <span id="cancelLoanNo"></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="cancelLoanForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <p class="small text-muted mb-2">ผู้ยืม: <strong id="cancelBorrowerName" class="text-dark"></strong></p>
                    <label class="form-label small fw-semibold">เหตุผลที่ยกเลิก <span class="text-danger">*</span></label>
                    <textarea name="cancelled_reason" rows="2" class="form-control" required placeholder="ระบุเหตุผลที่ยกเลิก"></textarea>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ปิด</button>
                    <button type="submit" class="btn btn-secondary px-4">ยืนยันยกเลิก</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal: แก้ไขข้อมูลคำขอยืม (ช่องที่แก้ได้ขึ้นกับสถานะ) --}}
<div class="modal fade" id="editLoanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-primary"><i class="fas fa-pen me-2"></i>แก้ไขคำขอยืม <span id="editLoanNo"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editLoanForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="alert alert-light border small py-2 mb-3" id="editLoanHint"></div>
                    <div class="row g-3">
                        <div class="col-12 col-md-6 el-pending">
                            <label class="form-label small fw-semibold">ชื่อ-สกุล ผู้ยืม <span class="text-danger">*</span></label>
                            <input type="text" name="borrower_name" id="el_borrower_name" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-6 el-locked">
                            <label class="form-label small fw-semibold">ชื่อ-สกุล ผู้ยืม</label>
                            <input type="text" id="el_borrower_name_ro" class="form-control" readonly disabled>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">ตำแหน่ง</label>
                            <input type="text" name="borrower_position" id="el_borrower_position" class="form-control">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">กลุ่มงาน / แผนก</label>
                            <input type="text" name="borrower_department" id="el_borrower_department" class="form-control">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">เบอร์โทรศัพท์</label>
                            <input type="text" name="borrower_phone" id="el_borrower_phone" class="form-control">
                        </div>
                        @if(!empty($loanPlans))
                            <div class="col-12 el-pending">
                                <label class="form-label small fw-semibold">แผนเงินยืม</label>
                                <select name="loan_plan" id="el_loan_plan" class="form-select" onchange="applyEditLoanPlan()" {{ $requirePlan ? 'required' : '' }}>
                                    <option value="">{{ $requirePlan ? '-- เลือกแผนเงินยืม --' : '-- กำหนดเอง --' }}</option>
                                    @foreach($loanPlans as $plan)
                                        <option value="{{ $plan['id'] }}">{{ $plan['name'] }} (ดอกเบี้ย {{ number_format($plan['interest_amount'], 2) }} บ. ชำระงวดสุดท้าย)</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="col-6 col-md-4 el-pending">
                            <label class="form-label small fw-semibold">ยอดขอยืม (บาท) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="1" name="requested_amount" id="el_requested_amount" class="form-control fw-bold" required>
                        </div>
                        <div class="col-6 col-md-2 el-pending">
                            <label class="form-label small fw-semibold">จำนวนงวด <span class="text-danger">*</span></label>
                            <input type="number" min="1" name="installments" id="el_installments" class="form-control" required>
                        </div>
                        <div class="col-6 col-md-3 el-pending">
                            <label class="form-label small fw-semibold">วันที่ยืม <span class="text-danger">*</span></label>
                            <input type="text" name="loan_date" id="el_loan_date" class="form-control" required>
                        </div>
                        <div class="col-6 col-md-3 el-pending">
                            <label class="form-label small fw-semibold">กำหนดคืน</label>
                            <input type="text" name="due_date" id="el_due_date" class="form-control">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">ผู้ค้ำประกัน</label>
                            <input type="text" name="guarantor_name" id="el_guarantor_name" class="form-control">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">ตำแหน่งผู้ค้ำประกัน</label>
                            <input type="text" name="guarantor_position" id="el_guarantor_position" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">เหตุผลการยืม <span class="text-danger">*</span></label>
                            <textarea name="purpose" id="el_purpose" rows="2" class="form-control" required></textarea>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">วิธีการคืนเงิน</label>
                            <input type="text" name="repayment_note" id="el_repayment_note" class="form-control">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">หมายเหตุ</label>
                            <input type="text" name="note" id="el_note" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary px-4">บันทึกการแก้ไข</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal: ยกเลิกการรับคืนครั้งล่าสุด / ยกเลิกการปิดบัญชี --}}
<div class="modal fade" id="undoRepayModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-danger">
                    <i class="fas fa-arrow-rotate-left me-2"></i><span id="undoRepayHeading">ยกเลิกการรับคืนครั้งล่าสุด</span> <span id="undoRepayLoanNo"></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="undoRepayForm" method="POST">
                @csrf
                <div class="modal-body">
                    <p class="small text-muted mb-2">ผู้ยืม: <strong id="undoRepayBorrower" class="text-dark"></strong></p>
                    <div class="alert alert-light border small py-2 mb-3" id="undoRepayDetail"></div>
                    <div class="small text-muted mb-3">
                        ระบบจะลบรายการรับเงินนี้ออกจากสมุดบัญชีเงินยืม (เก็บไว้ในประวัติแก้ไข/ลบ) และคำนวณยอดค้างชำระกับสถานะงวดใหม่ จากนั้นบันทึกรับคืนใหม่ด้วยจำนวนที่ถูกต้องได้
                    </div>
                    <label class="form-label small fw-semibold">เหตุผลที่ยกเลิก <span class="text-danger">*</span></label>
                    <textarea name="undo_reason" rows="2" class="form-control" required placeholder="เช่น บันทึกจำนวนเงินผิด / บันทึกซ้ำ"></textarea>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ปิด</button>
                    <button type="submit" class="btn btn-danger px-4">ยืนยันยกเลิก</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 8: ดูตารางงวดผ่อนชำระ --}}
<div class="modal fade" id="officerScheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold" style="color:#0f766e;">
                    <i class="fas fa-calendar-check me-2"></i>ตารางงวดผ่อนชำระ <span id="offSchedLoanNo"></span> — <span id="offSchedBorrower"></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th class="text-center">งวดที่</th>
                                <th>วันครบกำหนด</th>
                                <th class="text-end">เงินต้น</th>
                                <th class="text-end">ดอกเบี้ย</th>
                                <th class="text-end">ยอดงวด</th>
                                <th class="text-end">ชำระแล้ว</th>
                                <th class="text-end">คงเหลือ</th>
                                <th class="text-center">สถานะ</th>
                            </tr>
                        </thead>
                        <tbody id="offSchedBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">ปิด</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal 9: ปิดบัญชีเงินยืมทั้งหมด (รองรับส่วนลดดอกเบี้ยปิดบัญชีก่อนกำหนด) --}}
<div class="modal fade" id="closeAccountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-dark">
                    <i class="fas fa-flag-checkered me-2" style="color:#0f766e;"></i>ปิดบัญชีเงินยืม <span id="closeLoanNo"></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="closeAccountForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-light border small mb-3">
                        ผู้ยืม: <strong id="closeBorrowerName"></strong><br>
                        ยอดคงเหลือตามสัญญา: <strong id="closeRemainingText"></strong> บาท<br>
                        ดอกเบี้ยงวดที่ยังไม่ถึงกำหนด: <strong class="text-info" id="closeUnmaturedIntText"></strong> บาท
                    </div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">ส่วนลด/ยกเว้นดอกเบี้ยปิดบัญชีก่อนกำหนด (บาท)</label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0" name="interest_discount" id="close_interest_discount" class="form-control" value="0.00" oninput="updateCloseNetPayoff()">
                                <button type="button" class="btn btn-outline-info btn-sm" id="btnWaiveUnmatured">ยกเว้นดอกงวดที่เหลือ</button>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="interest-preview-box d-flex justify-content-between align-items-center">
                                <span class="fw-semibold small">ยอดชำระปิดบัญชีสุทธิ (ลงสมุดบัญชีเงินยืม):</span>
                                <span class="fs-5 fw-bold" style="color:#0f766e;" id="closeNetPayoffText">0.00 บาท</span>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">รับเข้าสมุดบัญชีเงินยืม <span class="text-danger">*</span></label>
                            <select name="account_id" id="close_account_id" class="form-select" required>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->account_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 close-interest-box">
                            <label class="form-label small fw-semibold">บัญชีรับดอกเบี้ย <span class="text-muted fw-normal">(ดอกเบี้ยสะสมในสมุดเงินยืม แล้วโอนมาบัญชีนี้ หมวด "ดอกเบี้ยเงินยืมสวัสดิการ" เมื่อชำระครบ)</span></label>
                            <select name="interest_account_id" id="close_interest_account_id" class="form-select">
                                @foreach($interestAccounts as $acc)
                                    <option value="{{ $acc->id }}">[{{ $acc->scopeLabel() }}] {{ $acc->account_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-7">
                            <label class="form-label small fw-semibold">วันที่ปิดบัญชี <span class="text-danger">*</span></label>
                            <input type="text" name="tx_date" id="close_tx_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">เวลา</label>
                            <input type="time" name="tx_time" class="form-control" value="{{ date('H:i') }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">เลขที่อ้างอิง/ใบเสร็จ</label>
                            <input type="text" name="ref_no" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">หมายเหตุ</label>
                            <input type="text" name="note" class="form-control" value="ปิดบัญชีเงินยืมทั้งหมด">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-dark px-4">
                        <i class="fas fa-flag-checkered me-1"></i> ยืนยันปิดบัญชีและลงสมุดบัญชี
                    </button>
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
@include('smartdata.welfare.partials._staff_search_js')
<script>
const LOAN_PLANS = @json($loanPlans);
const findLoanPlan = (id) => LOAN_PLANS.find(p => p.id === id) || null;
const planIntType = (plan) => plan && plan.interest_timing === 'even' ? 'fixed_amount_even' : 'fixed_amount_last';
const isFixedIntType = (t) => t === 'fixed_amount_last' || t === 'fixed_amount_even';

// เลือกแผนเงินยืม -> เติมยอด/งวด/ดอกเบี้ย และล็อกช่อง (server ใช้ค่าจากแผนอีกครั้ง)
function applyLoanPlanToForm(prefix) {
    const plan = findLoanPlan(document.getElementById(`${prefix}_loan_plan`)?.value || '');
    if (prefix === 'create') {
        const amt = document.getElementById('create_req_amount');
        const inst = document.getElementById('create_installments');
        if (plan) { amt.value = plan.amount; inst.value = plan.installments; }
        amt.readOnly = inst.readOnly = !!plan;
        updateCreateLoanPreview();
        return;
    }
    const amt = document.getElementById('approve_amount');
    const inst = document.getElementById('approve_installments');
    if (plan) {
        amt.value = plan.amount;
        inst.value = plan.installments;
        document.getElementById('approve_has_interest').checked = plan.interest_amount > 0;
        document.getElementById('approve_interest_type').value = planIntType(plan);
        document.getElementById('approve_interest_fixed').value = plan.interest_amount;
    }
    [amt, inst, document.getElementById('approve_interest_fixed')].forEach(el => el.readOnly = !!plan);
    document.getElementById('approve_has_interest').disabled = !!plan;
    document.getElementById('approve_interest_type').disabled = !!plan;
    toggleApproveInterestFields();
    updateApprovePreview();
}

const DEFAULT_INT = {
    enabled: {{ $defaultHasInterest ? 'true' : 'false' }},
    type: @json($defaultIntType),
    rate: {{ $defaultIntRate }},
    inst: {{ $defaultInst }}
};

let filterStartPicker, filterEndPicker;
let createLoanDatePicker, createDueDatePicker;
let approveFirstDuePicker, approveDisbursePicker;
let disburseDatePicker, disburseDuePicker;
let repayDatePicker, closeTxDatePicker;
let closeCurrentLoan = null;
const SUGGESTED_FIRST_DUE = @json($suggestedFirstDue);

function fmtBaht(n) {
    return Number(n || 0).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function updateCreateLoanPreview() {
    const amount = document.getElementById('create_req_amount').value;
    const inst = document.getElementById('create_installments').value;
    const plan = findLoanPlan(document.getElementById('create_loan_plan')?.value || '');
    const res = plan
        ? calcWelfareInterestJS(amount, plan.interest_amount > 0, planIntType(plan), 0, inst, plan.interest_amount)
        : calcWelfareInterestJS(amount, DEFAULT_INT.enabled, DEFAULT_INT.type, DEFAULT_INT.rate, inst);
    document.getElementById('createPreviewTotal').textContent = fmtBaht(res.total);
    document.getElementById('createPreviewInst').textContent = fmtBaht(res.perInst);
}

function openCreateLoanModal() {
    document.querySelector('#createLoanModal form').reset();
    document.getElementById('create_borrower_user_id').value = '';
    if (document.getElementById('create_loan_plan')) applyLoanPlanToForm('create');
    if (createLoanDatePicker) createLoanDatePicker.setDate(new Date(), true);
    if (createDueDatePicker) createDueDatePicker.clear();
    updateCreateLoanPreview();
    new bootstrap.Modal(document.getElementById('createLoanModal')).show();
}

function toggleApproveInterestFields() {
    const on = document.getElementById('approve_has_interest').checked;
    const isFixed = isFixedIntType(document.getElementById('approve_interest_type').value);
    document.querySelectorAll('.approve-interest-field').forEach(el => {
        let show = on;
        if (el.classList.contains('approve-rate-field')) show = on && !isFixed;
        if (el.classList.contains('approve-fixed-field')) show = on && isFixed;
        el.style.display = show ? '' : 'none';
    });
}

function toggleDisburseDateBox() {
    const on = document.getElementById('approve_disburse_now').checked;
    document.getElementById('approveDisburseBox').style.display = on ? '' : 'none';
}

function updateApprovePreview() {
    const amount = document.getElementById('approve_amount').value;
    const hasInt = document.getElementById('approve_has_interest').checked;
    const intType = document.getElementById('approve_interest_type').value;
    const rate = document.getElementById('approve_interest_rate').value;
    const inst = document.getElementById('approve_installments').value;
    const fixed = document.getElementById('approve_interest_fixed').value;
    toggleApproveInterestFields();
    const res = calcWelfareInterestJS(amount, hasInt, intType, rate, inst, fixed);

    document.getElementById('approvePreviewInterest').textContent = fmtBaht(res.interest) + ' บาท';
    document.getElementById('approvePreviewTotal').textContent = fmtBaht(res.total) + ' บาท';
    document.getElementById('approvePreviewInst').textContent = res.lastInst !== undefined
        ? `${fmtBaht(res.perInst)} บาท/งวด (งวดสุดท้าย ${fmtBaht(res.lastInst)})`
        : fmtBaht(res.perInst) + ' บาท/งวด';
}

function openApproveModal(loan, reapprove = false) {
    document.getElementById('approveLoanForm').action = `{{ route('welfare.loans.approve', ':id') }}`.replace(':id', loan.id);
    document.getElementById('approveModalTitle').textContent = reapprove ? 'แก้ไขเงื่อนไขอนุมัติ (ยังไม่จ่ายเงิน)' : 'พิจารณาอนุมัติคำขอยืม';
    document.getElementById('approveLoanNo').textContent = loan.loan_no;
    document.getElementById('approveBorrowerName').textContent = loan.borrower_name;
    document.getElementById('approveRequestedText').textContent = fmtBaht(loan.requested_amount);
    document.getElementById('approve_amount').value = reapprove ? loan.approved_amount : loan.requested_amount;
    (function (el) { if (!el) return; el.value = loan.account_id ? String(loan.account_id) : ''; if (el.selectedIndex < 0 || !el.value) el.selectedIndex = 0; })(document.getElementById('approve_account_id'));

    document.getElementById('approve_has_interest').checked = loan.has_interest;
    document.getElementById('approve_interest_type').value = loan.interest_type !== 'none' ? loan.interest_type : DEFAULT_INT.type;
    document.getElementById('approve_interest_rate').value = loan.has_interest ? loan.interest_rate : DEFAULT_INT.rate;
    document.getElementById('approve_installments').value = loan.installments || 1;
    document.getElementById('approve_interest_fixed').value = isFixedIntType(loan.interest_type) ? loan.interest_amount : '';
    const planSel = document.getElementById('approve_loan_plan');
    if (planSel) {
        // ใบยืมที่สร้างจากแผน -> เลือกแผนเดิมให้อัตโนมัติ
        const baseAmt = reapprove ? loan.approved_amount : loan.requested_amount;
        const match = LOAN_PLANS.find(p => loan.interest_type === planIntType(p)
            && Number(p.amount) === Number(baseAmt) && Number(p.installments) === Number(loan.installments)
            && Number(p.interest_amount) === Number(loan.interest_amount));
        planSel.value = match ? match.id : '';
    }
    document.getElementById('approve_disburse_now').checked = !reapprove;

    if (approveFirstDuePicker) {
        approveFirstDuePicker.setDate(loan.first_due_date || loan.due_date || SUGGESTED_FIRST_DUE, true);
    }
    if (approveDisbursePicker) approveDisbursePicker.setDate(new Date(), true);

    if (planSel) applyLoanPlanToForm('approve');
    toggleApproveInterestFields();
    toggleDisburseDateBox();
    updateApprovePreview();
    new bootstrap.Modal(document.getElementById('approveLoanModal')).show();
}

function openDisburseModal(loan) {
    document.getElementById('disburseLoanForm').action = `{{ route('welfare.loans.disburse', ':id') }}`.replace(':id', loan.id);
    document.getElementById('disburseLoanNo').textContent = loan.loan_no;
    document.getElementById('disburseBorrowerName').textContent = loan.borrower_name;
    document.getElementById('disburseAmountText').textContent = fmtBaht(loan.approved_amount);
    (function (el) { if (!el) return; el.value = loan.account_id ? String(loan.account_id) : ''; if (el.selectedIndex < 0 || !el.value) el.selectedIndex = 0; })(document.getElementById('disburse_account_id'));
    if (disburseDatePicker) disburseDatePicker.setDate(new Date(), true);
    if (disburseDuePicker) {
        if (loan.due_date) disburseDuePicker.setDate(loan.due_date, true);
        else disburseDuePicker.clear();
    }
    new bootstrap.Modal(document.getElementById('disburseLoanModal')).show();
}

function openRepayModal(loan) {
    document.getElementById('repayLoanForm').action = `{{ route('welfare.loans.repay', ':id') }}`.replace(':id', loan.id);
    document.getElementById('repayLoanNo').textContent = loan.loan_no;
    document.getElementById('repayBorrowerName').textContent = loan.borrower_name;
    document.getElementById('repayRemainingText').textContent = fmtBaht(loan.remaining);

    const nextInfo = document.getElementById('repayNextInstInfo');
    const nextAmt = loan.next_inst_remain > 0 ? Math.min(loan.next_inst_remain, loan.remaining) : loan.remaining;
    if (loan.next_inst_no) {
        nextInfo.textContent = `งวดถัดไป: งวดที่ ${loan.next_inst_no}/${loan.installments} (ครบกำหนด ${loan.next_inst_due || '-'}) ยอด ${fmtBaht(nextAmt)} บาท`;
    } else {
        nextInfo.textContent = '';
    }

    document.getElementById('repay_paid_amount').value = nextAmt;
    document.getElementById('repay_paid_amount').max = loan.remaining;
    (function (el) { if (!el) return; el.value = loan.account_id ? String(loan.account_id) : ''; if (el.selectedIndex < 0 || !el.value) el.selectedIndex = 0; })(document.getElementById('repay_account_id'));
    document.querySelector('.repay-interest-box').style.display = loan.has_interest ? '' : 'none';
    document.getElementById('repayInterestHint').textContent = loan.interest_type === 'fixed_amount_last'
        ? `ดอกเบี้ย ${fmtBaht(loan.interest_amount)} บาท เก็บในงวดสุดท้าย สะสมในสมุดเงินยืมแล้วโอนเข้าบัญชีนี้อัตโนมัติเมื่อชำระครบ`
        : loan.interest_type === 'fixed_amount_even'
        ? `ดอกเบี้ย ${fmtBaht(loan.interest_amount)} บาท เฉลี่ยทุกงวด สะสมในสมุดเงินยืมแล้วโอนเข้าบัญชีนี้อัตโนมัติเมื่อชำระครบ`
        : 'ดอกเบี้ยสะสมในสมุดเงินยืม แล้วโอนเข้าบัญชีนี้อัตโนมัติเมื่อชำระครบ';
    if (repayDatePicker) repayDatePicker.setDate(new Date(), true);

    document.getElementById('btnFillFullRepay').onclick = () => {
        document.getElementById('repay_paid_amount').value = loan.remaining;
    };
    const instBtn = document.getElementById('btnFillInstRepay');
    if (loan.installments > 1 && nextAmt > 0 && nextAmt < loan.remaining) {
        instBtn.style.display = '';
        instBtn.textContent = `ชำระงวดที่ ${loan.next_inst_no || 1} (${fmtBaht(nextAmt)} บ.)`;
        instBtn.onclick = () => {
            document.getElementById('repay_paid_amount').value = nextAmt;
        };
    } else {
        instBtn.style.display = 'none';
    }

    new bootstrap.Modal(document.getElementById('repayLoanModal')).show();
}

function openOfficerScheduleModal(loanNo, borrowerName, rows) {
    document.getElementById('offSchedLoanNo').textContent = loanNo;
    document.getElementById('offSchedBorrower').textContent = borrowerName;
    const body = document.getElementById('offSchedBody');
    body.innerHTML = '';
    rows.forEach(r => {
        body.insertAdjacentHTML('beforeend', `
            <tr>
                <td class="text-center fw-bold">${r.no}</td>
                <td>${r.due_thai}</td>
                <td class="text-end">${fmtBaht(r.principal)}</td>
                <td class="text-end">${fmtBaht(r.interest)}</td>
                <td class="text-end fw-semibold">${fmtBaht(r.total)}</td>
                <td class="text-end text-success">${fmtBaht(r.paid)}</td>
                <td class="text-end fw-bold ${r.remain > 0 ? 'text-primary' : 'text-muted'}">${fmtBaht(r.remain)}</td>
                <td class="text-center"><span class="badge ${r.badge}">${r.status}</span></td>
            </tr>
        `);
    });
    new bootstrap.Modal(document.getElementById('officerScheduleModal')).show();
}

function updateCloseNetPayoff() {
    if (!closeCurrentLoan) return;
    let disc = Math.max(0, parseFloat(document.getElementById('close_interest_discount').value) || 0);
    if (disc > closeCurrentLoan.max_int_discount) {
        disc = closeCurrentLoan.max_int_discount;
    }
    const net = Math.max(0, Math.round((closeCurrentLoan.remaining - disc) * 100) / 100);
    document.getElementById('closeNetPayoffText').textContent = fmtBaht(net) + ' บาท';
}

function openCloseAccountModal(loan) {
    closeCurrentLoan = loan;
    document.getElementById('closeAccountForm').action = `{{ route('welfare.loans.close', ':id') }}`.replace(':id', loan.id);
    document.getElementById('closeLoanNo').textContent = loan.loan_no;
    document.getElementById('closeBorrowerName').textContent = loan.borrower_name;
    document.getElementById('closeRemainingText').textContent = fmtBaht(loan.remaining);
    document.getElementById('closeUnmaturedIntText').textContent = fmtBaht(loan.unmatured_interest);
    const discInput = document.getElementById('close_interest_discount');
    discInput.value = '0.00';
    discInput.max = loan.max_int_discount;
    (function (el) { if (!el) return; el.value = loan.account_id ? String(loan.account_id) : ''; if (el.selectedIndex < 0 || !el.value) el.selectedIndex = 0; })(document.getElementById('close_account_id'));
    document.querySelector('.close-interest-box').style.display = loan.has_interest ? '' : 'none';
    if (closeTxDatePicker) closeTxDatePicker.setDate(new Date(), true);

    const waiveBtn = document.getElementById('btnWaiveUnmatured');
    waiveBtn.style.display = loan.unmatured_interest > 0 ? '' : 'none';
    waiveBtn.onclick = () => {
        discInput.value = loan.unmatured_interest;
        updateCloseNetPayoff();
    };
    updateCloseNetPayoff();
    new bootstrap.Modal(document.getElementById('closeAccountModal')).show();
}

function openRejectModal(loan) {
    document.getElementById('rejectLoanForm').action = `{{ route('welfare.loans.reject', ':id') }}`.replace(':id', loan.id);
    document.getElementById('rejectLoanNo').textContent = loan.loan_no;
    document.getElementById('rejectBorrowerName').textContent = loan.borrower_name;
    new bootstrap.Modal(document.getElementById('rejectLoanModal')).show();
}

let editLoanDatePicker, editDueDatePicker;
function openEditLoanModal(loan) {
    const form = document.getElementById('editLoanForm');
    form.action = `{{ route('welfare.loans.update', ':id') }}`.replace(':id', loan.id);
    document.getElementById('editLoanNo').textContent = loan.loan_no;

    const isPending = loan.status === 'pending';
    form.querySelectorAll('.el-pending, .el-locked').forEach(el => {
        const visible = el.classList.contains('el-pending') ? isPending : !isPending;
        el.style.display = visible ? '' : 'none';
        el.querySelectorAll('input, select').forEach(i => { if (i.id !== 'el_borrower_name_ro') i.disabled = !visible; });
    });
    const hints = {
        pending: 'รอพิจารณา: แก้ไขได้ทุกช่อง (ดอกเบี้ยและยอดต่องวดคำนวณใหม่อัตโนมัติ)',
        approved: 'อนุมัติรอจ่าย: แก้ข้อมูลทั่วไปได้ ส่วนยอดอนุมัติ/งวด/ดอกเบี้ย ให้กดปุ่ม "แก้เงื่อนไข"',
    };
    document.getElementById('editLoanHint').textContent = hints[loan.status]
        || 'จ่ายเงินแล้ว: แก้ได้เฉพาะข้อมูลทั่วไป ยอดเงินแก้ไม่ได้ (ถ้ารับคืนผิด ใช้ปุ่มยกเลิกการรับคืนครั้งล่าสุด)';

    const set = (id, v) => document.getElementById(id).value = v ?? '';
    set('el_borrower_name', loan.borrower_name);
    set('el_borrower_name_ro', loan.borrower_name);
    set('el_borrower_position', loan.borrower_position);
    set('el_borrower_department', loan.borrower_department);
    set('el_borrower_phone', loan.borrower_phone);
    set('el_requested_amount', loan.requested_amount);
    set('el_installments', loan.installments || 1);
    set('el_guarantor_name', loan.guarantor_name);
    set('el_guarantor_position', loan.guarantor_position);
    set('el_purpose', loan.purpose);
    set('el_repayment_note', loan.repayment_note);
    set('el_note', loan.note);
    if (!editLoanDatePicker) editLoanDatePicker = makeWelfareThaiPicker('#el_loan_date');
    if (!editDueDatePicker) editDueDatePicker = makeWelfareThaiPicker('#el_due_date');
    if (loan.loan_date) editLoanDatePicker.setDate(loan.loan_date, true);
    if (loan.due_date) editDueDatePicker.setDate(loan.due_date, true); else editDueDatePicker.clear();
    const elPlan = document.getElementById('el_loan_plan');
    if (elPlan) {
        const match = LOAN_PLANS.find(p => loan.interest_type === planIntType(p)
            && Number(p.amount) === Number(loan.requested_amount) && Number(p.installments) === Number(loan.installments)
            && Number(p.interest_amount) === Number(loan.interest_amount));
        elPlan.value = match ? match.id : '';
        applyEditLoanPlan();
    }
    new bootstrap.Modal(document.getElementById('editLoanModal')).show();
}
function applyEditLoanPlan() {
    const plan = findLoanPlan(document.getElementById('el_loan_plan')?.value || '');
    const amt = document.getElementById('el_requested_amount');
    const inst = document.getElementById('el_installments');
    if (plan) { amt.value = plan.amount; inst.value = plan.installments; }
    amt.readOnly = inst.readOnly = !!plan;
}

function openUndoRepayModal(loan) {
    const fmt = (n) => Number(n || 0).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('undoRepayForm').action = `{{ route('welfare.loans.undo_repayment', ':id') }}`.replace(':id', loan.id);
    document.getElementById('undoRepayLoanNo').textContent = loan.loan_no;
    document.getElementById('undoRepayBorrower').textContent = loan.borrower_name;
    document.getElementById('undoRepayHeading').textContent = loan.closed_early ? 'ยกเลิกการปิดบัญชี' : 'ยกเลิกการรับคืนครั้งล่าสุด';
    const detail = document.getElementById('undoRepayDetail');
    if (loan.closed_early) {
        detail.textContent = loan.last_repay_title && loan.last_repay_title.startsWith('ปิดบัญชีเงินยืม')
            ? `${loan.last_repay_title} — ${fmt(loan.last_repay_amount)} บาท (${loan.last_repay_date || '-'}) และคืนส่วนลดดอกเบี้ยปิดบัญชี`
            : 'ยกเลิกการปิดบัญชีและส่วนลดดอกเบี้ย กลับไปผ่อนชำระตามงวดเดิม';
    } else {
        detail.textContent = `${loan.last_repay_title || 'รับคืนเงินยืม'} — ${fmt(loan.last_repay_amount)} บาท (${loan.last_repay_date || '-'})`;
    }
    new bootstrap.Modal(document.getElementById('undoRepayModal')).show();
}

function openCancelLoanModal(loan) {
    document.getElementById('cancelLoanForm').action = `{{ route('welfare.loans.cancel', ':id') }}`.replace(':id', loan.id);
    document.getElementById('cancelLoanNo').textContent = loan.loan_no;
    document.getElementById('cancelBorrowerName').textContent = loan.borrower_name;
    new bootstrap.Modal(document.getElementById('cancelLoanModal')).show();
}

$(document).ready(function() {
    filterStartPicker = makeWelfareThaiPicker('#start_date');
    filterEndPicker = makeWelfareThaiPicker('#end_date');
    createLoanDatePicker = makeWelfareThaiPicker('#create_loan_date');
    createDueDatePicker = makeWelfareThaiPicker('#create_due_date');
    approveFirstDuePicker = makeWelfareThaiPicker('#approve_first_due_date');
    approveDisbursePicker = makeWelfareThaiPicker('#approve_disbursed_date');
    disburseDatePicker = makeWelfareThaiPicker('#disburse_date');
    disburseDuePicker = makeWelfareThaiPicker('#disburse_due_date');
    repayDatePicker = makeWelfareThaiPicker('#repay_tx_date');
    closeTxDatePicker = makeWelfareThaiPicker('#close_tx_date');

    $('select[name="budget_year"]').on('change', function() {
        const y = parseInt($(this).val(), 10);
        if (!isNaN(y)) {
            if (filterStartPicker) filterStartPicker.setDate((y - 544) + '-10-01', true);
            if (filterEndPicker) filterEndPicker.setDate((y - 543) + '-09-30', true);
        }
    });

    initWelfareStaffSearch({
        inputId: 'staffSearchInput',
        resultsId: 'staffSearchResults',
        clearBtnId: 'staffSearchClear',
        onSelect: (item) => {
            document.getElementById('create_borrower_user_id').value = item.user_id || '';
            document.getElementById('create_borrower_name').value = item.name || '';
            document.getElementById('create_borrower_cid').value = item.cid || '';
            document.getElementById('create_borrower_position').value = item.position || '';
            document.getElementById('create_borrower_department').value = item.department || '';
            document.getElementById('create_borrower_phone').value = item.phone || '';
        }
    });

    $('#tableWelfareLoans').DataTable({
        dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-2"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
        buttons: [{
            extend: 'excelHtml5',
            text: '<i class="fa-solid fa-file-excel"></i> Excel',
            className: 'btn btn-success',
            title: 'ทะเบียนยืมคืนเงินสวัสดิการ_ปีงบ_{{ $budget_year }}'
        }],
        order: [[0, 'desc']],
        language: {
            search: "ค้นหา:",
            lengthMenu: "แสดง _MENU_ รายการ",
            info: "แสดง _START_ ถึง _END_ จาก _TOTAL_ รายการ",
            infoEmpty: "ไม่มีรายการ",
            zeroRecords: "ไม่พบข้อมูลที่ค้นหา",
            emptyTable: "ยังไม่มีรายการยืมเงินสวัสดิการในช่วงที่เลือก",
            paginate: { previous: "ก่อนหน้า", next: "ถัดไป" }
        },
        pageLength: 15
    });
});
</script>
@endpush
