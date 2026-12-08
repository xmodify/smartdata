{{-- ส่วน B: Coding Audit (ความถูกต้องการให้รหัส ICD-10 / ICD-9-CM) --}}
@php
    $codeTypes = ['pdx' => 'PDX', 'sdx' => 'SDX', 'proc' => 'Proc (ICD-9)'];
    $codeResults = \App\Models\MraAuditCode::RESULT_LABELS;
    $codeRows = old('codes', $codes->all());
@endphp
<div class="card mra-card p-3 mb-3">
    <div class="mb-2">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
            <h6 class="fw-bold mb-0"><i class="fa-solid fa-barcode text-info me-1"></i>ส่วน B — Coding Audit (ความถูกต้องการให้รหัสโรค/หัตถการ)</h6>
            <div class="d-flex flex-wrap gap-1">
                @if (!empty($aiAvail['available']))
                    <button type="button" class="btn btn-sm btn-outline-primary btn-ai-assist" data-section="CODING"><i class="fa-solid fa-wand-magic-sparkles me-1"></i>AI ช่วยตรวจรหัส</button>
                @endif
                <button type="button" class="btn btn-sm btn-outline-success" id="btnCodingAllCorrect"><i class="fa-solid fa-check-double me-1"></i>ถูกต้องทั้งหมด</button>
                <button type="button" class="btn btn-sm btn-outline-info" id="btnAddCode"><i class="fa-solid fa-plus me-1"></i>เพิ่มรหัส</button>
            </div>
        </div>
        <small class="text-muted">ตรวจรหัสเดิมจาก HOSxP ทีละรหัส · รหัสที่ควรมีแต่ไม่ได้ลง ให้เพิ่มแถวแล้วเลือก "ขาด (Under)" · ร้อยละ = ถูกต้อง / ทุกแถว</small>
    </div>
    @if (!empty($isPostCreate) && ($preCodes ?? collect())->isNotEmpty())
        <div class="bg-light rounded-3 px-3 py-2 mb-2 small border">
            <div class="fw-semibold text-muted mb-1"><i class="fa-solid fa-clock-rotate-left me-1"></i>ผลตรวจรหัสตอน Pre-Audit (เทียบกับรหัสล่าสุดในตารางด้านล่าง):</div>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($preCodes as $pc)
                    <span class="badge {{ $pc->result === 'correct' ? 'bg-success-subtle text-success-emphasis' : 'bg-warning text-dark' }} border">
                        {{ strtoupper($pc->code_type) }} {{ $pc->original_code ?: '-' }}
                        @if ($pc->expected_code) → {{ $pc->expected_code }} @endif
                        ({{ $codeResults[$pc->result] ?? $pc->result }})
                    </span>
                @endforeach
            </div>
        </div>
    @endif
    <div class="table-responsive"><table class="table table-sm align-middle mb-2" style="min-width:720px">
        <thead class="small text-muted"><tr>
            <th style="width:130px">ประเภท</th><th style="width:130px">รหัสเดิม</th><th style="width:150px">ผล</th>
            <th style="width:130px">รหัสที่ควรเป็น</th><th>หมายเหตุ</th><th style="width:40px"></th>
        </tr></thead>
        <tbody id="codingBody">
        @foreach ($codeRows as $i => $row)
            @include('smartdata.mra.ipd.partials._coding_row', ['i' => $i, 'row' => $row])
        @endforeach
        </tbody>
    </table></div>
    <div class="row g-2 align-items-center">
        <div class="col-auto small text-muted">AdjRW เดิม: <strong>{{ $case->adjrw !== null ? number_format((float) $case->adjrw, 4) : '-' }}</strong></div>
        <div class="col-auto"><label class="small">AdjRW หลังแก้ (ถ้าประเมินได้)</label></div>
        <div class="col-auto">
            <input type="number" step="0.0001" min="0" name="adjrw_after" class="form-control form-control-sm" style="width:130px"
                value="{{ old('adjrw_after', $audit->adjrw_after ?? '') }}">
        </div>
    </div>
    <div id="aiMissingCodesBox" class="mt-2 d-none"></div>
</div>

<template id="codeRowTpl">
    @include('smartdata.mra.ipd.partials._coding_row', ['i' => '__I__', 'row' => ['code_type' => 'sdx', 'original_code' => '', 'expected_code' => '', 'result' => 'under', 'remark' => '']])
</template>
