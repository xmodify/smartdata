@extends('layouts.app')

@section('title', 'SmartData | การลงเวลาปฏิบัติงาน')

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/flatpickr/flatpickr.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/datatables/jquery.dataTables.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/datatables/buttons.dataTables.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <style>
        .header-form-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .input-group-date {
            width: 155px !important;
        }

        @media (max-width: 1200px) {
            .card-header-flex {
                flex-direction: column;
                align-items: flex-start !important;
                gap: 1rem;
            }

            .header-form-controls {
                width: 100%;
                justify-content: flex-end;
            }
        }

        @media (max-width: 768px) {
            .header-form-controls {
                flex-wrap: wrap;
                justify-content: flex-start;
            }

            .input-group-date {
                width: 100% !important;
            }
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

        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_filter input {
            border: 1px solid #dee2e6 !important;
            border-radius: 0.5rem !important;
            padding: 0.2rem 0.6rem !important;
            outline: none !important;
            font-size: 0.8rem !important;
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

        /* Custom Multi-select for Departments */
        .dropdown-menu-multiselect {
            min-width: 350px;
            max-height: 450px;
            overflow-y: auto;
            padding: 0;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            border: 1px solid #e3e6f0;
        }

        .multiselect-header {
            position: sticky;
            top: 0;
            background: white;
            padding: 12px;
            border-bottom: 1px solid #f0f0f0;
            z-index: 10;
        }

        .multiselect-search {
            border-radius: 8px;
            font-size: 0.85rem;
            padding: 8px 12px;
            border: 1px solid #d1d3e2;
        }

        .multiselect-item-list {
            max-height: 300px;
            overflow-y: auto;
        }

        .multiselect-item {
            padding: 8px 15px;
            transition: background 0.2s;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 12px;
            border-bottom: 1px solid #f8f9fc;
        }

        .multiselect-item:hover {
            background-color: #f8f9fc;
        }

        .multiselect-item input[type="checkbox"] {
            width: 17px;
            height: 17px;
            cursor: pointer;
            accent-color: #4e73df;
        }

        .multiselect-item label {
            flex: 1;
            cursor: pointer;
            margin-bottom: 0;
            font-size: 0.85rem;
            color: #5a5c69;
            user-select: none;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .multiselect-item.selected {
            background-color: #eaecf4;
        }

        .dropdown-toggle-dept {
            background-color: white !important;
            border: 1px solid #dee2e6 !important;
            border-radius: 8px !important;
            font-size: 0.8rem !important;
            min-width: 250px;
            text-align: left;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.4rem 0.75rem !important;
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

        .dataTables_wrapper .dataTables_filter {
            margin-bottom: 0rem;
        }

        .dataTables_wrapper .dataTables_filter label {
            display: flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 0;
        }

        .dt-buttons {
            margin-bottom: 0 !important;
            display: flex !important;
            align-items: center !important;
        }

        .dataTables_wrapper .d-flex.justify-content-between.align-items-center {
            padding: 10px 0;
            min-height: 50px;
        }

        .hrd-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .table-premium thead th {
            background-color: #f8f9fc;
            color: #4e73df;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05rem;
            border-bottom: 2px solid #eaecf4;
            padding: 12px 10px;
        }

        .table-premium tbody td {
            font-size: 0.85rem;
            padding: 12px 10px;
        }

        .badge-count {
            width: 30px;
            height: 30px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            font-weight: bold;
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid px-2 px-md-4 mt-2">
        <!-- Main Attendance Table Card -->
        <div class="card hrd-card mb-5">
            <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center border-bottom card-header-flex">
                <div class="d-flex align-items-center">
                    <div class="pe-3 py-1">
                        <h6 class="m-0 fw-bold text-primary">
                            <i class="fas fa-clock me-2"></i>
                            ข้อมูลการลงเวลาปฏิบัติงาน
                        </h6>
                        <div class="text-primary small fw-bold mt-1" style="font-size: 0.75rem;">
                            <i class="fas fa-calendar-alt me-1"></i> วันที่ {{ DateThai($start_date) }} ถึง {{ DateThai($end_date) }}
                        </div>
                    </div>
                </div>

                <!-- Date & Dept Filter Form -->
                <form action="{{ route('backoffice.hrd.checkin') }}" method="GET" class="m-0 d-md-flex align-items-center gap-2 header-form-controls">
                    <div class="d-flex align-items-center gap-2">
                        <span class="fw-bold text-muted small text-nowrap">หน่วยงาน:</span>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-white dropdown-toggle dropdown-toggle-dept shadow-sm" type="button"
                                id="deptDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="dropdown-label text-truncate" style="max-width: 200px;">
                                    @if(empty($dept_ids))
                                        -- ทั้งหมด --
                                    @else
                                        เลือก ({{ count($dept_ids) }}) หน่วยงาน
                                    @endif
                                </span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-multiselect p-0" aria-labelledby="deptDropdown">
                                <div class="multiselect-header">
                                    <input type="text" class="form-control form-control-sm multiselect-search mb-2"
                                        placeholder="ค้นหาแผนก..." id="deptSearch">
                                    <div class="form-check ms-1 mt-1">
                                        <input class="form-check-input" type="checkbox" id="selectAllDept" {{ !empty($dept_ids) && count($dept_ids) == count($depts) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-primary small" for="selectAllDept" style="cursor: pointer;">
                                            เลือกทั้งหมด
                                        </label>
                                    </div>
                                </div>
                                <div class="multiselect-item-list" id="deptList">
                                    @foreach($depts as $dept)
                                        <div class="multiselect-item {{ in_array($dept->HR_DEPARTMENT_SUB_SUB_ID, $dept_ids) ? 'selected' : '' }}">
                                            <input type="checkbox" name="dept_ids[]" value="{{ $dept->HR_DEPARTMENT_SUB_SUB_ID }}"
                                                id="dept_{{ $dept->HR_DEPARTMENT_SUB_SUB_ID }}"
                                                class="dept-checkbox"
                                                {{ in_array($dept->HR_DEPARTMENT_SUB_SUB_ID, $dept_ids) ? 'checked' : '' }}>
                                            <label for="dept_{{ $dept->HR_DEPARTMENT_SUB_SUB_ID }}">{{ $dept->HR_DEPARTMENT_SUB_SUB_NAME }}</label>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="p-2 border-top bg-light text-center">
                                    <small class="text-muted">เลือกได้หลายรายการ</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
                        <span class="fw-bold text-muted small text-nowrap">ช่วงวันที่:</span>
                        <div class="input-group input-group-sm shadow-sm input-group-date" style="border-radius: 8px; overflow: hidden;">
                            <span class="input-group-text bg-white border-end-0 text-primary"><i class="fas fa-calendar-alt"></i></span>
                            <input type="text" name="start_date" id="start_date" class="form-control border-start-0 ps-0" value="{{ $start_date }}" placeholder="วันที่เริ่ม" style="font-size: 0.8rem;">
                        </div>
                        <div class="input-group input-group-sm shadow-sm input-group-date" style="border-radius: 8px; overflow: hidden;">
                            <span class="input-group-text bg-white border-end-0 text-primary"><i class="fas fa-calendar-alt"></i></span>
                            <input type="text" name="end_date" id="end_date" class="form-control border-start-0 ps-0" value="{{ $end_date }}" placeholder="วันที่สิ้นสุด" style="font-size: 0.8rem;">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary px-3 btn-sm shadow-sm mt-2 mt-md-0" style="border-radius: 8px; height: 31px; font-size: 0.75rem;">
                        <i class="fas fa-search me-1"></i> ค้นหา
                    </button>
                </form>
            </div>
            <div class="card-body px-4 py-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 table-premium" id="hrd_table">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 50px;">ลำดับ</th>
                                <th>ชื่อ-นามสกุล</th>
                                <th>เบอร์โทร</th>
                                <th>ตำแหน่ง</th>
                                <th>หน่วยงาน</th>
                                <th>ประเภทการจ้าง</th>
                                <th class="text-center">จำนวนวัน</th>
                                <th class="text-center">จำนวนเวร</th>
                                <th class="text-center">ทำรายการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($persons as $index => $person)
                                <tr>
                                    <td class="text-center">{{ $index + 1 }}</td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $person->HR_PREFIX_NAME }}{{ $person->HR_FNAME }}
                                            {{ $person->HR_LNAME }}</div>
                                    </td>
                                    <td>{{ $person->HR_PHONE ?: '-' }}</td>
                                    <td>{{ $person->POSITION_IN_WORK }}</td>
                                    <td>{{ $person->HR_DEPARTMENT_SUB_SUB_NAME }}</td>
                                    <td>
                                        <span class="badge rounded-pill bg-light text-primary border px-2">
                                            {{ $person->HR_PERSON_TYPE_NAME }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge-count bg-primary bg-opacity-10 text-primary">
                                            {{ $person->day_count }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge-count bg-info bg-opacity-10 text-info">
                                            {{ $person->shift_count }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group">
                                            <a href="{{ route('backoffice.hrd.pdf.summary', $person->id) }}" target="_blank"
                                                class="btn btn-outline-danger btn-sm border-0 bg-danger bg-opacity-10 py-0 px-2"
                                                style="font-size: 0.7rem;">
                                                พิมพ์สรุป
                                            </a>
                                            <a href="{{ route('backoffice.hrd.pdf.detail', $person->id) }}" target="_blank"
                                                class="btn btn-outline-info btn-sm border-0 bg-info bg-opacity-10 py-0 px-2 ms-1"
                                                style="font-size: 0.7rem;">
                                                พิมพ์เวลาจากเครื่องสแกน
                                            </a>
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
@endsection

@push('scripts')
    <script src="{{ asset('vendor/jquery/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('vendor/jszip/jszip.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('vendor/flatpickr/flatpickr.min.js') }}"></script>
    <script src="{{ asset('vendor/flatpickr/th.js') }}"></script>

    <script>
        $(document).ready(function () {
            // Flatpickr Setup (Thai Buddhist Era + Today Button)
            if (typeof flatpickr !== 'undefined') {
                const yearOffset = 543;
                const commonConfig = {
                    locale: "th",
                    dateFormat: "Y-m-d",
                    altInput: true,
                    altFormat: "j M Y",
                    allowInput: false,
                    onReady: function (selectedDates, dateStr, instance) {
                        if (instance.altInput) {
                            const date = instance.selectedDates[0] || new Date(instance.input.value);
                            if (date && !isNaN(date.getTime())) {
                                const day = date.getDate();
                                const month = instance.l10n.months.shorthand[date.getMonth()];
                                const year = date.getFullYear() + yearOffset;
                                instance.altInput.value = `${day} ${month} ${year}`;
                            }
                        }
                        const container = instance.calendarContainer;
                        if (container && !container.querySelector('.flatpickr-today-button')) {
                            const btn = document.createElement("div");
                            btn.className = "flatpickr-today-button";
                            btn.innerHTML = '<i class="fas fa-calendar-day me-1"></i> วันนี้';
                            btn.addEventListener("mousedown", function (e) {
                                e.preventDefault();
                                e.stopPropagation();
                                instance.setDate(new Date());
                                instance.close();
                            });
                            container.appendChild(btn);
                        }
                    },
                    onChange: function (selectedDates, dateStr, instance) {
                        if (instance.altInput && selectedDates.length > 0) {
                            const date = selectedDates[0];
                            const day = date.getDate();
                            const month = instance.l10n.months.shorthand[date.getMonth()];
                            const year = date.getFullYear() + yearOffset;
                            instance.altInput.value = `${day} ${month} ${year}`;
                        }
                    }
                };
                flatpickr("#start_date", commonConfig);
                flatpickr("#end_date", commonConfig);
            }

            // DataTables Setup
            $('#hrd_table').DataTable({
                dom: '<"d-flex justify-content-between align-items-center mb-3"<"d-flex align-items-center"l><"d-flex align-items-center gap-3"fB>>rt<"d-flex justify-content-between align-items-center mt-3"ip>',
                buttons: [
                    {
                        extend: 'excelHtml5',
                        text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
                        className: 'btn btn-success',
                        title: 'HRD_Checkin_List_{{ date('Y-m-d') }}',
                        exportOptions: {
                            columns: ':visible'
                        }
                    }
                ],
                language: {
                    search: "ค้นหา:",
                    lengthMenu: "แสดง _MENU_ รายการ",
                    info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ",
                    paginate: {
                        previous: "ก่อนหน้า",
                        next: "ถัดไป"
                    }
                },
                order: [],
                pageLength: 25
            });

            // Department Multi-select Logic
            const deptSearch = document.getElementById('deptSearch');
            const deptList = document.getElementById('deptList');
            const selectAllDept = document.getElementById('selectAllDept');
            const deptCheckboxes = document.querySelectorAll('.dept-checkbox');
            const deptDropdownBtn = document.getElementById('deptDropdown');
            const deptLabel = deptDropdownBtn ? deptDropdownBtn.querySelector('.dropdown-label') : null;

            $('.dropdown-menu-multiselect').on('click', function (e) {
                e.stopPropagation();
            });

            if (deptSearch) {
                deptSearch.addEventListener('input', function () {
                    const searchTerm = this.value.toLowerCase();
                    const items = deptList.querySelectorAll('.multiselect-item');
                    items.forEach(item => {
                        const text = item.querySelector('label').textContent.toLowerCase();
                        item.style.display = text.includes(searchTerm) ? 'flex' : 'none';
                    });
                });
            }

            if (selectAllDept) {
                selectAllDept.addEventListener('change', function () {
                    const isChecked = this.checked;
                    const items = deptList.querySelectorAll('.multiselect-item');
                    items.forEach(item => {
                        if (item.style.display !== 'none') {
                            const cb = item.querySelector('.dept-checkbox');
                            cb.checked = isChecked;
                            item.classList.toggle('selected', isChecked);
                        }
                    });
                    updateDeptDropdownLabel();
                });
            }

            deptCheckboxes.forEach(cb => {
                cb.addEventListener('change', function () {
                    this.closest('.multiselect-item').classList.toggle('selected', this.checked);
                    updateDeptDropdownLabel();
                });
            });

            function updateDeptDropdownLabel() {
                if (!deptLabel) return;
                const checkboxes = document.querySelectorAll('.dept-checkbox');
                const checkedCount = document.querySelectorAll('.dept-checkbox:checked').length;

                if (checkedCount === 0) {
                    deptLabel.textContent = '-- ทั้งหมด --';
                } else if (checkedCount === checkboxes.length) {
                    deptLabel.textContent = 'ทุกหน่วยงาน (' + checkedCount + ')';
                } else {
                    deptLabel.textContent = 'เลือก (' + checkedCount + ') หน่วยงาน';
                }
            }
        });
    </script>
@endpush
