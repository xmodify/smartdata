@extends('layouts.module')

@section('title', 'ขอยืมเงินสวัสดิการ')

@push('styles')
    @include('smartdata.welfare.partials._styles')
@endpush

@section('content')
@php
    $defaultInst = (int) ($settings['default_installments'] ?? 1);
    $maxInst     = (int) ($settings['max_installments'] ?? 12);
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
                    <i class="fas fa-file-signature me-2" style="color:#0f766e;"></i>ขอยืมเงินสวัสดิการ / รายการของฉัน
                </h5>
                <div class="text-muted small">
                    ผู้ใช้งาน: <strong>{{ $staffProfile['name'] }}</strong>
                    @if($staffProfile['department']) · {{ $staffProfile['department'] }} @endif
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @include('smartdata.welfare.partials._notification_bell')
                <button type="button" class="btn btn-sm text-white fw-semibold px-3 shadow-sm"
                        style="background:#0f766e; border-radius:9px;"
                        @if($canSubmitLoan)
                            data-bs-toggle="modal" data-bs-target="#myLoanModal"
                        @else
                            disabled title="ยังไม่ได้รับเปิดสิทธิ์หรือยังไม่ถึงคิวขอยืมเงินสวัสดิการ"
                        @endif>
                    <i class="fas {{ $canSubmitLoan ? 'fa-plus-circle' : 'fa-lock' }} me-1"></i> ยื่นความประสงค์ขอยืมเงิน
                </button>
            </div>
        </div>
    </div>

    {{-- แจ้งเตือนเปิดสิทธิ์จากผู้รับผิดชอบ / สถานะคิว --}}
    @if(!empty($unreadQueueNotification))
        <div class="alert alert-success border-0 shadow-sm rounded-3 d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3" role="alert">
            <div>
                <div class="fw-bold">
                    <i class="fas fa-bell me-1"></i> {{ $unreadQueueNotification->title }}
                </div>
                <div class="small mt-1" style="white-space: pre-line;">{{ $unreadQueueNotification->message }}</div>
            </div>
            <form action="{{ route('welfare.notifications.read', $unreadQueueNotification->id) }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-success fw-semibold">
                    <i class="fas fa-check me-1"></i>รับทราบแล้ว
                </button>
            </form>
        </div>
    @endif

    @if($requireLoanQueue)
        @if($openQueue)
            <div class="alert border-0 shadow-sm rounded-3 d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"
                 style="background:#ecfdf5; color:#065f46; border-left:4px solid #0f766e !important;">
                <div>
                    <i class="fas fa-unlock-keyhole me-1"></i>
                    <strong>เปิดสิทธิ์ให้คุณยื่นขอยืมเงินแล้ว</strong> (คิวที่ {{ $openQueue->queue_no }})
                    @if($openQueue->note)
                        <span class="ms-1 small">· {{ $openQueue->note }}</span>
                    @endif
                </div>
                <span class="badge bg-success px-2.5 py-1.5">พร้อมยื่นคำขอ</span>
            </div>
        @elseif($displayQueue && $displayQueue->status === 'waiting')
            <div class="alert alert-warning border-0 shadow-sm rounded-3 d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <i class="fas fa-hourglass-half me-1"></i>
                    <strong>คุณอยู่ในลำดับคิวที่ {{ $displayQueue->queue_no }} (รอผู้รับผิดชอบเปิดสิทธิ์)</strong>
                    <span class="small d-block d-md-inline ms-md-1">ยังไม่สามารถกดปุ่มยื่นขอยืมได้ในขณะนี้ ระบบจะแจ้งเตือนเมื่อถึงคิวของคุณ</span>
                </div>
                <span class="badge bg-warning text-dark px-2.5 py-1.5">รอคิว</span>
            </div>
        @elseif($displayQueue && $displayQueue->status === 'suspended')
            <div class="alert alert-danger border-0 shadow-sm rounded-3 d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <i class="fas fa-ban me-1"></i>
                    <strong>สิทธิ์คิวที่ {{ $displayQueue->queue_no }} ถูกระงับ / ข้ามคิวชั่วคราว</strong>
                    @if($displayQueue->note)
                        <span class="small ms-1">· {{ $displayQueue->note }}</span>
                    @endif
                    <span class="small d-block d-md-inline ms-md-1">กรุณาติดต่อผู้รับผิดชอบเงินสวัสดิการ</span>
                </div>
                <span class="badge bg-danger px-2.5 py-1.5">ระงับ / ข้ามคิว</span>
            </div>
        @elseif($displayQueue && $displayQueue->status === 'used')
            <div class="alert alert-secondary border-0 shadow-sm rounded-3 d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <i class="fas fa-circle-check me-1"></i>
                    <strong>คุณใช้สิทธิ์คิวที่ {{ $displayQueue->queue_no }} แล้ว</strong>
                    <span class="small d-block d-md-inline ms-md-1">หากต้องการยื่นคำขอรอบใหม่ กรุณาติดต่อผู้รับผิดชอบเงินสวัสดิการเพื่อจัดคิวถัดไป</span>
                </div>
                <span class="badge bg-secondary px-2.5 py-1.5">ใช้สิทธิ์แล้ว</span>
            </div>
        @else
            <div class="alert alert-light border shadow-sm rounded-3 d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 text-muted">
                <div>
                    <i class="fas fa-circle-info me-1" style="color:#0f766e;"></i>
                    <strong>ยังไม่ได้รับเปิดสิทธิ์ยื่นขอยืมเงินสวัสดิการ</strong>
                    <span class="small d-block d-md-inline ms-md-1">คุณสามารถดูประวัติและตารางงวดผ่อนชำระเดิมได้ที่หน้านี้ หากต้องการขอยืมกรุณาติดต่อผู้รับผิดชอบเงินสวัสดิการ</span>
                </div>
                <span class="badge bg-light text-dark border px-2.5 py-1.5">ยังไม่เปิดสิทธิ์</span>
            </div>
        @endif
    @endif

    {{-- KPI Summary --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">รอพิจารณา</div>
                <div class="fs-4 fw-bold text-warning mt-1">{{ $stats['pending'] }} <span class="fs-6 fw-normal text-muted">คำขอ</span></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">อนุมัติแล้วรอรับเงิน</div>
                <div class="fs-4 fw-bold text-info mt-1">{{ $stats['approved'] }} <span class="fs-6 fw-normal text-muted">คำขอ</span></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">ยอดค้างชำระปัจจุบัน</div>
                <div class="fs-4 fw-bold text-primary mt-1">{{ number_format($stats['active_remaining'], 2) }} <span class="fs-6 fw-normal text-muted">บาท</span></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="text-muted small fw-semibold">คืนครบ / ปิดบัญชีแล้ว</div>
                <div class="fs-4 fw-bold text-success mt-1">{{ $stats['returned'] }} <span class="fs-6 fw-normal text-muted">สัญญา</span></div>
            </div>
        </div>
    </div>

    {{-- My Loans List --}}
    <div class="card border-0 shadow-sm" style="border-radius:16px;">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center" style="border-radius:16px 16px 0 0;">
            <h6 class="fw-bold mb-0" style="color:#0f766e;">
                <i class="fas fa-clock-rotate-left me-2"></i>ประวัติคำขอและรายการยืมของฉัน
            </h6>
            <span class="badge bg-light text-dark border">{{ $loans->count() }} รายการ</span>
        </div>
        <div class="card-body p-3 p-md-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="width:100%">
                    <thead>
                        <tr>
                            <th>เลขที่ / วันที่ยื่น</th>
                            <th>วัตถุประสงค์</th>
                            <th class="text-end">ขอยืม / อนุมัติ</th>
                            <th class="text-end">รวมต้องคืน / คงเหลือ</th>
                            <th>งวดถัดไป / ครบกำหนด</th>
                            <th class="text-center">สถานะ</th>
                            <th class="text-center">ดำเนินการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($loans as $loan)
                            @php
                                $instRows = $loan->installmentRows;
                                $paidInstCount = $instRows->whereIn('status', ['paid', 'closed'])->count();
                                $nextInst = $loan->nextUnpaidInstallment();
                                $scheduleData = $instRows->map(fn($r) => [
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
                            @endphp
                            <tr class="{{ $loan->isOverdue() ? 'overdue-row' : '' }}">
                                <td>
                                    <div class="fw-bold" style="color:#0f766e;">{{ $loan->loan_no }}</div>
                                    <div class="text-muted small">{{ DateThai($loan->loan_date->format('Y-m-d')) }}</div>
                                </td>
                                <td>
                                    <div class="text-dark">{{ $loan->purpose }}</div>
                                    @if($loan->approval_note)
                                        <div class="small {{ $loan->status === 'rejected' ? 'text-danger' : 'text-muted' }}">
                                            ความเห็น: {{ $loan->approval_note }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="small text-muted">ขอ: {{ number_format((float)$loan->requested_amount, 2) }}</div>
                                    <div class="fw-bold text-dark">
                                        อนุมัติ: {{ $loan->approved_amount !== null ? number_format((float)$loan->approved_amount, 2) : '-' }}
                                    </div>
                                    @if($loan->approved_amount !== null)
                                        <div class="text-muted" style="font-size:0.72rem;">
                                            {{ $loan->interestSummary() }} · {{ $loan->installments }} งวด
                                        </div>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if($loan->approved_amount !== null)
                                        <div class="fw-semibold">{{ number_format($loan->effectiveTotalPayable(), 2) }}</div>
                                    @else
                                        <div class="text-muted small">รอกำหนดตอนอนุมัติ</div>
                                    @endif
                                    @if(in_array($loan->status, ['borrowed', 'partial'], true))
                                        <div class="small fw-bold {{ $loan->isOverdue() ? 'text-danger' : 'text-primary' }}">
                                            ค้าง {{ number_format($loan->remainingBalance(), 2) }}
                                        </div>
                                    @elseif($loan->status === 'returned')
                                        <div class="small text-success fw-semibold">
                                            {{ $loan->closed_early ? 'ปิดบัญชีแล้ว' : 'คืนครบแล้ว' }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if($nextInst)
                                        <div class="small fw-semibold {{ $nextInst->isOverdue() ? 'text-danger' : 'text-dark' }}">
                                            งวด {{ $nextInst->installment_no }}/{{ $loan->installments }}: {{ DateThai($nextInst->due_date->format('Y-m-d')) }}
                                        </div>
                                        <div class="text-muted" style="font-size:0.74rem;">
                                            ยอดงวด {{ number_format($nextInst->remainingAmount(), 2) }} บ.
                                        </div>
                                    @elseif($loan->due_date)
                                        {{ DateThai($loan->due_date->format('Y-m-d')) }}
                                    @else
                                        <span class="text-muted small">รอกำหนดตอนอนุมัติ</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $loan->statusBadgeClass() }} px-2.5 py-1.5" style="border-radius:8px; font-size:0.75rem;">
                                        {{ $loan->statusLabel() }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex flex-wrap justify-content-center gap-1">
                                        @if($instRows->isNotEmpty())
                                            <button type="button" class="btn btn-outline-info btn-sm py-0.5 px-2"
                                                    onclick='openMyScheduleModal(@json($loan->loan_no), @json($scheduleData))'>
                                                <i class="fas fa-calendar-check me-1"></i>งวด ({{ $paidInstCount }}/{{ $instRows->count() }})
                                            </button>
                                        @endif
                                        <a href="{{ route('welfare.loans.print', $loan->id) }}" target="_blank"
                                           class="btn btn-outline-primary btn-sm py-0.5 px-2">
                                            <i class="fas fa-print me-1"></i>พิมพ์ใบยืม
                                        </a>
                                        @if($loan->status === 'pending')
                                            <form action="{{ route('welfare.my_loans.cancel', $loan->id) }}" method="POST" class="m-0"
                                                  onsubmit="return confirm('ยืนยันยกเลิกคำขอยืม {{ $loan->loan_no }} หรือไม่?');">
                                                @csrf
                                                @method('PUT')
                                                <button type="submit" class="btn btn-outline-danger btn-sm py-0.5 px-2" title="ยกเลิกคำขอ">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="fas fa-file-signature fa-2x mb-2 opacity-25 d-block"></i>
                                    @if($canSubmitLoan)
                                        ยังไม่มีประวัติการยืมเงินสวัสดิการ กดปุ่ม <strong>"ยื่นความประสงค์ขอยืมเงิน"</strong> ด้านบนเพื่อเริ่มต้น
                                    @else
                                        ยังไม่มีประวัติการยืมเงินสวัสดิการ — เมื่อผู้รับผิดชอบเปิดสิทธิ์คิวให้คุณแล้ว จึงจะสามารถกดยื่นความประสงค์ขอยืมได้
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal: ยื่นความประสงค์ขอยืมเงิน (เรียบง่ายสำหรับเจ้าหน้าที่) --}}
<div class="modal fade" id="myLoanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold" style="color:#0f766e;">
                    <i class="fas fa-file-signature me-2"></i>ยื่นความประสงค์ขอยืมเงินสวัสดิการ
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('welfare.my_loans.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">ชื่อ-สกุล <span class="text-danger">*</span></label>
                            <input type="text" name="borrower_name" class="form-control" value="{{ $staffProfile['name'] }}" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">ตำแหน่ง</label>
                            <input type="text" name="borrower_position" class="form-control" value="{{ $staffProfile['position'] }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">กลุ่มงาน / แผนก</label>
                            <input type="text" name="borrower_department" class="form-control" value="{{ $staffProfile['department'] }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">เบอร์โทรศัพท์</label>
                            <input type="text" name="borrower_phone" class="form-control" value="{{ $staffProfile['phone'] }}">
                        </div>

                        @php
                            $myLoanPlans = \App\Models\WelfareSetting::loanPlans(true);
                            $myRequirePlan = ($settings['require_loan_plan'] ?? '0') === '1' && !empty($myLoanPlans);
                        @endphp
                        @if(!empty($myLoanPlans))
                            <div class="col-12">
                                <label class="form-label small fw-semibold">แผนเงินยืม</label>
                                <select name="loan_plan" id="my_loan_plan" class="form-select" onchange="applyMyLoanPlan()" {{ $myRequirePlan ? 'required' : '' }}>
                                    <option value="">{{ $myRequirePlan ? '-- เลือกแผนเงินยืม --' : '-- ระบุจำนวนเงินเอง --' }}</option>
                                    @foreach($myLoanPlans as $plan)
                                        <option value="{{ $plan['id'] }}" data-amount="{{ $plan['amount'] }}" data-inst="{{ $plan['installments'] }}">
                                            {{ $plan['name'] }} (ดอกเบี้ย {{ number_format($plan['interest_amount'], 2) }} บ. ชำระงวดสุดท้าย)
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">จำนวนเงินที่ประสงค์ขอยืม (บาท) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="1" name="requested_amount" id="my_req_amount" class="form-control fw-bold" placeholder="ระบุจำนวนเงิน" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">ประสงค์ผ่อนคืนเบื้องต้น (ไม่บังคับ)</label>
                            <select name="installments" id="my_installments" class="form-select">
                                @for($i = 1; $i <= $maxInst; $i++)
                                    <option value="{{ $i }}" {{ $i === $defaultInst ? 'selected' : '' }}>
                                        {{ $i === 1 ? '1 งวด (คืนครั้งเดียว)' : "ผ่อน {$i} งวด (รายเดือน)" }}
                                    </option>
                                @endfor
                            </select>
                        </div>

                        <div class="col-12">
                            <div class="alert alert-light border small text-muted mb-0 py-2">
                                <i class="fas fa-info-circle me-1" style="color:#0f766e;"></i>
                                ยอดอนุมัติจริง จำนวนงวด อัตราดอกเบี้ย และวันครบกำหนดชำระแต่ละงวด จะถูกกำหนดโดย<strong>ผู้รับผิดชอบเงินสวัสดิการ</strong>ตามระเบียบโรงพยาบาลเมื่อพิจารณาอนุมัติ
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">วัตถุประสงค์ / เหตุผลการยืม <span class="text-danger">*</span></label>
                            <textarea name="purpose" rows="2" class="form-control" required placeholder="ระบุเหตุผลความจำเป็นในการขอยืมเงินสวัสดิการ"></textarea>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">ความประสงค์วิธีส่งคืน (ถ้ามี)</label>
                            <input type="text" name="repayment_note" class="form-control" placeholder="เช่น หักเงินเดือน / โอนคืนรายเดือน">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">ผู้ค้ำประกัน (ถ้ามี)</label>
                            <input type="text" name="guarantor_name" class="form-control" placeholder="ไม่บังคับ">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn text-white px-4" style="background:#0f766e;">
                        <i class="fas fa-paper-plane me-1"></i> ส่งความประสงค์ขอยืม
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal: ดูตารางงวดผ่อนชำระของฉัน --}}
<div class="modal fade" id="myScheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold" style="color:#0f766e;">
                    <i class="fas fa-calendar-check me-2"></i>ตารางงวดผ่อนชำระ <span id="mySchedLoanNo"></span>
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
                        <tbody id="mySchedBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">ปิด</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// เลือกแผนเงินยืม -> เติมยอดและจำนวนงวดตามแผน (server ใช้ค่าจากแผนอีกครั้ง)
function applyMyLoanPlan() {
    const opt = document.getElementById('my_loan_plan')?.selectedOptions[0];
    const amt = document.getElementById('my_req_amount');
    const inst = document.getElementById('my_installments');
    const isPlan = opt && opt.value !== '';
    if (isPlan) {
        amt.value = opt.dataset.amount;
        if (![...inst.options].some(o => o.value === opt.dataset.inst)) {
            inst.add(new Option(`ผ่อน ${opt.dataset.inst} งวด (รายเดือน)`, opt.dataset.inst));
        }
        inst.value = opt.dataset.inst;
    }
    amt.readOnly = isPlan;
    inst.style.pointerEvents = isPlan ? 'none' : '';
    inst.classList.toggle('bg-light', isPlan);
}

function openMyScheduleModal(loanNo, rows) {
    const fmt = n => Number(n || 0).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('mySchedLoanNo').textContent = loanNo;
    const body = document.getElementById('mySchedBody');
    body.innerHTML = '';
    rows.forEach(r => {
        body.insertAdjacentHTML('beforeend', `
            <tr>
                <td class="text-center fw-bold">${r.no}</td>
                <td>${r.due_thai}</td>
                <td class="text-end">${fmt(r.principal)}</td>
                <td class="text-end">${fmt(r.interest)}</td>
                <td class="text-end fw-semibold">${fmt(r.total)}</td>
                <td class="text-end text-success">${fmt(r.paid)}</td>
                <td class="text-end fw-bold ${r.remain > 0 ? 'text-primary' : 'text-muted'}">${fmt(r.remain)}</td>
                <td class="text-center"><span class="badge ${r.badge}">${r.status}</span></td>
            </tr>
        `);
    });
    new bootstrap.Modal(document.getElementById('myScheduleModal')).show();
}
</script>
@endpush
