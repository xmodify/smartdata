@extends('layouts.app')

@section('title', 'จัดการบัตรสังฆะประชาร่วมใจ - SmartData')

@section('topbar_actions')
    <a href="{{ route('dashboard') }}" class="btn btn-light btn-sm fw-bold shadow-sm"
        style="border-radius: 10px; padding: 5px 15px; color: #4e73df;">
        <i class="fas fa-chevron-left me-1"></i> ย้อนกลับ
    </a>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/datatables/jquery.dataTables.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/datatables/buttons.dataTables.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
<style>
    /* Override DataTables UI to match the premium look */
    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .dataTables_filter input {
        border: 1px solid #dee2e6 !important;
        border-radius: 0.5rem !important;
        padding: 0.3rem 0.75rem !important;
        outline: none !important;
        font-size: 0.85rem !important;
    }
    
    .dt-buttons .btn-success {
        background-color: #198754 !important;
        border-color: #198754 !important;
        color: #ffffff !important;
        border-radius: 0.4rem !important;
        font-weight: 500 !important;
        padding: 0.25rem 0.6rem !important;
        font-size: 0.75rem !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 0.4rem !important;
        box-shadow: 0 2px 4px rgba(25, 135, 84, 0.2) !important;
    }

    .dataTables_wrapper .dataTables_paginate .paginate_button.current {
        background: #4e73df !important;
        color: white !important;
        border: 1px solid #4e73df !important;
        border-radius: 0.5rem !important;
    }

    .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
        background: #f8f9fc !important;
        color: #4e73df !important;
        border: 1px solid #dee2e6 !important;
        border-radius: 0.5rem !important;
    }
    
    table.dataTable thead th {
        background-color: #f8f9fc !important;
        color: #4e73df !important;
        font-weight: 700 !important;
        border-bottom: 2px solid #e3e6f0 !important;
        font-size: 0.85rem !important;
    }

    .nav-pills .nav-link {
        border-radius: 0.5rem;
        padding: 0.5rem 1.25rem;
        font-weight: 600;
        font-size: 0.85rem;
        color: #6c757d;
        transition: all 0.2s;
    }

    .nav-pills .nav-link.active {
        background-color: #4e73df;
        box-shadow: 0 4px 6px rgba(78, 115, 223, 0.2);
    }
    
    /* Flatpickr Modal Z-Index Fix */
    .flatpickr-calendar {
        z-index: 99999 !important;
    }
    .flatpickr-today-button {
        border-top: 1px solid #e6e6e6;
        padding: 8px;
        text-align: center;
        cursor: pointer;
        color: #4e73df;
        font-weight: bold;
        font-size: 0.9rem;
        transition: background 0.2s;
        border-radius: 0 0 12px 12px;
    }
    .flatpickr-today-button:hover {
        background: #f8f9fc;
        color: #2e59d9;
    }

    /* Page Header styling consistent with other reports */
    .page-header-container {
        background: #fff;
        border-radius: 12px;
        padding: 1rem 1.25rem;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        margin-bottom: 1.5rem;
        border: 1px solid #f0f0f0;
    }
    .header-form-controls {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    @media (max-width: 768px) {
        .page-header-container {
            flex-direction: column;
            align-items: flex-start !important;
            gap: 1rem;
        }
        .header-form-controls {
            width: 100%;
            flex-wrap: wrap;
        }
    }
</style>
<link rel="stylesheet" href="{{ asset('vendor/flatpickr/flatpickr.min.css') }}">
@endpush

@section('content')
<div class="container-fluid px-2 px-md-3">
    <!-- Header -->
    <div class="page-header-container d-flex justify-content-between align-items-center mt-3">
        <div class="d-flex align-items-center">
            <div class="ps-3 py-1">
                <h5 class="text-dark mb-0 fw-bold">
                    <i class="fas fa-address-card text-warning me-2"></i> บัตรสังฆะประชาร่วมใจ
                </h5>
                <div class="text-muted small mt-1">ระบบจัดการและเพิ่มข้อมูลการซื้อบัตร | ปีงบประมาณ {{ $budget_year }}</div>
                <div class="text-primary small fw-bold mt-1">
                    <i class="fas fa-calendar-alt me-1"></i> ข้อมูลระหว่างวันที่ {{ DateThai($start_date) }} ถึง {{ DateThai($end_date) }}
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <form action="" method="GET" class="m-0 header-form-controls d-flex align-items-center gap-2">
                <span class="me-1 fw-bold text-muted small">ช่วงวันที่:</span>
                <div class="input-group input-group-sm shadow-sm input-group-date" style="width: 160px !important; border-radius: 8px; overflow: hidden;">
                    <span class="input-group-text bg-white border-end-0 text-primary"><i class="fas fa-calendar-alt"></i></span>
                    <input type="text" name="start_date" id="start_date" class="form-control border-start-0 ps-0" value="{{ $start_date }}" placeholder="วันที่เริ่ม" style="font-size: 0.8rem;">
                </div>
                <div class="input-group input-group-sm shadow-sm input-group-date" style="width: 160px !important; border-radius: 8px; overflow: hidden;">
                    <span class="input-group-text bg-white border-end-0 text-primary"><i class="fas fa-calendar-alt"></i></span>
                    <input type="text" name="end_date" id="end_date" class="form-control border-start-0 ps-0" value="{{ $end_date }}" placeholder="วันที่สิ้นสุด" style="font-size: 0.8rem;">
                </div>
                <div class="input-group input-group-sm shadow-sm input-group-budget" style="width: 250px !important; border-radius: 8px; overflow: hidden;">
                    <select class="form-select border-end-0" name="budget_year" style="font-size: 0.8rem;">
                        @foreach($budget_year_select as $year)
                            <option value="{{ $year->LEAVE_YEAR_ID }}" {{ $budget_year == $year->LEAVE_YEAR_ID ? 'selected' : '' }}>
                                {{ $year->LEAVE_YEAR_NAME }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-warning text-dark px-3 fw-bold" style="font-size: 0.8rem;">
                        <i class="fas fa-search text-dark"></i> ค้นหา
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row mb-4 g-3">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-primary-subtle rounded-lg p-3 text-center" style="border-radius: 12px;">
                <div class="small text-primary fw-bold">ยอดจำหน่ายรวมทั้งสิ้น</div>
                <div class="h3 fw-bold text-primary mb-0 mt-1">{{ number_format(array_sum($chartData['total_income'])) }} บาท</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-lg p-3 text-center" style="border-radius: 12px; background: linear-gradient(135deg, #FFF9E6 0%, #F3D078 100%) !important; border: 1px solid #E8BE55 !important;">
                <div class="small fw-bold" style="color: #785900 !important;">จำนวนบัตรราคา 2,000 บาท</div>
                <div class="h3 fw-bold mb-0 mt-1" style="color: #94710B !important;">{{ number_format(array_sum($chartData['count_2000'])) }} ใบ <span style="font-size: 1rem; font-weight: normal; opacity: 0.85;">({{ number_format(array_sum($chartData['count_2000']) * 2000) }} บาท)</span></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-success-subtle rounded-lg p-3 text-center" style="border-radius: 12px;">
                <div class="small text-success fw-bold">จำนวนบัตรราคา 1,500 บาท</div>
                <div class="h3 fw-bold text-success mb-0 mt-1">{{ number_format(array_sum($chartData['count_1500'])) }} ใบ <span style="font-size: 1rem; font-weight: normal; opacity: 0.85;">({{ number_format(array_sum($chartData['count_1500']) * 1500) }} บาท)</span></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-info-subtle rounded-lg p-3 text-center" style="border-radius: 12px;">
                <div class="small text-info fw-bold">จำนวนบัตรราคา 1,000 บาท</div>
                <div class="h3 fw-bold text-info mb-0 mt-1">{{ number_format(array_sum($chartData['count_1000'])) }} ใบ <span style="font-size: 1rem; font-weight: normal; opacity: 0.85;">({{ number_format(array_sum($chartData['count_1000']) * 1000) }} บาท)</span></div>
            </div>
        </div>
    </div>

    <!-- Chart Card -->
    <div class="card border-0 shadow-sm rounded-lg mb-4" style="border-top: 4px solid #fd7e14 !important;">
        <div class="card-header bg-white border-bottom-0 pt-4 px-4 pb-0">
            <h6 class="m-0 fw-bold text-dark"><i class="fas fa-chart-line me-2 text-warning"></i>สถิติการซื้อบัตร ปีงบประมาณ {{ $budget_year }}</h6>
        </div>
        <div class="card-body px-4 pb-4">
            <div id="skp_chart" style="min-height: 400px;"></div>
        </div>
    </div>

    <!-- Patient List Card -->
    @php
        $total_count = $cards->count();
        $expired_count = $cards->filter(function($card) {
            return $card->ex_date && $card->ex_date->isPast();
        })->count();
        $expiring_count = $cards->filter(function($card) {
            $isExpired = $card->ex_date && $card->ex_date->isPast();
            return !$isExpired && $card->ex_date && $card->ex_date->isBetween(now(), now()->addDays(30));
        })->count();
        $active_count = $total_count - $expired_count - $expiring_count;
    @endphp
    <div class="card border-0 shadow-sm rounded-lg overflow-hidden" style="border-top: 4px solid #4e73df !important;">
        <div class="card-header bg-white border-bottom-0 pt-4 px-4 pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <div class="text-muted small mb-2">
                    <i class="fas fa-calendar-day me-1 text-primary"></i> ข้อมูลตามวันที่ซื้อบัตร: <strong>{{ DateThai($start_date) }}</strong> ถึง <strong>{{ DateThai($end_date) }}</strong>
                </div>
                <ul class="nav nav-pills" id="statusTabs" role="tablist">
                <li class="nav-item me-2" role="presentation">
                    <button class="nav-link active" data-status="active" type="button">
                        <i class="fas fa-check-circle me-2 text-success"></i>ปกติ <span class="badge bg-success ms-1">{{ $active_count }}</span>
                    </button>
                </li>
                <li class="nav-item me-2" role="presentation">
                    <button class="nav-link" data-status="expiring" type="button">
                        <i class="fas fa-exclamation-triangle me-2 text-warning"></i>ใกล้หมดอายุ <span class="badge bg-warning text-dark ms-1">{{ $expiring_count }}</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-status="expired" type="button">
                        <i class="fas fa-exclamation-circle me-2 text-danger"></i>หมดอายุ <span class="badge bg-danger ms-1">{{ $expired_count }}</span>
                    </button>
                </li>
                </ul>
            </div>
            @if(auth()->user()->canModule('skpcard.index', 'create'))
            <button class="btn btn-warning shadow-sm rounded-pill px-4 text-dark fw-bold btn-sm mb-2" data-bs-toggle="modal" data-bs-target="#addCardModal">
                <i class="fas fa-plus-circle me-2"></i>เพิ่มข้อมูล
            </button>
            @endif
        </div>
        <div class="table-responsive p-3">
            <table id="skpcard_table" class="table table-hover align-middle mb-0 w-100">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>ข้อมูลผู้ถือบัตร</th>
                        <th>วันที่ซื้อ</th>
                        <th>วันหมดอายุ</th>
                        <th>ราคา</th>
                        <th>เลขที่ใบเสร็จ</th>
                        <th class="text-center">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($cards as $index => $card)
                    @php
                        $isExpired = $card->ex_date && $card->ex_date->isPast();
                        $isExpiring = !$isExpired && $card->ex_date && $card->ex_date->isBetween(now(), now()->addDays(30));
                        $status = $isExpired ? 'expired' : ($isExpiring ? 'expiring' : 'active');
                        $th_months = ["", "ม.ค.", "ก.พ.", "มี.ค.", "เม.ย.", "พ.ค.", "มิ.ย.", "ก.ค.", "ส.ค.", "ก.ย.", "ต.ค.", "พ.ย.", "ธ.ค."];
                    @endphp
                    <tr data-status="{{ $status }}">
                        <td class="text-muted small">{{ $index + 1 }}</td>
                        <td>
                            <div class="fw-bold">{{ $card->name }}</div>
                            <div class="small text-muted"><i class="fas fa-id-card me-1 small"></i>{{ $card->cid }}</div>
                            <div class="small text-muted"><i class="fas fa-phone me-1 small"></i>{{ $card->phone ?: '-' }}</div>
                        </td>
                        <td>{{ $card->buy_date ? $card->buy_date->format('j') . ' ' . $th_months[(int)$card->buy_date->format('m')] . ' ' . ($card->buy_date->format('Y') + 543) : '-' }}</td>
                        <td>
                            @if($isExpired)
                                <span class="badge bg-danger-subtle text-danger rounded-pill px-3">
                                    {{ $card->ex_date ? $card->ex_date->format('j') . ' ' . $th_months[(int)$card->ex_date->format('m')] . ' ' . ($card->ex_date->format('Y') + 543) : '-' }} (หมดอายุ)
                                </span>
                            @elseif($isExpiring)
                                <span class="badge bg-warning-subtle text-warning rounded-pill px-3" style="background-color: #fff3cd !important; color: #856404 !important;">
                                    {{ $card->ex_date ? $card->ex_date->format('j') . ' ' . $th_months[(int)$card->ex_date->format('m')] . ' ' . ($card->ex_date->format('Y') + 543) : '-' }} (ใกล้หมดอายุ)
                                </span>
                            @else
                                <span class="badge bg-success-subtle text-success rounded-pill px-3">
                                    {{ $card->ex_date ? $card->ex_date->format('j') . ' ' . $th_months[(int)$card->ex_date->format('m')] . ' ' . ($card->ex_date->format('Y') + 543) : '-' }}
                                </span>
                            @endif
                        </td>
                        <td><span class="fw-bold {{ (float)$card->price >= 1500 ? 'text-success' : 'text-info' }}">{{ number_format((float)$card->price, 2) }}</span> ฿</td>
                        <td><code>{{ $card->rcpt ?: '-' }}</code></td>
                        <td class="text-center">
                            @php
                                $canEditCard = auth()->user()->canModule('skpcard.index', 'edit');
                                $canDeleteCard = auth()->user()->canModule('skpcard.index', 'delete');
                            @endphp
                            @if($canEditCard || $canDeleteCard)
                            <div class="btn-group shadow-sm">
                                @if($canEditCard)
                                <button class="btn btn-white btn-sm edit-card" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#editCardModal"
                                    data-card="{{ json_encode($card) }}">
                                    <i class="fas fa-edit text-primary"></i>
                                </button>
                                @endif
                                @if($canDeleteCard)
                                <form action="{{ route('skpcard.destroy', $card) }}" method="POST" class="d-inline delete-card-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" class="btn btn-white btn-sm btn-delete-card">
                                        <i class="fas fa-trash-alt text-danger"></i>
                                    </button>
                                </form>
                                @endif
                            </div>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Card Modal -->
<div class="modal fade" id="addCardModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-warning text-dark border-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-2"></i>เพิ่มข้อมูลการซื้อบัตรใหม่</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('skpcard.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">เลขบัตรประชาชน (CID)</label>
                            <input type="text" name="cid" class="form-control" maxlength="13" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold small">ชื่อ-นามสกุล</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">วันเกิด</label>
                            <input type="text" name="birthday" id="add_birthday" class="form-control" placeholder="เลือกวันเกิด">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">เบอร์โทรศัพท์</label>
                            <input type="text" name="phone" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">ราคาบัตร</label>
                            <select name="price" id="add_price" class="form-select" required>
                                <option value="2000.00">2000</option>
                                <option value="1500.00">1500</option>
                                <option value="1000.00" selected>1000</option>
                                <option value="0.00">0.00</option>
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-bold small">ที่อยู่</label>
                            <textarea name="address" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">วันที่ซื้อบัตร</label>
                            <input type="text" name="buy_date" id="add_buy_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">เลขที่ใบเสร็จ</label>
                            <input type="text" name="rcpt" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-warning px-4 shadow-sm fw-bold">บันทึกข้อมูล</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Card Modal -->
<div class="modal fade" id="editCardModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white border-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2"></i>แก้ไขข้อมูลการซื้อบัตร</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editCardForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">เลขบัตรประชาชน (CID)</label>
                            <input type="text" name="cid" id="edit_cid" class="form-control" maxlength="13" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold small">ชื่อ-นามสกุล</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">วันเกิด</label>
                            <input type="text" name="birthday" id="edit_birthday" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">เบอร์โทรศัพท์</label>
                            <input type="text" name="phone" id="edit_phone" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">ราคาบัตร</label>
                            <select name="price" id="edit_price" class="form-select" required>
                                <option value="2000.00">2000</option>
                                <option value="1500.00">1500</option>
                                <option value="1000.00">1000</option>
                                <option value="0.00">0.00</option>
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-bold small">ที่อยู่</label>
                            <textarea name="address" id="edit_address" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">วันที่ซื้อบัตร</label>
                            <input type="text" name="buy_date" id="edit_buy_date" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">เลขที่ใบเสร็จ</label>
                            <input type="text" name="rcpt" id="edit_rcpt" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary px-4 shadow-sm fw-bold text-white">อัปเดตข้อมูล</button>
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
<script src="{{ asset('vendor/flatpickr/flatpickr.min.js') }}"></script>
<script src="{{ asset('vendor/flatpickr/th.js') }}"></script>
<script src="{{ asset('vendor/apexcharts/apexcharts.min.js') }}"></script>

<script>
    $(document).ready(function() {
        // Initialize Flatpickr instances with Thai B.E. offset display
        const yearOffset = 543;
        const commonConfig = {
            locale: "th",
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "j M Y",
            allowInput: false,
            onReady: function(selectedDates, dateStr, instance) {
                if (instance.altInput) {
                    const date = instance.selectedDates[0] || (instance.input.value ? new Date(instance.input.value) : null);
                    if (date && !isNaN(date.getTime())) {
                        const day = date.getDate();
                        const month = instance.l10n.months.shorthand[date.getMonth()];
                        const year = date.getFullYear() + yearOffset;
                        instance.altInput.value = `${day} ${month} ${year}`;
                    }
                }
                
                // Add Today Button
                const container = instance.calendarContainer;
                if (container && !container.querySelector('.flatpickr-today-button')) {
                    const btn = document.createElement("div");
                    btn.className = "flatpickr-today-button";
                    btn.innerHTML = '<i class="fas fa-calendar-day me-1"></i> วันนี้';
                    btn.addEventListener("mousedown", function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        instance.setDate(new Date());
                        instance.close();
                    });
                    container.appendChild(btn);
                }
            },
            onChange: function(selectedDates, dateStr, instance) {
                if (instance.altInput && selectedDates.length > 0) {
                    const date = selectedDates[0];
                    setTimeout(() => {
                        const day = date.getDate();
                        const month = instance.l10n.months.shorthand[date.getMonth()];
                        const year = date.getFullYear() + yearOffset;
                        instance.altInput.value = `${day} ${month} ${year}`;
                    }, 10);
                }
            }
        };

        const addBirthdayPicker = flatpickr("#add_birthday", commonConfig);
        const addBuyDatePicker = flatpickr("#add_buy_date", commonConfig);
        const editBirthdayPicker = flatpickr("#edit_birthday", commonConfig);
        const editBuyDatePicker = flatpickr("#edit_buy_date", commonConfig);
        const startPicker = flatpickr("#start_date", commonConfig);
        const endPicker = flatpickr("#end_date", commonConfig);

        // Update start_date and end_date based on budget_year change
        $('select[name="budget_year"]').on('change', function() {
            var selectedYear = parseInt($(this).val());
            if(!isNaN(selectedYear)) {
                // Calculate budget year ranges
                var startYear = selectedYear - 544; // Example: 2567 -> 2023
                var endYear = selectedYear - 543;   // Example: 2567 -> 2024
                var startDateStr = startYear + "-10-01";
                var endDateStr = endYear + "-09-30";
                
                setTimeout(() => {
                    if (typeof startPicker !== 'undefined' && startPicker) startPicker.setDate(startDateStr, true);
                    if (typeof endPicker !== 'undefined' && endPicker) endPicker.setDate(endDateStr, true);
                }, 50);
            }
        });

        // Chart Initialization
        const chartOptions = {
            series: [
                {
                    name: 'บัตร 2,000 ฿ (ใบ)',
                    type: 'column',
                    data: @json($chartData['count_2000'])
                },
                {
                    name: 'บัตร 1,500 ฿ (ใบ)',
                    type: 'column',
                    data: @json($chartData['count_1500'])
                },
                {
                    name: 'บัตร 1,000 ฿ (ใบ)',
                    type: 'column',
                    data: @json($chartData['count_1000'])
                },
                {
                    name: 'รายได้รวม (บาท)',
                    type: 'line',
                    data: @json($chartData['total_income'])
                }
            ],
            chart: {
                height: 400,
                type: 'line',
                toolbar: {
                    show: true,
                    tools: {
                        download: true,
                        selection: false,
                        zoom: false,
                        zoomin: false,
                        zoomout: false,
                        pan: false,
                        reset: false
                    }
                }
            },
            stroke: {
                width: [0, 0, 0, 4], 
                curve: 'smooth'
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '60%', 
                    borderRadius: 2,
                    dataLabels: {
                        position: 'center', // Put labels inside bars
                    },
                }
            },
            dataLabels: {
                enabled: true,
                enabledOnSeries: [0, 1, 2, 3], // Show on all
                formatter: function (val) {
                    return val.toLocaleString();
                },
                background: {
                    enabled: false // Remove the background box
                },
                style: {
                    fontSize: '11px',
                    colors: ["#ffffff", "#ffffff", "#ffffff", "#304758"] // White for bars, Dark for line
                }
            },
            colors: ['#fd7e14', '#198754', '#0dcaf0', '#f1c40f'], // Orange, Green, Cyan, Yellow
            labels: @json($chartData['labels']),
            xaxis: {
                type: 'category'
            },
            yaxis: [
                {
                    seriesName: 'บัตร 2,000 ฿ (ใบ)',
                    title: {
                        text: 'จำนวนบัตร (ใบ)',
                    },
                    labels: {
                        formatter: function(val) { return val.toFixed(0); }
                    }
                },
                {
                    seriesName: 'บัตร 2,000 ฿ (ใบ)',
                    show: false
                },
                {
                    seriesName: 'บัตร 2,000 ฿ (ใบ)',
                    show: false
                },
                {
                    seriesName: 'รายได้รวม (บาท)',
                    opposite: true,
                    title: {
                        text: 'รายได้รวม (บาท)'
                    },
                    labels: {
                        formatter: function (val) {
                            return val.toLocaleString();
                        }
                    }
                }
            ],
            tooltip: {
                shared: true,
                intersect: false,
                y: {
                    formatter: function (y) {
                        if (typeof y !== "undefined") {
                            return y.toLocaleString();
                        }
                        return y;
                    }
                }
            },
            legend: {
                position: 'top'
            }
        };

        const chart = new ApexCharts(document.querySelector("#skp_chart"), chartOptions);
        chart.render();
        // Custom DataTables filter for status
        $.fn.dataTable.ext.search.push(
            function(settings, data, dataIndex) {
                const activeStatus = $('#statusTabs .nav-link.active').data('status');
                if (activeStatus === 'all') return true;
                
                const rowStatus = $(settings.aoData[dataIndex].nTr).data('status');
                return rowStatus === activeStatus;
            }
        );

        const table = $('#skpcard_table').DataTable({
            dom: '<"d-flex justify-content-between align-items-center mb-3"<"d-flex align-items-center"l><"d-flex align-items-center gap-3"fB>>rt<"d-flex justify-content-between align-items-center mt-3"ip>',
            buttons: [
                {
                    extend: 'excelHtml5',
                    text: '<i class="fas fa-file-excel me-1"></i> Excel',
                    className: 'btn btn-success',
                    title: 'ข้อมูลการซื้อบัตรสังฆะประชาร่วมใจ',
                    exportOptions: {
                        columns: [0, 1, 2, 3, 4, 5]
                    }
                }
            ],
            language: {
                search: "ค้นหา:",
                lengthMenu: "แสดง _MENU_ รายการ",
                info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ",
                infoEmpty: "ไม่มีข้อมูล",
                infoFiltered: "(ค้นหาจากทั้งหมด _MAX_ รายการ)",
                paginate: {
                    previous: "ก่อนหน้า",
                    next: "ถัดไป"
                }
            },
            pageLength: 10,
            order: [[0, 'desc']]
        });

        // Tab click handling
        $('#statusTabs .nav-link').on('click', function() {
            $('#statusTabs .nav-link').removeClass('active');
            $(this).addClass('active');
            table.draw();
        });
    });

    // Edit Card Modal Population
    document.querySelectorAll('.edit-card').forEach(button => {
        button.addEventListener('click', function() {
            const card = JSON.parse(this.dataset.card);
            const form = document.getElementById('editCardForm');
            form.action = `{{ url('/') }}/skpcard/${card.id}`;
            
            document.getElementById('edit_cid').value = card.cid;
            document.getElementById('edit_name').value = card.name;
            
            // Update datepicker values
            if (card.birthday) {
                editBirthdayPicker.setDate(card.birthday.substring(0, 10), true);
            } else {
                editBirthdayPicker.clear();
            }
            
            document.getElementById('edit_phone').value = card.phone;
            
            // Set select value for price
            const priceVal = parseFloat(card.price).toFixed(2);
            $('#edit_price').val(priceVal);
            
            document.getElementById('edit_address').value = card.address;
            
            // Update datepicker values
            if (card.buy_date) {
                editBuyDatePicker.setDate(card.buy_date.substring(0, 10), true);
            } else {
                editBuyDatePicker.clear();
            }
            
            document.getElementById('edit_rcpt').value = card.rcpt;
        });
    });

    // Delete Card Confirmation
    document.querySelectorAll('.btn-delete-card').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const form = this.closest('form');
            Swal.fire({
                title: 'ยืนยันการลบข้อมูล?',
                text: "ข้อมูลการซื้อบัตรนี้จะถูกลบออกจากระบบอย่างถาวร",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'ใช่, ลบเลย!',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
</script>
@endpush
