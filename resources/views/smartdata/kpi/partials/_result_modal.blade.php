{{-- เนื้อหา modal "ผลการดำเนินงาน" (ดูผล นิยาม ประวัติ และเปิด modal กรอกผลต่อได้ในหน้าเดียว) --}}
@php
    use App\Services\Kpi\KpiService as K;
    $t = $item->template;
    $allPeriods = K::periods($item->budget_year, $t->frequency);
    $due = array_map(fn ($p) => $p->format('Y-m-d'), K::duePeriods($item->budget_year, $t->frequency));
    $latest = $item->kpi_latest;
    $target = $item->target_op ? (float) $item->target_value : null;
    // แกนเดียว เริ่มจาก 0 เผื่อหัวกราฟสำหรับตัวเลข
    $max = max((float) $results->max('value'), (float) $target) * 1.2 ?: 1;
    $marks = ['ok' => ['✓', 'ผ่าน'], 'no' => ['✕', 'ไม่ผ่าน'], 'na' => ['', 'ไม่ประเมิน']];
@endphp
<div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
    <div class="modal-header kpi-modal-header border-0 align-items-start">
        <div style="min-width: 0;">
            <h5 class="modal-title fw-bold">{{ $t->name }}</h5>
            <div class="small opacity-75">{{ $ownerName }} · ปีงบ {{ $item->budget_year }} · {{ K::FREQUENCIES[$t->frequency] ?? '' }}</div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="ปิด"></button>
    </div>

    <div class="modal-body p-3 p-md-4">
        <div class="kpi-tiles">
            <div><small>เป้าหมาย</small><b>{{ K::targetText($item->target_op, $item->target_value, $t->multiplier) }}</b></div>
            <div>
                <small>ผลล่าสุด{{ $latest ? ' (' . K::periodLabel($latest->period, $t->frequency) . ')' : '' }}</small>
                <b>{{ $latest ? K::formatValue($latest->value, $t->multiplier, $latest->no_case) : '-' }}</b>
            </div>
            <div><small>สะสมปีงบ</small><b>{{ K::formatValue($cumulative, $t->multiplier) }}</b></div>
            <div><small>สถานะ</small><span class="kpi-badge kpi-{{ $item->kpi_status }}">{{ K::statusLabel($item->kpi_status, (bool) $item->kpi_no_case) }}</span></div>
        </div>

        <div class="kpi-section">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                <b>แนวโน้มรายรอบ</b>
                <span class="small text-muted">
                    <i class="kpi-key" style="background:#16a34a"></i>✓ ผ่าน
                    <i class="kpi-key ms-2" style="background:#dc2626"></i>✕ ไม่ผ่าน
                    @if($target !== null)<span class="kpi-key-line ms-2"></span>เป้า @endif
                </span>
            </div>
            @if($results->isEmpty())
                <div class="text-muted small text-center py-3">ยังไม่มีผลที่ยืนยันในปีงบนี้</div>
            @else
                <div class="kpi-chart-scroll">
                    <div class="kpi-chart">
                        @if($target !== null)
                            <div class="kpi-target" style="bottom: {{ max(0, min(100, $target / $max * 100)) }}%"></div>
                        @endif
                        @foreach($allPeriods as $period)
                            @php
                                $r = $results->get($period->format('Y-m-d'));
                                $s = $r ? K::judge($r->target_op, $r->target_value, $r->value) : null;
                                $height = $r && $r->value !== null ? max(0, min(100, $r->value / $max * 100)) : 0;
                            @endphp
                            <div class="kpi-col" @if($r) tabindex="0" data-tip="{{ K::periodLabel($period, $t->frequency) }}: {{ K::formatValue($r->value, $t->multiplier, $r->no_case) }} {{ $r->no_case ? '' : ($marks[$s][1] ?? '') }}" @endif>
                                @if($r)
                                    <span class="kpi-mark" style="bottom: {{ $height }}%">{{ $r->value === null ? 'ไม่มีเคส' : $marks[$s][0] }}</span>
                                    @if($r->value !== null)<i class="kpi-bar kpi-bar-{{ $s }}" style="height: {{ $height }}%"></i>@endif
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <div class="kpi-axis">
                        @foreach($allPeriods as $period)
                            <span>{{ K::periodLabel($period, $t->frequency) }}</span>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead><tr><th>รอบ</th><th class="text-end">ผล</th><th class="text-end">ตัวตั้ง/ตัวหาร</th><th>สถานะ</th><th>ยืนยันโดย</th></tr></thead>
                <tbody>
                    @foreach($allPeriods as $period)
                        @php
                            $key = $period->format('Y-m-d');
                            $r = $results->get($key);
                        @endphp
                        @continue(!$r && $period->gt(today()))
                        <tr>
                            <td class="text-nowrap">{{ K::periodLabel($period, $t->frequency) }}</td>
                            @if($r)
                                @php $s = K::judge($r->target_op, $r->target_value, $r->value); @endphp
                                <td class="text-end fw-bold">{{ K::formatValue($r->value, $t->multiplier, $r->no_case) }}</td>
                                <td class="text-end text-muted">{{ !$r->no_case && $t->multiplier ? K::number($r->a_value) . '/' . K::number($r->b_value) : '-' }}</td>
                                <td><span class="kpi-badge kpi-{{ $s }}">{{ $r->no_case ? 'ไม่มีเคส' : trim($marks[$s][0] . ' ' . $marks[$s][1]) }}</span></td>
                                <td class="small">{{ $r->confirmer?->name ?? '-' }}<div class="text-muted">{{ DateThai($r->confirmed_at) }}</div></td>
                            @else
                                <td class="text-end">-</td>
                                <td class="text-end">-</td>
                                <td><span class="kpi-badge kpi-{{ in_array($key, $due, true) ? 'wait' : 'future' }}">{{ in_array($key, $due, true) ? 'ยังไม่ส่ง' : 'ยังไม่จบรอบ' }}</span></td>
                                <td>-</td>
                            @endif
                        </tr>
                        @if($r?->analysis)
                            <tr><td></td><td colspan="4" class="small"><b>สาเหตุ/แนวทาง:</b> {!! nl2br(e($r->analysis)) !!}</td></tr>
                        @endif
                    @endforeach
                    @if($allPeriods[0]->gt(today()))
                        <tr><td colspan="5" class="text-muted">ปีงบนี้ยังไม่เริ่ม</td></tr>
                    @endif
                </tbody>
            </table>
        </div>

        <details class="kpi-section mt-3 mb-0">
            <summary class="fw-bold">นิยามตัวชี้วัด</summary>
            <dl class="row mt-2 mb-0">
                @foreach([
                    'ความหมาย' => $t->definition,
                    'ตัวตั้ง (A)' => $t->numerator,
                    'ตัวหาร (B)' => $t->multiplier ? $t->denominator : null,
                    'วิธีคิด' => K::MULTIPLIERS[$t->multiplier] ?? null,
                    'แหล่งข้อมูล' => $t->source_name,
                    'หมายเหตุ' => $t->note,
                    'หมวด' => $category,
                    'ผู้รับผิดชอบ' => $item->users->pluck('name')->implode(', ') ?: 'ยังไม่กำหนด',
                ] as $label => $text)
                    <dt class="col-sm-3 text-muted fw-normal">{{ $label }}</dt>
                    <dd class="col-sm-9">{{ $text ?: '-' }}</dd>
                @endforeach
            </dl>
        </details>

        @if($logs->isNotEmpty())
            <details class="kpi-section mt-3 mb-0">
                <summary class="fw-bold">ประวัติการแก้ไข ({{ $logs->count() }})</summary>
                <div class="mt-2">
                    @foreach($logs as $log)
                        @php $old = json_decode($log->old_data, true); @endphp
                        <div class="small border-top py-1">
                            {{ DateThai($log->created_at) }} · {{ $log->user_name }}
                            · {{ $log->action === 'cancel' ? 'ยกเลิกผล' : 'แก้ไข' }}รอบ {{ K::periodLabel(\Illuminate\Support\Carbon::parse($old['period']), $t->frequency) }}
                            · ค่าเดิม {{ K::formatValue(isset($old['value']) ? (float) $old['value'] : null, $t->multiplier, !empty($old['no_case'])) }} · {{ $log->reason }}
                        </div>
                    @endforeach
                </div>
            </details>
        @endif
    </div>

    <div class="modal-footer border-0 bg-light">
        <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">ปิด</button>
        @if($canEntry)
            <button type="button" class="btn btn-primary rounded-pill px-4 kpi-open-entry" data-url="{{ route('kpi.show', [$item, 'modal' => 'entry']) }}">
                <i class="fas fa-pen-to-square me-1"></i>กรอกผล
            </button>
        @endif
    </div>
</div>
