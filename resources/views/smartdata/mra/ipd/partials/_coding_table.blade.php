{{-- ส่วน B: Coding Audit (ความถูกต้องการให้รหัส ICD-10 / ICD-9-CM) --}}
@php
    $codeTypes = ['pdx' => 'PDX', 'sdx' => 'SDX', 'proc' => 'Proc (ICD-9)'];
    $codeResults = \App\Models\MraAuditCode::RESULT_LABELS;
    $codeRows = old('codes', $codes->all());
@endphp
<div class="card mra-card p-3 mb-3">
    <div class="d-flex justify-content-between align-items-start mb-2">
        <div>
            <h6 class="fw-bold mb-0"><i class="fa-solid fa-barcode text-info me-1"></i>ส่วน B — Coding Audit (ความถูกต้องการให้รหัสโรค/หัตถการ)</h6>
            <small class="text-muted">ตรวจรหัสเดิมจาก HOSxP ทีละรหัส · รหัสที่ควรมีแต่ไม่ได้ลง ให้เพิ่มแถวแล้วเลือก "ขาด (Under)" · ร้อยละ = ถูกต้อง / ทุกแถว</small>
        </div>
        <button type="button" class="btn btn-sm btn-outline-info" id="btnAddCode"><i class="fa-solid fa-plus me-1"></i>เพิ่มรหัส</button>
    </div>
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
        <div class="col-auto small text-muted">AdjRW เดิม: <strong>{{ $case->adjrw ?? '-' }}</strong></div>
        <div class="col-auto"><label class="small">AdjRW หลังแก้ (ถ้าประเมินได้)</label></div>
        <div class="col-auto">
            <input type="number" step="0.0001" min="0" name="adjrw_after" class="form-control form-control-sm" style="width:130px"
                value="{{ old('adjrw_after', $audit->adjrw_after ?? '') }}">
        </div>
    </div>
</div>

<template id="codeRowTpl">
    @include('smartdata.mra.ipd.partials._coding_row', ['i' => '__I__', 'row' => ['code_type' => 'sdx', 'original_code' => '', 'expected_code' => '', 'result' => 'under', 'remark' => '']])
</template>
