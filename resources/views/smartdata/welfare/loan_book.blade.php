@extends('layouts.module')

@section('title', 'สมุดบัญชีเงินยืมสวัสดิการ')

@push('styles')
    @include('smartdata.welfare.partials._styles')
@endpush

@section('content')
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
                    <i class="fas fa-vault me-2 text-primary"></i>สมุดบัญชีเงินยืมสวัสดิการ
                </h5>
                <div class="text-muted small">
                    ระบบที่ 2: บัญชีธนาคารกองทุนเงินยืม แยกยอดเงินสดในบัญชีกับยอดลูกหนี้ค้างรับอย่างชัดเจน
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                @include('smartdata.welfare.partials._notification_bell')
                @if(auth()->user()->canModule('welfare.loan_book', 'create'))
                    <button type="button" class="btn btn-sm text-white fw-semibold px-3 shadow-sm"
                            style="background:#6d28d9; border-radius:9px;"
                            onclick="openWelfareTransferModal()">
                        <i class="fas fa-right-left me-1"></i> โอนระหว่างบัญชี
                    </button>
                    <button type="button" class="btn btn-sm btn-primary fw-semibold px-3 shadow-sm"
                            style="border-radius:9px;"
                            onclick="openLoanBookTxModal('income')">
                        <i class="fas fa-plus-circle me-1"></i> บันทึกรับ-จ่ายบัญชีเงินยืม
                    </button>
                @endif
                @if(auth()->user()->canModule('welfare.loans', 'view'))
                    <a href="{{ route('welfare.loans') }}" class="btn btn-sm btn-outline-secondary fw-semibold px-3" style="border-radius:9px;">
                        <i class="fas fa-money-check-dollar me-1"></i> จัดการยืม-คืนเงิน
                        @if(($stats['pending_count'] ?? 0) > 0)
                            <span class="badge bg-warning text-dark ms-1">{{ $stats['pending_count'] }}</span>
                        @endif
                    </a>
                @endif
            </div>
        </div>

        <hr class="my-3 opacity-25">

        <form action="{{ route('welfare.loan_book') }}" method="GET" class="welfare-filter-controls m-0">
            @if($accounts->count() > 1)
                <select name="account_id" class="form-select form-select-sm shadow-sm" style="width:auto; min-width:190px; max-width:100%; border-radius:8px; font-size:0.8rem;">
                    <option value="0" {{ $selectedAccountId === 0 ? 'selected' : '' }}>ทุกบัญชีเงินยืม ({{ $accounts->count() }})</option>
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}" {{ $selectedAccountId === $acc->id ? 'selected' : '' }}>
                            {{ $acc->account_name }} {{ $acc->account_no ? "({$acc->account_no})" : '' }}
                        </option>
                    @endforeach
                </select>
            @endif

            <select name="tx_type" class="form-select form-select-sm shadow-sm" style="width:auto; border-radius:8px; font-size:0.8rem;">
                <option value="all" {{ $txTypeFilter === 'all' ? 'selected' : '' }}>รับและจ่ายทั้งหมด</option>
                <option value="income" {{ $txTypeFilter === 'income' ? 'selected' : '' }}>เฉพาะรับเข้า/รับคืน</option>
                <option value="expense" {{ $txTypeFilter === 'expense' ? 'selected' : '' }}>เฉพาะจ่ายออก/จ่ายเงินยืม</option>
            </select>

            <div class="input-group input-group-sm shadow-sm welfare-date-group">
                <span class="input-group-text bg-white border-end-0 text-primary"><i class="fas fa-calendar-alt"></i></span>
                <input type="text" name="start_date" id="start_date" class="form-control border-start-0 ps-0" value="{{ $start_date }}" style="font-size:0.8rem;">
            </div>
            <div class="input-group input-group-sm shadow-sm welfare-date-group">
                <span class="input-group-text bg-white border-end-0 text-primary"><i class="fas fa-calendar-alt"></i></span>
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
                <button type="submit" class="btn btn-primary px-3" style="font-size:0.8rem;">
                    <i class="fas fa-search"></i> ค้นหา
                </button>
            </div>
        </form>
    </div>

    {{-- KPI Summary --}}
    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small fw-semibold">เงินสดคงเหลือในบัญชีเงินยืม</div>
                        <div class="fs-4 fw-bold text-primary mt-1">
                            {{ number_format($stats['book_balance'], 2) }} <span class="fs-6 fw-normal text-muted">บาท</span>
                        </div>
                        <div class="text-muted mt-1" style="font-size:0.75rem;">
                            ยอดยกมาช่วงนี้: {{ number_format($stats['brought_forward'], 2) }} บาท
                        </div>
                    </div>
                    <div class="welfare-kpi-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-vault"></i></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small fw-semibold">รับคืน / รับเข้าช่วงนี้</div>
                        <div class="fs-4 fw-bold text-success mt-1">
                            +{{ number_format($stats['period_income'], 2) }} <span class="fs-6 fw-normal text-muted">บาท</span>
                        </div>
                        <div class="text-muted mt-1" style="font-size:0.75rem;">เงินรับคืนจากผู้ยืม / ดอกเบี้ย / เติมทุน</div>
                    </div>
                    <div class="welfare-kpi-icon bg-success bg-opacity-10 text-success"><i class="fas fa-arrow-trend-up"></i></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small fw-semibold">จ่ายเงินยืม / จ่ายออกช่วงนี้</div>
                        <div class="fs-4 fw-bold text-danger mt-1">
                            -{{ number_format($stats['period_expense'], 2) }} <span class="fs-6 fw-normal text-muted">บาท</span>
                        </div>
                        <div class="text-muted mt-1" style="font-size:0.75rem;">เบิกจ่ายให้ผู้ยืมตามอนุมัติ</div>
                    </div>
                    <div class="welfare-kpi-icon bg-danger bg-opacity-10 text-danger"><i class="fas fa-arrow-trend-down"></i></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small fw-semibold">ลูกหนี้เงินยืมค้างรับ ({{ $stats['active_loan_count'] }} สัญญา)</div>
                        <div class="fs-4 fw-bold" style="color:#0f766e;">
                            {{ number_format($stats['outstanding_loans'], 2) }} <span class="fs-6 fw-normal text-muted">บาท</span>
                        </div>
                        <div class="text-muted mt-1" style="font-size:0.75rem;">
                            กองทุนเงินยืมรวม: <strong>{{ number_format($stats['fund_net_worth'], 2) }}</strong> บาท
                            @if($stats['overdue_count'] > 0)
                                · <span class="text-danger fw-semibold">เกินกำหนด {{ $stats['overdue_count'] }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="welfare-kpi-icon" style="background:#ccfbf1; color:#0f766e;"><i class="fas fa-hand-holding-dollar"></i></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Table --}}
    <div class="card border-0 shadow-sm" style="border-radius:16px;">
        <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-radius:16px 16px 0 0;">
            <div>
                <h6 class="fw-bold mb-0 text-primary"><i class="fas fa-list-ul me-2"></i>รายการเดินสมุดบัญชีเงินยืม</h6>
                <div class="text-muted" style="font-size:0.78rem;">ช่วงวันที่ {{ DateThai($start_date) }} ถึง {{ DateThai($end_date) }}</div>
            </div>
            <span class="badge bg-light text-dark border px-3 py-2">ทั้งหมด {{ $transactions->count() }} รายการ</span>
        </div>
        <div class="card-body p-3 p-md-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="tableLoanBook" style="width:100%">
                    <thead>
                        <tr>
                            <th style="width:130px;">วันที่ / เวลา</th>
                            <th>รายการ / อ้างอิงใบยืม</th>
                            <th>หมวดหมู่</th>
                            <th class="text-end">รับเข้า (บาท)</th>
                            <th class="text-end">จ่ายออก (บาท)</th>
                            <th class="text-end">คงเหลือ (บาท)</th>
                            <th class="text-center" style="width:85px;">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transactions as $tx)
                            <tr>
                                <td data-order="{{ $tx->tx_date->format('Y-m-d') }} {{ $tx->tx_time ?: '00:00:00' }}-{{ str_pad($tx->id, 8, '0', STR_PAD_LEFT) }}">
                                    <div class="fw-semibold">{{ DateThai($tx->tx_date->format('Y-m-d')) }}</div>
                                    <div class="text-muted" style="font-size:0.75rem;">
                                        <i class="far fa-clock me-1"></i>{{ $tx->tx_time ? substr($tx->tx_time, 0, 5) : ($tx->created_at ? $tx->created_at->format('H:i') : '-') }} น.
                                    </div>
                                    @if($tx->ref_no)
                                        <div class="text-muted" style="font-size:0.72rem;">อ้างอิง: {{ $tx->ref_no }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $tx->title }}</div>
                                    @if($tx->transfer_group)
                                        <div class="mt-0.5">
                                            <span class="badge border" style="background:#f5f3ff; color:#6d28d9; border-color:#ddd6fe !important; font-size:0.72rem;">
                                                <i class="fas fa-right-left me-1"></i>โอนระหว่างบัญชี
                                                @if($tx->counterpartAccount)
                                                    ({{ $tx->counterpartAccount->account_name }})
                                                @endif
                                            </span>
                                        </div>
                                    @endif
                                    @if($tx->loan)
                                        <div class="mt-0.5">
                                            <a href="{{ route('welfare.loans.print', $tx->loan->id) }}" target="_blank"
                                               class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 text-decoration-none">
                                                <i class="fas fa-link me-1"></i>ใบยืม {{ $tx->loan->loan_no }}
                                            </a>
                                            @if($tx->tx_type === 'income' && (float) $tx->interest_part > 0)
                                                <span class="text-muted ms-1" style="font-size:0.74rem;">
                                                    (ต้น {{ number_format((float)$tx->principal_amount, 2) }} + ดอก {{ number_format((float)$tx->interest_part, 2) }})
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                    @if($tx->note)
                                        <div class="text-muted small">{{ $tx->note }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $tx->tx_type === 'income' ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger' }} px-2 py-1">
                                        {{ $tx->category?->name ?? ($tx->tx_type === 'income' ? 'รับเข้าบัญชีเงินยืม' : 'จ่ายออกบัญชีเงินยืม') }}
                                    </span>
                                </td>
                                <td class="text-end fw-bold text-success">{{ $tx->tx_type === 'income' ? number_format((float)$tx->amount, 2) : '-' }}</td>
                                <td class="text-end fw-bold text-danger">{{ $tx->tx_type === 'expense' ? number_format((float)$tx->amount, 2) : '-' }}</td>
                                <td class="text-end fw-bold text-dark">{{ number_format((float)$tx->running_balance, 2) }}</td>
                                <td class="text-center">
                                    @if($tx->transfer_group && auth()->user()->canModule('welfare.loan_book', 'delete'))
                                        <form action="{{ route('welfare.transfers.destroy', $tx->transfer_group) }}" method="POST"
                                              onsubmit="return confirm('ลบคู่รายการโอนระหว่างบัญชีนี้ทั้ง 2 ฝั่งหรือไม่?');" class="m-0">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm py-0.5 px-2" title="ลบคู่โอนทั้ง 2 ฝั่ง">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    @elseif($tx->loan_id || $tx->transfer_group)
                                        <span class="badge bg-light text-muted border">อัตโนมัติ</span>
                                    @else
                                        <div class="d-inline-flex gap-1">
                                            @if(auth()->user()->canModule('welfare.loan_book', 'edit'))
                                                <button type="button" class="btn btn-outline-primary btn-sm py-0.5 px-2"
                                                        onclick='openLoanBookEditModal(@json($tx))' title="แก้ไข">
                                                    <i class="fas fa-pen"></i>
                                                </button>
                                            @endif
                                            @if(auth()->user()->canModule('welfare.loan_book', 'delete'))
                                                <form action="{{ route('welfare.transactions.destroy', $tx->id) }}" method="POST"
                                                      onsubmit="return confirm('ยืนยันลบรายการนี้หรือไม่?');" class="m-0">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger btn-sm py-0.5 px-2" title="ลบ">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal: บันทึกรับ-จ่ายเข้าบัญชีเงินยืม (เช่น เติมทุน / ดอกเบี้ยธนาคาร) --}}
<div class="modal fade" id="loanBookTxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-primary"><i class="fas fa-vault me-2"></i>บันทึกรายการสมุดบัญชีเงินยืม</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('welfare.loan_book.transactions.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="tx_type" id="lb_income" value="income" checked>
                                <label class="btn btn-outline-success" for="lb_income">รับเข้า (เติมทุน/ดอกเบี้ยธนาคาร)</label>
                                <input type="radio" class="btn-check" name="tx_type" id="lb_expense" value="expense">
                                <label class="btn btn-outline-danger" for="lb_expense">จ่ายออก/โอนออก</label>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">บัญชีเงินยืม <span class="text-danger">*</span></label>
                            <select name="account_id" class="form-select" required>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" {{ $acc->is_default ? 'selected' : '' }}>{{ $acc->account_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-sm-4">
                            <label class="form-label small fw-semibold">วันที่ทำรายการ <span class="text-danger">*</span></label>
                            <input type="text" name="tx_date" id="lb_tx_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-6 col-sm-2">
                            <label class="form-label small fw-semibold">เวลา</label>
                            <input type="time" name="tx_time" id="lb_tx_time" class="form-control px-1" value="{{ date('H:i') }}">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">จำนวนเงิน (บาท) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="amount" class="form-control fw-bold" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">เลขที่อ้างอิง</label>
                            <input type="text" name="ref_no" class="form-control" placeholder="(ถ้ามี)">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">รายการ <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" placeholder="เช่น โอนเติมเงินกองทุนเงินยืม / ดอกเบี้ยเงินฝาก" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">หมายเหตุ</label>
                            <input type="text" name="note" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary px-4">บันทึกรายการ</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal: แก้ไขรายการสมุดบัญชีเงินยืม --}}
<div class="modal fade" id="lbEditTxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-primary"><i class="fas fa-pen me-2"></i>แก้ไขรายการสมุดบัญชีเงินยืม</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="lbEditTxForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="tx_type" id="lb_edit_income" value="income">
                                <label class="btn btn-outline-success" for="lb_edit_income">รับเข้า</label>
                                <input type="radio" class="btn-check" name="tx_type" id="lb_edit_expense" value="expense">
                                <label class="btn btn-outline-danger" for="lb_edit_expense">จ่ายออก</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">บัญชีเงินยืม <span class="text-danger">*</span></label>
                            <select name="account_id" id="lb_edit_account_id" class="form-select" required>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->account_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-7">
                            <label class="form-label small fw-semibold">วันที่ทำรายการ <span class="text-danger">*</span></label>
                            <input type="text" name="tx_date" id="lb_edit_tx_date" class="form-control" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">เวลา</label>
                            <input type="time" name="tx_time" id="lb_edit_tx_time" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">จำนวนเงิน (บาท) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="amount" id="lb_edit_amount" class="form-control fw-bold" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">เลขที่อ้างอิง</label>
                            <input type="text" name="ref_no" id="lb_edit_ref_no" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">รายการ <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="lb_edit_title" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">หมายเหตุ</label>
                            <input type="text" name="note" id="lb_edit_note" class="form-control">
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

@include('smartdata.welfare.partials._transfer_modal')
@endsection

@push('scripts')
<script src="{{ asset('vendor/jquery/jquery-3.7.1.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/dataTables.buttons.min.js') }}"></script>
<script src="{{ asset('vendor/jszip/jszip.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/buttons.html5.min.js') }}"></script>
@include('smartdata.welfare.partials._flatpickr_thai')
<script>
let lbStartPicker, lbEndPicker, lbTxDatePicker, lbEditTxDatePicker;
function openLoanBookTxModal(type = 'income') {
    document.getElementById(type === 'income' ? 'lb_income' : 'lb_expense').checked = true;
    if (lbTxDatePicker) lbTxDatePicker.setDate(new Date(), true);
    new bootstrap.Modal(document.getElementById('loanBookTxModal')).show();
}
function openLoanBookEditModal(tx) {
    document.getElementById('lbEditTxForm').action = `{{ route('welfare.transactions.update', ':id') }}`.replace(':id', tx.id);
    document.getElementById(tx.tx_type === 'income' ? 'lb_edit_income' : 'lb_edit_expense').checked = true;
    document.getElementById('lb_edit_account_id').value = tx.account_id;
    document.getElementById('lb_edit_amount').value = tx.amount;
    document.getElementById('lb_edit_title').value = tx.title;
    document.getElementById('lb_edit_ref_no').value = tx.ref_no || '';
    document.getElementById('lb_edit_note').value = tx.note || '';
    document.getElementById('lb_edit_tx_time').value = tx.tx_time ? String(tx.tx_time).substring(0, 5) : '';
    if (lbEditTxDatePicker && tx.tx_date) {
        lbEditTxDatePicker.setDate(String(tx.tx_date).substring(0, 10), true);
    }
    new bootstrap.Modal(document.getElementById('lbEditTxModal')).show();
}
$(document).ready(function() {
    lbStartPicker = makeWelfareThaiPicker('#start_date');
    lbEndPicker = makeWelfareThaiPicker('#end_date');
    lbTxDatePicker = makeWelfareThaiPicker('#lb_tx_date');
    lbEditTxDatePicker = makeWelfareThaiPicker('#lb_edit_tx_date');

    $('select[name="budget_year"]').on('change', function() {
        const y = parseInt($(this).val(), 10);
        if (!isNaN(y)) {
            if (lbStartPicker) lbStartPicker.setDate((y - 544) + '-10-01', true);
            if (lbEndPicker) lbEndPicker.setDate((y - 543) + '-09-30', true);
        }
    });

    $('#tableLoanBook').DataTable({
        dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-2"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
        buttons: [{
            extend: 'excelHtml5',
            text: '<i class="fa-solid fa-file-excel"></i> Excel',
            className: 'btn btn-success',
            title: 'สมุดบัญชีเงินยืมสวัสดิการ_ปีงบ_{{ $budget_year }}'
        }],
        order: [[0, 'desc']],
        language: {
            search: "ค้นหา:",
            lengthMenu: "แสดง _MENU_ รายการ",
            info: "แสดง _START_ ถึง _END_ จาก _TOTAL_ รายการ",
            infoEmpty: "ไม่มีรายการ",
            zeroRecords: "ไม่พบข้อมูลที่ค้นหา",
            emptyTable: "ยังไม่มีรายการในสมุดบัญชีเงินยืมช่วงนี้",
            paginate: { previous: "ก่อนหน้า", next: "ถัดไป" }
        },
        pageLength: 25
    });
});
</script>
@endpush
