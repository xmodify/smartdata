{{-- ส่วน A: ความสมบูรณ์การบันทึก OPD/ER ตามคู่มือ MRA สปสช. 2563 (7 Content + Follow up สูงสุด 3 ครั้ง) --}}
@php
    $itemOpts = ['pass' => ['✓ ผ่าน', 'success'], 'fail' => ['✗ ไม่ผ่าน', 'danger'], 'na' => ['NA', 'secondary']];
    $statusOpts = [
        'assessed' => ['ประเมินรายข้อ', 'primary', 'มีเอกสารและมีการบันทึก'],
        'na'       => ['NA', 'secondary', 'ไม่มีการให้บริการนี้ จึงไม่จำเป็นต้องมีเอกสาร'],
        'missing'  => ['Missing', 'warning', 'ควรมีเอกสาร แต่ไม่มีเอกสารให้ตรวจ (เวชระเบียนไม่ครบ/หาย)'],
    ];
@endphp
<div class="card mra-card mb-3">
    <div class="p-3 pb-2">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
            <h6 class="fw-bold mb-0"><i class="fa-solid fa-list-check text-primary me-1"></i>ส่วน A — ความสมบูรณ์การบันทึกเวชระเบียนผู้ป่วยนอก (MRA)</h6>
            @if (!empty($aiAvail['available']))
                <button type="button" class="btn btn-sm btn-outline-primary btn-ai-assist" data-section="MRA">
                    <i class="fa-solid fa-wand-magic-sparkles me-1"></i>AI ช่วยประเมินความสมบูรณ์
                </button>
            @endif
        </div>
        <div class="small text-muted">
            ตามแบบตรวจ Medical Record Audit Form (OPD/ER) สปสช. 2563 · ผ่าน = 1 คะแนน, ไม่ผ่าน = 0, NA = ไม่นำมาคิด (เฉพาะข้อที่คู่มือระบุ)
            · เรื่องที่ <span class="badge bg-danger">บังคับ</span> ประเมินทุกราย ห้าม NA ทั้งเรื่อง
            · <strong>Missing</strong> ได้ 0 คะแนนทั้งเรื่อง แต่นับคะแนนเต็ม · คะแนนเต็มขั้นต่ำ 14 (General) / 18 (Chronic)
        </div>
    </div>
    <div class="accordion accordion-flush" id="critAccordion">
        @foreach ($sections as $code => $items)
            @php
                $first = $items->first();
                $meta = $sectionMeta->get($code);
                $required = (bool) ($meta->is_required_all ?? $first->is_required_all);
                $exSec = $existingSections->get($code);
                $defaultStatus = $required ? 'assessed' : (in_array($code, ['FOLLOWUP_2', 'FOLLOWUP_3'], true) ? 'na' : null);
                $status = old("sections.{$code}.status", $exSec->status ?? $defaultStatus);
                $bonusChecked = (bool) old("sections.{$code}.bonus", ($exSec->bonus ?? 0) > 0);
            @endphp
            <div class="accordion-item section-block" data-code="{{ $code }}" data-name="{{ $meta->section_name ?? $first->section_name }}"
                 data-required="{{ $required ? 1 : 0 }}">
                <h2 class="accordion-header">
                    <div class="accordion-button collapsed section-head py-2" data-bs-toggle="collapse" data-bs-target="#sec-{{ $code }}">
                        <span class="me-2 text-muted">{{ $meta->section_order ?? $first->section_order }}.</span>
                        <span>
                            <span class="fw-semibold">{{ $meta->section_name ?? $first->section_name }}</span>
                            @if ($meta?->section_desc)
                                <small class="d-block text-muted">{{ $meta->section_desc }}</small>
                            @endif
                        </span>
                        @if ($required)
                            <span class="badge bg-danger ms-2">บังคับ</span>
                        @else
                            <span class="badge bg-light text-muted border ms-2">เมื่อมีบริการ</span>
                        @endif
                        @if (in_array($code, $preDefectSections ?? [], true))
                            <span class="badge bg-warning text-dark ms-2"><i class="fa-solid fa-triangle-exclamation me-1"></i>เคยมีข้อบกพร่อง (Pre)</span>
                        @endif
                        <span class="ms-auto me-3 d-flex align-items-center gap-2">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle ai-sec-badge d-none"><i class="fa-solid fa-robot me-1"></i>AI</span>
                            <span class="badge sec-status bg-light text-dark border">-</span>
                            <span class="badge bg-light text-dark sec-score">-</span>
                        </span>
                    </div>
                </h2>
                <div id="sec-{{ $code }}" class="accordion-collapse collapse">
                    <div class="px-3 pt-2 pb-3">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="small fw-semibold">สถานะเอกสาร:</span>
                            <div class="btn-group btn-group-sm flex-wrap" role="group">
                                @foreach ($statusOpts as $val => [$label, $color, $hint])
                                    @continue($val === 'na' && $required)
                                    <input type="radio" class="btn-check sec-status-input" name="sections[{{ $code }}][status]"
                                        id="s{{ $code }}{{ $val }}" value="{{ $val }}" @checked($status === $val)>
                                    <label class="btn btn-outline-{{ $color }}" for="s{{ $code }}{{ $val }}" title="{{ $hint }}">{{ $label }}</label>
                                @endforeach
                            </div>
                            <input type="text" name="sections[{{ $code }}][remark]" class="form-control form-control-sm flex-grow-1" style="max-width:420px"
                                value="{{ old("sections.{$code}.remark", $exSec->remark ?? '') }}"
                                placeholder="{{ str_starts_with($code, 'FOLLOWUP') ? 'ระบุวันที่ Follow up หรือหมายเหตุ' : 'หมายเหตุของเรื่องนี้ (เช่น เหตุผลที่ระบุ Missing)' }}">
                        </div>

                        @if ($meta?->doc_guide)
                            <details class="doc-guide mb-2">
                                <summary class="small text-primary"><i class="fa-solid fa-file-circle-question me-1"></i>เอกสารที่ใช้ประเมิน / แนวทางตามคู่มือ</summary>
                                <div class="small text-muted mt-1" style="white-space:pre-line">{{ $meta->doc_guide }}</div>
                            </details>
                        @endif

                        <div class="sec-status-msg small rounded-3 px-3 py-2 mb-2 d-none"></div>

                        <div class="sec-items">
                            <div class="ai-sec-note alert alert-primary py-1 px-2 small mb-2 d-none"></div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <button type="button" class="btn btn-sm btn-outline-success btn-section-pass"><i class="fa-solid fa-check-double me-1"></i>ผ่านทุกข้อ</button>
                                @if (!in_array($code, $aiSections ?? [], true))
                                    <span class="small text-muted"><i class="fa-regular fa-file-lines me-1"></i>ตรวจจากเอกสาร/บันทึกจริง</span>
                                @endif
                            </div>
                            <div class="table-responsive"><table class="table table-sm crit-table mb-0">
                                <tbody>
                                @foreach ($items as $c)
                                    @php
                                        $old = old("results.{$c->id}.result", optional($existing->get($c->id))->result);
                                        $oldRemark = old("results.{$c->id}.remark", optional($existing->get($c->id))->remark);
                                        $wasPreFail = in_array($c->id, $preFailedIds ?? [], true);
                                    @endphp
                                    <tr class="crit-row {{ $wasPreFail ? 'table-warning' : '' }}" data-item-no="{{ $c->item_no }}"
                                        data-label="ข้อ {{ $c->item_no }}. {{ $c->item_label }}">
                                        <td style="width:36px" class="text-muted text-center">{{ $c->item_no }}</td>
                                        <td>
                                            {{ $c->item_label }}
                                            @if ($wasPreFail)
                                                <span class="badge bg-warning text-dark ms-1">Pre: ไม่ผ่าน</span>
                                            @endif
                                            @if ($c->item_note)
                                                <div class="crit-note"><i class="fa-solid fa-circle-info me-1"></i>{{ $c->item_note }}</div>
                                            @endif
                                            <div class="ai-item-hint d-none mt-1" data-criteria-id="{{ $c->id }}"></div>
                                        </td>
                                        <td style="width:230px">
                                            <div class="btn-group" role="group">
                                                @foreach ($itemOpts as $val => [$label, $color])
                                                    @continue($val === 'na' && !$c->allow_na)
                                                    <input type="radio" class="btn-check" name="results[{{ $c->id }}][result]" id="r{{ $c->id }}{{ $val }}" value="{{ $val }}" @checked($old === $val)>
                                                    <label class="btn btn-outline-{{ $color }}" for="r{{ $c->id }}{{ $val }}">{{ $label }}</label>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td style="width:180px">
                                            <input type="text" name="results[{{ $c->id }}][remark]" value="{{ $oldRemark }}" class="form-control form-control-sm" placeholder="หมายเหตุ">
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table></div>

                            @if (($meta->max_bonus ?? 0) > 0)
                                <div class="form-check mt-2">
                                    <input class="form-check-input sec-bonus" type="checkbox" name="sections[{{ $code }}][bonus]" value="1"
                                        id="bonus-{{ $code }}" data-max="{{ $meta->max_bonus }}" @checked($bonusChecked)>
                                    <label class="form-check-label small text-success fw-semibold" for="bonus-{{ $code }}">
                                        <i class="fa-solid fa-circle-plus me-1"></i>{{ $meta->bonus_label }}
                                    </label>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
