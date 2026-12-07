@php
    use App\Services\Kpi\KpiService as K;
    $scaleText = old('scale_labels_text');
    if ($scaleText === null && is_array($template->scale_labels)) {
        $scaleText = collect($template->scale_labels)->map(fn ($v, $k) => $k . '=' . $v)->implode("\n");
    }
    $hasAdvanced = filled($template->unit_label)
        || ($template->aggregation && $template->aggregation !== 'auto')
        || $template->allow_negative
        || !empty($template->scale_labels);
@endphp
<div class="row g-2">
    <div class="col-12">
        <label class="form-label small mb-0">ชื่อตัวชี้วัด</label>
        <input type="text" name="name" maxlength="500" class="form-control" value="{{ old('name', $template->name) }}">
    </div>
    <div class="col-md-6">
        <label class="form-label small mb-0">วิธีคิด</label>
        <select name="multiplier" class="form-select" @disabled($locked)>
            @foreach(K::MULTIPLIERS as $value => $label)
                <option value="{{ $value }}" @selected((int) old('multiplier', $template->multiplier) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @if($locked)<input type="hidden" name="multiplier" value="{{ $template->multiplier }}">@endif
    </div>
    <div class="col-md-6">
        <label class="form-label small mb-0">รอบการส่ง</label>
        <select name="frequency" class="form-select" @disabled($locked)>
            @foreach(K::FREQUENCIES as $value => $label)
                <option value="{{ $value }}" @selected((int) old('frequency', $template->frequency) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @if($locked)<input type="hidden" name="frequency" value="{{ $template->frequency }}">@endif
    </div>
    @if($locked)
        <div class="col-12 small text-warning-emphasis"><i class="fas fa-lock me-1"></i>มีผลบันทึกแล้ว จึงเปลี่ยนวิธีคิดและรอบการส่งไม่ได้</div>
    @endif
    <div class="col-md-6">
        <label class="form-label small mb-0">ตัวตั้ง (A) / ชื่อค่าที่กรอก</label>
        <input type="text" name="numerator" maxlength="500" class="form-control" value="{{ old('numerator', $template->numerator) }}">
    </div>
    <div class="col-md-6">
        <label class="form-label small mb-0">ตัวหาร (B) <span class="text-muted">(ใช้เฉพาะร้อยละ/อัตรา)</span></label>
        <input type="text" name="denominator" maxlength="500" class="form-control" value="{{ old('denominator', $template->denominator) }}">
    </div>
    <div class="col-12">
        <label class="form-label small mb-0">ความหมาย / นิยาม</label>
        <textarea name="definition" rows="2" class="form-control">{{ old('definition', $template->definition) }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label small mb-0">แหล่งข้อมูล</label>
        <input type="text" name="source_name" maxlength="255" class="form-control" value="{{ old('source_name', $template->source_name) }}" placeholder="HOSxP, HDC, ทะเบียนหน่วยงาน">
    </div>
    <div class="col-md-6">
        <label class="form-label small mb-0">วิธีบันทึก / หมายเหตุ</label>
        <input type="text" name="note" class="form-control" value="{{ old('note', $template->note) }}">
    </div>
    <div class="col-12 mt-2">
        <details class="border rounded-3 px-3 py-2 bg-light" @if($hasAdvanced) open @endif>
            <summary class="small fw-semibold text-secondary" style="cursor:pointer;">
                <i class="fas fa-sliders-h me-1"></i>ตั้งค่าหน่วย การสรุปสะสม และเกรด/ระดับเพิ่มเติม (สำหรับ CMI, EBITDA, Risk Score, TPS ฯลฯ)
            </summary>
            <div class="row g-2 mt-2">
                <div class="col-md-4">
                    <label class="form-label small mb-0">หน่วยแสดงผล</label>
                    <input type="text" name="unit_label" maxlength="50" class="form-control form-control-sm" value="{{ old('unit_label', $template->unit_label) }}" placeholder="เช่น บาท, เดือน, ระดับ, ครั้ง">
                </div>
                <div class="col-md-8">
                    <label class="form-label small mb-0">วิธีสรุปผลสะสมรายปี</label>
                    <select name="aggregation" class="form-select form-select-sm">
                        @foreach(K::AGGREGATIONS as $aggKey => $aggLabel)
                            <option value="{{ $aggKey }}" @selected(old('aggregation', $template->aggregation ?: 'auto') === $aggKey)>{{ $aggLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input type="checkbox" class="form-check-input" name="allow_negative" value="1" id="kpiAllowNeg" @checked(old('allow_negative', $template->allow_negative))>
                        <label class="form-check-label small" for="kpiAllowNeg">อนุญาตค่าติดลบได้ (เช่น EBITDA)</label>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label small mb-0">ป้ายระดับ/เกรด (บรรทัดละ 1 ค่า รูปแบบ <code>ตัวเลข=ชื่อระดับ</code>)</label>
                    <textarea name="scale_labels_text" rows="2" class="form-control form-control-sm" placeholder="ตัวอย่าง:&#10;1=ระดับเงิน&#10;2=ระดับทอง&#10;3=ระดับเพชร">{{ $scaleText }}</textarea>
                </div>
            </div>
        </details>
    </div>
</div>
