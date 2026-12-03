@extends('layouts.app')

@section('title', 'รายการร้องเรียน / เสนอแนะ / ชมเชย')

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/flatpickr/flatpickr.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/datatables/jquery.dataTables.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/datatables/buttons.dataTables.min.css') }}">
    <style>
        .page-header-container {
            background: #ffffff;
            border-radius: 16px;
            padding: 1rem 1.25rem;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
            border: 1px solid #edf2f7;
            margin-bottom: 1rem;
        }

        .header-form-controls {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .flatpickr-today-button {
            border-top: 1px solid #e6e6e6;
            padding: 8px;
            text-align: center;
            cursor: pointer;
            color: #4e73df;
            font-weight: 700;
            font-size: 0.88rem;
            transition: background 0.2s;
            border-radius: 0 0 12px 12px;
        }

        .flatpickr-today-button:hover {
            background: #f8f9fc;
            color: #2e59d9;
        }

        /* ─── DataTables Premium Standard Overrides ─── */
        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_filter input {
            border: 1px solid #dee2e6 !important;
            border-radius: 0.5rem !important;
            padding: 0.25rem 0.65rem !important;
            outline: none !important;
            font-size: 0.82rem !important;
        }

        .dt-buttons .btn-success {
            background-color: #198754 !important;
            border-color: #198754 !important;
            color: #ffffff !important;
            border-radius: 0.45rem !important;
            font-weight: 600 !important;
            padding: 0.28rem 0.7rem !important;
            font-size: 0.78rem !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 0.4rem !important;
            box-shadow: 0 2px 4px rgba(25, 135, 84, 0.2) !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: #4e73df !important;
            color: #ffffff !important;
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
            font-size: 0.84rem !important;
            white-space: nowrap;
        }

        table.dataTable.no-footer {
            border-bottom: 1px solid #e3e6f0 !important;
        }

        .dataTables_wrapper .dataTables_filter {
            margin-bottom: 0;
        }

        .dataTables_wrapper .dataTables_filter label {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 0;
            font-size: 0.84rem;
        }

        .dt-buttons {
            margin-bottom: 0 !important;
            display: flex !important;
            align-items: center !important;
        }

        .stat-filter-card {
            border-radius: 14px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .stat-filter-card:hover {
            transform: translateY(-3px);
        }
    </style>
@endpush

@section('content')
<div class="container-fluid px-2 px-md-4">

    {{-- Page Header + Thai Buddhist Era Calendar & Budget Year Picker --}}
    <div class="page-header-container d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="min-w-0">
            <h4 class="fw-bold mb-0 d-flex align-items-center flex-wrap gap-2" style="color:#1565c0; font-size: 1.2rem;">
                <span>
                    <i class="fas fa-comment-dots me-2" style="color:#00897b;"></i>
                    รายการแสดงความคิดเห็น / เสนอแนะ / ร้องเรียน
                </span>
            </h4>
            <div class="text-muted small mt-1 d-flex flex-wrap align-items-center gap-2">
                <span>ข้อมูลที่ประชาชนส่งเข้ามาผ่านแบบฟอร์มออนไลน์</span>
                <span class="text-primary fw-semibold">
                    <i class="fas fa-calendar-check me-1"></i>{{ DateThai($start_date) }} – {{ DateThai($end_date) }}
                </span>
            </div>
        </div>

        <form action="{{ route('customer_complain.index') }}" method="GET" class="m-0 header-form-controls">
            @if($selectedType !== '')
                <input type="hidden" name="type" value="{{ $selectedType }}">
            @endif

            <span class="me-1 fw-bold text-muted small">ช่วงวันที่:</span>

            <!-- วันที่เริ่มต้น -->
            <div class="input-group input-group-sm shadow-sm input-group-date" style="border-radius: 8px; overflow: hidden; width: 158px;">
                <span class="input-group-text bg-white border-end-0 text-primary">
                    <i class="fas fa-calendar-alt"></i>
                </span>
                <input type="text" name="start_date" id="start_date" class="form-control border-start-0 ps-0 bg-white"
                       value="{{ $start_date }}" placeholder="วันที่เริ่ม" style="font-size: 0.8rem;" readonly>
            </div>

            <!-- วันที่สิ้นสุด -->
            <div class="input-group input-group-sm shadow-sm input-group-date" style="border-radius: 8px; overflow: hidden; width: 158px;">
                <span class="input-group-text bg-white border-end-0 text-primary">
                    <i class="fas fa-calendar-alt"></i>
                </span>
                <input type="text" name="end_date" id="end_date" class="form-control border-start-0 ps-0 bg-white"
                       value="{{ $end_date }}" placeholder="วันที่สิ้นสุด" style="font-size: 0.8rem;" readonly>
            </div>

            <!-- เลือกปีงบประมาณ + ปุ่มค้นหา -->
            <div class="input-group input-group-sm shadow-sm input-group-budget" style="border-radius: 8px; overflow: hidden; width: 245px;">
                <select class="form-select border-end-0" name="budget_year" style="font-size: 0.8rem;">
                    @foreach ($budget_year_select as $row)
                        <option value="{{ $row->LEAVE_YEAR_ID }}"
                            {{ (int) $budget_year === (int) $row->LEAVE_YEAR_ID ? 'selected' : '' }}>
                            {{ $row->LEAVE_YEAR_NAME }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-primary px-3 fw-semibold" style="font-size: 0.8rem;">
                    <i class="fas fa-search me-1"></i> ค้นหา
                </button>
            </div>

            <a href="{{ route('customer_complain.create') }}" target="_blank"
               class="btn btn-sm btn-outline-primary text-nowrap" style="border-radius: 8px;">
                <i class="fas fa-external-link-alt me-1"></i> เปิดหน้าฟอร์ม
            </a>
        </form>
    </div>

    {{-- URL Share Card --}}
    <div class="card border-0 shadow-sm mb-3" style="border-radius:12px; overflow:hidden;">
        <div class="card-body py-2 px-3">
            <div class="d-flex flex-wrap flex-sm-nowrap align-items-center gap-2">
                <span class="small fw-semibold text-muted text-nowrap flex-shrink-0">
                    <i class="fas fa-link me-1 text-primary"></i> ลิงก์ฟอร์ม
                </span>
                <input type="text" id="shareUrl"
                       class="form-control form-control-sm bg-light border-0"
                       style="font-size:.82rem; border-radius:6px; flex: 1 1 160px; width: auto; min-width: 0;"
                       value="{{ route('customer_complain.create') }}"
                       readonly>
                <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-auto ms-sm-0">
                    <button class="btn btn-primary btn-sm px-3 text-nowrap" id="copyBtn"
                            onclick="copyUrl()" style="border-radius:6px;">
                        <i class="fas fa-copy me-1"></i> Copy
                    </button>
                    <button class="btn btn-outline-secondary btn-sm text-nowrap" onclick="showQR()" style="border-radius:6px;">
                        <i class="fas fa-qrcode me-1"></i> QR Code
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Stats row (Filtered by Selected Date Range) --}}
    @php
        $dateParams = [
            'start_date' => $start_date,
            'end_date' => $end_date,
            'budget_year' => $budget_year,
        ];
    @endphp
    <div class="row g-3 mb-4">
        @foreach([
            ['label'=>'ทั้งหมด',      'val'=>$total,    'icon'=>'fa-comments',  'color'=>'#1976d2', 'bg'=>'#e3f0fd', 'type'=>''],
            ['label'=>'คำชมเชย',      'val'=>$praise,   'icon'=>'fa-thumbs-up', 'color'=>'#388e3c', 'bg'=>'#e8f5e9', 'type'=>'คำชมเชย'],
            ['label'=>'ข้อเสนอแนะ',  'val'=>$suggest,  'icon'=>'fa-lightbulb', 'color'=>'#f57c00', 'bg'=>'#fff3e0', 'type'=>'ข้อเสนอแนะ'],
            ['label'=>'ข้อร้องเรียน','val'=>$complain, 'icon'=>'fa-bullhorn',  'color'=>'#c62828', 'bg'=>'#ffebee', 'type'=>'ข้อร้องเรียน'],
        ] as $s)
        @php
            $isActive = ($selectedType === $s['type']);
            $cardParams = $s['type'] !== '' ? array_merge($dateParams, ['type' => $s['type']]) : $dateParams;
        @endphp
        <div class="col-6 col-md-3">
            <a href="{{ route('customer_complain.index', $cardParams) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100 stat-filter-card"
                     style="{{ $isActive ? 'border: 2px solid ' . $s['color'] . ' !important; transform: translateY(-3px); box-shadow: 0 6px 15px rgba(0,0,0,0.1) !important;' : '' }}">
                    <div class="card-body d-flex align-items-center gap-3 py-3">
                        <div style="width:44px;height:44px;border-radius:10px;background:{{ $s['bg'] }};
                                    display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="fas {{ $s['icon'] }}" style="color:{{ $s['color'] }};font-size:18px;"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="fw-bold" style="font-size:1.35rem;color:{{ $s['color'] }};line-height:1.1;">
                                {{ number_format($s['val']) }}
                            </div>
                            <div class="small text-muted text-truncate">{{ $s['label'] }}</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        @endforeach
    </div>

    {{-- DataTables Card (SmartData Premium Standard) --}}
    <div class="card border-0 shadow-sm" style="border-radius:15px;">
        <div class="card-header bg-light py-3 px-3 px-md-4 border-0 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-radius: 15px 15px 0 0;">
            <h6 class="fw-bold mb-0 text-primary">
                <i class="fas fa-table me-2"></i>
                ตารางรายการ{{ $selectedType !== '' ? ' (' . $selectedType . ')' : 'ทั้งหมด' }}
            </h6>
            <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary px-3 py-1">
                พบ {{ number_format($complains->count()) }} รายการ
            </span>
        </div>
        <div class="card-body p-3 p-md-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="complainTable" style="width: 100%; font-size:.875rem;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 48px;">#</th>
                            <th>ประเภท</th>
                            <th>ชื่อ-สกุล</th>
                            <th style="min-width: 240px;">รายละเอียด</th>
                            <th class="text-center">ติดต่อกลับ</th>
                            <th>เบอร์ / Email</th>
                            <th class="text-center">สถานะ</th>
                            <th>วันที่รับเรื่อง</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($complains as $item)
                        @php
                            $thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
                            $dateTextText = $item->created_at->day . ' ' . $thaiMonths[$item->created_at->month] . ' ' . ($item->created_at->year + 543);
                            $typeMap = [
                                'คำชมเชย'     => ['bg'=>'#e8f5e9','color'=>'#2e7d32','icon'=>'fa-thumbs-up'],
                                'ข้อเสนอแนะ' => ['bg'=>'#fff3e0','color'=>'#e65100','icon'=>'fa-lightbulb'],
                                'ข้อร้องเรียน'=> ['bg'=>'#ffebee','color'=>'#b71c1c','icon'=>'fa-bullhorn'],
                                'อื่น ๆ'     => ['bg'=>'#f3e5f5','color'=>'#6a1b9a','icon'=>'fa-ellipsis'],
                            ];
                            $t = $typeMap[$item->type] ?? ['bg'=>'#f1f5f9','color'=>'#64748b','icon'=>'fa-circle'];
                            $stMap = [
                                'รอดำเนินการ'    => ['bg'=>'#fff8e1','color'=>'#f57f17'],
                                'กำลังดำเนินการ' => ['bg'=>'#e3f0fd','color'=>'#1565c0'],
                                'เสร็จสิ้น'      => ['bg'=>'#e8f5e9','color'=>'#2e7d32'],
                            ];
                            $st = $stMap[$item->status] ?? ['bg'=>'#f1f5f9','color'=>'#64748b'];
                        @endphp
                        <tr>
                            <td class="text-center text-muted fw-semibold">{{ $loop->iteration }}</td>

                            {{-- Type badge --}}
                            <td class="text-nowrap">
                                <span class="badge d-inline-flex align-items-center gap-1 px-2 py-1"
                                      style="background:{{ $t['bg'] }};color:{{ $t['color'] }};border-radius:7px;font-weight:600;font-size:.78rem;">
                                    <i class="fas {{ $t['icon'] }}" style="font-size:11px;"></i>
                                    {{ $item->type }}
                                </span>
                            </td>

                            <td>
                                @if($item->name)
                                    {{ $item->name }}
                                @else
                                    <span class="text-muted fst-italic small">ไม่ระบุ</span>
                                @endif
                            </td>

                            <td>
                                @if($item->detail)
                                    <div class="d-flex align-items-center justify-content-between gap-2" style="max-width:380px;">
                                        <span class="d-inline-block text-truncate flex-grow-1" style="max-width:340px;"
                                              data-bs-toggle="tooltip" title="{{ $item->detail }}">
                                            {{ $item->detail }}
                                        </span>
                                        <button type="button" class="btn btn-link text-primary p-0 border-0 flex-shrink-0 no-export"
                                                style="text-decoration: none;"
                                                onclick="showComplainDetail({{ json_encode($item) }}, '{{ $dateTextText }} {{ $item->created_at->format('H:i') }} น.')"
                                                title="ดูรายละเอียดทั้งหมด">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                @else
                                    <span class="text-muted fst-italic small">-</span>
                                @endif
                            </td>

                            {{-- Callback --}}
                            <td class="text-center text-nowrap">
                                @if($item->call_back === 'ต้องการ')
                                    <span class="badge" style="background:#e3f0fd;color:#1565c0;border-radius:6px;">
                                        <i class="fas fa-phone me-1" style="font-size:10px;"></i> ต้องการ
                                    </span>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>

                            <td class="small text-nowrap">
                                @if($item->phone)
                                    <div><i class="fas fa-mobile-screen me-1 text-muted" style="font-size:11px;"></i>{{ $item->phone }}</div>
                                @endif
                                @if($item->email)
                                    <div><i class="fas fa-envelope me-1 text-muted" style="font-size:11px;"></i>{{ $item->email }}</div>
                                @endif
                                @if(!$item->phone && !$item->email)
                                    <span class="text-muted">-</span>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td class="text-center text-nowrap">
                                <span class="badge px-2 py-1"
                                      style="background:{{ $st['bg'] }};color:{{ $st['color'] }};border-radius:6px;font-size:.78rem;font-weight:600;">
                                    {{ $item->status }}
                                </span>
                            </td>

                            <td class="small text-muted text-nowrap" data-order="{{ $item->created_at->timestamp }}">
                                {{ $dateTextText }}<br>
                                <span style="font-size:.75rem;">{{ $item->created_at->format('H:i') }} น.</span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

{{-- QR Code Modal --}}
<div class="modal fade" id="qrModal" tabindex="-1" aria-labelledby="qrModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:360px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius:18px; overflow:hidden;">
            <div class="modal-header border-0 pb-0 px-4 pt-4">
                <h6 class="modal-title fw-bold" id="qrModalLabel">
                    <i class="fas fa-qrcode me-2 text-primary"></i> QR Code ฟอร์มรับความคิดเห็น
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center px-4 py-3">
                <p class="small text-muted mb-3">สแกน QR Code เพื่อเข้าสู่ฟอร์มแสดงความคิดเห็น</p>
                <div style="display:inline-block; padding:16px; background:#fff;
                            border-radius:14px; border:1px solid #e2e8f0;
                            box-shadow:0 2px 12px rgba(0,0,0,.07);">
                    <img id="qrImage"
                          src="{{ route('customer_complain.qrcode') }}"
                          alt="QR Code"
                          width="240" height="240"
                          style="display:block; border-radius:6px;">
                </div>
                <p class="small text-muted mt-3 mb-0" style="font-size:.75rem; word-break:break-all;">
                    {{ route('customer_complain.create') }}
                </p>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-2 gap-2">
                <button class="btn btn-outline-secondary btn-sm flex-fill" data-bs-dismiss="modal">
                    <i class="fas fa-xmark me-1"></i> ปิด
                </button>
                <button class="btn btn-success btn-sm flex-fill" onclick="downloadQR()">
                    <i class="fas fa-download me-1"></i> โหลด QR Code
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Complain Detail Modal --}}
<div class="modal fade" id="complainDetailModal" tabindex="-1" aria-labelledby="complainDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius:18px; overflow:hidden;">
            <div class="modal-header border-0 pb-0 px-4 pt-4">
                <h5 class="modal-title fw-bold" id="complainDetailModalLabel" style="color:#1565c0;">
                    <i class="fas fa-file-alt me-2" style="color:#00897b;"></i> รายละเอียดความคิดเห็น / ร้องเรียน
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 h-100">
                            <div class="small text-muted mb-1"><i class="fas fa-tag me-1"></i> ประเภท</div>
                            <div id="md-type" class="fw-bold fs-6"></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 h-100">
                            <div class="small text-muted mb-1"><i class="fas fa-clock me-1"></i> วันที่รับเรื่อง</div>
                            <div id="md-date" class="fw-bold fs-6"></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 h-100">
                            <div class="small text-muted mb-1"><i class="fas fa-user me-1"></i> ชื่อ-สกุล ผู้ส่ง</div>
                            <div id="md-name" class="fw-bold fs-6"></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 h-100">
                            <div class="small text-muted mb-1"><i class="fas fa-info-circle me-1"></i> สถานะ</div>
                            <div id="md-status"></div>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="p-3 bg-light rounded-3">
                            <div class="small text-muted mb-2"><i class="fas fa-align-left me-1"></i> รายละเอียด / ข้อความ</div>
                            <div id="md-detail" class="bg-white p-3 rounded-2 border" style="white-space: pre-wrap; word-break: break-word; min-height: 120px;"></div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded-3 h-100">
                            <div class="small text-muted mb-1"><i class="fas fa-reply me-1"></i> การติดต่อกลับ</div>
                            <div id="md-callback" class="fw-bold"></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded-3 h-100">
                            <div class="small text-muted mb-1"><i class="fas fa-phone me-1"></i> เบอร์โทรศัพท์</div>
                            <div id="md-phone" class="fw-bold"></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded-3 h-100">
                            <div class="small text-muted mb-1"><i class="fas fa-envelope me-1"></i> Email</div>
                            <div id="md-email" class="fw-bold"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-2">
                <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal" style="border-radius:6px;">
                    <i class="fas fa-xmark me-1"></i> ปิด
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/jquery/jquery-3.7.1.min.js') }}"></script>
<script src="{{ asset('vendor/flatpickr/flatpickr.min.js') }}"></script>
<script src="{{ asset('vendor/flatpickr/th.js') }}"></script>
<script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/dataTables.buttons.min.js') }}"></script>
<script src="{{ asset('vendor/jszip/jszip.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/buttons.html5.min.js') }}"></script>

<script>
    const formUrl     = @json(route('customer_complain.create'));
    const qrcodeRoute = @json(route('customer_complain.qrcode'));

    function initTooltips() {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
            if (!bootstrap.Tooltip.getInstance(el)) {
                new bootstrap.Tooltip(el, { placement: 'top' });
            }
        });
    }

    $(document).ready(function() {
        // ─── 1. Thai Buddhist Era Flatpickr Standard (Input + Calendar Header in BE) ───
        if (typeof flatpickr !== 'undefined') {
            const yearOffset = 543;

            const syncThaiDisplay = (instance) => {
                // Convert popup calendar header year to BE (e.g. 2026 -> 2569)
                if (instance.currentYearElement) {
                    instance.currentYearElement.value = instance.currentYear + yearOffset;
                }
                // Convert altInput text to BE (e.g. 1 ต.ค. 2569)
                if (instance.altInput) {
                    const date = instance.selectedDates[0] || (instance.input.value ? new Date(instance.input.value) : null);
                    if (date && !isNaN(date.getTime())) {
                        const day = date.getDate();
                        const month = instance.l10n.months.shorthand[date.getMonth()];
                        const year = date.getFullYear() + yearOffset;
                        instance.altInput.value = `${day} ${month} ${year}`;
                    }
                }
            };

            const commonConfig = {
                locale: "th",
                dateFormat: "Y-m-d",
                altInput: true,
                altFormat: "j M Y",
                allowInput: false,
                disableMobile: true,
                onReady: function(selectedDates, dateStr, instance) {
                    syncThaiDisplay(instance);

                    // Intercept manual BE year typing in header input
                    if (instance.currentYearElement) {
                        instance.currentYearElement.addEventListener('change', function() {
                            const typed = parseInt(this.value, 10);
                            if (!isNaN(typed) && typed > 2400) {
                                instance.changeYear(typed - yearOffset);
                                syncThaiDisplay(instance);
                            }
                        });
                    }

                    // Add "วันนี้" quick button at bottom of calendar
                    const container = instance.calendarContainer;
                    if (container && !container.querySelector('.flatpickr-today-button')) {
                        const btn = document.createElement("div");
                        btn.className = "flatpickr-today-button";
                        btn.innerHTML = '<i class="fas fa-calendar-day me-1"></i> วันนี้';
                        btn.addEventListener("mousedown", function(e) {
                            e.preventDefault();
                            instance.setDate(new Date(), true);
                            syncThaiDisplay(instance);
                            instance.close();
                        });
                        container.appendChild(btn);
                    }
                },
                onOpen: function(selectedDates, dateStr, instance) {
                    setTimeout(() => syncThaiDisplay(instance), 0);
                },
                onMonthChange: function(selectedDates, dateStr, instance) {
                    setTimeout(() => syncThaiDisplay(instance), 0);
                },
                onYearChange: function(selectedDates, dateStr, instance) {
                    setTimeout(() => syncThaiDisplay(instance), 0);
                },
                onChange: function(selectedDates, dateStr, instance) {
                    setTimeout(() => syncThaiDisplay(instance), 10);
                }
            };

            const startPicker = flatpickr("#start_date", commonConfig);
            const endPicker = flatpickr("#end_date", commonConfig);

            // Auto-sync date range when changing budget year
            $('select[name="budget_year"]').on('change', function() {
                const selectedYear = parseInt($(this).val(), 10);
                if (!isNaN(selectedYear)) {
                    const startYear = selectedYear - 544;
                    const endYear = selectedYear - 543;
                    setTimeout(() => {
                        if (startPicker) {
                            startPicker.setDate(startYear + "-10-01", true);
                            syncThaiDisplay(startPicker);
                        }
                        if (endPicker) {
                            endPicker.setDate(endYear + "-09-30", true);
                            syncThaiDisplay(endPicker);
                        }
                    }, 30);
                }
            });
        }

        // ─── 2. DataTables Premium Standard ───
        $('#complainTable').DataTable({
            dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-2"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
            buttons: [{
                extend: 'excelHtml5',
                text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
                className: 'btn btn-success',
                title: 'รายการแสดงความคิดเห็น_เสนอแนะ_ร้องเรียน_ปีงบ_{{ $budget_year }}',
                messageTop: 'ช่วงวันที่: {{ DateThai($start_date) }} ถึง {{ DateThai($end_date) }}',
                exportOptions: {
                    columns: ':visible',
                    format: {
                        body: function(data, row, column, node) {
                            // Export full detail text (from tooltip title if present)
                            const tooltipEl = node.querySelector('[data-bs-toggle="tooltip"]');
                            if (tooltipEl) {
                                return (tooltipEl.getAttribute('data-bs-original-title') || tooltipEl.getAttribute('title') || tooltipEl.textContent || '').trim();
                            }
                            return $(node).text().replace(/\s+/g, ' ').trim();
                        }
                    }
                }
            }],
            language: {
                search: "ค้นหา:",
                lengthMenu: "แสดง _MENU_ รายการ",
                info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ",
                infoEmpty: "แสดง 0 ถึง 0 จากทั้งหมด 0 รายการ",
                infoFiltered: "(กรองจากทั้งหมด _MAX_ รายการ)",
                zeroRecords: "ไม่พบข้อมูลที่ตรงกับการค้นหา",
                emptyTable: "ยังไม่มีข้อมูลในช่วงวันที่ที่เลือก",
                paginate: {
                    previous: "ก่อนหน้า",
                    next: "ถัดไป"
                }
            },
            order: [[7, 'desc']],
            pageLength: 10,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "ทั้งหมด"]],
            drawCallback: function() {
                initTooltips();
            }
        });

        initTooltips();
    });

    // ─── Show QR Modal ───
    function showQR() {
        const modal = new bootstrap.Modal(document.getElementById('qrModal'));
        modal.show();
    }

    // ─── Download QR ───
    function downloadQR() {
        const link = document.createElement('a');
        link.href     = qrcodeRoute + '?download=1';
        link.download = 'qrcode-customer-complain.png';
        link.click();
    }

    // ─── Copy URL ───
    function copyUrl() {
        navigator.clipboard.writeText(formUrl).then(() => {
            const btn  = document.getElementById('copyBtn');
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check me-1"></i> Copied!';
            btn.classList.replace('btn-primary', 'btn-success');
            setTimeout(() => {
                btn.innerHTML = orig;
                btn.classList.replace('btn-success', 'btn-primary');
            }, 2000);
        });
    }

    // ─── Show Complain Detail Modal ───
    function showComplainDetail(item, formattedDate) {
        document.getElementById('md-type').innerText = item.type || '-';
        document.getElementById('md-date').innerText = formattedDate || '-';
        document.getElementById('md-name').innerText = item.name || 'ไม่ระบุ';
        document.getElementById('md-detail').innerText = item.detail || 'ไม่มีรายละเอียด';

        const cbEl = document.getElementById('md-callback');
        if (item.call_back === 'ต้องการ') {
            cbEl.innerHTML = '<span class="badge bg-primary text-white"><i class="fas fa-phone me-1"></i> ต้องการ</span>';
        } else {
            cbEl.innerHTML = '<span class="text-muted">ไม่ต้องการ</span>';
        }

        document.getElementById('md-phone').innerText = item.phone || '-';
        document.getElementById('md-email').innerText = item.email || '-';

        const stEl = document.getElementById('md-status');
        const stMap = {
            'รอดำเนินการ': {bg:'#fff8e1', color:'#f57f17'},
            'กำลังดำเนินการ': {bg:'#e3f0fd', color:'#1565c0'},
            'เสร็จสิ้น': {bg:'#e8f5e9', color:'#2e7d32'}
        };
        const st = stMap[item.status] || {bg:'#f1f5f9', color:'#64748b'};
        stEl.innerHTML = `<span class="badge px-2 py-1" style="background:${st.bg};color:${st.color};border-radius:6px;font-size:.85rem;font-weight:600;">${item.status}</span>`;

        const modal = new bootstrap.Modal(document.getElementById('complainDetailModal'));
        modal.show();
    }
</script>
@endpush
