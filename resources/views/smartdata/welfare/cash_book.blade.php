@extends('layouts.module')

@section('title', 'สมุดบัญชีเงินสดสวัสดิการ')

@push('styles')
    @include('smartdata.welfare.partials._styles')
@endpush

@section('content')
@php
    $canCreate = auth()->user()->canModule('welfare.cash_book', 'create');
    $canEdit   = auth()->user()->canModule('welfare.cash_book', 'edit');
    $canDelete = auth()->user()->canModule('welfare.cash_book', 'delete');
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
                    <i class="fas fa-wallet me-2" style="color:#d97706;"></i>สมุดบัญชีเงินสดสวัสดิการ
                </h5>
                <div class="text-muted small">
                    ติดตามยอดเงินสดในมือ เงินสดย่อย การจ่ายเบิก/ยืมเป็นเงินสด และโอนถอน-ฝากเชื่อมกับบัญชีธนาคาร
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                @include('smartdata.welfare.partials._notification_bell')
                <a href="{{ route('welfare.transaction_logs', ['scope' => $scope]) }}" class="btn btn-sm btn-outline-secondary fw-semibold px-3" style="border-radius:9px;" title="ประวัติการแก้ไข/ลบรายการ และกู้คืนรายการที่ลบ">
                    <i class="fas fa-clock-rotate-left me-1"></i> ประวัติแก้ไข/ลบ
                </a>
                @if($canCreate)
                    <button type="button" class="btn btn-sm text-white fw-semibold px-3 shadow-sm"
                            style="background:#6d28d9; border-radius:9px;"
                            onclick="openWelfareTransferModal()">
                        <i class="fas fa-right-left me-1"></i> โอนระหว่างบัญชี
                    </button>
                    <button type="button" class="btn btn-sm text-white fw-semibold px-3 shadow-sm"
                            style="background:#d97706; border-radius:9px;"
                            onclick="openCashTxModal('income')">
                        <i class="fas fa-plus-circle me-1"></i> บันทึกรับ-จ่ายเงินสด
                    </button>
                @endif
            </div>
        </div>

        <hr class="my-3 opacity-25">

        <form action="{{ route('welfare.cash_book') }}" method="GET" class="welfare-filter-controls m-0">
            @if($accounts->count() > 1)
                <select name="account_id" class="form-select form-select-sm shadow-sm" style="width:auto; min-width:190px; max-width:100%; border-radius:8px; font-size:0.8rem;">
                    <option value="0" {{ $selectedAccountId === 0 ? 'selected' : '' }}>ทุกบัญชีเงินสด ({{ $accounts->count() }})</option>
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}" {{ $selectedAccountId === $acc->id ? 'selected' : '' }}>{{ $acc->account_name }}</option>
                    @endforeach
                </select>
            @endif

            <select name="tx_type" class="form-select form-select-sm shadow-sm" style="width:auto; border-radius:8px; font-size:0.8rem;">
                <option value="all" {{ $txTypeFilter === 'all' ? 'selected' : '' }}>รับและจ่ายทั้งหมด</option>
                <option value="income" {{ $txTypeFilter === 'income' ? 'selected' : '' }}>เฉพาะรับเงินสดเข้า</option>
                <option value="expense" {{ $txTypeFilter === 'expense' ? 'selected' : '' }}>เฉพาะจ่ายเงินสดออก</option>
            </select>

            <div class="input-group input-group-sm shadow-sm welfare-date-group">
                <span class="input-group-text bg-white border-end-0" style="color:#d97706;"><i class="fas fa-calendar-alt"></i></span>
                <input type="text" name="start_date" id="start_date" class="form-control border-start-0 ps-0" value="{{ $start_date }}" style="font-size:0.8rem;">
            </div>
            <div class="input-group input-group-sm shadow-sm welfare-date-group">
                <span class="input-group-text bg-white border-end-0" style="color:#d97706;"><i class="fas fa-calendar-alt"></i></span>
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
                <button type="submit" class="btn text-white px-3" style="background:#d97706; font-size:0.8rem;">
                    <i class="fas fa-search"></i> ค้นหา
                </button>
            </div>
        </form>
    </div>

    {{-- KPI Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small fw-semibold">เงินสดคงเหลือในมือ</div>
                        <div class="fs-4 fw-bold mt-1" style="color:#d97706;">
                            {{ number_format($stats['book_balance'], 2) }} <span class="fs-6 fw-normal text-muted">บาท</span>
                        </div>
                        <div class="text-muted mt-1" style="font-size:0.75rem;">
                            ยอดยกมาช่วงนี้: {{ number_format($stats['brought_forward'], 2) }} บาท
                        </div>
                    </div>
                    <div class="welfare-kpi-icon" style="background:#fef3c7; color:#d97706;"><i class="fas fa-wallet"></i></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small fw-semibold">รับเงินสดเข้าช่วงนี้</div>
                        <div class="fs-4 fw-bold text-success mt-1">+{{ number_format($stats['period_income'], 2) }} <span class="fs-6 fw-normal text-muted">บาท</span></div>
                        <div class="text-muted mt-1" style="font-size:0.75rem;">รับโอนเข้าช่วงนี้: {{ number_format($stats['transfer_in_period'] ?? 0, 2) }} บ.</div>
                    </div>
                    <div class="welfare-kpi-icon bg-success bg-opacity-10 text-success"><i class="fas fa-arrow-trend-up"></i></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small fw-semibold">จ่ายเงินสดออกช่วงนี้</div>
                        <div class="fs-4 fw-bold text-danger mt-1">-{{ number_format($stats['period_expense'], 2) }} <span class="fs-6 fw-normal text-muted">บาท</span></div>
                        <div class="text-muted mt-1" style="font-size:0.75rem;">โอนออก/นำฝากช่วงนี้: {{ number_format($stats['transfer_out_period'] ?? 0, 2) }} บ.</div>
                    </div>
                    <div class="welfare-kpi-icon bg-danger bg-opacity-10 text-danger"><i class="fas fa-arrow-trend-down"></i></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="welfare-kpi-card shadow-sm p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small fw-semibold">เงินรวมทุกบัญชี (รับ-จ่าย+ยืม+สด)</div>
                        <div class="fs-4 fw-bold" style="color:#6d28d9;">
                            {{ number_format($stats['total_all_books'] ?? 0, 2) }} <span class="fs-6 fw-normal text-muted">บาท</span>
                        </div>
                        <div class="text-muted mt-1" style="font-size:0.75rem;">รวม {{ $allActiveAccounts->count() }} บัญชีที่เปิดใช้งาน</div>
                    </div>
                    <div class="welfare-kpi-icon" style="background:#ede9fe; color:#6d28d9;"><i class="fas fa-coins"></i></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Table --}}
    <div class="card border-0 shadow-sm" style="border-radius:16px;">
        <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-radius:16px 16px 0 0;">
            <div>
                <h6 class="fw-bold mb-0" style="color:#d97706;"><i class="fas fa-list-ul me-2"></i>รายการเดินสมุดบัญชีเงินสด</h6>
                <div class="text-muted" style="font-size:0.78rem;">ช่วงวันที่ {{ DateThai($start_date) }} ถึง {{ DateThai($end_date) }}</div>
            </div>
            <span class="badge bg-light text-dark border px-3 py-2">ทั้งหมด {{ $transactions->count() }} รายการ</span>
        </div>
        <div class="card-body p-3 p-md-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="tableCashBook" style="width:100%">
                    <thead>
                        <tr>
                            <th style="width:130px;">วันที่ / เวลา</th>
                            <th>รายการ / คู่โอน</th>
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
                                    @if($tx->claim)
                                        <a href="{{ route('welfare.claims.print', $tx->claim->id) }}" target="_blank" class="badge bg-primary bg-opacity-10 text-primary text-decoration-none">ใบเบิก {{ $tx->claim->claim_no }}</a>
                                    @endif
                                    @if($tx->loan)
                                        <a href="{{ route('welfare.loans.print', $tx->loan->id) }}" target="_blank" class="badge bg-info bg-opacity-10 text-info text-decoration-none">ใบยืม {{ $tx->loan->loan_no }}</a>
                                    @endif
                                    @if($tx->note)
                                        <div class="text-muted small">{{ $tx->note }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $tx->tx_type === 'income' ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger' }} px-2 py-1">
                                        {{ $tx->category?->name ?? ($tx->tx_type === 'income' ? 'รับเงินสด' : 'จ่ายเงินสด') }}
                                    </span>
                                </td>
                                <td class="text-end fw-bold text-success">{{ $tx->tx_type === 'income' ? number_format((float)$tx->amount, 2) : '-' }}</td>
                                <td class="text-end fw-bold text-danger">{{ $tx->tx_type === 'expense' ? number_format((float)$tx->amount, 2) : '-' }}</td>
                                <td class="text-end fw-bold text-dark">{{ number_format((float)$tx->running_balance, 2) }}</td>
                                <td class="text-center">
                                    @if($tx->transfer_group && $canDelete)
                                        <form action="{{ route('welfare.transfers.destroy', $tx->transfer_group) }}" method="POST" class="m-0"
                                              onsubmit="return confirm('ลบคู่รายการโอนระหว่างบัญชีนี้ทั้ง 2 ฝั่งหรือไม่?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm py-0.5 px-2" title="ลบคู่โอนทั้ง 2 ฝั่ง">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    @elseif($tx->loan_id || $tx->claim_id)
                                        <span class="badge bg-light text-muted border">อัตโนมัติ</span>
                                    @else
                                        <div class="d-inline-flex gap-1">
                                            @if($canEdit)
                                                <button type="button" class="btn btn-outline-primary btn-sm py-0.5 px-2"
                                                        onclick='openCashEditModal(@json($tx))' title="แก้ไข">
                                                    <i class="fas fa-pen"></i>
                                                </button>
                                            @endif
                                            @if($canDelete)
                                                <form action="{{ route('welfare.transactions.destroy', $tx->id) }}" method="POST" class="m-0"
                                                      onsubmit="return confirm('ยืนยันลบรายการเงินสดนี้หรือไม่?');">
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

{{-- Modal: บันทึกรับ-จ่ายเงินสด --}}
<div class="modal fade" id="cashTxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold" style="color:#d97706;"><i class="fas fa-wallet me-2"></i>บันทึกรับ-จ่ายสมุดบัญชีเงินสด</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('welfare.cash_book.transactions.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="tx_type" id="cash_income" value="income" checked>
                                <label class="btn btn-outline-success" for="cash_income">รับเงินสดเข้า</label>
                                <input type="radio" class="btn-check" name="tx_type" id="cash_expense" value="expense">
                                <label class="btn btn-outline-danger" for="cash_expense">จ่ายเงินสดออก</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">บัญชีเงินสด <span class="text-danger">*</span></label>
                            <select name="account_id" class="form-select" required>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" {{ $acc->is_default ? 'selected' : '' }}>{{ $acc->account_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-7">
                            <label class="form-label small fw-semibold">วันที่ทำรายการ <span class="text-danger">*</span></label>
                            <input type="text" name="tx_date" id="cash_tx_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">เวลา</label>
                            <input type="time" name="tx_time" class="form-control" value="{{ date('H:i') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">หมวดหมู่</label>
                            <select name="category_id" id="cash_category_id" class="form-select"></select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">จำนวนเงิน (บาท) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="amount" class="form-control fw-bold" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">เลขที่อ้างอิง</label>
                            <input type="text" name="ref_no" class="form-control" placeholder="(ถ้ามี)">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">รายการ <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" required placeholder="เช่น รับเงินสดบริจาค / จ่ายเงินสดซื้อของเยี่ยมไข้">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">หมายเหตุ</label>
                            <input type="text" name="note" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn text-white px-4" style="background:#d97706;">บันทึกรายการเงินสด</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal: แก้ไขรายการเงินสด --}}
<div class="modal fade" id="cashEditTxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-primary"><i class="fas fa-pen me-2"></i>แก้ไขรายการสมุดบัญชีเงินสด</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="cashEditTxForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="tx_type" id="cash_edit_income" value="income">
                                <label class="btn btn-outline-success" for="cash_edit_income">รับเงินสดเข้า</label>
                                <input type="radio" class="btn-check" name="tx_type" id="cash_edit_expense" value="expense">
                                <label class="btn btn-outline-danger" for="cash_edit_expense">จ่ายเงินสดออก</label>
                            </div>
                        </div>
                        <div class="col-12">
                            @include('smartdata.welfare.partials._edit_account_select', ['selectId' => 'cash_edit_account_id', 'label' => 'บัญชี'])
                        </div>
                        <div class="col-7">
                            <label class="form-label small fw-semibold">วันที่ทำรายการ <span class="text-danger">*</span></label>
                            <input type="text" name="tx_date" id="cash_edit_tx_date" class="form-control" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">เวลา</label>
                            <input type="time" name="tx_time" id="cash_edit_tx_time" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">หมวดหมู่</label>
                            <select name="category_id" id="cash_edit_category_id" class="form-select"></select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">จำนวนเงิน (บาท) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="amount" id="cash_edit_amount" class="form-control fw-bold" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">เลขที่อ้างอิง</label>
                            <input type="text" name="ref_no" id="cash_edit_ref_no" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">รายการ <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="cash_edit_title" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">หมายเหตุ</label>
                            <input type="text" name="note" id="cash_edit_note" class="form-control">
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
let cashStartPicker, cashEndPicker, cashTxDatePicker, cashEditTxDatePicker;
const cashIncomeCats = @json($incomeCategories->map(fn($c) => ['id' => $c->id, 'name' => $c->name])->values());
const cashExpenseCats = @json($expenseCategories->map(fn($c) => ['id' => $c->id, 'name' => $c->name])->values());
// เติมตัวเลือกหมวดหมู่ตามประเภทรับ/จ่ายที่เลือก
function syncCashCategoryOptions(selectId, isIncome, selectedId = '') {
    const sel = document.getElementById(selectId);
    sel.innerHTML = '<option value="">-- เลือกหมวดหมู่ --</option>';
    (isIncome ? cashIncomeCats : cashExpenseCats).forEach(item => {
        const opt = document.createElement('option');
        opt.value = item.id;
        opt.textContent = item.name;
        if (String(item.id) === String(selectedId)) opt.selected = true;
        sel.appendChild(opt);
    });
}
function openCashTxModal(type = 'income') {
    document.getElementById(type === 'income' ? 'cash_income' : 'cash_expense').checked = true;
    syncCashCategoryOptions('cash_category_id', type === 'income');
    if (cashTxDatePicker) cashTxDatePicker.setDate(new Date(), true);
    new bootstrap.Modal(document.getElementById('cashTxModal')).show();
}
function openCashEditModal(tx) {
    document.getElementById('cashEditTxForm').action = `{{ route('welfare.transactions.update', ':id') }}`.replace(':id', tx.id);
    document.getElementById(tx.tx_type === 'income' ? 'cash_edit_income' : 'cash_edit_expense').checked = true;
    syncCashCategoryOptions('cash_edit_category_id', tx.tx_type === 'income', tx.category_id || '');
    document.getElementById('cash_edit_account_id').value = tx.account_id;
    document.getElementById('cash_edit_amount').value = tx.amount;
    document.getElementById('cash_edit_title').value = tx.title;
    document.getElementById('cash_edit_ref_no').value = tx.ref_no || '';
    document.getElementById('cash_edit_note').value = tx.note || '';
    document.getElementById('cash_edit_tx_time').value = tx.tx_time ? String(tx.tx_time).substring(0, 5) : '';
    if (cashEditTxDatePicker && tx.tx_date) {
        cashEditTxDatePicker.setDate(String(tx.tx_date).substring(0, 10), true);
    }
    new bootstrap.Modal(document.getElementById('cashEditTxModal')).show();
}
$(document).ready(function() {
    cashStartPicker = makeWelfareThaiPicker('#start_date');
    cashEndPicker = makeWelfareThaiPicker('#end_date');
    cashTxDatePicker = makeWelfareThaiPicker('#cash_tx_date');
    cashEditTxDatePicker = makeWelfareThaiPicker('#cash_edit_tx_date');

    $('#cash_income, #cash_expense').on('change', function() {
        syncCashCategoryOptions('cash_category_id', document.getElementById('cash_income').checked);
    });
    $('#cash_edit_income, #cash_edit_expense').on('change', function() {
        syncCashCategoryOptions('cash_edit_category_id', document.getElementById('cash_edit_income').checked);
    });

    $('select[name="budget_year"]').on('change', function() {
        const y = parseInt($(this).val(), 10);
        if (!isNaN(y)) {
            if (cashStartPicker) cashStartPicker.setDate((y - 544) + '-10-01', true);
            if (cashEndPicker) cashEndPicker.setDate((y - 543) + '-09-30', true);
        }
    });

    $('#tableCashBook').DataTable({
        dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-2"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
        buttons: [{
            extend: 'excelHtml5',
            text: '<i class="fa-solid fa-file-excel"></i> Excel',
            className: 'btn btn-success',
            title: 'สมุดบัญชีเงินสดสวัสดิการ_ปีงบ_{{ $budget_year }}'
        }],
        order: [[0, 'desc']],
        language: {
            search: "ค้นหา:",
            lengthMenu: "แสดง _MENU_ รายการ",
            info: "แสดง _START_ ถึง _END_ จาก _TOTAL_ รายการ",
            infoEmpty: "ไม่มีรายการ",
            zeroRecords: "ไม่พบข้อมูลที่ค้นหา",
            emptyTable: "ยังไม่มีรายการเงินสดในช่วงวันที่ที่เลือก",
            paginate: { previous: "ก่อนหน้า", next: "ถัดไป" }
        },
        pageLength: 25
    });
});
</script>
@endpush
