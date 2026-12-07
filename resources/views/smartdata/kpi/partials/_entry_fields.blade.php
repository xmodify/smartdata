@php
    use App\Services\Kpi\KpiService as K;
    $t = $item->template;
    $op = $result ? $result->target_op : $item->target_op;
    $target = $result ? $result->target_value : $item->target_value;
@endphp
<div class="row g-2 my-1">
    <div class="col-md-6">
        <label class="form-label small mb-0">{{ $t->numerator ?: ($t->multiplier ? 'ตัวตั้ง (A)' : 'จำนวน') }}</label>
        <input type="number" step="any" min="0" name="a_value" class="form-control kpi-a" value="{{ $result?->a_value }}" @readonly($result?->no_case)>
    </div>
    @if($t->multiplier)
        <div class="col-md-6">
            <label class="form-label small mb-0">{{ $t->denominator ?: 'ตัวหาร (B)' }}</label>
            <input type="number" step="any" min="0" name="b_value" class="form-control kpi-b" value="{{ $result?->b_value }}" @readonly($result?->no_case)>
        </div>
        <div class="col-12">
            <label class="form-check-label small">
                <input type="checkbox" class="form-check-input kpi-nocase" name="no_case" value="1" @checked($result?->no_case)> รอบนี้ไม่มีเคส
            </label>
        </div>
    @endif
    <div class="col-12 kpi-preview" data-mult="{{ $t->multiplier }}" data-op="{{ $op }}" data-target="{{ $target }}"></div>
    <div class="col-12 kpi-analysis">
        <label class="form-label small mb-0">สาเหตุและแนวทางพัฒนา</label>
        <textarea name="analysis" rows="2" class="form-control" placeholder="หมายเหตุ / แนวทางพัฒนา (ถ้ามี)">{{ $result?->analysis }}</textarea>
    </div>
    <div class="col-md-8">
        <label class="form-label small mb-0">ที่มาของข้อมูล</label>
        <input type="text" name="source_note" maxlength="255" class="form-control" value="{{ $result?->source_note ?? $t->source_name }}">
    </div>
    <div class="col-md-4">
        <label class="form-label small mb-0">ข้อมูล ณ วันที่</label>
        <div class="input-group shadow-sm input-group-date">
            <span class="input-group-text bg-white border-end-0 text-primary"><i class="fas fa-calendar-alt"></i></span>
            <input type="text" name="data_as_of" class="form-control border-start-0 ps-0 kpi-date" placeholder="เลือกวันที่" value="{{ $result?->data_as_of?->format('Y-m-d') }}">
        </div>
    </div>
</div>

@include('smartdata.kpi.partials._date_picker')

@once
    @push('scripts')
        <script>
            // แสดงผลคำนวณและเน้นช่องสาเหตุเมื่อไม่ผ่านเกณฑ์ (ค่าจริงคำนวณซ้ำฝั่ง server)
            document.addEventListener('input', e => {
                const form = e.target.closest('.kpi-entry');
                if (!form || !e.target.matches('.kpi-a, .kpi-b, .kpi-nocase')) return;
                const box = form.querySelector('.kpi-preview');
                const mult = Number(box.dataset.mult);
                const aEl = form.querySelector('.kpi-a');
                const bEl = form.querySelector('.kpi-b');
                const noCase = form.querySelector('.kpi-nocase')?.checked;
                if (bEl) {
                    aEl.readOnly = bEl.readOnly = !!noCase;
                    if (noCase) {
                        aEl.value = '';
                        bEl.value = '';
                    }
                }
                const a = aEl.value;
                const b = bEl?.value;
                let value = null;
                if (!noCase && a !== '') value = mult === 0 ? Number(a) : (Number(b) > 0 ? Math.round(a / b * mult * 100) / 100 : null);

                const op = box.dataset.op, target = Number(box.dataset.target);
                let pass = null;
                if (value !== null && op) pass = { '>=': value >= target, '>': value > target, '<=': value <= target, '<': value < target, '=': Math.abs(value - target) < 0.001 }[op];

                box.innerHTML = noCase
                    ? '<span class="kpi-badge kpi-na">– ไม่มีเคส</span>'
                    : (value === null ? '' : 'ผล <b>' + value.toLocaleString() + (mult === 100 ? '%' : '') + '</b> '
                        + (pass === null ? '' : '<span class="kpi-badge kpi-' + (pass ? 'ok">✓ ผ่าน' : 'no">✕ ไม่ผ่าน') + '</span>'));
                const analysisEl = form.querySelector('.kpi-analysis textarea');
                if (analysisEl) {
                    analysisEl.placeholder = pass === false ? 'ไม่ผ่านเกณฑ์ ระบุสาเหตุและแนวทางพัฒนา' : 'หมายเหตุ / แนวทางพัฒนา (ถ้ามี)';
                    analysisEl.classList.toggle('border-danger', pass === false);
                }
            });
        </script>
    @endpush
@endonce
