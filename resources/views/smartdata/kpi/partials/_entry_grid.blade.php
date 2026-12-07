{{-- ตารางกรอกผลทั้งปีงบ โหลดเข้า #kpiEntryModal (script อยู่ที่ _entry_host) --}}
@php
    use App\Services\Kpi\KpiService as K;
    $t = $item->template;
    $isRatio = K::isRatio($t->multiplier);
    $scaleLabels = is_array($t->scale_labels) && count($t->scale_labels) ? $t->scale_labels : null;
    $due = array_map(fn ($p) => $p->format('Y-m-d'), K::duePeriods($item->budget_year, $t->frequency));
    $plain = fn ($n) => $n === null ? '' : (float) $n;
@endphp
<form class="modal-content border-0 shadow-lg rounded-4 overflow-hidden kpi-grid" method="POST" novalidate
      action="{{ route('kpi.results.batch', $item) }}" data-mult="{{ $t->multiplier }}" data-unit="{{ $t->unit_label ?? '' }}" data-scales='@json($scaleLabels ?? (object)[])'>
    @csrf
    <div class="modal-header kpi-modal-header border-0 align-items-start">
        <div style="min-width: 0;">
            <h5 class="modal-title fw-bold"><i class="fas fa-pen-to-square me-2"></i>{{ $t->name }}</h5>
            <div class="small opacity-75">
                ปีงบ {{ $item->budget_year }} · {{ K::FREQUENCIES[$t->frequency] ?? '' }} · เป้า {{ K::targetText($item->target_op, $item->target_value, $t->multiplier, $t->unit_label, $t->scale_labels) }}
            </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="ปิด"></button>
    </div>

    <div class="modal-body p-3 p-md-4">
        <div class="alert alert-danger py-2 d-none kpi-modal-error"></div>

        @if($isRatio)
            <div class="small text-muted mb-2">
                <b>ตัวตั้ง (A):</b> {{ $t->numerator ?: '-' }}<br>
                <b>ตัวหาร (B):</b> {{ $t->denominator ?: '-' }}
            </div>
        @endif

        <div class="table-responsive">
            <table class="table table-sm align-middle mb-3 kpi-grid-table">
                <thead>
                    <tr>
                        <th>รอบ</th>
                        <th>{{ $isRatio ? 'ตัวตั้ง (A)' : ($scaleLabels ? 'ระดับ/เกรด' : ($t->unit_label ? 'ค่า (' . $t->unit_label . ')' : 'จำนวน/ค่า')) }}</th>
                        @if($isRatio)<th>ตัวหาร (B)</th><th class="text-center">ไม่มีเคส</th>@endif
                        <th class="text-end">ผล</th>
                        <th>สถานะ</th>
                        <th>สาเหตุ / แนวทางพัฒนา</th>
                        @if($canManage && $results->isNotEmpty())<th class="text-center">ยกเลิก</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($allPeriods as $period)
                        @php
                            $key = $period->format('Y-m-d');
                            $r = $results->get($key);
                            $closed = in_array($key, $due, true);
                            $locked = !$closed || ($r && !$canManage);
                            $op = $r ? $r->target_op : $item->target_op;
                            $target = $r ? $r->target_value : $item->target_value;
                        @endphp
                        <tr class="{{ $closed ? '' : 'kpi-grid-future' }}" data-op="{{ $op }}" data-target="{{ $target }}" data-confirmed="{{ $r ? 1 : 0 }}">
                            <td class="text-nowrap fw-semibold">
                                {{ K::periodLabel($period, $t->frequency) }}
                                @if($r)
                                    <i class="fas fa-circle-check text-success ms-1" title="ยืนยันแล้ว"></i>
                                @elseif($closed)
                                    <span class="badge text-bg-warning fw-normal ms-1">ค้างส่ง</span>
                                @endif
                            </td>
                            <td>
                                @if($scaleLabels && !$isRatio)
                                    <select name="rows[{{ $key }}][a_value]" class="form-select form-select-sm kpi-grid-a" @disabled($locked) aria-label="ระดับ {{ K::periodLabel($period, $t->frequency) }}">
                                        <option value="">— เลือก —</option>
                                        @foreach($scaleLabels as $sVal => $sLabel)
                                            <option value="{{ $sVal }}" @selected($r && $r->a_value !== null && abs((float)$r->a_value - (float)$sVal) < 0.001)>{{ $sLabel }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="number" step="any" @unless($t->allow_negative) min="0" @endunless inputmode="decimal" name="rows[{{ $key }}][a_value]" class="form-control kpi-grid-a" value="{{ $plain($r?->a_value) }}" @disabled($locked) aria-label="ตัวตั้ง {{ K::periodLabel($period, $t->frequency) }}">
                                @endif
                            </td>
                            @if($isRatio)
                                <td><input type="number" step="any" min="0" inputmode="decimal" name="rows[{{ $key }}][b_value]" class="form-control kpi-grid-b" value="{{ $plain($r?->b_value) }}" @disabled($locked) aria-label="ตัวหาร {{ K::periodLabel($period, $t->frequency) }}"></td>
                                <td class="text-center"><input type="checkbox" class="form-check-input kpi-grid-nocase" name="rows[{{ $key }}][no_case]" value="1" @checked($r?->no_case) @disabled($locked) aria-label="ไม่มีเคส"></td>
                            @endif
                            <td class="text-end fw-bold text-nowrap kpi-grid-value"></td>
                            <td class="text-nowrap kpi-grid-status"></td>
                            <td><input type="text" maxlength="5000" name="rows[{{ $key }}][analysis]" class="form-control kpi-grid-analysis" value="{{ $r?->analysis }}" @disabled($locked) aria-label="สาเหตุและแนวทาง"></td>
                            @if($canManage && $results->isNotEmpty())
                                <td class="text-center">
                                    @if($r)
                                        @include('smartdata.kpi.partials._cancel_button', ['result' => $r])
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="row g-2">
            <div class="col-md-8">
                <label class="form-label small mb-0">ที่มาของข้อมูล (ใช้กับรอบที่บันทึกครั้งนี้)</label>
                <input type="text" name="source_note" maxlength="255" class="form-control" value="{{ $t->source_name }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-0">ข้อมูล ณ วันที่</label>
                <div class="input-group shadow-sm input-group-date">
                    <span class="input-group-text bg-white border-end-0 text-primary"><i class="fas fa-calendar-alt"></i></span>
                    <input type="text" name="data_as_of" class="form-control border-start-0 ps-0 kpi-date" placeholder="เลือกวันที่">
                </div>
            </div>
            <div class="col-12 kpi-grid-reason d-none">
                <label class="form-label small mb-0 text-danger">เหตุผลที่แก้ผลที่ยืนยันแล้ว (จำเป็น)</label>
                <input type="text" name="reason" maxlength="500" class="form-control">
            </div>
        </div>
    </div>

    <div class="modal-footer border-0 bg-light flex-wrap justify-content-between gap-2">
        <span class="small text-muted">กรอกได้เมื่อรอบจบแล้ว · กด Enter เพื่อลงช่องรอบถัดไป · บันทึกเฉพาะรอบที่กรอกหรือแก้</span>
        <div class="d-flex gap-2 ms-auto">
            <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
            <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fas fa-check me-1"></i> ยืนยันผล</button>
        </div>
    </div>
</form>
