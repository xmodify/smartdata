{{-- เนื้อหา modal เพิ่ม/แก้ไขตัวชี้วัด โหลดเข้า #kpiItemModal ในหน้าตั้งค่า (script อยู่ที่หน้านั้น) --}}
@php
    use App\Services\Kpi\KpiService as K;
    if ($item->exists) {
        $defaultOwner = $item->owner_type . ':' . $item->owner_code;
    }
@endphp
<form class="modal-content border-0 shadow-lg rounded-4 overflow-hidden" method="POST"
      action="{{ $item->exists ? route('kpi.settings.items.update', $item) : route('kpi.settings.items.store') }}">
    @csrf
    @if($item->exists) @method('PUT') @else <input type="hidden" name="budget_year" value="{{ $item->budget_year }}"> @endif

    <div class="modal-header kpi-modal-header border-0">
        <h5 class="modal-title fw-bold">
            <i class="fas {{ $item->exists ? 'fa-pen-to-square' : 'fa-circle-plus' }} me-2"></i>{{ $item->exists ? 'แก้ไขตัวชี้วัด' : 'เพิ่มตัวชี้วัด' }}
            <span class="badge bg-white text-dark ms-1">ปีงบ {{ $item->budget_year }}</span>
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="ปิด"></button>
    </div>

    <div class="modal-body p-3 p-md-4">
        <div class="alert alert-danger py-2 d-none kpi-modal-error"></div>

        <div class="kpi-section">
            <div class="kpi-section-title"><span>1</span> ตัวชี้วัดและนิยาม</div>
            @if($sharedCount > 1)
                <div class="alert alert-warning small py-2 mb-2">นิยามนี้ใช้ร่วมกับอีก {{ $sharedCount - 1 }} รายการ (เช่น ปีงบอื่น) การแก้ชื่อหรือนิยามจะมีผลด้วย</div>
            @endif
            @include('smartdata.kpi.partials._template_fields')
        </div>

        <div class="kpi-section">
            <div class="kpi-section-title"><span>2</span> เจ้าของและเป้าหมาย</div>
            <div class="row g-2">
                <div class="col-md-6">
                    <label class="form-label small mb-0">เจ้าของ</label>
                    <select name="owner" class="form-select kpi-owner" data-original="{{ $item->exists ? $defaultOwner : '' }}" data-has-results="{{ $item->exists && $item->results()->exists() ? 1 : 0 }}">
                            <optgroup label="องค์กร">
                                <option value="org:ORG" @selected($defaultOwner === 'org:ORG')>องค์กร (ไม่ผูกทีม/หน่วยงาน)</option>
                            </optgroup>
                            <optgroup label="ทีมนำ">
                                @foreach($teams as $team)
                                    <option value="team:{{ $team->code }}" @selected($defaultOwner === 'team:' . $team->code || ($defaultOwner === '' && $loop->first))>{{ $team->name }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="หน่วยงาน">
                                @foreach($units as $id => $name)
                                    <option value="unit:{{ $id }}" @selected($defaultOwner === 'unit:' . $id)>{{ $name }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small mb-0">หมวด</label>
                    <select name="category_code" class="form-select">
                        <option value="">ไม่จัดหมวด</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->code }}" @selected($item->category_code === $category->code)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label small mb-0">เกณฑ์</label>
                    <select name="target_op" class="form-select">
                        <option value="">ไม่กำหนดเป้า (ดูแนวโน้ม)</option>
                        @foreach(K::OPERATORS as $value => $label)
                            <option value="{{ $value }}" @selected($item->target_op === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small mb-0">ค่าเป้าหมาย</label>
                    <input type="number" step="any" name="target_value" class="form-control" value="{{ $item->target_value }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-0">ลำดับแสดง</label>
                    <input type="number" min="0" name="sort_order" class="form-control" value="{{ $item->sort_order ?? 0 }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-0">ปีฐาน (Baseline)</label>
                    <input type="number" name="baseline_year" class="form-control" value="{{ $item->baseline_year }}" placeholder="เช่น 2569">
                </div>
                <div class="col-md-4">
                    <label class="form-label small mb-0">ค่าฐานอ้างอิง</label>
                    <input type="number" step="any" name="baseline_value" class="form-control" value="{{ $item->baseline_value }}" placeholder="เว้นว่างถ้าไม่มี">
                </div>
                <div class="col-md-5">
                    <label class="form-label small mb-0">หมายเหตุปีฐาน</label>
                    <input type="text" name="baseline_note" maxlength="255" class="form-control" value="{{ $item->baseline_note }}" placeholder="เช่น ลดลง 5% จากปี 2569">
                </div>
                <div class="col-12 kpi-show-org" @if($item->owner_type === 'org') hidden @endif>
                    <div class="form-check form-switch">
                        <input type="checkbox" class="form-check-input" name="show_org" value="1" id="kpiShowOrg" @checked($item->show_org)>
                        <label class="form-check-label" for="kpiShowOrg">แสดงในหน้า KPI องค์กร</label>
                    </div>
                </div>
            </div>
        </div>

        @if(!empty($strategyPlan) && !empty($tacticGroups))
            <div class="kpi-section">
                <input type="hidden" name="strategy_link_enabled" value="1">
                <div class="kpi-section-title"><span>3</span> เชื่อมโยงแผนยุทธศาสตร์ <small class="text-muted fw-normal">{{ $strategyPlan->name }}</small></div>
                <div class="row g-2">
                    <div class="col-md-8">
                        <label class="form-label small mb-0">กลยุทธ์ที่เชื่อมโยง <span class="text-muted">(เว้นว่างถ้าเป็น KPI งานประจำทั่วไป)</span></label>
                        <select name="strategy_tactic_id" class="form-select">
                            <option value="">— ไม่ผูกกับแผนยุทธศาสตร์ —</option>
                            @foreach($tacticGroups as $groupLabel => $tactics)
                                <optgroup label="{{ $groupLabel }}">
                                    @foreach($tactics as $tactic)
                                        <option value="{{ $tactic->id }}" @selected($currentLink?->tactic_id === $tactic->id)>{{ $tactic->code }} {{ $tactic->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-0">รหัสยุทธศาสตร์ (SP)</label>
                        <input type="text" name="strategy_sp_code" maxlength="30" class="form-control" value="{{ $currentLink?->sp_code }}" placeholder="ว่าง=รันอัตโนมัติ">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small mb-0">เข็มมุ่งประจำปี {{ $item->budget_year }} (★)</label>
                        <select name="strategy_focus_id" class="form-select">
                            <option value="">— ไม่ใช่ตัวชี้วัดเข็มมุ่ง —</option>
                            @foreach($focuses as $focus)
                                <option value="{{ $focus->id }}" @selected($currentLink?->annual_focus_id === $focus->id)>★ {{ $focus->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-0">ป้ายที่มา</label>
                        <input type="text" name="strategy_source_tag" maxlength="60" class="form-control" value="{{ $currentLink?->source_tag }}" placeholder="เช่น PCT, จากแผน, เกณฑ์ กสธ.">
                    </div>
                </div>
            </div>
        @endif

        <div class="kpi-section mb-0">
            <div class="kpi-section-title"><span>{{ !empty($strategyPlan) && !empty($tacticGroups) ? '4' : '3' }}</span> ผู้รับผิดชอบ <small class="text-muted fw-normal">เลือกได้หลายคน ต้องมีบัญชีผู้ใช้ SmartData</small></div>
            <div class="position-relative">
                <div class="input-group">
                    <span class="input-group-text bg-white text-muted"><i class="fas fa-search"></i></span>
                    <input type="text" class="form-control kpi-staff" placeholder="ค้นหาเจ้าหน้าที่ รพ." autocomplete="off">
                    <button type="button" class="btn btn-outline-secondary kpi-staff-clear" style="display:none;" aria-label="ล้างคำค้น"><i class="fas fa-times"></i></button>
                </div>
                <div class="sd-staff-search-results list-group kpi-staff-results kpi-staff-results-up" style="display:none;"></div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-2 kpi-assigned">
                @foreach($assigned as $user)
                    <span class="badge text-bg-light border fs-6 fw-normal" data-user="{{ $user->id }}">
                        {{ $user->name }}
                        <input type="hidden" name="user_ids[]" value="{{ $user->id }}">
                        <button type="button" class="btn-close ms-1" style="font-size:.6rem" aria-label="นำออก"></button>
                    </span>
                @endforeach
            </div>
        </div>
    </div>

    <div class="modal-footer border-0 bg-light">
        <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
        <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fas fa-save me-1"></i> บันทึก</button>
    </div>
</form>
