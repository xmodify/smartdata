@extends('layouts.app')

@section('title', $item->template->name . ' - Smart KPI')

@push('styles')
    @include('smartdata.kpi.partials._styles')
@endpush

@section('topbar_actions')
    <a href="{{ url()->previous() === url()->current() ? route('kpi.mine') : url()->previous() }}" class="btn btn-light btn-sm fw-bold shadow-sm" style="border-radius: 10px; padding: 5px 15px;">
        <i class="fas fa-chevron-left me-1"></i> ย้อนกลับ
    </a>
@endsection

@section('content')
@php
    use App\Services\Kpi\KpiService as K;
    $t = $item->template;
    $isRatio = K::isRatio($t->multiplier);
    $target = $item->target_op ? (float) $item->target_value : null;
    $vals = $item->kpi_history->pluck('value')->filter(fn ($v) => $v !== null);
    if ($target !== null) $vals = $vals->push($target);
    $minVal = $vals->isNotEmpty() ? min(0.0, (float) $vals->min()) : 0.0;
    $maxVal = $vals->isNotEmpty() ? max(0.0, (float) $vals->max()) * 1.15 : 1.0;
    if ($minVal < 0) $minVal *= 1.15;
    $span = max(0.0001, $maxVal - $minVal);
    $toPct = fn ($v) => max(0, min(100, ($v - $minVal) / $span * 100));
    $marks = ['ok' => ['✓', 'ผ่าน'], 'no' => ['✕', 'ไม่ผ่าน'], 'na' => ['', 'ไม่ประเมิน']];
    $badges = $item->kpi_strategy_badges ?? [];
@endphp
<div class="container-fluid py-3">
    @include('smartdata.kpi.partials._header', ['title' => $t->name, 'icon' => 'fa-chart-column', 'years' => null,
        'subtitle' => $ownerName . ' · ปีงบ ' . $item->budget_year . ' · เป้า ' . K::targetText($item->target_op, $item->target_value, $t->multiplier, $t->unit_label, $t->scale_labels) . ' · ' . (K::FREQUENCIES[$t->frequency] ?? '') . ' · สถานะ: ' . K::statusLabel($item->kpi_status, (bool) $item->kpi_no_case)])

    @if(!empty($badges))
        <div class="kpi-card py-2 px-3 small" style="background:#f0fdfa; border:1px solid #99f6e4;">
            @foreach($badges as $sb)
                <div class="d-flex flex-wrap align-items-center gap-1 {{ !$loop->first ? 'mt-1 pt-1 border-top' : '' }}">
                    <span class="kpi-sp-chip" style="background:{{ $sb['strategy_color'] }}">{{ $sb['sp_code'] ?: $sb['strategy_code'] }}</span>
                    @if($sb['is_focus'])<span class="kpi-focus-chip">★ เข็มมุ่ง {{ $item->budget_year }}</span>@endif
                    <span class="text-muted">{{ $sb['mission_code'] }} › {{ $sb['strategy_code'] }} {{ $sb['strategy_name'] }} › <b>{{ $sb['tactic_code'] }} {{ $sb['tactic_name'] }}</b></span>
                </div>
            @endforeach
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="kpi-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <b>ผลย้อนหลัง</b>
            <div class="d-flex flex-wrap align-items-center gap-3 small">
                <span class="text-muted">
                    <i class="kpi-key" style="background:#16a34a"></i>✓ ผ่าน
                    <i class="kpi-key ms-2" style="background:#dc2626"></i>✕ ไม่ผ่าน
                    @if($target !== null)<span class="kpi-key-line ms-2"></span>เป้า @endif
                </span>
                <span>{{ K::cumulativeLabel($t->multiplier, $t->aggregation ?? 'auto') }} <b class="fs-6">{{ K::formatValue($cumulative, $t->multiplier, false, $t->unit_label, $t->scale_labels) }}</b></span>
            </div>
        </div>
        @if($item->kpi_history->isEmpty())
            <div class="text-muted mt-2">ยังไม่มีผลที่ยืนยัน</div>
        @else
            <div class="kpi-chart-scroll">
                <div class="kpi-chart">
                    @if($target !== null)
                        <div class="kpi-target" style="bottom: {{ $toPct($target) }}%"></div>
                    @endif
                    @foreach($item->kpi_history as $r)
                        @php
                            $s = K::judge($r->target_op, $r->target_value, $r->value);
                            $height = $r->value !== null ? $toPct($r->value) : 0;
                        @endphp
                        <div class="kpi-col" tabindex="0" data-tip="{{ K::periodLabel($r->period, $t->frequency) }}: {{ K::formatValue($r->value, $t->multiplier, $r->no_case, $t->unit_label, $t->scale_labels) }} {{ $r->no_case ? '' : ($marks[$s][1] ?? '') }}">
                            <span class="kpi-mark" style="bottom: {{ $height }}%">{{ $r->value === null ? 'ไม่มีเคส' : K::formatValue($r->value, $t->multiplier, false, $t->unit_label, $t->scale_labels) }}</span>
                            @if($r->value !== null)<i class="kpi-bar kpi-bar-{{ $s }}" style="height: {{ $height }}%"></i>@endif
                        </div>
                    @endforeach
                </div>
                <div class="kpi-axis">
                    @foreach($item->kpi_history as $r)
                        <span>{{ K::periodLabel($r->period, $t->frequency) }}</span>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <div class="kpi-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <b>รายรอบ ปีงบ {{ $item->budget_year }}</b>
            @if($canEntry && count($periods))
                <button type="button" class="btn btn-sm btn-primary kpi-open-entry" data-url="{{ route('kpi.show', [$item, 'modal' => 'entry']) }}">
                    <i class="fas fa-table me-1"></i>กรอกแบบตารางทั้งปี
                </button>
            @endif
        </div>
        @forelse($periods as $period)
            @php
                $key = $period->format('Y-m-d');
                $r = $results->get($key);
                $editable = $canEntry && (!$r || $canManage);
            @endphp
            <div class="border-top py-2">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                    <span>
                        <b>{{ K::periodLabel($period, $t->frequency) }}</b>
                        @if($r)
                            · {{ K::formatValue($r->value, $t->multiplier, $r->no_case, $t->unit_label, $t->scale_labels) }}
                            @if(!$r->no_case && $isRatio)<span class="text-muted">({{ K::number($r->a_value) }}/{{ K::number($r->b_value) }})</span>@endif
                            @php $s = K::judge($r->target_op, $r->target_value, $r->value); @endphp
                            <span class="kpi-badge kpi-{{ $s }}">{{ K::statusLabel($s, (bool) $r->no_case) }}</span>
                        @else
                            <span class="text-muted">· ยังไม่ส่ง</span>
                        @endif
                    </span>
                    <span class="d-flex gap-2">
                        @if($editable)
                            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#entry-{{ $key }}">
                                <i class="fas fa-pen me-1"></i>{{ $r ? 'แก้ไข' : 'กรอกผล' }}
                            </button>
                        @endif
                        @if($r && $canManage)
                            @include('smartdata.kpi.partials._cancel_button', ['result' => $r, 'text' => 'ยกเลิกผล'])
                        @endif
                    </span>
                </div>
                @if($r)
                    <div class="small text-muted">
                        ที่มา: {{ $r->source_note ?: '-' }}
                        @if($r->data_as_of) · ข้อมูล ณ {{ DateThai($r->data_as_of->format('Y-m-d')) }} @endif
                        · ยืนยันโดย {{ $r->confirmer?->name ?? '-' }} {{ DateThai($r->confirmed_at) }}
                    </div>
                    @if($r->analysis)<div class="small mt-1"><b>สาเหตุ/แนวทาง:</b> {!! nl2br(e($r->analysis)) !!}</div>@endif
                @endif
                @if($editable)
                    <div class="collapse kpi-collapse" id="entry-{{ $key }}">
                        <form method="POST" action="{{ route('kpi.results.store', $item) }}" class="kpi-entry mt-2">
                            @csrf
                            <input type="hidden" name="period" value="{{ $key }}">
                            @include('smartdata.kpi.partials._entry_fields', ['item' => $item, 'result' => $r])
                            @if($r)
                                <input type="text" name="reason" class="form-control mb-2" placeholder="เหตุผลที่แก้ไข (จำเป็น)" required maxlength="500">
                            @endif
                            <div class="text-end"><button class="btn btn-primary btn-sm px-3">ยืนยัน</button></div>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <div class="text-muted mt-1">ยังไม่มีรอบที่จบ — กรอกผลได้เมื่อรอบแรกจบแล้ว</div>
        @endforelse
    </div>

    <details class="kpi-card">
        <summary>นิยามตัวชี้วัด</summary>
        <dl class="row mt-2 mb-0">
            @foreach([
                'ความหมาย' => $t->definition,
                'ตัวตั้ง (A)' => $t->numerator,
                'ตัวหาร (B)' => $isRatio ? $t->denominator : null,
                'วิธีคิด' => (K::MULTIPLIERS[$t->multiplier] ?? '') . ($t->unit_label ? ' (' . $t->unit_label . ')' : ''),
                'การสรุปสะสม' => K::AGGREGATIONS[$t->aggregation ?: 'auto'] ?? null,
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
        <details class="kpi-card">
            <summary>ประวัติการแก้ไข ({{ $logs->count() }})</summary>
            @foreach($logs as $log)
                @php $old = json_decode($log->old_data, true); @endphp
                <div class="small border-top py-1">
                    {{ DateThai($log->created_at) }} · {{ $log->user_name }}
                    · {{ $log->action === 'cancel' ? 'ยกเลิกผล' : 'แก้ไข' }}รอบ {{ K::periodLabel(\Illuminate\Support\Carbon::parse($old['period']), $t->frequency) }}
                    · ค่าเดิม {{ K::formatValue(isset($old['value']) ? (float) $old['value'] : null, $t->multiplier, !empty($old['no_case'])) }} · {{ $log->reason }}
                </div>
            @endforeach
        </details>
    @endif

    @include('smartdata.kpi.partials._entry_host')
</div>
@endsection
