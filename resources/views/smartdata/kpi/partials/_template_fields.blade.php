@php use App\Services\Kpi\KpiService as K; @endphp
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
        <label class="form-label small mb-0">ตัวตั้ง (A)</label>
        <input type="text" name="numerator" maxlength="500" class="form-control" value="{{ old('numerator', $template->numerator) }}">
    </div>
    <div class="col-md-6">
        <label class="form-label small mb-0">ตัวหาร (B)</label>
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
</div>
