@extends('layouts.app')

@section('title', 'SmartData | งานบุคลากร HRD')

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/datatables/jquery.dataTables.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <style>
        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_filter input {
            border: 1px solid #dee2e6 !important;
            border-radius: 0.5rem !important;
            padding: 0.2rem 0.6rem !important;
            outline: none !important;
            font-size: 0.8rem !important;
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

        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }

        .hrd-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease;
        }

        /* Modal Styles */
        .modal-premium .modal-content {
            border-radius: 20px;
            border: none;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
        }

        .modal-premium .modal-header {
            border-bottom: 1px solid #f0f0f0;
            padding: 1.5rem;
        }

        .modal-premium .modal-body {
            padding: 1.5rem;
        }

        /* Custom DataTables styling for Modal */
        #modalTable_wrapper .dataTables_filter {
            float: right;
            margin-bottom: 15px;
        }

        #modalTable_wrapper .dataTables_length {
            float: left;
            margin-bottom: 15px;
        }

        #modalTable thead th {
            background-color: #f8f9fc !important;
            color: #4e73df !important;
            font-size: 0.8rem !important;
            text-transform: uppercase;
            padding: 12px 15px !important;
        }

        /* Card interactive styles */
        .stat-card {
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .stat-card:active {
            transform: scale(0.98);
        }

        .stat-card .card-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            opacity: 0.3;
            font-size: 3.5rem;
            transition: all 0.3s ease;
        }

        .stat-card:hover .card-icon {
            opacity: 0.5;
            right: 10px;
            transform: translateY(-50%) scale(1.1);
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid px-2 px-md-4">
        <!-- Summary Statistics Row (Dynamic Cards) -->
        <div class="row g-3 mb-4 mt-2">
            <!-- All Personnel Card -->
            <div class="col-xl-3 col-md-6">
                <div class="card hrd-card stat-card text-white overflow-hidden h-100"
                    onclick="showPersonnelModal('all', 'บุคลากรทั้งหมด')"
                    style="background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);">
                    <div class="card-body p-3 d-flex flex-column justify-content-center">
                        <div class="small opacity-75 fw-bold mb-1">จำนวนบุคลากรทั้งหมด</div>
                        <div class="h2 mb-0 fw-bold">{{ number_format($total_all) }} <span class="h6">คน</span></div>
                        <div class="card-icon">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
            </div>

            @php
                $bgGradients = [
                    'linear-gradient(135deg, #1cc88a 0%, #13855c 100%)', // Green
                    'linear-gradient(135deg, #36b9cc 0%, #258391 100%)', // Cyan
                    'linear-gradient(135deg, #f6c23e 0%, #dda20a 100%)', // Yellow
                    'linear-gradient(135deg, #e74a3b 0%, #be2617 100%)', // Red
                    'linear-gradient(135deg, #6610f2 0%, #520dc2 100%)', // Indigo
                    'linear-gradient(135deg, #fd7e14 0%, #ca6510 100%)', // Orange
                    'linear-gradient(135deg, #20c997 0%, #17a67d 100%)', // Teal
                    'linear-gradient(135deg, #6f42c1 0%, #59359a 100%)', // Purple
                ];
                $iconMap = [
                    'ข้าราชการ' => 'fa-user-tie',
                    'พนักงานราชการ' => 'fa-user-shield',
                    'ลูกจ้างประจำ' => 'fa-user-check',
                    'พนักงานกระทรวงสาธารณสุข' => 'fa-user-nurse',
                    'ลูกจ้างชั่วคราว' => 'fa-user-edit',
                    'Default' => 'fa-user'
                ];
            @endphp

            @foreach($statsType as $index => $stat)
                <div class="col-xl-3 col-md-6">
                    <div class="card hrd-card stat-card text-white overflow-hidden h-100"
                        onclick="showPersonnelModal('{{ $stat->HR_PERSON_TYPE_NAME }}', '{{ $stat->HR_PERSON_TYPE_NAME }}')"
                        style="background: {{ $bgGradients[$index % count($bgGradients)] }};">
                        <div class="card-body p-3 d-flex flex-column justify-content-center">
                            <div class="small opacity-75 fw-bold mb-1 text-truncate" style="max-width: 180px;">{{ $stat->HR_PERSON_TYPE_NAME }}</div>
                            <div class="h2 mb-0 fw-bold">{{ number_format($stat->total) }} <span class="h6">คน</span></div>
                            <div class="card-icon">
                                <i class="fas {{ $iconMap[$stat->HR_PERSON_TYPE_NAME] ?? $iconMap['Default'] }}"></i>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Charts Row -->
        <div class="row g-4 mb-5">
            <div class="col-xl-5">
                <div class="card hrd-card h-100">
                    <div class="card-header bg-transparent border-0 pt-4 pb-0 px-4 d-flex align-items-center">
                        <h6 class="m-0 fw-bold text-primary"><i class="fas fa-chart-pie me-2"></i>สัดส่วนประเภทบุคลากร</h6>
                    </div>
                    <div class="card-body px-4">
                        <div id="type_chart" class="chart-container"></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-7">
                <div class="card hrd-card h-100">
                    <div class="card-header bg-transparent border-0 pt-4 pb-0 px-4 d-flex align-items-center">
                        <h6 class="m-0 fw-bold text-primary"><i class="fas fa-chart-bar me-2"></i>10 อันดับตำแหน่งงาน</h6>
                    </div>
                    <div class="card-body px-4">
                        <div id="position_chart" class="chart-container"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Personnel Modal -->
    <div class="modal fade modal-premium" id="personnelModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white py-3 px-4" style="border-radius: 20px 20px 0 0;">
                    <h5 class="modal-title fw-bold" id="modalTitle">รายชื่อบุคลากร</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="p-3 bg-light border-bottom d-flex align-items-center justify-content-between">
                        <div class="text-muted small fw-bold">
                            ประเภท: <span id="modalTypeText" class="text-primary"></span>
                        </div>
                    </div>
                    <div class="p-4">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 w-100" id="modalTable">
                                <thead>
                                    <tr>
                                        <th class="ps-4">ชื่อ-นามสกุล</th>
                                        <th>ตำแหน่ง</th>
                                        <th>กลุ่มงาน</th>
                                        <th class="pe-4">หน่วยงาน</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- DataTables will handle this -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-3">
                    <button type="button" class="btn btn-light rounded-pill px-4 fw-bold shadow-sm" data-bs-dismiss="modal">ปิดหน้าต่าง</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('vendor/jquery/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('vendor/apexcharts/apexcharts.min.js') }}"></script>

    <script>
        $(document).ready(function () {
            // Charts Initialization
            setTimeout(() => {
                try {
                    const typeLabels = @json($chartData['type_labels'] ?? []);
                    const typeValues = (@json($chartData['type_values'] ?? [])).map(Number);
                    if (typeLabels.length > 0) {
                        new ApexCharts(document.querySelector("#type_chart"), {
                            series: typeValues,
                            labels: typeLabels,
                            chart: { type: 'pie', height: 300, fontFamily: 'Nunito, sans-serif' },
                            colors: ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b'],
                            legend: { position: 'bottom' },
                            stroke: { width: 0 }
                        }).render();
                    }

                    const posLabels = @json($chartData['pos_labels'] ?? []);
                    const posValues = (@json($chartData['pos_values'] ?? [])).map(Number);
                    if (posLabels.length > 0) {
                        new ApexCharts(document.querySelector("#position_chart"), {
                            series: [{ name: 'Count', data: posValues }],
                            chart: { type: 'bar', height: 300, fontFamily: 'Nunito, sans-serif', toolbar: { show: false } },
                            colors: ['#4e73df'],
                            plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '60%' } },
                            xaxis: { categories: posLabels }
                        }).render();
                    }
                } catch (e) { }
            }, 300);

            // Modal Logic
            const personsData = @json($persons);
            const modalTitle = document.getElementById('modalTitle');
            const modalTypeText = document.getElementById('modalTypeText');
            const personnelModal = new bootstrap.Modal(document.getElementById('personnelModal'));
            let currentFilterType = 'all';
            let modalDataTable = null;

            window.showPersonnelModal = function(type, title) {
                currentFilterType = type;
                modalTitle.innerText = 'รายชื่อ' + title;
                modalTypeText.innerText = title;

                personnelModal.show();

                setTimeout(() => {
                    initModalDataTable();
                }, 200);
            };

            function initModalDataTable() {
                let filtered = personsData;
                if (currentFilterType !== 'all') {
                    filtered = personsData.filter(p => p.HR_PERSON_TYPE_NAME === currentFilterType);
                }

                const tableData = filtered.map(p => [
                    `<div class="fw-bold text-dark">${p.HR_PREFIX_NAME || ''}${p.HR_FNAME || ''} ${p.HR_LNAME || ''}</div>`,
                    p.POSITION_IN_WORK || '-',
                    p.HR_DEPARTMENT_NAME || '-',
                    `<span class="text-muted small">${p.HR_DEPARTMENT_SUB_SUB_NAME || '-'}</span>`
                ]);

                if (modalDataTable) {
                    modalDataTable.destroy();
                }

                modalDataTable = $('#modalTable').DataTable({
                    data: tableData,
                    columns: [
                        { title: "ชื่อ-นามสกุล", className: "ps-4" },
                        { title: "ตำแหน่ง" },
                        { title: "กลุ่มงาน" },
                        { title: "หน่วยงาน", className: "pe-4" }
                    ],
                    language: {
                        search: "ค้นหา:",
                        lengthMenu: "แสดง _MENU_ รายการ",
                        info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ",
                        paginate: {
                            previous: "ก่อนหน้า",
                            next: "ถัดไป"
                        },
                        zeroRecords: "ไม่พบข้อมูล"
                    },
                    order: [],
                    pageLength: 10,
                    destroy: true
                });
            }
        });
    </script>
@endpush
