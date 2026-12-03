@extends('layouts.app')

@section('title', 'SmartData | ประวัติการส่งแจ้งเตือน Moph Alert')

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
            margin-bottom: 1.15rem;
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

        .history-stat-card {
            border-radius: 14px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .history-stat-card:hover {
            transform: translateY(-2px);
        }
    </style>
@endpush

@section('content')
<div class="container-fluid px-2 px-md-3">

    <!-- Page Header + Thai Buddhist Era Calendar & Budget Year Picker -->
    <div class="page-header-container d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="min-w-0">
            <h5 class="fw-bold mb-0 text-dark d-flex align-items-center flex-wrap gap-2">
                <span>
                    <i class="fas fa-history text-primary me-2"></i>ประวัติการส่งแจ้งเตือน MOPH Alert
                </span>
                @if($mophAlert && $mophAlert->active === 'Y')
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                        <i class="fas fa-check-circle me-1"></i>พร้อมใช้งาน
                    </span>
                @endif
            </h5>
            <div class="text-muted small mt-1 d-flex flex-wrap align-items-center gap-2">
                <span>บันทึกการส่งข้อความแจ้งเตือนไปยังแอปพลิเคชันหมอพร้อม</span>
                <span class="text-primary fw-semibold">
                    <i class="fas fa-calendar-check me-1"></i>{{ DateThai($start_date) }} – {{ DateThai($end_date) }}
                </span>
            </div>
        </div>

        <form action="{{ route('mophalert.history') }}" method="GET" class="m-0 header-form-controls">
            @if($statusFilter !== '')
                <input type="hidden" name="status" value="{{ $statusFilter }}">
            @endif

            <span class="me-1 fw-bold text-muted small">ช่วงวันที่:</span>

            <div class="input-group input-group-sm shadow-sm input-group-date" style="border-radius: 8px; overflow: hidden; width: 158px;">
                <span class="input-group-text bg-white border-end-0 text-primary">
                    <i class="fas fa-calendar-alt"></i>
                </span>
                <input type="text" name="start_date" id="start_date" class="form-control border-start-0 ps-0 bg-white"
                       value="{{ $start_date }}" placeholder="วันที่เริ่ม" style="font-size: 0.8rem;" readonly>
            </div>

            <div class="input-group input-group-sm shadow-sm input-group-date" style="border-radius: 8px; overflow: hidden; width: 158px;">
                <span class="input-group-text bg-white border-end-0 text-primary">
                    <i class="fas fa-calendar-alt"></i>
                </span>
                <input type="text" name="end_date" id="end_date" class="form-control border-start-0 ps-0 bg-white"
                       value="{{ $end_date }}" placeholder="วันที่สิ้นสุด" style="font-size: 0.8rem;" readonly>
            </div>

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
        </form>
    </div>

    <!-- Summary Cards -->
    @php
        $dateParams = [
            'start_date' => $start_date,
            'end_date' => $end_date,
            'budget_year' => $budget_year,
        ];
    @endphp
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <a href="{{ route('mophalert.history', $dateParams) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100 history-stat-card"
                     style="{{ $statusFilter === '' ? 'border: 2px solid #2563eb !important;' : '' }}">
                    <div class="card-body d-flex align-items-center gap-3 py-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 44px; height: 44px; background: #dbeafe; color: #2563eb; font-size: 1.15rem;">
                            <i class="fas fa-paper-plane"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="fs-4 fw-bold text-primary lh-1">{{ number_format($totalSent) }}</div>
                            <div class="small text-muted text-truncate mt-1">ครั้งที่ส่งทั้งหมด</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-6 col-md-3">
            <a href="{{ route('mophalert.history', array_merge($dateParams, ['status' => 'success'])) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100 history-stat-card"
                     style="{{ $statusFilter === 'success' ? 'border: 2px solid #16a34a !important;' : '' }}">
                    <div class="card-body d-flex align-items-center gap-3 py-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 44px; height: 44px; background: #dcfce7; color: #16a34a; font-size: 1.15rem;">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="fs-4 fw-bold text-success lh-1">{{ number_format($successCount) }}</div>
                            <div class="small text-muted text-truncate mt-1">ส่งสำเร็จ</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-6 col-md-3">
            <a href="{{ route('mophalert.history', array_merge($dateParams, ['status' => 'failed'])) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100 history-stat-card"
                     style="{{ $statusFilter === 'failed' ? 'border: 2px solid #dc2626 !important;' : '' }}">
                    <div class="card-body d-flex align-items-center gap-3 py-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 44px; height: 44px; background: #fee2e2; color: #dc2626; font-size: 1.15rem;">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="fs-4 fw-bold text-danger lh-1">{{ number_format($failedCount) }}</div>
                            <div class="small text-muted text-truncate mt-1">ส่งล้มเหลว</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100 history-stat-card">
                <div class="card-body d-flex align-items-center gap-3 py-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 44px; height: 44px; background: #e0f2fe; color: #0284c7; font-size: 1.15rem;">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="fs-4 fw-bold text-info-emphasis lh-1">{{ number_format($totalRecipients) }}</div>
                        <div class="small text-muted text-truncate mt-1">ผู้รับสะสม (คน)</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- DataTable Card -->
    <div class="card border-0 shadow-sm" style="border-radius: 15px;">
        <div class="card-header bg-light py-3 px-3 px-md-4 border-0 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-radius: 15px 15px 0 0;">
            <h6 class="fw-bold mb-0 text-primary">
                <i class="fas fa-table me-2"></i>รายการประวัติการส่งแจ้งเตือน
                @if($statusFilter === 'success')
                    (เฉพาะสำเร็จ)
                @elseif($statusFilter === 'failed')
                    (เฉพาะล้มเหลว)
                @endif
            </h6>
            <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary px-3 py-1">
                พบ {{ number_format($history->count()) }} รายการ
            </span>
        </div>
        <div class="card-body p-3 p-md-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle w-100 mb-0" id="tableHistoryLog" style="font-size: 0.875rem;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 55px;">#</th>
                            <th>วันที่ทำรายการ</th>
                            <th>ผู้ทำรายการ</th>
                            <th>หัวข้อ (Title)</th>
                            <th style="min-width: 240px;">รายละเอียดข้อความ</th>
                            <th class="text-center">ผู้รับ (คน)</th>
                            <th class="text-center">สถานะ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($history as $item)
                        @php
                            $thaiDate = DateThai($item->created_at->format('Y-m-d'));
                        @endphp
                        <tr>
                            <td class="text-center text-muted fw-semibold">{{ $loop->iteration }}</td>
                            <td class="text-nowrap small text-muted" data-order="{{ $item->created_at->timestamp }}">
                                {{ $thaiDate }}<br>
                                <span style="font-size: 0.74rem;">{{ $item->created_at->format('H:i') }} น.</span>
                            </td>
                            <td class="text-nowrap">
                                <span class="fw-bold text-dark">{{ $item->user ? $item->user->name : 'ไม่ระบุผู้ส่ง' }}</span>
                            </td>
                            <td>
                                <span class="fw-semibold text-dark">{{ $item->title }}</span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center justify-content-between gap-2" style="max-width: 360px;">
                                    <span class="small text-muted text-truncate flex-grow-1 history-full-msg"
                                          data-full="{{ $item->message_text }}">
                                        {{ strip_tags($item->message_text) }}
                                    </span>
                                    <button type="button"
                                            class="btn btn-outline-primary btn-sm px-2 py-0 flex-shrink-0 btn-view-message"
                                            data-title="{{ $item->title }}"
                                            data-message="{{ $item->message_text }}"
                                            data-sender="{{ $item->user ? $item->user->name : 'ไม่ระบุผู้ส่ง' }}"
                                            data-date="{{ $thaiDate }} {{ $item->created_at->format('H:i') }} น."
                                            title="ดูข้อความเต็ม">
                                        <i class="fas fa-eye small"></i>
                                    </button>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border px-2 py-1">{{ number_format($item->recipient_count) }}</span>
                            </td>
                            <td class="text-center text-nowrap">
                                @if($item->status === 'success')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">สำเร็จ</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1" title="{{ $item->response_message }}">ล้มเหลว</span>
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

<!-- View Full Message Modal -->
<div class="modal fade" id="viewMessageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
            <div class="modal-header bg-primary text-white border-0 py-3 px-4">
                <h5 class="modal-title fw-bold mb-0"><i class="fas fa-envelope-open-text me-2"></i>รายละเอียดข้อความแจ้งเตือน</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <div class="p-2 px-3 bg-light rounded-3 small">
                            <span class="text-muted">ผู้ทำรายการ:</span>
                            <strong class="text-dark ms-1" id="viewMessageSender"></strong>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-2 px-3 bg-light rounded-3 small">
                            <span class="text-muted">วันที่ทำรายการ:</span>
                            <strong class="text-dark ms-1" id="viewMessageDate"></strong>
                        </div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted mb-1">หัวข้อ (Title)</label>
                    <div class="fw-bold text-dark fs-6" id="viewMessageTitle"></div>
                </div>
                <div>
                    <label class="form-label small fw-bold text-muted mb-1">ข้อความที่ส่งออกไป</label>
                    <div class="p-3 bg-light rounded-3 border text-dark" id="viewMessageContent" style="white-space: pre-wrap; font-family: 'Sarabun', sans-serif; line-height: 1.6;"></div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button type="button" class="btn btn-secondary btn-sm px-4 rounded-pill" data-bs-dismiss="modal">ปิดหน้าต่าง</button>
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
        $(document).ready(function() {
            // ─── Thai Buddhist Era Flatpickr (Input + Calendar Header in BE) ───
            if (typeof flatpickr !== 'undefined') {
                const yearOffset = 543;
                const syncThaiDisplay = (instance) => {
                    if (instance.currentYearElement) {
                        instance.currentYearElement.value = instance.currentYear + yearOffset;
                    }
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
                        if (instance.currentYearElement) {
                            instance.currentYearElement.addEventListener('change', function() {
                                const typed = parseInt(this.value, 10);
                                if (!isNaN(typed) && typed > 2400) {
                                    instance.changeYear(typed - yearOffset);
                                    syncThaiDisplay(instance);
                                }
                            });
                        }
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

            // ─── DataTables Premium Standard ───
            $('#tableHistoryLog').DataTable({
                dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-2"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
                buttons: [{
                    extend: 'excelHtml5',
                    text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
                    className: 'btn btn-success',
                    title: 'ประวัติการส่งแจ้งเตือน_MOPH_Alert_ปีงบ_{{ $budget_year }}',
                    messageTop: 'ช่วงวันที่: {{ DateThai($start_date) }} ถึง {{ DateThai($end_date) }}',
                    exportOptions: {
                        columns: ':visible',
                        format: {
                            body: function(data, row, column, node) {
                                const msgEl = node.querySelector('.history-full-msg');
                                if (msgEl) {
                                    return (msgEl.getAttribute('data-full') || msgEl.textContent || '').trim();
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
                    zeroRecords: "ไม่พบข้อมูลประวัติการส่งที่ตรงกับการค้นหา",
                    emptyTable: "ยังไม่มีประวัติการส่งแจ้งเตือนในช่วงวันที่ที่เลือก",
                    paginate: {
                        previous: "ก่อนหน้า",
                        next: "ถัดไป"
                    }
                },
                order: [[1, 'desc']],
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "ทั้งหมด"]]
            });

            // View full message modal
            $(document).on('click', '.btn-view-message', function() {
                $('#viewMessageTitle').text($(this).data('title') || '-');
                $('#viewMessageContent').text($(this).data('message') || '-');
                $('#viewMessageSender').text($(this).data('sender') || '-');
                $('#viewMessageDate').text($(this).data('date') || '-');
                new bootstrap.Modal(document.getElementById('viewMessageModal')).show();
            });
        });
    </script>
@endpush
