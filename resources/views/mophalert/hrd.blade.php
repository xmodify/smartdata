@extends('layouts.app')

@section('title', 'SmartData | ประชาสัมพันธ์เจ้าหน้าที่ (MOPH Alert)')

@section('topbar_actions')
    <a href="{{ route('dashboard') }}" class="btn btn-light btn-sm fw-bold shadow-sm"
        style="border-radius: 10px; padding: 5px 15px; color: #4e73df; transition: all 0.3s;">
        <i class="fas fa-chevron-left me-1"></i> ย้อนกลับ
    </a>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/datatables/jquery.dataTables.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <style>
        .page-header-container {
            background: #fff;
            border-radius: 14px;
            padding: 1rem 1.25rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            margin-bottom: 1.25rem;
            border: 1px solid #f0f0f0;
        }
        .step-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #198754;
            color: #fff;
            font-size: 0.75rem;
            font-weight: 700;
            flex-shrink: 0;
        }
        .dropdown-menu-multiselect {
            width: 360px;
            max-width: calc(100vw - 32px);
            padding: 0;
            border-radius: 12px;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.16);
            border: 1px solid #e3e6f0;
            overflow: hidden;
        }
        .multiselect-header {
            background: #fff;
            padding: 12px;
            border-bottom: 1px solid #f0f0f0;
        }
        .multiselect-search {
            border-radius: 8px;
            font-size: 0.875rem;
            padding: 7px 12px;
            border: 1px solid #d1d3e2;
        }
        .multiselect-item-list {
            max-height: 280px;
            overflow-y: auto;
        }
        .multiselect-item {
            padding: 8px 14px;
            transition: background 0.15s;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid #f8f9fc;
        }
        .multiselect-item:hover {
            background-color: #f3f7ff;
        }
        .multiselect-footer {
            background: #f8f9fc;
            padding: 10px 12px;
            border-top: 1px solid #eaecf4;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }
        .dept-filter-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #eef4ff;
            color: #2c5282;
            border: 1px solid #cfe0ff;
            border-radius: 999px;
            padding: 3px 10px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        .dept-filter-pill button {
            border: 0;
            background: transparent;
            color: #4a6fa5;
            padding: 0;
            line-height: 1;
            font-size: 0.9rem;
            cursor: pointer;
        }
        .dept-filter-pill button:hover {
            color: #dc3545;
        }
        .selected-summary-bar {
            background: #eefaf3;
            border: 1px solid #b7e4c7;
            border-radius: 12px;
            padding: 10px 14px;
            margin-bottom: 1rem;
        }
        .selected-chips-wrap {
            max-height: 150px;
            overflow-y: auto;
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            padding-top: 10px;
            margin-top: 10px;
            border-top: 1px dashed #b7e4c7;
        }
        .recipient-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #fff;
            border: 1px solid #cde8d6;
            color: #1b4332;
            border-radius: 999px;
            padding: 3px 10px;
            font-size: 0.8rem;
        }
        .recipient-chip button {
            border: 0;
            background: transparent;
            color: #6c757d;
            padding: 0;
            line-height: 1;
            cursor: pointer;
        }
        .recipient-chip button:hover {
            color: #dc3545;
        }
        /* Modal LINE Preview */
        .line-preview-shell {
            background: #8cabd9;
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid #7d9bc7;
            display: flex;
            flex-direction: column;
            height: 100%;
            min-height: 360px;
        }
        .line-preview-topbar {
            background: #2c3e50;
            color: #fff;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.85rem;
        }
        .line-preview-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #06c755;
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            flex-shrink: 0;
        }
        .line-preview-body {
            padding: 14px;
            flex: 1;
            overflow-y: auto;
            max-height: 400px;
        }
        .line-bubble-row {
            display: flex;
            align-items: flex-end;
            gap: 8px;
        }
        .line-bubble {
            background: #fff;
            color: #1f2937;
            border-radius: 14px;
            border-top-left-radius: 4px;
            padding: 12px 14px;
            font-size: 0.875rem;
            line-height: 1.55;
            white-space: pre-wrap;
            word-break: break-word;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
            max-width: 100%;
            flex: 1;
        }
        .line-bubble-time {
            font-size: 0.7rem;
            color: rgba(255, 255, 255, 0.9);
            flex-shrink: 0;
        }
        .char-progress {
            height: 6px;
            border-radius: 999px;
            background: #e9ecef;
            overflow: hidden;
        }
        .char-progress-bar {
            height: 100%;
            width: 0%;
            transition: width 0.15s ease, background-color 0.15s ease;
        }
        .modal-recipient-list {
            max-height: 120px;
            overflow-y: auto;
            background: #f8f9fc;
            border: 1px solid #e3e6f0;
            border-radius: 8px;
            padding: 8px 10px;
            font-size: 0.82rem;
        }
        @media (max-width: 767.98px) {
            #alert_title, #alert_message, #deptSearchInput {
                font-size: 16px;
            }
            .line-preview-shell {
                min-height: 240px;
            }
        }
    </style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header-container d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div class="report-title-box">
            <h5 class="fw-bold mb-1 text-dark">
                <i class="fas fa-bullhorn text-success me-2"></i>ประชาสัมพันธ์และแจ้งเตือนเจ้าหน้าที่ (MOPH Alert)
            </h5>
            <p class="text-muted small mb-0">
                เลือกส่งข่าวประชาสัมพันธ์และแจ้งเตือนถึงเจ้าหน้าที่รายบุคคล รายหน่วยงาน หรือทั้ง รพ. ผ่าน LINE OA และแอปหมอพร้อม
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            @if($mophAlert && $mophAlert->active === 'Y')
                <span class="badge bg-success shadow-sm px-3 py-2">
                    <i class="fas fa-check-circle me-1"></i> MOPH Alert พร้อมใช้งาน
                </span>
            @else
                <span class="badge bg-danger shadow-sm px-3 py-2">
                    <i class="fas fa-exclamation-triangle me-1"></i> ปิดใช้งาน MOPH Alert (ติดต่อผู้ดูแลระบบ)
                </span>
            @endif
        </div>
    </div>

    <!-- Unified Filter & Selection Toolbar Card -->
    <div class="card border-0 shadow-sm rounded-3 p-3 mb-3 bg-white">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <!-- Left: Department Filter + Quick Select -->
            <div class="d-flex align-items-center flex-wrap gap-2">
                <label class="fw-bold small text-dark mb-0">
                    <i class="fas fa-filter text-primary me-1"></i>กรองหน่วยงาน:
                </label>

                <div class="dropdown d-inline-block">
                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle shadow-sm px-3 rounded-pill"
                            type="button" id="deptDropdown" data-bs-toggle="dropdown" aria-expanded="false" data-bs-auto-close="outside">
                        <i class="fas fa-building me-1 text-primary"></i>
                        <span id="dept_btn_label">แสดงทุกหน่วยงาน ({{ count($staffList) }} คน)</span>
                    </button>

                    <div class="dropdown-menu dropdown-menu-multiselect" aria-labelledby="deptDropdown">
                        <div class="multiselect-header">
                            <input type="text" class="form-control multiselect-search mb-2" id="deptSearchInput" placeholder="พิมพ์ค้นหาชื่อหน่วยงาน...">
                            <div class="d-flex justify-content-between small px-1">
                                <a href="javascript:void(0)" class="text-primary text-decoration-none fw-semibold" onclick="checkAllDepts(true)">ติ๊กทุกหน่วยงาน</a>
                                <a href="javascript:void(0)" class="text-danger text-decoration-none fw-semibold" onclick="checkAllDepts(false)">ล้างติ๊กทั้งหมด</a>
                            </div>
                        </div>

                        <div class="multiselect-item-list" id="deptListContainer">
                            @foreach($depts as $dept)
                            <div class="multiselect-item" onclick="toggleDeptCheckbox('dept_{{ $dept->HR_DEPARTMENT_SUB_SUB_ID }}')">
                                <input class="form-check-input dept-checkbox mt-0" type="checkbox"
                                       value="{{ $dept->HR_DEPARTMENT_SUB_SUB_ID }}"
                                       data-dept-name="{{ $dept->HR_DEPARTMENT_SUB_SUB_NAME }}"
                                       id="dept_{{ $dept->HR_DEPARTMENT_SUB_SUB_ID }}"
                                       {{ in_array((string) $dept->HR_DEPARTMENT_SUB_SUB_ID, $dept_ids, true) ? 'checked' : '' }}
                                       onclick="event.stopPropagation(); updateDeptDraftLabel();">
                                <label class="form-check-label small mb-0 cursor-pointer flex-grow-1" style="font-size:0.83rem;">
                                    {{ $dept->HR_DEPARTMENT_SUB_SUB_NAME }}
                                </label>
                                <span class="badge bg-light text-secondary border rounded-pill">{{ $dept->staff_count }}</span>
                            </div>
                            @endforeach
                        </div>

                        <div class="multiselect-footer">
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="resetDeptFilter()">
                                แสดงทุกหน่วยงาน
                            </button>
                            <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold" onclick="applyDeptFilter()">
                                <i class="fas fa-filter me-1"></i> ตกลง / กรอง
                            </button>
                        </div>
                    </div>
                </div>

                @if(auth()->user()->canModule('moph_alert.hrd', 'create'))
                <div class="vr d-none d-md-inline-block mx-1 text-secondary opacity-25"></div>

                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 d-none" id="btn_select_filtered" onclick="selectAllFilteredStaff()">
                    <i class="fas fa-check-double me-1"></i> เลือกทุกคนที่กรองอยู่ (<span id="filtered_count">{{ count($staffList) }}</span> คน)
                </button>
                <button type="button" class="btn btn-outline-success btn-sm rounded-pill px-3" id="btn_select_hospital" onclick="selectAllHospitalStaff()">
                    <i class="fas fa-hospital-user me-1"></i> เลือกทุกคนใน รพ. ({{ count($staffList) }} คน)
                </button>
                @endif
            </div>

            <!-- Right: Clear & Send Batch -->
            @if(auth()->user()->canModule('moph_alert.hrd', 'create'))
            <div class="d-flex align-items-center flex-wrap gap-2">
                <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3" id="btn_clear_selections" onclick="clearAllSelectedStaff()" disabled>
                    <i class="fas fa-trash-alt me-1"></i> ล้างการเลือก
                </button>
                <button type="button" class="btn btn-success btn-sm rounded-pill shadow-sm px-3 fw-semibold" id="btn_send_batch" onclick="openBatchModal()">
                    <i class="fas fa-paper-plane me-1"></i> ส่งแบบกลุ่ม (<span id="batch_count">0</span> คน)
                </button>
            </div>
            @endif
        </div>

        <!-- Active Department Filter Pills (shown only when filtered) -->
        <div id="active_dept_pills" class="d-none align-items-center flex-wrap gap-1 pt-2 mt-2 border-top"></div>
    </div>

    <!-- Main List Card -->
    <div class="card border-0 shadow-sm rounded-3 p-4 bg-white">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h5 class="fw-bold text-dark mb-0">
                <i class="fas fa-users text-success me-2"></i>รายชื่อเจ้าหน้าที่
                <span class="text-muted fs-6 fw-normal" id="table_filter_summary">
                    (ทุกหน่วยงาน — {{ count($staffList) }} คน)
                </span>
            </h5>
            <span class="text-muted small">
                <i class="fas fa-info-circle me-1 text-primary"></i>สามารถกรองสลับหน่วยงานแล้วติ๊กสะสมรายชื่อข้ามหน่วยงานได้
            </span>
        </div>

        <!-- Selected Staff Summary Drawer (visible when >= 1 selected) -->
        @if(auth()->user()->canModule('moph_alert.hrd', 'create'))
        <div class="selected-summary-bar d-none" id="selected_summary_bar">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-user-check text-success"></i>
                    <span class="fw-bold text-success small">เลือกผู้รับไว้แล้ว <span id="selected_summary_count">0</span> คน</span>
                    <button type="button" class="btn btn-link btn-sm text-decoration-none p-0 ms-1" id="btn_toggle_chips" onclick="toggleSelectedChips()">
                        ดู/ลบรายชื่อ <i class="fas fa-chevron-down ms-1"></i>
                    </button>
                </div>
            </div>
            <div class="selected-chips-wrap d-none" id="selected_chips_wrap"></div>
        </div>
        @endif

        <div class="table-responsive">
            <table class="table table-hover align-middle w-100 mb-0" id="tableStaffAlert">
                <thead>
                    <tr>
                        <th style="width: 44px;" class="text-center">
                            <input type="checkbox" class="form-check-input" id="check_all_staff"
                                   title="เลือก/ยกเลิกเจ้าหน้าที่ทุกคนในรายการที่กรองอยู่"
                                   onclick="toggleSelectAllStaff(this.checked)">
                        </th>
                        <th>ชื่อ - นามสกุล</th>
                        <th>หน่วยงาน/กลุ่มงาน</th>
                        <th>ตำแหน่ง</th>
                        <th style="width: 110px;" class="text-center">ส่งรายบุคคล</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($staffList as $staff)
                    @php
                        $fullName = trim(($staff->prefix ?? '') . ($staff->fname ?? '') . ' ' . ($staff->lname ?? ''));
                        $deptName = $staff->department ?: 'ไม่ระบุหน่วยงาน';
                    @endphp
                    <tr data-dept-id="{{ $staff->dept_id }}">
                        <td class="text-center">
                            <input type="checkbox" class="form-check-input staff-checkbox"
                                   value="{{ $staff->staff_id }}"
                                   data-name="{{ $fullName }}"
                                   data-dept="{{ $deptName }}">
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $fullName }}</div>
                        </td>
                        <td>
                            <span class="small text-muted">{{ $deptName }}</span>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border small fw-normal">{{ $staff->position ?: 'ไม่ระบุตำแหน่ง' }}</span>
                        </td>
                        <td class="text-center">
                            @if(auth()->user()->canModule('moph_alert.hrd', 'create'))
                            <button type="button" class="btn btn-outline-primary btn-sm rounded-circle px-2 py-1"
                                onclick="openSingleSendModal({{ (int) $staff->staff_id }}, @js($fullName), @js($deptName))"
                                title="ส่ง MOPH Alert รายบุคคล">
                                <i class="fas fa-paper-plane"></i>
                            </button>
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

<!-- Expanded Send Alert Modal (2 Columns + Live LINE Preview) -->
<div class="modal fade" id="sendAlertModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
            <div class="modal-header bg-success text-white border-0 py-3">
                <h5 class="modal-title fw-bold mb-0" id="modal_title_label">
                    <i class="fas fa-paper-plane me-2"></i>ส่งข้อความแจ้งเตือน Moph Alert
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form id="sendAlertForm" method="POST" onsubmit="dispatchAlert(event)">
                @csrf
                <div id="modal_staff_ids_container"></div>

                <div class="modal-body p-4">
                    <div class="row g-4">
                        <!-- Left: Compose Form -->
                        <div class="col-lg-7">
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-bold small text-muted mb-0">ผู้รับข้อความ:</label>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none d-none" id="btn_toggle_modal_recipients" onclick="toggleModalRecipientList()">
                                        ดูรายชื่อทั้งหมด
                                    </button>
                                </div>
                                <div class="fw-bold text-success" id="recipient_label"></div>
                                <div class="modal-recipient-list mt-2 d-none" id="modal_recipient_list"></div>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label for="alert_title" class="form-label fw-bold small mb-0">
                                        หัวข้อแจ้งเตือน (Title) <span class="text-danger">*</span>
                                    </label>
                                    <span class="small text-muted"><span id="title_char_count">0</span> / 255</span>
                                </div>
                                <input type="text" name="title" id="alert_title" class="form-control shadow-sm"
                                       maxlength="255"
                                       placeholder="เช่น แจ้งประชุมประจำเดือน / ประชาสัมพันธ์งานบุคลากร"
                                       required>
                            </div>

                            <div class="mb-2">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label for="alert_message" class="form-label fw-bold small mb-0">
                                        รายละเอียดข้อความ <span class="text-danger">*</span>
                                    </label>
                                    <span class="small fw-semibold" id="line_char_badge">
                                        รวมส่ง LINE: <span id="line_char_count">0</span> / 5,000 ตัวอักษร
                                    </span>
                                </div>
                                <textarea name="message" id="alert_message" class="form-control shadow-sm" rows="9"
                                          placeholder="พิมพ์ข้อความที่ต้องการแจ้งเตือนที่นี่...&#10;สามารถกด Enter ขึ้นบรรทัดใหม่ได้ตามปกติ"
                                          required></textarea>

                                <!-- LINE Limit Progress Bar -->
                                <div class="char-progress mt-2">
                                    <div class="char-progress-bar bg-success" id="line_char_progress"></div>
                                </div>

                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mt-2">
                                    <div class="form-text small text-muted m-0" id="line_char_hint">
                                        <i class="fas fa-info-circle me-1 text-primary"></i>
                                        LINE จำกัดสูงสุด <strong>5,000 ตัวอักษร</strong> (นับรวมหัวข้อความและขึ้นบรรทัดใหม่) • แนะนำไม่เกิน 1,000 ตัวอักษรเพื่อให้อ่านง่ายบนมือถือ
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right: Live LINE OA Chat Preview -->
                        <div class="col-lg-5 d-flex flex-column">
                            <label class="form-label fw-bold small text-muted mb-2">
                                <i class="fab fa-line text-success me-1"></i>ตัวอย่างข้อความที่จะแสดงใน LINE OA หมอพร้อม
                            </label>
                            <div class="line-preview-shell flex-grow-1">
                                <div class="line-preview-topbar">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="line-preview-avatar"><i class="fas fa-hospital"></i></span>
                                        <div>
                                            <div class="fw-bold lh-1">หมอพร้อม</div>
                                            <div style="font-size: 0.7rem; opacity: 0.8;">LINE Official Account</div>
                                        </div>
                                    </div>
                                    <span class="badge bg-success bg-opacity-75 fw-normal">ตัวอย่างจริง</span>
                                </div>
                                <div class="line-preview-body">
                                    <div class="line-bubble-row">
                                        <div class="line-bubble" id="line_preview_text"></div>
                                        <span class="line-bubble-time" id="line_preview_time">09:00</span>
                                    </div>
                                </div>
                            </div>
                            <div class="form-text small text-muted mt-2">
                                <i class="fas fa-mobile-alt me-1"></i>ระบบจะส่งเข้าทั้ง <strong>LINE OA หมอพร้อม</strong> และกล่องข้อความใน <strong>แอปหมอพร้อม</strong> พร้อมกัน
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 bg-light px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" id="btn_submit_alert" class="btn btn-success rounded-pill px-4 shadow-sm fw-semibold"
                            {{ (!$mophAlert || $mophAlert->active !== 'Y') ? 'disabled' : '' }}>
                        <i class="fas fa-paper-plane me-1"></i> ส่งข้อความแจ้งเตือน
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
    <script>
        const LINE_MAX_CHARS = 5000;
        const LINE_RECOMMENDED_CHARS = 1000;
        const TOTAL_HOSPITAL_STAFF = {{ count($staffList) }};
        const IS_MOPH_ACTIVE = {{ ($mophAlert && $mophAlert->active === 'Y') ? 'true' : 'false' }};
        const INITIAL_DEPT_IDS = @json($dept_ids);

        // Selected staff map: staffId (string) -> { name, dept }
        const selectedStaff = new Map();
        // Currently applied department filter IDs (empty Set = show all departments)
        let activeDeptIds = new Set(INITIAL_DEPT_IDS.map(String));
        let staffTable = null;
        let chipsExpanded = false;

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        // Custom DataTables filter for Department IDs (instant client-side filtering)
        $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
            if (settings.nTable.id !== 'tableStaffAlert') return true;
            if (activeDeptIds.size === 0) return true;
            const rowNode = settings.aoData[dataIndex].nTr;
            if (!rowNode) return true;
            const deptId = String(rowNode.getAttribute('data-dept-id') || '');
            return activeDeptIds.has(deptId);
        });

        $(document).ready(function() {
            // Normalize initial dept filter: if all departments were selected via URL, treat as all (empty set)
            const totalDepts = $('.dept-checkbox').length;
            if (activeDeptIds.size > 0 && totalDepts > 0 && activeDeptIds.size >= totalDepts) {
                activeDeptIds.clear();
                $('.dept-checkbox').prop('checked', false);
            }

            staffTable = $('#tableStaffAlert').DataTable({
                dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-3"f>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
                language: {
                    search: "ค้นหาเจ้าหน้าที่:",
                    lengthMenu: "แสดง _MENU_ รายการ",
                    info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ",
                    infoEmpty: "แสดง 0 ถึง 0 จากทั้งหมด 0 รายการ",
                    infoFiltered: "(กรองจากทั้งหมด _MAX_ รายการ)",
                    zeroRecords: "ไม่พบรายชื่อเจ้าหน้าที่ที่ค้นหา",
                    emptyTable: "ไม่มีข้อมูลเจ้าหน้าที่",
                    paginate: {
                        previous: "ก่อนหน้า",
                        next: "ถัดไป"
                    }
                },
                columnDefs: [
                    { orderable: false, targets: [0, 4] }
                ],
                order: [[1, 'asc']],
                pageLength: 10,
                responsive: true
            });

            staffTable.on('draw.dt', function() {
                syncCheckboxesOnVisiblePage();
                updateFilteredCountUI();
            });

            // Delegate individual checkbox change
            $('#tableStaffAlert tbody').on('change', '.staff-checkbox', function() {
                const staffId = String($(this).val());
                const name = $(this).data('name');
                const dept = $(this).data('dept');
                if (this.checked) {
                    selectedStaff.set(staffId, { name, dept });
                } else {
                    selectedStaff.delete(staffId);
                }
                updateSelectionUI();
            });

            // Search inside department multiselect dropdown
            $('#deptSearchInput').on('input', function() {
                const query = this.value.trim().toLowerCase();
                $('.multiselect-item').each(function() {
                    const text = $(this).text().toLowerCase();
                    $(this).toggle(text.includes(query));
                });
            });

            // Sync dropdown checkboxes when opened (in case user closed without clicking Apply)
            $('#deptDropdown').on('show.bs.dropdown', function() {
                $('.dept-checkbox').each(function() {
                    $(this).prop('checked', activeDeptIds.has(String(this.value)));
                });
                $('#deptSearchInput').val('').trigger('input');
            });

            // Live preview & character counter in modal
            $('#alert_title, #alert_message').on('input', updateMessagePreviewAndCounters);

            // Initial UI sync
            renderDeptFilterUI();
            staffTable.draw();
            updateSelectionUI();
            updateMessagePreviewAndCounters();
        });

        function syncCheckboxesOnVisiblePage() {
            $('#tableStaffAlert tbody input.staff-checkbox').each(function() {
                const staffId = String($(this).val());
                $(this).prop('checked', selectedStaff.has(staffId));
            });
            updateHeaderCheckAllState();
        }

        function updateHeaderCheckAllState() {
            if (!staffTable) return;
            const filteredNodes = staffTable.rows({ search: 'applied' }).nodes();
            const totalFiltered = filteredNodes.length;
            let checkedFiltered = 0;

            $('input.staff-checkbox', filteredNodes).each(function() {
                if (selectedStaff.has(String($(this).val()))) {
                    checkedFiltered++;
                }
            });

            const headerCb = document.getElementById('check_all_staff');
            if (!headerCb) return;

            if (totalFiltered === 0 || checkedFiltered === 0) {
                headerCb.checked = false;
                headerCb.indeterminate = false;
            } else if (checkedFiltered === totalFiltered) {
                headerCb.checked = true;
                headerCb.indeterminate = false;
            } else {
                headerCb.checked = false;
                headerCb.indeterminate = true;
            }
        }

        function updateFilteredCountUI() {
            if (!staffTable) return;
            const filteredCount = staffTable.rows({ search: 'applied' }).count();
            $('#filtered_count').text(filteredCount);

            // Show "เลือกทุกคนที่กรองอยู่" only when filtered/searched (and count differs from total hospital)
            const isFiltered = filteredCount > 0 && filteredCount < TOTAL_HOSPITAL_STAFF;
            $('#btn_select_filtered').toggleClass('d-none', !isFiltered);

            renderTableTitleSummary(filteredCount);
        }

        function toggleDeptCheckbox(id) {
            const cb = document.getElementById(id);
            if (!cb) return;
            cb.checked = !cb.checked;
            updateDeptDraftLabel();
        }

        function checkAllDepts(status) {
            $('.multiselect-item:visible .dept-checkbox').prop('checked', status);
            updateDeptDraftLabel();
        }

        function updateDeptDraftLabel() {
            // Optional visual feedback while picking inside dropdown
        }

        function applyDeptFilter() {
            const checkedDepts = $('.dept-checkbox:checked');
            const totalDepts = $('.dept-checkbox').length;

            if (checkedDepts.length === 0 || (totalDepts > 0 && checkedDepts.length === totalDepts)) {
                activeDeptIds.clear();
            } else {
                activeDeptIds = new Set(checkedDepts.map(function() { return String(this.value); }).get());
            }

            const dropdown = bootstrap.Dropdown.getInstance(document.getElementById('deptDropdown'));
            if (dropdown) dropdown.hide();

            renderDeptFilterUI();
            if (staffTable) staffTable.draw();
        }

        function resetDeptFilter() {
            activeDeptIds.clear();
            $('.dept-checkbox').prop('checked', false);

            const dropdown = bootstrap.Dropdown.getInstance(document.getElementById('deptDropdown'));
            if (dropdown) dropdown.hide();

            renderDeptFilterUI();
            if (staffTable) staffTable.draw();
        }

        function removeSingleDeptFilter(deptId) {
            activeDeptIds.delete(String(deptId));
            $(`.dept-checkbox[value="${deptId}"]`).prop('checked', false);
            renderDeptFilterUI();
            if (staffTable) staffTable.draw();
        }

        function getActiveDeptObjects() {
            const list = [];
            $('.dept-checkbox').each(function() {
                const id = String(this.value);
                if (activeDeptIds.has(id)) {
                    list.push({ id, name: $(this).data('dept-name') });
                }
            });
            return list;
        }

        function renderDeptFilterUI() {
            const activeList = getActiveDeptObjects();
            const pillsContainer = $('#active_dept_pills');
            pillsContainer.empty();

            if (activeList.length === 0) {
                $('#dept_btn_label').text(`แสดงทุกหน่วยงาน (${TOTAL_HOSPITAL_STAFF} คน)`);
                pillsContainer.removeClass('d-flex').addClass('d-none');
            } else {
                $('#dept_btn_label').text(`กรอง ${activeList.length} หน่วยงาน`);
                pillsContainer.removeClass('d-none').addClass('d-flex');

                const visiblePills = activeList.slice(0, 3);
                visiblePills.forEach(d => {
                    pillsContainer.append(
                        `<span class="dept-filter-pill">
                            <span>${escapeHtml(d.name)}</span>
                            <button type="button" title="เอาตัวกรองนี้ออก" onclick="removeSingleDeptFilter('${escapeHtml(d.id)}')">&times;</button>
                        </span>`
                    );
                });

                if (activeList.length > 3) {
                    pillsContainer.append(
                        `<span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle rounded-pill px-2 py-1">+ อีก ${activeList.length - 3} หน่วยงาน</span>`
                    );
                }

                pillsContainer.append(
                    `<button type="button" class="btn btn-link btn-sm text-danger text-decoration-none p-0 ms-1" onclick="resetDeptFilter()">ล้างตัวกรอง</button>`
                );
            }

            if (staffTable) {
                renderTableTitleSummary(staffTable.rows({ search: 'applied' }).count());
            }
        }

        function renderTableTitleSummary(filteredCount) {
            const activeList = getActiveDeptObjects();
            if (activeList.length === 0) {
                $('#table_filter_summary').text(`(ทุกหน่วยงาน — ${filteredCount} คน)`);
            } else if (activeList.length <= 2) {
                const names = activeList.map(d => d.name).join(', ');
                $('#table_filter_summary').text(`(หน่วยงาน: ${names} — ${filteredCount} คน)`);
            } else {
                $('#table_filter_summary').text(`(กรอง ${activeList.length} หน่วยงาน — ${filteredCount} คน)`);
            }
        }

        // Toggle all currently filtered rows via header checkbox
        function toggleSelectAllStaff(status) {
            if (!staffTable) return;
            const rows = staffTable.rows({ search: 'applied' }).nodes();
            $('input.staff-checkbox', rows).each(function() {
                const staffId = String($(this).val());
                const name = $(this).data('name');
                const dept = $(this).data('dept');
                if (status) {
                    selectedStaff.set(staffId, { name, dept });
                } else {
                    selectedStaff.delete(staffId);
                }
            });
            syncCheckboxesOnVisiblePage();
            updateSelectionUI();
        }

        // Quick Button 1: Select all currently filtered rows (across all pages)
        function selectAllFilteredStaff() {
            toggleSelectAllStaff(true);
        }

        // Quick Button 2: Select every active staff in the entire hospital
        function selectAllHospitalStaff() {
            if (!staffTable) return;
            const allRows = staffTable.rows().nodes();
            $('input.staff-checkbox', allRows).each(function() {
                const staffId = String($(this).val());
                const name = $(this).data('name');
                const dept = $(this).data('dept');
                selectedStaff.set(staffId, { name, dept });
            });
            syncCheckboxesOnVisiblePage();
            updateSelectionUI();
        }

        function removeSelectedStaff(staffId) {
            selectedStaff.delete(String(staffId));
            syncCheckboxesOnVisiblePage();
            updateSelectionUI();
        }

        function clearAllSelectedStaff() {
            selectedStaff.clear();
            chipsExpanded = false;
            syncCheckboxesOnVisiblePage();
            updateSelectionUI();
        }

        function toggleSelectedChips() {
            chipsExpanded = !chipsExpanded;
            renderSelectedChips();
        }

        function renderSelectedChips() {
            const wrap = $('#selected_chips_wrap');
            const btn = $('#btn_toggle_chips');

            if (!chipsExpanded || selectedStaff.size === 0) {
                wrap.addClass('d-none').empty();
                btn.html('ดู/ลบรายชื่อ <i class="fas fa-chevron-down ms-1"></i>');
                return;
            }

            btn.html('ซ่อนรายชื่อ <i class="fas fa-chevron-up ms-1"></i>');
            let html = '';
            selectedStaff.forEach((info, id) => {
                html += `<span class="recipient-chip">
                    <span>${escapeHtml(info.name)}</span>
                    <button type="button" title="เอาออก" onclick="removeSelectedStaff('${escapeHtml(id)}')">&times;</button>
                </span>`;
            });
            wrap.html(html).removeClass('d-none');
        }

        function updateSelectionUI() {
            const count = selectedStaff.size;
            $('#batch_count').text(count);
            $('#selected_summary_count').text(count);
            $('#btn_clear_selections').prop('disabled', count === 0);

            if (count > 0) {
                $('#selected_summary_bar').removeClass('d-none');
                if (chipsExpanded) renderSelectedChips();
            } else {
                $('#selected_summary_bar').addClass('d-none');
                $('#selected_chips_wrap').addClass('d-none').empty();
            }
            updateHeaderCheckAllState();
        }

        function buildLineBubbleText(title, message) {
            const nbsp = '\u00A0';
            const cleanTitle = String(title || '').trim();
            const cleanMessage = String(message || '').replace(/\r\n?/g, '\n').replace(/\n{3,}/g, '\n\n').trim();

            let text = `📢${nbsp}ประชาสัมพันธ์จาก รพ.หัวตะพาน\n\n📌${nbsp}เรื่อง:${nbsp}${cleanTitle || '(ยังไม่ได้ระบุหัวข้อ)'}`;
            if (cleanMessage !== '') {
                text += `\n📝${nbsp}รายละเอียด:\n${cleanMessage}`;
            } else {
                text += `\n📝${nbsp}รายละเอียด:\n(พิมพ์รายละเอียดข้อความที่ต้องการแจ้งเตือน...)`;
            }
            return text;
        }

        function updateMessagePreviewAndCounters() {
            const titleVal = $('#alert_title').val() || '';
            const msgVal = $('#alert_message').val() || '';

            // Title length counter
            $('#title_char_count').text(titleVal.length);

            // Live LINE preview text
            const previewText = buildLineBubbleText(titleVal, msgVal);
            $('#line_preview_text').text(previewText);

            // Actual LINE length (when sent: don't count placeholder text)
            const nbsp = '\u00A0';
            const cleanTitle = titleVal.trim();
            const cleanMsg = msgVal.replace(/\r\n?/g, '\n').replace(/\n{3,}/g, '\n\n').trim();
            let actualBubble = `📢${nbsp}ประชาสัมพันธ์จาก รพ.หัวตะพาน\n\n📌${nbsp}เรื่อง:${nbsp}${cleanTitle}`;
            if (cleanMsg !== '') {
                actualBubble += `\n📝${nbsp}รายละเอียด:\n${cleanMsg}`;
            }
            // JS String.length counts UTF-16 code units — exact match to LINE Messaging API
            const totalChars = actualBubble.length;
            $('#line_char_count').text(totalChars.toLocaleString());

            const pct = Math.min(100, Math.round((totalChars / LINE_MAX_CHARS) * 100));
            const bar = $('#line_char_progress');
            const badge = $('#line_char_badge');
            const hint = $('#line_char_hint');
            const submitBtn = $('#btn_submit_alert');

            bar.css('width', pct + '%');
            bar.removeClass('bg-success bg-warning bg-danger');
            badge.removeClass('text-success text-warning text-danger');

            if (totalChars > LINE_MAX_CHARS) {
                bar.addClass('bg-danger');
                badge.addClass('text-danger');
                hint.html(`<i class="fas fa-exclamation-triangle me-1 text-danger"></i><span class="text-danger fw-semibold">เกินขีดจำกัดของ LINE (${totalChars.toLocaleString()} / 5,000 ตัวอักษร) กรุณาย่อข้อความก่อนส่ง</span>`);
                submitBtn.prop('disabled', true);
            } else if (totalChars > 4500) {
                bar.addClass('bg-warning');
                badge.addClass('text-danger');
                hint.html(`<i class="fas fa-exclamation-circle me-1 text-warning"></i>ใกล้เต็มขีดจำกัดของ LINE แล้ว (เหลืออีก ${(LINE_MAX_CHARS - totalChars).toLocaleString()} ตัวอักษร)`);
                submitBtn.prop('disabled', !IS_MOPH_ACTIVE);
            } else if (totalChars > LINE_RECOMMENDED_CHARS) {
                bar.addClass('bg-warning');
                badge.addClass('text-warning');
                hint.html(`<i class="fas fa-info-circle me-1 text-warning"></i>ข้อความค่อนข้างยาว บน LINE อาจต้องเลื่อนอ่าน (สูงสุดได้ 5,000 ตัวอักษร)`);
                submitBtn.prop('disabled', !IS_MOPH_ACTIVE);
            } else {
                bar.addClass('bg-success');
                badge.addClass('text-success');
                hint.html(`<i class="fas fa-info-circle me-1 text-primary"></i>LINE จำกัดสูงสุด <strong>5,000 ตัวอักษร</strong> (นับรวมหัวข้อความและขึ้นบรรทัดใหม่) • ความยาวปัจจุบันอ่านง่ายบนมือถือ`);
                submitBtn.prop('disabled', !IS_MOPH_ACTIVE);
            }

            // Update preview clock to current time
            const now = new Date();
            const hh = String(now.getHours()).padStart(2, '0');
            const mm = String(now.getMinutes()).padStart(2, '0');
            $('#line_preview_time').text(`${hh}:${mm}`);
        }

        function toggleModalRecipientList() {
            const box = $('#modal_recipient_list');
            const btn = $('#btn_toggle_modal_recipients');
            box.toggleClass('d-none');
            btn.text(box.hasClass('d-none') ? 'ดูรายชื่อทั้งหมด' : 'ซ่อนรายชื่อ');
        }

        // Open single recipient send modal
        function openSingleSendModal(staffId, name, dept) {
            $('#modal_title_label').html('<i class="fas fa-paper-plane me-2"></i>ส่งแจ้งเตือน Moph Alert รายบุคคล');
            $('#recipient_label').text(`${name} (${dept})`);
            $('#modal_recipient_list').addClass('d-none').empty();
            $('#btn_toggle_modal_recipients').addClass('d-none');
            $('#modal_staff_ids_container').html(`<input type="hidden" name="staff_ids[]" value="${escapeHtml(staffId)}">`);

            updateMessagePreviewAndCounters();
            const modal = new bootstrap.Modal(document.getElementById('sendAlertModal'));
            modal.show();
        }

        // Open batch recipient send modal
        function openBatchModal() {
            if (selectedStaff.size === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'กรุณาเลือกผู้รับ!',
                    text: 'กรุณาเลือกเจ้าหน้าที่อย่างน้อย 1 คน หรือกดปุ่ม "เลือกทุกคนในรายการที่แสดง"',
                    confirmButtonText: 'ตกลง'
                });
                return;
            }

            $('#modal_title_label').html('<i class="fas fa-users me-2"></i>ส่งแจ้งเตือน Moph Alert แบบกลุ่ม');

            const names = [];
            let inputsHtml = '';
            let listHtml = '';
            selectedStaff.forEach((info, staffId) => {
                names.push(info.name);
                inputsHtml += `<input type="hidden" name="staff_ids[]" value="${escapeHtml(staffId)}">`;
                listHtml += `<span class="badge bg-white text-dark border me-1 mb-1 fw-normal">${escapeHtml(info.name)}</span>`;
            });

            const previewNames = names.slice(0, 3).join(', ') + (names.length > 3 ? ` และอีก ${names.length - 3} คน` : '');
            $('#recipient_label').text(`ส่งแบบกลุ่ม จำนวน ${selectedStaff.size} คน (${previewNames})`);
            $('#modal_recipient_list').html(listHtml).addClass('d-none');
            $('#btn_toggle_modal_recipients').text('ดูรายชื่อทั้งหมด').toggleClass('d-none', names.length <= 1);
            $('#modal_staff_ids_container').html(inputsHtml);

            updateMessagePreviewAndCounters();
            const modal = new bootstrap.Modal(document.getElementById('sendAlertModal'));
            modal.show();
        }

        // Dispatch alert API via AJAX
        function dispatchAlert(e) {
            e.preventDefault();

            const btn = document.getElementById('btn_submit_alert');
            const origContent = btn.innerHTML;
            const staffIds = Array.from(document.querySelectorAll('input[name="staff_ids[]"]')).map(input => Number(input.value));
            const title = document.getElementById('alert_title').value.trim();
            const message = document.getElementById('alert_message').value.trim();

            if (!title || !message) {
                Swal.fire({
                    icon: 'warning',
                    title: 'ข้อมูลไม่ครบถ้วน',
                    text: 'กรุณากรอกหัวข้อและรายละเอียดข้อความให้ครบถ้วน',
                    confirmButtonText: 'ตกลง'
                });
                return;
            }

            btn.disabled = true;
            btn.innerHTML = `<i class="fas fa-spinner fa-spin me-2"></i> กำลังส่งไปยัง ${staffIds.length} คน...`;

            fetch('{{ route("mophalert.hrd.send") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value
                },
                body: JSON.stringify({
                    staff_ids: staffIds,
                    title: title,
                    message: message
                })
            })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error(data.message || `HTTP ${res.status}`);
                }
                return data;
            })
            .then(res => {
                btn.disabled = !IS_MOPH_ACTIVE;
                btn.innerHTML = origContent;

                if (res.success) {
                    const modalEl = document.getElementById('sendAlertModal');
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();

                    // Clear form after successful send
                    $('#alert_title').val('');
                    $('#alert_message').val('');
                    updateMessagePreviewAndCounters();

                    Swal.fire({
                        icon: 'success',
                        title: 'สำเร็จ!',
                        text: res.message,
                        confirmButtonText: 'ตกลง',
                        confirmButtonColor: '#198754'
                    }).then(() => {
                        clearAllSelectedStaff();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'เกิดข้อผิดพลาด!',
                        text: res.message || 'ส่งแจ้งเตือนล้มเหลว',
                        confirmButtonText: 'ตกลง'
                    });
                }
            })
            .catch(err => {
                btn.disabled = !IS_MOPH_ACTIVE;
                btn.innerHTML = origContent;

                Swal.fire({
                    icon: 'error',
                    title: 'ไม่สามารถส่งข้อความได้',
                    text: err.message || 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้',
                    confirmButtonText: 'ตกลง'
                });
            });
        }
    </script>
@endpush
