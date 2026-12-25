@extends('layouts.module')

@section('title', 'ตั้งค่าระบบสวัสดิการ')

@push('styles')
    @include('smartdata.welfare.partials._styles')
@endpush

@section('content')
@php
    $canManage = auth()->user()->canModule('welfare.settings', 'manage');
    $interestEnabled = ($settings['enable_interest'] ?? '0') === '1';
    $requirePlan = ($settings['require_loan_plan'] ?? '0') === '1';
    $mophEnabled = ($settings['enable_moph_alert'] ?? '1') === '1';
    $notifyBookMovement = ($settings['notify_book_movement'] ?? '1') === '1';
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

    <div class="welfare-header-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="fw-bold mb-1 text-dark">
                    <i class="fas fa-sliders me-2" style="color:#0f766e;"></i>ตั้งค่าระบบสวัสดิการโรงพยาบาล
                </h5>
                <div class="text-muted small">
                    กำหนดแผนเงินยืมและดอกเบี้ย บัญชีธนาคาร หมวดหมู่รับ-จ่าย รายชื่อผู้รับผิดชอบ ชื่อผู้อำนวยการ และแจ้งเตือน MOPH Alert
                </div>
            </div>
            <div>
                @include('smartdata.welfare.partials._notification_bell')
            </div>
        </div>
    </div>

    <style>
        .welfare-settings-tabs {
            display: flex;
            flex-wrap: nowrap;
            overflow-x: auto;
            gap: 0.4rem;
            padding: 0.35rem;
            background: #f1f5f9;
            border-radius: 12px;
            margin-bottom: 1rem;
            scrollbar-width: none;
            -webkit-overflow-scrolling: touch;
        }
        .welfare-settings-tabs::-webkit-scrollbar { display: none; }
        .welfare-settings-tabs .nav-link {
            white-space: nowrap;
            border: 0;
            border-radius: 9px;
            padding: 0.5rem 0.95rem;
            font-size: 0.875rem;
            font-weight: 600;
            color: #475569;
            background: transparent;
            transition: all .15s ease;
        }
        .welfare-settings-tabs .nav-link:hover {
            color: #0f766e;
            background: rgba(255, 255, 255, 0.7);
        }
        .welfare-settings-tabs .nav-link.active {
            color: #0f766e;
            background: #fff;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
        }
    </style>

    <ul class="nav welfare-settings-tabs" id="welfareSettingsTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="tab-plans-btn" data-bs-toggle="tab" data-bs-target="#tab-plans" type="button" role="tab" data-tab-key="plans">
                <i class="fas fa-layer-group me-2"></i>แผนเงินยืมและดอกเบี้ย
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-books-btn" data-bs-toggle="tab" data-bs-target="#tab-books" type="button" role="tab" data-tab-key="books">
                <i class="fas fa-landmark me-2"></i>บัญชีและหมวดหมู่
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-general-btn" data-bs-toggle="tab" data-bs-target="#tab-general" type="button" role="tab" data-tab-key="general">
                <i class="fas fa-file-contract me-2"></i>ทั่วไปและผู้รับผิดชอบ
            </button>
        </li>
    </ul>

    <div class="tab-content" id="welfareSettingsTabContent">
        {{-- Tab 1: แผนเงินยืมและดอกเบี้ย --}}
        <div class="tab-pane fade show active" id="tab-plans" role="tabpanel" aria-labelledby="tab-plans-btn">
            <div class="card border-0 shadow-sm" style="border-radius:16px;">
                <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-radius:16px 16px 0 0;">
                    <div>
                        <h6 class="fw-bold mb-0" style="color:#0f766e;"><i class="fas fa-layer-group me-2"></i>ตั้งค่าเงินยืมและดอกเบี้ย</h6>
                        <div class="text-muted small">ดอกเบี้ยเป็นจำนวนเงินตายตัว เลือกชำระพร้อมงวดสุดท้ายหรือเฉลี่ยทุกงวด และแยกลงบัญชีหมวด "ดอกเบี้ยเงินยืมสวัสดิการ" อัตโนมัติตอนรับเงิน</div>
                    </div>
                    @if($canManage)
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addLoanPlanRow()">
                            <i class="fas fa-plus me-1"></i> เพิ่มแผน
                        </button>
                    @endif
                </div>
                <form action="{{ route('welfare.settings.loan_plans') }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="card-body p-3">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr class="small text-muted">
                                        <th style="min-width:220px;">ชื่อแผน</th>
                                        <th style="min-width:120px;" class="text-end">วงเงิน (บาท)</th>
                                        <th style="min-width:90px;" class="text-center">จำนวนงวด</th>
                                        <th style="min-width:120px;" class="text-end">ดอกเบี้ย (บาท)</th>
                                        <th style="min-width:150px;">การชำระดอกเบี้ย</th>
                                        <th style="min-width:140px;" class="text-end">ยอดต่องวด / งวดสุดท้าย</th>
                                        <th class="text-center">ใช้งาน</th>
                                    </tr>
                                </thead>
                                <tbody id="loanPlanRows">
                                    @foreach(\App\Models\WelfareSetting::loanPlans() as $i => $plan)
                                        <tr>
                                            <td>
                                                <input type="hidden" name="plans[{{ $i }}][id]" value="{{ $plan['id'] }}">
                                                <input type="text" name="plans[{{ $i }}][name]" class="form-control form-control-sm" value="{{ $plan['name'] }}" required {{ $canManage ? '' : 'disabled' }}>
                                            </td>
                                            <td><input type="number" step="0.01" min="1" name="plans[{{ $i }}][amount]" class="form-control form-control-sm text-end lp-calc" value="{{ $plan['amount'] }}" required {{ $canManage ? '' : 'disabled' }}></td>
                                            <td><input type="number" min="1" max="60" name="plans[{{ $i }}][installments]" class="form-control form-control-sm text-center lp-calc" value="{{ $plan['installments'] }}" required {{ $canManage ? '' : 'disabled' }}></td>
                                            <td><input type="number" step="0.01" min="0" name="plans[{{ $i }}][interest_amount]" class="form-control form-control-sm text-end lp-calc" value="{{ $plan['interest_amount'] }}" required {{ $canManage ? '' : 'disabled' }}></td>
                                            <td>
                                                <select name="plans[{{ $i }}][interest_timing]" class="form-select form-select-sm lp-calc" {{ $canManage ? '' : 'disabled' }}>
                                                    <option value="last" {{ ($plan['interest_timing'] ?? 'last') === 'last' ? 'selected' : '' }}>งวดสุดท้าย</option>
                                                    <option value="even" {{ ($plan['interest_timing'] ?? 'last') === 'even' ? 'selected' : '' }}>เฉลี่ยทุกงวด</option>
                                                </select>
                                            </td>
                                            <td class="text-end small lp-preview"></td>
                                            <td class="text-center">
                                                <input type="hidden" name="plans[{{ $i }}][active]" value="0">
                                                <input class="form-check-input" type="checkbox" name="plans[{{ $i }}][active]" value="1" {{ $plan['active'] ? 'checked' : '' }} {{ $canManage ? '' : 'disabled' }}>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="small text-muted mt-2">ปิดการใช้งานแทนการลบ เพื่อให้ใบยืมเดิมที่ใช้แผนนั้นยังอ้างอิงได้ · ใบยืมที่สร้างไปแล้วจะไม่เปลี่ยนตามการแก้ไขแผน</div>
                        <div class="form-check form-switch mt-3">
                            <input type="hidden" name="require_loan_plan" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="setting_require_plan" name="require_loan_plan" value="1" onchange="syncRequirePlanUI()"
                                   {{ ($settings['require_loan_plan'] ?? '0') === '1' ? 'checked' : '' }} {{ $canManage ? '' : 'disabled' }}>
                            <label class="form-check-label fw-semibold small" for="setting_require_plan">
                                บังคับเลือกแผนเงินยืม (ปิดตัวเลือก "กำหนดเอง" ตอนสร้าง/อนุมัติ/ยื่นขอยืม)
                            </label>
                        </div>
                        <div class="row g-3 mt-1">
                            {{-- ตั้งค่าการผ่อนชำระที่ใช้กับทุกใบยืม --}}
                            <div class="col-12 col-md-6">
                                        <div>
                                            <label class="form-label small fw-semibold">วันครบกำหนดชำระประจำเดือน <span class="text-muted fw-normal">(ใช้กับทุกใบยืม)</span></label>
                                            <select name="installment_due_day" class="form-select form-select-sm" {{ $canManage ? '' : 'disabled' }}>
                                                @php $curDueDay = (int) ($settings['installment_due_day'] ?? 25); @endphp
                                                @foreach([1, 5, 10, 15, 20, 25, 28, 30, 31] as $d)
                                                    <option value="{{ $d }}" {{ $curDueDay === $d ? 'selected' : '' }}>
                                                        {{ $d === 31 ? 'วันสิ้นเดือน' : "ทุกวันที่ {$d} ของเดือน" }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                            </div>

                            {{-- ดอกเบี้ยแบบร้อยละ: ใช้เฉพาะใบยืม "กำหนดเอง" (ไม่ได้เลือกแผน) --}}
                            <div class="col-12">
                                <div class="p-3 rounded-3 border" style="background:#f8fafc;">
                                    <div id="customInterestDisabledNote" class="small text-muted" style="{{ $requirePlan ? '' : 'display:none;' }}">
                                        <i class="fas fa-lock me-1"></i>
                                        <strong class="text-dark">ดอกเบี้ยกรณีไม่เลือกแผน (กำหนดเอง)</strong> — ไม่ได้ใช้งาน
                                        เพราะเปิด "บังคับเลือกแผนเงินยืม" ไว้ ทุกใบยืมจะใช้ดอกเบี้ยตามแผนเงินยืมด้านบนเท่านั้น
                                    </div>
                                    <div id="customInterestBox" style="{{ $requirePlan ? 'display:none;' : '' }}">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                        <div class="form-check form-switch m-0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="setting_enable_interest" name="enable_interest" value="1"
                                                   {{ $interestEnabled ? 'checked' : '' }} {{ $canManage ? '' : 'disabled' }}
                                                   onchange="toggleSettingInterest()">
                                            <label class="form-check-label fw-bold text-dark" for="setting_enable_interest">
                                                ดอกเบี้ยกรณีไม่เลือกแผน (กำหนดเอง) — คิดเป็นร้อยละ
                                            </label>
                                        </div>
                                        <span class="badge {{ $interestEnabled ? 'bg-info text-dark' : 'bg-secondary' }}" id="interestModeBadge">
                                            {{ $interestEnabled ? 'คิดดอกเบี้ย' : 'ไม่มีดอกเบี้ย (0%)' }}
                                        </span>
                                    </div>
                                    <div class="text-muted small mb-3">
                                        ใช้เฉพาะใบยืมที่เลือก "กำหนดเอง" (ไม่ได้เลือกแผนเงินยืม) · ไม่ติ๊ก = ปลอดดอกเบี้ย (คืนเท่าเงินต้น) · ติ๊ก = คิดดอกเบี้ยเป็นร้อยละและกระจายเท่ากันทุกงวด
                                    </div>

                                    <div class="row g-2">
                                        <div class="col-12 col-md-6 setting-interest-field">
                                            <label class="form-label small fw-semibold">รูปแบบการคิดดอกเบี้ย</label>
                                            <select name="interest_type" id="setting_interest_type" class="form-select form-select-sm" onchange="updateSettingDemo()" {{ $canManage ? '' : 'disabled' }}>
                                                <option value="flat_per_month" {{ ($settings['interest_type'] ?? '') === 'flat_per_month' ? 'selected' : '' }}>ร้อยละต่อเดือน (Flat Rate)</option>
                                                <option value="flat_per_year" {{ ($settings['interest_type'] ?? '') === 'flat_per_year' ? 'selected' : '' }}>ร้อยละต่อปี (Flat Rate)</option>
                                                <option value="flat_fixed" {{ ($settings['interest_type'] ?? '') === 'flat_fixed' ? 'selected' : '' }}>ร้อยละคงที่ต่อครั้ง/สัญญา</option>
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-6 setting-interest-field">
                                            <label class="form-label small fw-semibold">อัตราดอกเบี้ยเริ่มต้น (%)</label>
                                            <input type="number" step="0.01" min="0" max="100" name="default_interest_rate" id="setting_interest_rate"
                                                   class="form-control form-control-sm" value="{{ $settings['default_interest_rate'] }}" oninput="updateSettingDemo()" {{ $canManage ? '' : 'disabled' }}>
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <label class="form-label small fw-semibold">จำนวนงวดเริ่มต้น (งวด)</label>
                                            <input type="number" min="1" max="60" name="default_installments" id="setting_default_inst"
                                                   class="form-control form-control-sm" value="{{ $settings['default_installments'] }}" oninput="updateSettingDemo()" {{ $canManage ? '' : 'disabled' }}>
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <label class="form-label small fw-semibold">จำนวนงวดสูงสุด (งวด)</label>
                                            <input type="number" min="1" max="60" name="max_installments" class="form-control form-control-sm" value="{{ $settings['max_installments'] }}" {{ $canManage ? '' : 'disabled' }}>
                                        </div>
                                        <div class="col-12 mt-2">
                                            <div class="small text-muted bg-white border rounded-2 px-3 py-2" id="settingInterestDemo"></div>
                                        </div>
                                    </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                    @if($canManage)
                        <div class="card-footer bg-white border-0 text-end pt-0 pb-3">
                            <button type="submit" class="btn btn-sm text-white px-4" style="background:#0f766e;"><i class="fas fa-save me-1"></i> บันทึกการตั้งค่าเงินยืม</button>
                        </div>
                    @endif
                </form>
            </div>
        </div>

        {{-- Tab 4: ทั่วไปและผู้รับผิดชอบ --}}
        <div class="tab-pane fade" id="tab-general" role="tabpanel" aria-labelledby="tab-general-btn">
            <div class="row g-3">
        {{-- 1. ตั้งค่าหัวเอกสาร / ชื่อ ผอ. / MOPH Alert (ดอกเบี้ยย้ายไปการ์ดตั้งค่าเงินยืม) --}}
        <div class="col-12 col-xl-7">
            <div class="card border-0 shadow-sm h-100" style="border-radius:16px;">
                <div class="card-header bg-white py-3 border-bottom" style="border-radius:16px 16px 0 0;">
                    <h6 class="fw-bold mb-0" style="color:#0f766e;">
                        <i class="fas fa-file-contract me-2"></i>แบบฟอร์มพิมพ์ใบยืม • ผู้อำนวยการ • แจ้งเตือน
                    </h6>
                </div>
                <form action="{{ route('welfare.settings.general') }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="card-body p-3 p-md-4">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold">ชื่อโรงพยาบาล (หัวกระดาษใบยืม) <span class="text-danger">*</span></label>
                                <input type="text" name="hospital_name" class="form-control" value="{{ $settings['hospital_name'] }}" required {{ $canManage ? '' : 'disabled' }}>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold">ชื่อแบบฟอร์มใบยืม <span class="text-danger">*</span></label>
                                <input type="text" name="document_title" class="form-control" value="{{ $settings['document_title'] }}" required {{ $canManage ? '' : 'disabled' }}>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold">ชื่อแบบฟอร์มใบขอเบิกสวัสดิการ</label>
                                <input type="text" name="claim_document_title" class="form-control" value="{{ $settings['claim_document_title'] ?? 'ใบขอเบิกเงินสวัสดิการโรงพยาบาล' }}" {{ $canManage ? '' : 'disabled' }}>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold">ชื่อ-สกุล ผู้อำนวยการโรงพยาบาล (ผอ.)</label>
                                <input type="text" name="director_name" class="form-control" value="{{ $settings['director_name'] }}" placeholder="เช่น นพ.สมชาย ใจดี" {{ $canManage ? '' : 'disabled' }}>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold">ตำแหน่งผู้อนุมัติ</label>
                                <input type="text" name="director_position" class="form-control" value="{{ $settings['director_position'] }}" placeholder="ผู้อำนวยการโรงพยาบาล..." {{ $canManage ? '' : 'disabled' }}>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">ข้อความคำรับรอง / เงื่อนไขท้ายแบบฟอร์มใบยืม</label>
                                <textarea name="loan_terms" rows="3" class="form-control" {{ $canManage ? '' : 'disabled' }}>{{ $settings['loan_terms'] }}</textarea>
                            </div>

                            {{-- MOPH Alert Settings --}}
                            <div class="col-12">
                                <div class="p-3 rounded-3 border" style="background:#f0fdfa;">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" role="switch" id="setting_enable_moph" name="enable_moph_alert" value="1"
                                               {{ $mophEnabled ? 'checked' : '' }} {{ $canManage ? '' : 'disabled' }}>
                                        <label class="form-check-label fw-bold text-dark" for="setting_enable_moph">
                                            <i class="fas fa-paper-plane me-1 text-success"></i>เปิดส่งแจ้งเตือนผ่าน MOPH Alert (หมอพร้อม / LINE OA)
                                        </label>
                                    </div>
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" role="switch" id="setting_notify_book_movement" name="notify_book_movement" value="1"
                                               {{ $notifyBookMovement ? 'checked' : '' }} {{ $canManage ? '' : 'disabled' }}>
                                        <label class="form-check-label fw-semibold text-dark small" for="setting_notify_book_movement">
                                            แจ้งเตือนผู้รับผิดชอบเมื่อมีบันทึกรายรับ-รายจ่าย / โอนระหว่างบัญชี
                                        </label>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold">เตือนล่วงหน้าก่อนครบกำหนด (วัน)</label>
                                            <input type="number" min="1" max="30" name="due_remind_days" class="form-control form-control-sm" value="{{ $settings['due_remind_days'] }}" {{ $canManage ? '' : 'disabled' }}>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold">เตือนซ้ำเมื่อเกินกำหนดทุกๆ (วัน)</label>
                                            <input type="number" min="1" max="30" name="overdue_repeat_days" class="form-control form-control-sm" value="{{ $settings['overdue_repeat_days'] }}" {{ $canManage ? '' : 'disabled' }}>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @if($canManage)
                        <div class="card-footer bg-white border-top py-3 text-end" style="border-radius:0 0 16px 16px;">
                            <button type="submit" class="btn text-white px-4 fw-semibold" style="background:#0f766e;">
                                <i class="fas fa-save me-1"></i> บันทึกการตั้งค่าทั่วไป
                            </button>
                        </div>
                    @endif
                </form>
            </div>
        </div>

        {{-- 2. รายชื่อผู้รับผิดชอบเงินสวัสดิการ --}}
        <div class="col-12 col-xl-5">
            <div class="card border-0 shadow-sm h-100" style="border-radius:16px;">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center" style="border-radius:16px 16px 0 0;">
                    <h6 class="fw-bold mb-0" style="color:#0f766e;">
                        <i class="fas fa-user-shield me-2"></i>รายชื่อผู้รับผิดชอบเงินสวัสดิการ
                    </h6>
                    @if($canManage)
                        <button type="button" class="btn btn-sm text-white" style="background:#0f766e;" data-bs-toggle="modal" data-bs-target="#addOfficerModal">
                            <i class="fas fa-user-plus me-1"></i> เพิ่มผู้รับผิดชอบ
                        </button>
                    @endif
                </div>
                <div class="card-body p-3">
                    <div class="alert alert-light border small text-muted mb-3">
                        รายชื่อด้านล่างจะได้รับแจ้งเตือนในโมดูลและ MOPH Alert เมื่อมีคำขอเบิก/ขอยืมใหม่ ครบกำหนดคืน หรือมีการบันทึกรายรับ-รายจ่าย/โอนระหว่างบัญชี และผู้รับผิดชอบหลักจะแสดงชื่อในแบบฟอร์มพิมพ์ใบยืม
                    </div>
                    <div class="d-flex flex-column gap-2">
                        @forelse($officers as $officer)
                            <div class="border rounded-3 p-3 {{ $officer->active === 'N' ? 'bg-light opacity-75' : 'bg-white' }}">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <div class="fw-bold text-dark">
                                            {{ $officer->full_name }}
                                            @if($officer->is_primary)
                                                <span class="badge bg-success ms-1" style="font-size:0.7rem;">ผู้รับผิดชอบหลัก</span>
                                            @endif
                                            @if($officer->active === 'N')
                                                <span class="badge bg-secondary ms-1" style="font-size:0.7rem;">ปิดใช้งาน</span>
                                            @endif
                                        </div>
                                        <div class="text-muted small">{{ $officer->position ?: 'ผู้รับผิดชอบเงินสวัสดิการ' }}</div>
                                        <div class="text-muted" style="font-size:0.75rem;">
                                            CID: {{ $officer->cid ?: '-' }} {{ $officer->phone ? '· โทร ' . $officer->phone : '' }}
                                        </div>
                                        <div class="mt-1 d-flex flex-wrap gap-1">
                                            @if($officer->notify_in_app)
                                                <span class="badge bg-primary bg-opacity-10 text-primary" style="font-size:0.7rem;">แจ้งเตือนในโมดูล</span>
                                            @endif
                                            @if($officer->notify_moph_alert)
                                                <span class="badge bg-success bg-opacity-10 text-success" style="font-size:0.7rem;">MOPH Alert</span>
                                            @endif
                                        </div>
                                    </div>
                                    @if($canManage)
                                        <form action="{{ route('welfare.settings.officers.destroy', $officer->id) }}" method="POST"
                                              onsubmit="return confirm('ลบรายชื่อผู้รับผิดชอบนี้หรือไม่?');" class="m-0">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm py-0.5 px-2" title="ลบ">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted py-4 small">
                                ยังไม่ได้กำหนดผู้รับผิดชอบเงินสวัสดิการ กดปุ่ม <strong>"เพิ่มผู้รับผิดชอบ"</strong> ด้านบน
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
            </div>
        </div>

        {{-- Tab 3: บัญชีและหมวดหมู่ --}}
        <div class="tab-pane fade" id="tab-books" role="tabpanel" aria-labelledby="tab-books-btn">
            <div class="row g-3">
        {{-- 3. บัญชีธนาคารสวัสดิการ --}}
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm" style="border-radius:16px;">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center" style="border-radius:16px 16px 0 0;">
                    <h6 class="fw-bold mb-0" style="color:#0f766e;">
                        <i class="fas fa-landmark me-2"></i>สมุดบัญชีธนาคารสวัสดิการ
                    </h6>
                    @if($canManage)
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addAccountModal">
                            <i class="fas fa-plus me-1"></i> เพิ่มบัญชีธนาคาร
                        </button>
                    @endif
                </div>
                <div class="card-body p-3">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead>
                                <tr>
                                    <th>ธนาคาร / ชื่อบัญชี</th>
                                    <th>เลขที่บัญชี</th>
                                    <th class="text-end">ยอดยกมา</th>
                                    <th class="text-end">คงเหลือปัจจุบัน</th>
                                    <th class="text-center">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($accounts as $acc)
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark">
                                                {{ $acc->account_name }}
                                                <span class="badge {{ $acc->account_scope === 'loan' ? 'bg-primary' : ($acc->account_scope === 'cash' ? 'bg-warning text-dark' : 'bg-info text-dark') }} ms-1" style="font-size:0.68rem;">
                                                    {{ $acc->account_scope === 'loan' ? 'บัญชีเงินยืม' : ($acc->account_scope === 'cash' ? 'บัญชีเงินสด' : 'บัญชีรับ-จ่าย/เบิก') }}
                                                </span>
                                                @if($acc->is_default)
                                                    <span class="badge bg-success ms-1" style="font-size:0.68rem;">หลัก</span>
                                                @endif
                                            </div>
                                            <div class="text-muted">{{ $acc->bank_name }}</div>
                                        </td>
                                        <td>{{ $acc->account_no ?: '-' }}</td>
                                        <td class="text-end">{{ number_format((float)$acc->opening_balance, 2) }}</td>
                                        <td class="text-end fw-bold" style="color:#0f766e;">{{ number_format($acc->current_balance, 2) }}</td>
                                        <td class="text-center">
                                            @if($canManage)
                                                <button type="button" class="btn btn-outline-secondary btn-sm py-0.5 px-2"
                                                        onclick='openEditAccountModal(@json($acc))'>
                                                    <i class="fas fa-pen"></i>
                                                </button>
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

        {{-- 4. หมวดหมู่รายรับ-รายจ่าย --}}
        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm" style="border-radius:16px;">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center" style="border-radius:16px 16px 0 0;">
                    <h6 class="fw-bold mb-0" style="color:#0f766e;">
                        <i class="fas fa-tags me-2"></i>หมวดหมู่รายรับ-รายจ่าย
                    </h6>
                    @if($canManage)
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                            <i class="fas fa-plus me-1"></i> เพิ่มหมวดหมู่
                        </button>
                    @endif
                </div>
                <div class="card-body p-3">
                    <div class="table-responsive" style="max-height:340px; overflow-y:auto;">
                        <table class="table table-sm table-hover align-middle mb-0 small">
                            <thead>
                                <tr>
                                    <th>หมวดหมู่</th>
                                    <th>ประเภท</th>
                                    <th class="text-center">สถานะ</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($categories as $cat)
                                    <tr>
                                        <td class="fw-semibold">
                                            {{ $cat->name }}
                                            @if($cat->system_code)
                                                <span class="badge bg-light text-muted border ms-1" style="font-size:0.65rem;">ระบบ</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge {{ $cat->type === 'income' ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger' }}">
                                                {{ $cat->type === 'income' ? 'รายรับ' : 'รายจ่าย' }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge {{ $cat->active === 'Y' ? 'bg-success' : 'bg-secondary' }}">
                                                {{ $cat->active === 'Y' ? 'ใช้งาน' : 'ปิด' }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal: เพิ่มผู้รับผิดชอบเงินสวัสดิการ --}}
<div class="modal fade" id="addOfficerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold" style="color:#0f766e;"><i class="fas fa-user-plus me-2"></i>เพิ่มผู้รับผิดชอบเงินสวัสดิการ</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('welfare.settings.officers.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 position-relative">
                            <label class="form-label small fw-semibold">ค้นหาเจ้าหน้าที่ รพ. (ดึงชื่อ ตำแหน่ง เบอร์โทร และ CID อัตโนมัติ)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="fas fa-search" style="color:#0f766e;"></i></span>
                                <input type="text" id="officerStaffSearchInput" class="form-control" placeholder="คลิกหรือพิมพ์ชื่อ-สกุล / เลขบัตร / กลุ่มงาน..." autocomplete="off">
                                <button type="button" class="btn btn-outline-secondary" id="officerStaffSearchClear" style="display:none;" title="ล้างคำค้นหา"><i class="fas fa-times"></i></button>
                            </div>
                            <div id="officerStaffSearchResults" class="list-group staff-search-results" style="display:none;"></div>
                            <input type="hidden" name="user_id" id="officer_user_id">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">ชื่อ-สกุล <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" id="officer_full_name" class="form-control" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">เลขบัตรประชาชน 13 หลัก (MOPH Alert)</label>
                            <input type="text" name="cid" id="officer_cid" class="form-control" maxlength="20">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">ตำแหน่ง</label>
                            <input type="text" name="position" id="officer_position" class="form-control" placeholder="เช่น เหรัญญิกสวัสดิการ / เจ้าพนักงานการเงิน">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">เบอร์โทรศัพท์</label>
                            <input type="text" name="phone" id="officer_phone" class="form-control">
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_primary" value="1" id="officer_is_primary">
                                <label class="form-check-label small fw-semibold" for="officer_is_primary">ตั้งเป็นผู้รับผิดชอบหลัก (แสดงชื่อในใบยืม)</label>
                            </div>
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" name="notify_in_app" value="1" id="officer_in_app" checked>
                                <label class="form-check-label small" for="officer_in_app">รับแจ้งเตือนในโมดูล</label>
                            </div>
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" name="notify_moph_alert" value="1" id="officer_moph" checked>
                                <label class="form-check-label small" for="officer_moph">รับแจ้งเตือนผ่าน MOPH Alert</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn text-white px-4" style="background:#0f766e;">บันทึกผู้รับผิดชอบ</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal: เพิ่มบัญชีธนาคาร --}}
<div class="modal fade" id="addAccountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold" style="color:#0f766e;">เพิ่มบัญชีธนาคารสวัสดิการ</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('welfare.settings.accounts.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">ประเภทสมุดบัญชี <span class="text-danger">*</span></label>
                            <select name="account_scope" class="form-select" required>
                                <option value="general">สมุดบัญชีรับ-จ่ายสวัสดิการ (สำหรับเบิกสวัสดิการ/รับ-จ่ายทั่วไป)</option>
                                <option value="loan">สมุดบัญชีเงินยืมสวัสดิการ (สำหรับจ่ายยืม-รับคืนเงินยืม)</option>
                                <option value="cash">สมุดบัญชีเงินสดสวัสดิการ (เงินสดในมือ/เงินสดย่อย)</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">ธนาคาร <span class="text-danger">*</span></label>
                            <input type="text" name="bank_name" class="form-control" placeholder="เช่น ธนาคารกรุงไทย" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">เลขที่บัญชี</label>
                            <input type="text" name="account_no" class="form-control" placeholder="xxx-x-xxxxx-x">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">ชื่อบัญชี <span class="text-danger">*</span></label>
                            <input type="text" name="account_name" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">ยอดยกมาตั้งต้น (บาท)</label>
                            <input type="number" step="0.01" name="opening_balance" class="form-control" value="0.00" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">วันที่ยอดยกมา</label>
                            <input type="text" name="opening_date" id="add_acc_date" class="form-control" value="{{ date('Y-m-d') }}">
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_default" value="1" id="add_acc_default">
                                <label class="form-check-label small" for="add_acc_default">ตั้งเป็นบัญชีหลัก</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn text-white px-4" style="background:#0f766e;">เพิ่มบัญชี</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal: แก้ไขบัญชีธนาคาร --}}
<div class="modal fade" id="editAccountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-primary">แก้ไขบัญชีธนาคารสวัสดิการ</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editAccountForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">ประเภทสมุดบัญชี <span class="text-danger">*</span></label>
                            <select name="account_scope" id="edit_acc_scope" class="form-select" required>
                                <option value="general">สมุดบัญชีรับ-จ่ายสวัสดิการ (เบิก/รับ-จ่ายทั่วไป)</option>
                                <option value="loan">สมุดบัญชีเงินยืมสวัสดิการ (ยืม-คืน)</option>
                                <option value="cash">สมุดบัญชีเงินสดสวัสดิการ (เงินสดในมือ/เงินสดย่อย)</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">ธนาคาร <span class="text-danger">*</span></label>
                            <input type="text" name="bank_name" id="edit_acc_bank" class="form-control" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">เลขที่บัญชี</label>
                            <input type="text" name="account_no" id="edit_acc_no" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">ชื่อบัญชี <span class="text-danger">*</span></label>
                            <input type="text" name="account_name" id="edit_acc_name" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">ยอดยกมาตั้งต้น (บาท)</label>
                            <input type="number" step="0.01" name="opening_balance" id="edit_acc_opening" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">สถานะ</label>
                            <select name="active" id="edit_acc_active" class="form-select">
                                <option value="Y">ใช้งาน</option>
                                <option value="N">ปิดใช้งาน</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_default" value="1" id="edit_acc_default">
                                <label class="form-check-label small" for="edit_acc_default">ตั้งเป็นบัญชีหลัก</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary px-4">บันทึก</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal: เพิ่มหมวดหมู่ --}}
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold" style="color:#0f766e;">เพิ่มหมวดหมู่รายรับ-รายจ่าย</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('welfare.settings.categories.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">ชื่อหมวดหมู่ <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required placeholder="เช่น ค่าสวัสดิการคลอดบุตร / รายได้ตู้กดน้ำ">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">ประเภท <span class="text-danger">*</span></label>
                            <select name="type" class="form-select" required>
                                <option value="income">รายรับ</option>
                                <option value="expense">รายจ่าย</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn text-white px-4" style="background:#0f766e;">เพิ่มหมวดหมู่</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@include('smartdata.welfare.partials._flatpickr_thai')
@include('smartdata.welfare.partials._staff_search_js')
<script>
function toggleSettingInterest() {
    const on = document.getElementById('setting_enable_interest').checked;
    document.querySelectorAll('.setting-interest-field').forEach(el => {
        el.style.display = on ? '' : 'none';
    });
    const badge = document.getElementById('interestModeBadge');
    badge.className = on ? 'badge bg-info text-dark' : 'badge bg-secondary';
    badge.textContent = on ? 'คิดดอกเบี้ย' : 'ไม่มีดอกเบี้ย (0%)';
    updateSettingDemo();
}

// บังคับเลือกแผน -> ซ่อนตั้งค่าดอกเบี้ยแบบร้อยละ (ไม่ถูกใช้งาน)
function syncRequirePlanUI() {
    const req = document.getElementById('setting_require_plan')?.checked;
    document.getElementById('customInterestBox').style.display = req ? 'none' : '';
    document.getElementById('customInterestDisabledNote').style.display = req ? '' : 'none';
}

// ---- แผนเงินยืม ----
function refreshLoanPlanPreview(tr) {
    const v = (sel) => parseFloat(tr.querySelector(sel)?.value || 0);
    const amount = v('[name$="[amount]"]'), inst = Math.max(1, v('[name$="[installments]"]')), interest = v('[name$="[interest_amount]"]');
    const even = tr.querySelector('[name$="[interest_timing]"]')?.value === 'even';
    let per, last;
    if (even) {
        const intPer = Math.round((interest / inst) * 100) / 100;
        per = Math.round(((amount + interest) / inst) * 100) / 100;
        const prinPer = Math.round((per - intPer) * 100) / 100;
        last = Math.round((amount - prinPer * (inst - 1) + interest - intPer * (inst - 1)) * 100) / 100;
    } else {
        per = Math.floor((amount / inst) * 100) / 100;
        last = Math.round((amount - per * (inst - 1) + interest) * 100) / 100;
    }
    const f = (n) => n.toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    tr.querySelector('.lp-preview').textContent = amount > 0 ? `${f(per)} / ${f(last)}` : '-';
}
function addLoanPlanRow() {
    const tbody = document.getElementById('loanPlanRows');
    const i = Date.now();
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td><input type="hidden" name="plans[${i}][id]" value=""><input type="text" name="plans[${i}][name]" class="form-control form-control-sm" placeholder="เช่น วงเงิน 20,000 บาท ผ่อน 10 เดือน" required></td>
        <td><input type="number" step="0.01" min="1" name="plans[${i}][amount]" class="form-control form-control-sm text-end lp-calc" required></td>
        <td><input type="number" min="1" max="60" name="plans[${i}][installments]" class="form-control form-control-sm text-center lp-calc" value="1" required></td>
        <td><input type="number" step="0.01" min="0" name="plans[${i}][interest_amount]" class="form-control form-control-sm text-end lp-calc" value="0" required></td>
        <td><select name="plans[${i}][interest_timing]" class="form-select form-select-sm lp-calc"><option value="last">งวดสุดท้าย</option><option value="even">เฉลี่ยทุกงวด</option></select></td>
        <td class="text-end small lp-preview"></td>
        <td class="text-center"><input type="hidden" name="plans[${i}][active]" value="0"><input class="form-check-input" type="checkbox" name="plans[${i}][active]" value="1" checked></td>`;
    tbody.appendChild(tr);
    refreshLoanPlanPreview(tr);
    tr.querySelector('input[type="text"]').focus();
}
document.addEventListener('input', (e) => {
    if (e.target.classList?.contains('lp-calc')) refreshLoanPlanPreview(e.target.closest('tr'));
});
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('#loanPlanRows tr').forEach(refreshLoanPlanPreview);
});

function updateSettingDemo() {
    const on = document.getElementById('setting_enable_interest').checked;
    const type = document.getElementById('setting_interest_type').value;
    const rate = parseFloat(document.getElementById('setting_interest_rate').value) || 0;
    const inst = parseInt(document.getElementById('setting_default_inst').value, 10) || 1;
    const res = calcWelfareInterestJS(10000, on, type, rate, inst);
    const fmt = n => Number(n).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('settingInterestDemo').innerHTML =
        `<strong>ตัวอย่างคำนวณ (ยืม 10,000 บาท / ${inst} งวด):</strong> `
        + `ดอกเบี้ย <strong>${fmt(res.interest)}</strong> บาท · `
        + `รวมต้องคืน <strong>${fmt(res.total)}</strong> บาท · `
        + `เฉลี่ย <strong>${fmt(res.perInst)}</strong> บาท/งวด`;
}

function fillOfficerFromUser() {
    const sel = document.getElementById('officer_user_select');
    const opt = sel.options[sel.selectedIndex];
    if (opt && opt.value) {
        document.getElementById('officer_full_name').value = opt.dataset.name || '';
        document.getElementById('officer_cid').value = opt.dataset.cid || '';
    }
}

function openEditAccountModal(acc) {
    document.getElementById('editAccountForm').action = `{{ route('welfare.settings.accounts.update', ':id') }}`.replace(':id', acc.id);
    document.getElementById('edit_acc_scope').value = acc.account_scope || 'general';
    document.getElementById('edit_acc_bank').value = acc.bank_name || '';
    document.getElementById('edit_acc_no').value = acc.account_no || '';
    document.getElementById('edit_acc_name').value = acc.account_name || '';
    document.getElementById('edit_acc_opening').value = acc.opening_balance || 0;
    document.getElementById('edit_acc_active').value = acc.active || 'Y';
    document.getElementById('edit_acc_default').checked = Boolean(acc.is_default);
    new bootstrap.Modal(document.getElementById('editAccountModal')).show();
}

document.addEventListener('DOMContentLoaded', function() {
    // จำแท็บล่าสุดที่เปิดอยู่ (จาก ?tab=, #hash, หรือ sessionStorage)
    const tabStorageKey = 'welfare_settings_active_tab';
    const urlParams = new URLSearchParams(window.location.search);
    const validTabs = ['plans', 'books', 'general'];
    const hashTab = (window.location.hash || '').replace('#tab-', '').replace('#', '');
    const preferredTab = urlParams.get('tab') || (validTabs.includes(hashTab) ? hashTab : sessionStorage.getItem(tabStorageKey));
    if (preferredTab && validTabs.includes(preferredTab)) {
        const tabBtn = document.getElementById(`tab-${preferredTab}-btn`);
        if (tabBtn && window.bootstrap?.Tab) {
            new bootstrap.Tab(tabBtn).show();
        }
    }
    document.querySelectorAll('#welfareSettingsTabs button[data-tab-key]').forEach(btn => {
        btn.addEventListener('shown.bs.tab', () => {
            const key = btn.dataset.tabKey;
            sessionStorage.setItem(tabStorageKey, key);
            if (history.replaceState) {
                history.replaceState(null, '', `#${key}`);
            }
        });
    });

    makeWelfareThaiPicker('#add_acc_date');
    toggleSettingInterest();

    initWelfareStaffSearch({
        inputId: 'officerStaffSearchInput',
        resultsId: 'officerStaffSearchResults',
        clearBtnId: 'officerStaffSearchClear',
        onSelect: (item) => {
            document.getElementById('officer_user_id').value = item.user_id || '';
            document.getElementById('officer_full_name').value = item.name || '';
            document.getElementById('officer_cid').value = item.cid || '';
            document.getElementById('officer_position').value = item.position || '';
            document.getElementById('officer_phone').value = item.phone || '';
        }
    });
});
</script>
@endpush
