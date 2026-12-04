@extends('layouts.module')

@section('title', 'SmartData | แบบประเมินเวชระเบียน AN ' . $case->an)

@push('styles')
<style>
    .mra-card { border:none; border-radius:16px; box-shadow:0 4px 16px rgba(15,23,42,.05); }
    .case-info dt { font-size:.75rem; color:#6c757d; font-weight:600; }
    .case-info dd { font-size:.9rem; margin-bottom:.4rem; }
    .section-head { background:#f8fafc; cursor:pointer; }
    .section-head .sec-score { font-weight:700; }
    .crit-table td { vertical-align:middle; font-size:.86rem; }
    .crit-table .btn-group .btn { font-size:.75rem; padding:.2rem .55rem; }
    .crit-table tr.is-na td { opacity:.55; }
    .crit-note { font-size:.78rem; color:#64748b; margin-top:.15rem; }
    .section-head small { font-size:.75rem; font-weight:400; }
    .doc-guide summary { cursor:pointer; }
    .sec-status-msg.st-na { background:#f1f5f9; color:#475569; }
    .sec-status-msg.st-missing { background:#fffbeb; color:#92400e; }
    .sec-status-msg.st-no { background:#fef2f2; color:#991b1b; }
    .score-sticky { position:sticky; top:70px; z-index:5; }
    .big-score { font-size:2rem; font-weight:800; }
</style>
@endpush

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <a href="{{ route('mra.ipd') }}" class="btn btn-sm btn-light"><i class="fa-solid fa-arrow-left me-1"></i>กลับ</a>
            <span class="ms-2 fw-bold fs-5">แบบประเมินเวชระเบียนผู้ป่วยใน AN {{ $case->an }}</span>
            @if ($audit)
                <span class="badge bg-info ms-2">แก้ไขผลเดิม (ตรวจเมื่อ {{ DateThai($audit->audit_date->format('Y-m-d')) }} โดย {{ $audit->auditor_name }})</span>
            @endif
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $audit ? route('mra.ipd.update', $audit) : route('mra.ipd.store') }}" id="auditForm">
        @csrf
        @if ($audit) @method('PUT') @endif
        <input type="hidden" name="an" value="{{ $case->an }}">

        <div class="row g-3">
            <div class="col-xl-9">

                {{-- ข้อมูลเคสจาก HOSxP --}}
                <div class="card mra-card p-3 mb-3">
                    <h6 class="fw-bold mb-2"><i class="fa-solid fa-hospital-user text-primary me-1"></i>ข้อมูลเคสจาก HOSxP <small class="text-muted">(อ่านอย่างเดียว)</small></h6>
                    <dl class="row case-info mb-0">
                        <div class="col-md-3"><dt>ผู้ป่วย</dt><dd>{{ $case->patient_name }} <span class="text-muted">HN {{ $case->hn }}</span></dd></div>
                        <div class="col-md-3"><dt>วอร์ด</dt><dd>{{ $case->ward_name }}</dd></div>
                        <div class="col-md-3"><dt>Admit - D/C (LOS)</dt><dd>{{ $case->regdate }} - {{ $case->dchdate }} ({{ $case->los }} วัน)</dd></div>
                        <div class="col-md-3"><dt>แพทย์ผู้จำหน่าย</dt><dd>{{ $case->doctor_name }}</dd></div>
                        <div class="col-md-3"><dt>สิทธิ</dt><dd>{{ $case->pttype }}</dd></div>
                        <div class="col-md-3"><dt>DRG / AdjRW</dt><dd>{{ $case->drg }} / {{ $case->adjrw }}</dd></div>
                        <div class="col-md-6"><dt>Diagnosis</dt><dd>
                            @forelse ($diags as $d)
                                <span class="badge {{ (string) $d->diagtype === '1' ? 'bg-primary' : 'bg-secondary' }}" title="{{ $d->icd_name }}">{{ $d->icd10 }}</span>
                            @empty <span class="text-danger">ไม่มีรหัส</span> @endforelse
                            @foreach ($procs as $p)
                                <span class="badge bg-dark" title="{{ $p->icd_name }}">{{ $p->icd9 }}</span>
                            @endforeach
                        </dd></div>
                    </dl>
                    <hr class="my-2">
                    <div class="small fw-bold mb-1">Pre-check อัตโนมัติ</div>
                    <div class="d-flex flex-wrap gap-3 small">
                        @foreach ($precheck as $p)
                            <span>
                                @if ($p['ok'] === true) <i class="fa-solid fa-circle-check text-success"></i>
                                @elseif ($p['ok'] === false) <i class="fa-solid fa-circle-xmark text-danger"></i>
                                @else <i class="fa-solid fa-circle-info text-info"></i> @endif
                                {{ $p['label'] }}
                            </span>
                        @endforeach
                    </div>
                </div>

                {{-- ส่วน A --}}
                @include('smartdata.mra.ipd.partials._criteria_table')

                {{-- ส่วน B --}}
                @include('smartdata.mra.ipd.partials._coding_table')

                {{-- Overall finding --}}
                @php
                    $overall = old('overall_finding', $audit->overall_finding ?? null);
                @endphp
                <div class="card mra-card p-3 mb-3" id="overallCard">
                    <h6 class="fw-bold mb-2"><i class="fa-solid fa-magnifying-glass-chart text-primary me-1"></i>ประเมินคุณภาพการบันทึกเวชระเบียนในภาพรวม (Overall finding)</h6>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="filing_nonstandard" value="1" id="chkFiling"
                            @checked(old('filing_nonstandard', $audit->filing_nonstandard ?? false))>
                        <label class="form-check-label" for="chkFiling">การจัดเรียงเวชระเบียนไม่เป็นไปตามมาตรฐานที่กำหนด</label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="sheet_unidentified" value="1" id="chkSheet"
                            @checked(old('sheet_unidentified', $audit->sheet_unidentified ?? false))>
                        <label class="form-check-label" for="chkSheet">เอกสารบางแผ่นไม่มีชื่อผู้รับบริการ HN AN ทำให้ไม่สามารถระบุได้ว่าเป็นของใคร จึงไม่สามารถทบทวนเอกสารแผ่นนั้นได้</label>
                    </div>
                    <div class="small fw-semibold mb-1">ผลการทบทวน <span class="text-muted fw-normal">(เลือกเพียง 1 ข้อ)</span></div>
                    @foreach (\App\Models\MraAudit::OVERALL_LABELS as $val => $label)
                        <div class="form-check">
                            <input class="form-check-input overall-input" type="radio" name="overall_finding" value="{{ $val }}" id="overall-{{ $val }}" @checked($overall === $val)>
                            <label class="form-check-label" for="overall-{{ $val }}">{{ $label }}</label>
                        </div>
                    @endforeach
                    <input type="text" name="overall_note" id="overallNote" class="form-control form-control-sm mt-1 {{ $overall === 'issue' ? '' : 'd-none' }}"
                        maxlength="500" value="{{ old('overall_note', $audit->overall_note ?? '') }}" placeholder="ระบุปัญหาที่ต้องค้นต่อ">
                </div>

                {{-- สรุป / ส่งคืน --}}
                <div class="card mra-card p-3 mb-3">
                    <h6 class="fw-bold mb-2"><i class="fa-solid fa-flag-checkered text-success me-1"></i>สรุปผลและส่งคืนแก้ไข</h6>
                    <div class="mb-2">
                        <label class="form-label small">หมายเหตุผู้ตรวจ</label>
                        <textarea name="remark" rows="2" class="form-control">{{ old('remark', $audit->remark ?? '') }}</textarea>
                    </div>
                    @php $isReturned = old('return', ($audit && $audit->correction_status === 'returned') ? 1 : 0); @endphp
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="return" value="1" id="chkReturn" @checked($isReturned)>
                        <label class="form-check-label fw-semibold text-danger" for="chkReturn">ส่งคืนหน้างานเพื่อแก้ไขใน HOSxP</label>
                    </div>
                    <div id="returnBox" class="row g-2 {{ $isReturned ? '' : 'd-none' }}">
                        <div class="col-md-4 position-relative">
                            <label class="form-label small">ส่งคืนให้</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="fas fa-user-doctor text-primary"></i></span>
                                <input type="text" name="returned_to" id="returned_to" class="form-control" autocomplete="off"
                                    value="{{ old('returned_to', $audit->returned_to ?? $case->doctor_name) }}" placeholder="ค้นหาเจ้าหน้าที่ รพ. หรือพิมพ์ชื่อวอร์ด/ทีม">
                                <button type="button" class="btn btn-outline-secondary" id="returned_to_clear" title="ล้าง"><i class="fas fa-xmark"></i></button>
                            </div>
                            <div id="returned_to_results" class="sd-staff-search-results list-group" style="display:none"></div>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small">ข้อความแจ้งแก้ไข</label>
                            <textarea name="returned_note" id="returnedNote" rows="3" class="form-control">{{ old('returned_note', $audit->returned_note ?? '') }}</textarea>
                            <button type="button" class="btn btn-link btn-sm p-0" id="btnAutoNote"><i class="fa-solid fa-wand-magic-sparkles me-1"></i>สร้างข้อความจากข้อที่ไม่ผ่าน</button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- คะแนนสด --}}
            <div class="col-xl-3">
                <div class="card mra-card p-3 score-sticky">
                    <div class="text-muted small">ความสมบูรณ์ (MRA)</div>
                    <div class="big-score text-primary"><span id="livePct">0</span>%</div>
                    <div class="small text-muted mb-2"><span id="liveSum">0</span> / <span id="liveFull">0</span> คะแนน</div>
                    <div class="text-muted small">รหัสถูกต้อง (Coding)</div>
                    <div class="big-score text-info"><span id="liveCodePct">-</span>%</div>
                    <div class="small text-muted mb-3"><span id="liveCodeOk">0</span> / <span id="liveCodeTotal">0</span> รหัส</div>
                    <div class="small text-danger mb-2" id="liveMissing"></div>
                    <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-floppy-disk me-1"></i>บันทึกผล Audit</button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
@include('layouts.partials._staff_search')
<script>
(function () {
    const form = document.getElementById('auditForm');

    if (typeof initSmartDataStaffSearch === 'function') {
        initSmartDataStaffSearch({
            inputId: 'returned_to',
            resultsId: 'returned_to_results',
            clearBtnId: 'returned_to_clear',
            onSelect: (p) => {
                document.getElementById('returned_to').value = [p.name, p.department].filter(Boolean).join(' - ');
            }
        });
    }

    const statusLabel = { assessed: 'ประเมิน', na: 'NA', missing: 'Missing', no: 'No' };
    const statusMsg = {
        na: 'ไม่มีการให้บริการนี้ — ไม่นำเรื่องนี้มาคิดคะแนน',
        missing: 'Missing: ควรมีเอกสารแต่ไม่มีให้ตรวจ — ได้ 0 คะแนนทั้งเรื่อง (นับคะแนนเต็ม)',
        no: 'No: มีเอกสารแต่ไม่มีการบันทึก หรือใช้ประเมินไม่ได้ตามคู่มือ — ได้ 0 คะแนนทั้งเรื่อง (นับคะแนนเต็ม)',
    };
    const MIN_FULL = 56;

    /** คำนวณคะแนนรายเรื่องและรวม (ตรงกับ MraScoringService ฝั่ง server) */
    function evaluate() {
        let sum = 0, full = 0;
        const problems = [];
        document.querySelectorAll('.section-block').forEach(sec => {
            const name = sec.dataset.name;
            const status = sec.querySelector('.sec-status-input:checked')?.value || '';
            const rows = [...sec.querySelectorAll('tr.crit-row')];
            const itemsBox = sec.querySelector('.sec-items');
            const msg = sec.querySelector('.sec-status-msg');
            itemsBox.classList.toggle('d-none', status !== 'assessed');
            msg.className = 'sec-status-msg small rounded-3 px-3 py-2 mb-2' + (statusMsg[status] ? ` st-${status}` : ' d-none');
            msg.textContent = statusMsg[status] || '';
            const badge = sec.querySelector('.sec-status');
            badge.textContent = statusLabel[status] || 'ยังไม่เลือก';
            badge.className = 'badge sec-status ' + ({ assessed: 'bg-primary', na: 'bg-secondary', missing: 'bg-warning text-dark', no: 'bg-danger' }[status] || 'bg-light text-danger border');

            let sFull = 0, sRaw = 0, deduct = 0;
            if (!status) {
                problems.push(`ยังไม่เลือกสถานะเอกสาร: ${name}`);
            } else if (status === 'missing' || status === 'no') {
                sFull = rows.length;
            } else if (status === 'assessed') {
                const byNo = {};
                rows.forEach(r => byNo[r.dataset.itemNo] = r.querySelector('input[type=radio]:checked')?.value);
                let unanswered = 0;
                rows.forEach(row => {
                    const v = byNo[row.dataset.itemNo];
                    row.classList.toggle('is-na', v === 'na');
                    if (!v) { unanswered++; return; }
                    if (v === 'na') {
                        const req = row.dataset.naRequires;
                        if (req && byNo[req] !== 'pass') problems.push(`${name} ข้อ ${row.dataset.itemNo}: ระบุ NA ได้เมื่อผ่านเกณฑ์ข้อ ${req}`);
                        return;
                    }
                    sFull += 1;
                    if (v === 'pass') sRaw += 1;
                });
                if (unanswered) problems.push(`${name}: ยังไม่ได้ประเมิน ${unanswered} ข้อ`);
                const d = sec.querySelector('.sec-deduct');
                if (d && d.checked) deduct = Math.min(parseInt(d.dataset.max || '1', 10), sRaw);
            }
            const sScore = sRaw - deduct;
            sec.querySelector('.sec-score').textContent = status === 'na' ? 'NA' : (sFull ? `${sScore}/${sFull}` + (deduct ? ` (หัก ${deduct})` : '') : '-');
            sum += sScore; full += sFull;
        });
        return { sum, full, problems };
    }

    function recalc() {
        const { sum, full, problems } = evaluate();
        document.getElementById('liveSum').textContent = sum;
        document.getElementById('liveFull').textContent = full;
        document.getElementById('livePct').textContent = full ? (sum / full * 100).toFixed(2) : 0;
        document.getElementById('liveMissing').innerHTML = problems.length
            ? `ยังประเมินไม่ครบ ${problems.length} รายการ` : '';

        const results = [...document.querySelectorAll('#codingBody select.code-result')].map(s => s.value);
        const ok = results.filter(v => v === 'correct').length;
        document.getElementById('liveCodeOk').textContent = ok;
        document.getElementById('liveCodeTotal').textContent = results.length;
        document.getElementById('liveCodePct').textContent = results.length ? (ok / results.length * 100).toFixed(2) : '-';

        document.getElementById('overallNote').classList.toggle('d-none',
            document.querySelector('.overall-input:checked')?.value !== 'issue');
    }

    // ผ่านทุกข้อในเรื่อง
    document.querySelectorAll('.btn-section-pass').forEach(btn => btn.addEventListener('click', () => {
        btn.closest('.section-block').querySelectorAll('input[type=radio][value=pass]').forEach(r => r.checked = true);
        recalc();
    }));

    form.addEventListener('change', recalc);

    // ส่วน B: เพิ่ม/ลบแถว
    let codeIdx = document.querySelectorAll('#codingBody tr').length;
    document.getElementById('btnAddCode').addEventListener('click', () => {
        const tpl = document.getElementById('codeRowTpl').innerHTML.replaceAll('__I__', codeIdx++);
        document.getElementById('codingBody').insertAdjacentHTML('beforeend', tpl);
        recalc();
    });
    document.getElementById('codingBody').addEventListener('click', e => {
        if (e.target.closest('.btn-del-code')) { e.target.closest('tr').remove(); recalc(); }
    });

    // ส่งคืน
    const chk = document.getElementById('chkReturn');
    chk.addEventListener('change', () => document.getElementById('returnBox').classList.toggle('d-none', !chk.checked));

    document.getElementById('btnAutoNote').addEventListener('click', () => {
        const lines = [];
        document.querySelectorAll('.section-block').forEach(sec => {
            const status = sec.querySelector('.sec-status-input:checked')?.value;
            if (status === 'missing') { lines.push(`• ${sec.dataset.name}: ไม่มีเอกสารให้ตรวจ (Missing)`); return; }
            if (status === 'no') { lines.push(`• ${sec.dataset.name}: มีเอกสารแต่ไม่มีการบันทึก (No)`); return; }
            if (status !== 'assessed') return;
            const items = [];
            sec.querySelectorAll('tr.crit-row').forEach(row => {
                if (row.querySelector('input[type=radio]:checked')?.value === 'fail') items.push(`  - ${row.dataset.label}`);
            });
            const d = sec.querySelector('.sec-deduct');
            if (d && d.checked) items.push(`  - ${d.nextElementSibling.textContent.trim()}`);
            if (items.length) lines.push(`• ${sec.dataset.name}`, ...items);
        });
        document.querySelectorAll('#codingBody tr').forEach(row => {
            const r = row.querySelector('select.code-result').value;
            if (r && r !== 'correct') {
                const orig = row.querySelector('.code-orig').value, exp = row.querySelector('.code-exp').value;
                const label = row.querySelector('select.code-result').selectedOptions[0].text;
                lines.push(`• รหัส ${orig || '-'} → ${exp || '-'} (${label})`);
            }
        });
        if (document.getElementById('chkFiling').checked) lines.push('• การจัดเรียงเวชระเบียนไม่เป็นไปตามมาตรฐาน');
        if (document.getElementById('chkSheet').checked) lines.push('• มีเอกสารที่ไม่มีชื่อผู้ป่วย/HN/AN');
        document.getElementById('returnedNote').value = lines.join('\n') || 'ไม่พบข้อที่ไม่ผ่าน';
    });

    form.addEventListener('submit', e => {
        const { full, problems } = evaluate();
        const fail = (title, html) => { e.preventDefault(); Swal.fire({ icon: 'warning', title, html }); };
        if (problems.length) {
            return fail('ประเมินยังไม่ครบ', `<div class="text-start small">${problems.map(p => `• ${esc(p)}`).join('<br>')}</div>`);
        }
        if (full < MIN_FULL) {
            return fail('คะแนนเต็มต่ำกว่าเกณฑ์', `คะแนนเต็มรวม ${full} ต้องไม่น้อยกว่า ${MIN_FULL} คะแนนตามคู่มือ — ตรวจสอบการระบุ NA`);
        }
        for (const s of document.querySelectorAll('#codingBody select.code-result')) {
            if (!s.value) return fail('กรุณาระบุผลการตรวจรหัสให้ครบทุกแถว', '');
        }
        const overall = document.querySelector('.overall-input:checked')?.value;
        if (!overall) return fail('กรุณาเลือก Overall finding', 'เลือกผลการทบทวนในภาพรวม 1 ข้อ');
        if (overall === 'issue' && !document.getElementById('overallNote').value.trim()) {
            return fail('กรุณาระบุปัญหาที่ต้องค้นต่อ', '');
        }
    });

    function esc(s) { return String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); }

    recalc();
})();
</script>
@endpush
