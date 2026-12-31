@php
    $prefill = !empty($isPostCreate) ? $postParent : $audit;
    $caseType = old('case_type', $prefill->case_type ?? 'general');
@endphp

<div id="mraFormErrors" class="alert alert-danger {{ $errors->any() ? '' : 'd-none' }}">
    @if ($errors->any())
        <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    @endif
</div>

<form method="POST" action="{{ $formAction ?? ($audit ? route('mra.opd.update', $audit) : route('mra.opd.store')) }}" id="auditForm"
      data-ai-url="{{ $aiAssistUrl ?? '' }}"
      @php $canSave = auth()->user()->canModule('mra.opd', (!empty($isPostCreate) || !$audit) ? 'create' : 'edit'); @endphp
      @unless($canSave) data-readonly="1" @endunless>
    @csrf
    @if (!empty($aiPrefill))
        <script type="application/json" class="ai-prefill-json">@json($aiPrefill)</script>
    @endif
    @if (($formMethod ?? ($audit ? 'PUT' : 'POST')) === 'PUT') @method('PUT') @endif
    <input type="hidden" name="vn" value="{{ $case->vn }}">

    <div class="row g-3">
        <div class="col-xl-9">

            @include('smartdata.mra.partials._post_banner')

            {{-- แจ้งเตือนเมื่อ HOSxP มีการอัปเดตหลังบันทึก Audit ครั้งก่อน --}}
            @if (!empty($hosxpDiff['has_alert']) && !empty($prefill))
                <div class="alert alert-warning rounded-4 shadow-sm mb-3">
                    <div class="fw-bold mb-1"><i class="fa-solid fa-bell me-1"></i>ตรวจพบการอัปเดตข้อมูลใน HOSxP เทียบกับตอนบันทึก SmartData</div>
                    <div class="small d-flex flex-wrap gap-3">
                        @if ($hosxpDiff['pdx_changed'])
                            <span>PDX: <span class="text-muted">{{ $prefill->pdx ?: '-' }}</span> → <strong>{{ $hosxpDiff['live_pdx'] ?: '-' }}</strong></span>
                        @endif
                        @if ($hosxpDiff['hosxp_audited'])
                            <span>HOSxP Audit (opdscreen_audit): <strong>บันทึกแล้ว</strong>
                                @if ($hosxpDiff['hosxp_audit_doctor']) โดย {{ $hosxpDiff['hosxp_audit_doctor'] }} @endif
                            </span>
                        @endif
                    </div>
                </div>
            @endif

            {{-- ข้อมูลเคสจาก HOSxP --}}
            <div class="card mra-card p-3 mb-3">
                <h6 class="fw-bold mb-2"><i class="fa-solid fa-hospital-user text-primary me-1"></i>ข้อมูลเคสจาก HOSxP <small class="text-muted">(อ่านอย่างเดียว)</small></h6>
                <dl class="row case-info mb-0">
                    <div class="col-md-3"><dt>ผู้ป่วย</dt><dd>{{ $case->patient_name }} <span class="text-muted">HN {{ $case->hn }}@if(isset($case->age_y) && $case->age_y !== null) · {{ $case->age_y }} ปี@endif</span></dd></div>
                    <div class="col-md-3"><dt>แผนก / ห้องตรวจ</dt><dd>{{ $case->ward_name ?: '-' }}</dd></div>
                    <div class="col-md-3"><dt>วันที่รับบริการ</dt><dd>{{ $case->regdate ? DateThai($case->regdate) : '-' }} {{ !empty($case->vsttime) ? substr($case->vsttime, 0, 5) : '' }}</dd></div>
                    <div class="col-md-3"><dt>แพทย์ผู้ตรวจ</dt><dd>{{ $case->doctor_name ?: '-' }}</dd></div>
                    <div class="col-md-3"><dt>สิทธิ</dt><dd>{{ $case->pttype_name ?? $case->pttype ?? '-' }}</dd></div>
                    <div class="col-md-3"><dt>คลินิกเรื้อรัง</dt><dd>
                        @forelse ($clinics as $cl)
                            <span class="badge bg-info text-dark">{{ $cl->name }}</span>
                        @empty <span class="text-muted">-</span> @endforelse
                    </dd></div>
                    <div class="col-md-3"><dt>HOSxP Audit (opdscreen_audit)</dt><dd>
                        @if (!empty($hosxpAudits))
                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">บันทึกแล้ว</span>
                            <span class="small text-muted">{{ $hosxpAudits[0]->doctor_name ?: $hosxpAudits[0]->doctor_code }}</span>
                        @else
                            <span class="badge bg-light text-muted border">ยังไม่ลงใน HOSxP</span>
                        @endif
                    </dd></div>
                    <div class="col-md-3"><dt>Diagnosis / หัตถการ</dt><dd>
                        @forelse ($diags as $d)
                            <span class="badge {{ (string) $d->diagtype === '1' ? 'bg-primary' : 'bg-secondary' }}" title="{{ $d->icd_name }}">{{ $d->icd10 }}</span>
                        @empty <span class="text-danger">ไม่มีรหัส</span> @endforelse
                        @foreach ($procs as $p)
                            <span class="badge bg-dark" title="{{ $p->icd_name }}">{{ $p->icd9 }}</span>
                        @endforeach
                    </dd></div>
                </dl>
                @if ($screen)
                    <div class="bg-light rounded-3 px-3 py-2 small mt-1">
                        <div><strong>CC:</strong> {{ $screen->cc ?: '-' }}</div>
                        <div class="d-flex flex-wrap gap-3 mt-1 text-muted">
                            <span><strong>BP:</strong> {{ ($screen->bps && $screen->bpd) ? round($screen->bps) . '/' . round($screen->bpd) : '-' }}</span>
                            <span><strong>Pulse:</strong> {{ $screen->pulse ? round($screen->pulse) : '-' }}</span>
                            <span><strong>RR:</strong> {{ $screen->rr ? round($screen->rr) : '-' }}</span>
                            <span><strong>Temp:</strong> {{ $screen->temperature ? rtrim(rtrim(number_format($screen->temperature, 1), '0'), '.') : '-' }}</span>
                            <span><strong>BW:</strong> {{ $screen->bw ? rtrim(rtrim(number_format($screen->bw, 1), '0'), '.') . ' กก.' : '-' }}</span>
                            <span><strong>Height:</strong> {{ $screen->height ? round($screen->height) . ' ซม.' : '-' }}</span>
                        </div>
                    </div>
                @endif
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

            {{-- ประเภทผู้ป่วยนอก (General / Chronic) ตามแบบฟอร์ม สปสช. 2563 --}}
            <div class="card mra-card p-3 mb-3">
                <h6 class="fw-bold mb-2"><i class="fa-solid fa-sliders text-primary me-1"></i>ประเภทเวชระเบียนผู้ป่วยนอก</h6>
                <div class="d-flex flex-wrap gap-3">
                    @foreach (\App\Models\MraAudit::CASE_TYPE_LABELS as $val => $label)
                        <div class="form-check">
                            <input class="form-check-input case-type-input" type="radio" name="case_type" value="{{ $val }}" id="ct-{{ $val }}" @checked($caseType === $val)>
                            <label class="form-check-label fw-semibold" for="ct-{{ $val }}">{{ $label }}</label>
                            <div class="small text-muted">
                                @if ($val === 'general')
                                    คะแนนเต็มขั้นต่ำ 14 คะแนน (Content 1–4 บังคับ · Follow up เป็น NA ได้ถ้าไม่มีนัด)
                                @else
                                    คะแนนเต็มขั้นต่ำ 18 คะแนน (ต้องประเมิน Follow up อย่างน้อย 1 ครั้ง · สูงสุด 3 ครั้ง)
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- แถบสรุปคำแนะนำจาก AI (แสดงเมื่อกด AI ช่วยประเมิน) --}}
            <div id="aiResultBanner" class="ai-banner p-3 mb-3 d-none">
                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                    <div>
                        <div class="fw-bold text-primary small">
                            <i class="fa-solid fa-wand-magic-sparkles me-1"></i>คำแนะนำเบื้องต้นจาก AI (ตัดข้อมูลส่วนบุคคลแล้ว)
                            <span class="badge bg-primary-subtle text-primary ms-1" id="aiModelBadge"></span>
                        </div>
                        <div class="small mt-1" id="aiSummaryText"></div>
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        <button type="button" class="btn btn-sm btn-primary btn-ai-apply"><i class="fa-solid fa-check-double me-1"></i>เติมคำแนะนำ AI (เฉพาะข้อที่ยังไม่เลือก)</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-ai-clear">ล้าง</button>
                    </div>
                </div>
            </div>

            {{-- ส่วน A --}}
            @include('smartdata.mra.opd.partials._criteria_table')

            {{-- ส่วน B --}}
            @include('smartdata.mra.opd.partials._coding_table')

            {{-- Overall finding --}}
            @php
                $overall = old('overall_finding', $prefill->overall_finding ?? null);
            @endphp
            <div class="card mra-card p-3 mb-3" id="overallCard">
                <h6 class="fw-bold mb-2"><i class="fa-solid fa-magnifying-glass-chart text-primary me-1"></i>ประเมินคุณภาพการบันทึกเวชระเบียนในภาพรวม (Overall finding)</h6>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="filing_nonstandard" value="1" id="chkFiling"
                        @checked(old('filing_nonstandard', $prefill->filing_nonstandard ?? false))>
                    <label class="form-check-label" for="chkFiling">การจัดเรียงเวชระเบียนไม่เป็นไปตามมาตรฐานที่กำหนด</label>
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="sheet_unidentified" value="1" id="chkSheet"
                        @checked(old('sheet_unidentified', $prefill->sheet_unidentified ?? false))>
                    <label class="form-check-label" for="chkSheet">เอกสารบางแผ่นไม่มีชื่อผู้รับบริการ HN ทำให้ไม่สามารถระบุได้ว่าเป็นของใคร</label>
                </div>
                <div class="small fw-semibold mb-1">ผลการทบทวน <span class="text-muted fw-normal">(เลือกเพียง 1 ข้อ)</span></div>
                @foreach (\App\Models\MraAudit::OVERALL_LABELS as $val => $label)
                    <div class="form-check">
                        <input class="form-check-input overall-input" type="radio" name="overall_finding" value="{{ $val }}" id="overall-{{ $val }}" @checked($overall === $val)>
                        <label class="form-check-label" for="overall-{{ $val }}">{{ $label }}</label>
                    </div>
                @endforeach
                <input type="text" name="overall_note" id="overallNote" class="form-control form-control-sm mt-1 {{ $overall === 'issue' ? '' : 'd-none' }}"
                    maxlength="500" value="{{ old('overall_note', $prefill->overall_note ?? '') }}" placeholder="ระบุปัญหาที่ต้องค้นต่อ">
            </div>

            {{-- ให้หน้างานแก้ไข --}}
            <div class="card mra-card p-3 mb-3">
                <h6 class="fw-bold mb-2"><i class="fa-solid fa-screwdriver-wrench text-danger me-1"></i>ต้องให้หน้างานแก้ไขไหม</h6>
                @php $isReturned = old('return', (!empty($isPostCreate) ? 0 : (($audit && $audit->correction_status === 'returned') ? 1 : 0))); @endphp
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="return" value="1" id="chkReturn" @checked($isReturned)>
                    <label class="form-check-label fw-semibold text-danger" for="chkReturn">มีข้อบกพร่อง ให้หน้างานแก้ใน HOSxP</label>
                    <div class="small text-muted">ปิด = ตรวจจบ · เปิด = เคสไปรอที่แท็บ <strong>รอแก้ไข</strong> แล้วกลับมาตรวจซ้ำ (Post) · ระบบไม่ส่งข้อความให้อัตโนมัติ กรุณาแจ้งหน้างานเอง</div>
                </div>
                <div id="returnBox" class="row g-2 {{ $isReturned ? '' : 'd-none' }}">
                    <div class="col-md-4 position-relative">
                        <label class="form-label small">ผู้ที่ต้องแก้ไข</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="fas fa-user-doctor text-primary"></i></span>
                            <input type="text" name="returned_to" id="returned_to" class="form-control" autocomplete="off"
                                value="{{ old('returned_to', $audit->returned_to ?? $case->doctor_name) }}" placeholder="ค้นหาเจ้าหน้าที่ รพ. หรือพิมพ์ชื่อแผนก/ทีม">
                            <button type="button" class="btn btn-outline-secondary" id="returned_to_clear" title="ล้าง"><i class="fas fa-xmark"></i></button>
                        </div>
                        <div id="returned_to_results" class="sd-staff-search-results list-group" style="display:none"></div>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small">รายการที่ต้องแก้</label>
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
                <div class="small text-muted mb-1"><span id="liveSum">0</span> / <span id="liveFull">0</span> คะแนน</div>
                <div class="small text-muted mb-2">คะแนนเต็มขั้นต่ำ: <strong id="liveMinFull">14</strong></div>
                <div class="text-muted small">รหัสถูกต้อง (Coding)</div>
                <div class="big-score text-info"><span id="liveCodePct">-</span>%</div>
                <div class="small text-muted mb-3"><span id="liveCodeOk">0</span> / <span id="liveCodeTotal">0</span> รหัส</div>
                <div class="border-top pt-2 mb-2">
                    @include('smartdata.mra.partials._audit_date')
                    <label class="form-label small">หมายเหตุผู้ตรวจ</label>
                    <textarea name="remark" rows="3" class="form-control form-control-sm">{{ old('remark', !empty($isPostCreate) ? '' : ($audit->remark ?? '')) }}</textarea>
                </div>
                <div class="small text-danger mb-2" id="liveMissing"></div>
                @if ($canSave)
                <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-floppy-disk me-1"></i>{{ !empty($isPostCreate) ? 'บันทึกผล Post-Audit' : 'บันทึกผล Audit' }}</button>
                <hr class="my-3">
                @if (!empty($aiAvail['available']))
                    <div id="aiStickyActions" class="d-none mb-2">
                        <button type="button" class="btn btn-sm btn-outline-primary w-100 btn-ai-apply">
                            <i class="fa-solid fa-check-double me-1"></i>เติมคำแนะนำ AI (ข้อที่ยังว่าง)
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary w-100 mt-1 btn-ai-clear">
                            ล้างคำแนะนำ AI
                        </button>
                    </div>
                    <div class="text-muted" style="font-size:.73rem">
                        <i class="fa-solid fa-wand-magic-sparkles text-primary me-1"></i>AI พร้อมใช้งานในส่วน A และส่วน B ({{ $aiAvail['label'] ?? 'On-Premise GB10' }} · ไม่ส่งชื่อ/HN/VN)
                    </div>
                @else
                    <div class="text-muted" style="font-size:.73rem">
                        <i class="fa-solid fa-shield-halved me-1"></i>{{ $aiAvail['reason'] ?? 'AI ช่วยประเมินยังไม่พร้อมใช้งาน' }}
                    </div>
                @endif
                @else
                    <div class="alert alert-secondary small mb-0">
                        <i class="fa-solid fa-eye me-1"></i><strong>ดูได้อย่างเดียว</strong><br>คุณไม่ได้รับสิทธิ์แก้ไขผลประเมินผู้ป่วยนอก (OPD)
                    </div>
                @endif
            </div>
        </div>
    </div>
</form>
