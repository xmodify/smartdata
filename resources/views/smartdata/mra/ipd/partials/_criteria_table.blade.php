{{-- ส่วน A: ความสมบูรณ์การบันทึก (12 เรื่อง × 9 ข้อ) --}}
@php
    $resultOpts = ['pass' => ['✓ ผ่าน', 'success'], 'fail' => ['✗ ไม่ผ่าน', 'danger'], 'missing' => ['ไม่มี', 'warning'], 'na' => ['NA', 'secondary']];
@endphp
<div class="card mra-card mb-3">
    <div class="p-3 pb-2">
        <h6 class="fw-bold mb-0"><i class="fa-solid fa-list-check text-primary me-1"></i>ส่วน A — ความสมบูรณ์การบันทึกเวชระเบียน (MRA)</h6>
        <small class="text-muted">ผ่าน = 1 คะแนน, ไม่ผ่าน/ไม่มี = 0, NA = ไม่นำมาคิด · เรื่องที่มีป้าย <span class="badge bg-danger">บังคับ</span> ห้าม NA ทั้งเรื่อง</small>
    </div>
    <div class="accordion accordion-flush" id="critAccordion">
        @foreach ($sections as $code => $items)
            @php $first = $items->first(); @endphp
            <div class="accordion-item section-block" data-name="{{ $first->section_name }}" data-required="{{ $first->is_required_all ? 1 : 0 }}">
                <h2 class="accordion-header">
                    <div class="accordion-button collapsed section-head py-2" data-bs-toggle="collapse" data-bs-target="#sec-{{ $code }}">
                        <span class="me-2 text-muted">{{ $first->section_order }}.</span>
                        <span class="fw-semibold">{{ $first->section_name }}</span>
                        @if ($first->is_required_all)
                            <span class="badge bg-danger ms-2">บังคับ</span>
                        @endif
                        <span class="ms-auto me-3 d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-outline-success btn-section-all" data-value="pass">ผ่านทั้งเรื่อง</button>
                            @unless ($first->is_required_all)
                                <button type="button" class="btn btn-sm btn-outline-secondary btn-section-all" data-value="na">NA ทั้งเรื่อง</button>
                            @endunless
                            <span class="badge bg-light text-dark sec-score">-</span>
                        </span>
                    </div>
                </h2>
                <div id="sec-{{ $code }}" class="accordion-collapse collapse">
                    <div class="table-responsive"><table class="table table-sm crit-table mb-0">
                        <tbody>
                        @foreach ($items as $c)
                            @php
                                $old = old("results.{$c->id}.result", optional($existing->get($c->id))->result);
                                $oldRemark = old("results.{$c->id}.remark", optional($existing->get($c->id))->remark);
                            @endphp
                            <tr class="crit-row" data-label="{{ $c->item_no }}. {{ $c->item_label }}">
                                <td style="width:40px" class="text-muted text-center">{{ $c->item_no }}</td>
                                <td>{{ $c->item_label }}</td>
                                <td style="width:290px">
                                    <div class="btn-group" role="group">
                                        @foreach ($resultOpts as $val => [$label, $color])
                                            <input type="radio" class="btn-check" name="results[{{ $c->id }}][result]" id="r{{ $c->id }}{{ $val }}" value="{{ $val }}" @checked($old === $val)>
                                            <label class="btn btn-outline-{{ $color }}" for="r{{ $c->id }}{{ $val }}">{{ $label }}</label>
                                        @endforeach
                                    </div>
                                </td>
                                <td style="width:200px">
                                    <input type="text" name="results[{{ $c->id }}][remark]" value="{{ $oldRemark }}" class="form-control form-control-sm" placeholder="หมายเหตุ">
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table></div>
                </div>
            </div>
        @endforeach
    </div>
</div>
