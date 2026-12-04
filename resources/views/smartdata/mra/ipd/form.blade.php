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

    function recalc() {
        let sum = 0, full = 0, unanswered = 0;
        document.querySelectorAll('.section-block').forEach(sec => {
            let sSum = 0, sFull = 0;
            sec.querySelectorAll('tr.crit-row').forEach(row => {
                const checked = row.querySelector('input[type=radio]:checked');
                row.classList.toggle('is-na', checked?.value === 'na');
                if (!checked) { unanswered++; return; }
                if (checked.value === 'na') return;
                sFull += 1;
                if (checked.value === 'pass') sSum += 1;
            });
            sec.querySelector('.sec-score').textContent = sFull ? `${sSum}/${sFull}` : 'NA';
            sum += sSum; full += sFull;
        });
        document.getElementById('liveSum').textContent = sum;
        document.getElementById('liveFull').textContent = full;
        document.getElementById('livePct').textContent = full ? (sum / full * 100).toFixed(2) : 0;
        document.getElementById('liveMissing').textContent = unanswered ? `ยังไม่ได้ประเมิน ${unanswered} ข้อ` : '';

        const results = [...document.querySelectorAll('#codingBody select.code-result')].map(s => s.value);
        const ok = results.filter(v => v === 'correct').length;
        document.getElementById('liveCodeOk').textContent = ok;
        document.getElementById('liveCodeTotal').textContent = results.length;
        document.getElementById('liveCodePct').textContent = results.length ? (ok / results.length * 100).toFixed(2) : '-';
    }

    // ปุ่มทั้งเรื่อง
    document.querySelectorAll('.btn-section-all').forEach(btn => btn.addEventListener('click', e => {
        e.stopPropagation();
        const val = btn.dataset.value;
        btn.closest('.section-block').querySelectorAll(`input[type=radio][value=${val}]`).forEach(r => r.checked = true);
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
            const items = [];
            sec.querySelectorAll('tr.crit-row').forEach(row => {
                const v = row.querySelector('input[type=radio]:checked')?.value;
                if (v === 'fail' || v === 'missing') items.push(`  - ${row.dataset.label}${v === 'missing' ? ' (ไม่มีเอกสาร)' : ''}`);
            });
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
        document.getElementById('returnedNote').value = lines.join('\n') || 'ไม่พบข้อที่ไม่ผ่าน';
    });

    form.addEventListener('submit', e => {
        const missing = document.getElementById('liveMissing').textContent;
        if (missing) {
            e.preventDefault();
            Swal.fire({ icon: 'warning', title: 'ประเมินยังไม่ครบ', text: missing });
            return;
        }
        // กลุ่ม 1 ห้าม NA ทั้งเรื่อง
        for (const sec of document.querySelectorAll('.section-block[data-required="1"]')) {
            const vals = [...sec.querySelectorAll('input[type=radio]:checked')].map(r => r.value);
            if (vals.length && vals.every(v => v === 'na')) {
                e.preventDefault();
                Swal.fire({ icon: 'warning', title: 'ไม่สามารถ NA ทั้งเรื่องได้', text: `"${sec.dataset.name}" บังคับประเมินทุกราย` });
                return;
            }
        }
        for (const s of document.querySelectorAll('#codingBody select.code-result')) {
            if (!s.value) {
                e.preventDefault();
                Swal.fire({ icon: 'warning', title: 'กรุณาระบุผลการตรวจรหัสให้ครบทุกแถว' });
                return;
            }
        }
    });

    recalc();
})();
</script>
@endpush
