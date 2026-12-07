@php use App\Services\Kpi\KpiService as K; @endphp
<div class="kpi-row head"><span>ตัวชี้วัด</span><span>เป้า</span><span>ล่าสุด</span><span>สถานะ</span><span>แนวโน้ม</span><span class="text-center">ทำรายการ</span></div>
@foreach($list as $item)
    @php
        $t = $item->template;
        $latest = $item->kpi_latest;
        $vals = $item->kpi_history->pluck('value')->filter(fn ($v) => $v !== null);
        $minV = $vals->isNotEmpty() ? min(0.0, (float) $vals->min()) : 0.0;
        $maxV = $vals->isNotEmpty() ? max(0.000001, (float) $vals->max()) : 1.0;
        $span = max(0.000001, $maxV - $minV);
        $colors = ['ok' => '#16a34a', 'no' => '#dc2626', 'na' => '#94a3b8'];
        $badges = $item->kpi_strategy_badges ?? [];
    @endphp
    <div class="kpi-row" data-status="{{ $item->kpi_status }}" data-strategic="{{ !empty($badges) ? 1 : 0 }}" data-focus="{{ !empty($item->kpi_is_focus) ? 1 : 0 }}">
        <span>
            @foreach($badges as $sb)
                <span class="kpi-sp-chip me-1" style="background:{{ $sb['strategy_color'] }}" title="{{ $sb['strategy_name'] }} › {{ $sb['tactic_name'] }}">{{ $sb['sp_code'] ?: $sb['strategy_code'] }}</span>
                @if($sb['is_focus'])<span class="kpi-focus-chip me-1">★ เข็มมุ่ง</span>@endif
            @endforeach
            <a href="{{ route('kpi.show', $item) }}" class="text-decoration-none text-dark kpi-open-result">{{ $t->name }}</a>
            @if($item->kpi_streak >= 3)
                <small class="text-danger">ไม่ผ่านติดกัน {{ $item->kpi_streak }} รอบ</small>
            @else
                <small>{{ K::FREQUENCIES[$t->frequency] ?? '' }}@if($latest) · {{ K::periodLabel($latest->period, $t->frequency) }}@endif</small>
            @endif
        </span>
        <span class="kpi-hide">{{ K::targetText($item->target_op, $item->target_value, $t->multiplier, $t->unit_label, $t->scale_labels) }}</span>
        <span>
            <b>{{ $latest ? K::formatValue($latest->value, $t->multiplier, $latest->no_case, $t->unit_label, $t->scale_labels) : '-' }}</b>
            @if($item->kpi_latest_is_old)<small>รอบก่อน</small>@endif
        </span>
        <span><span class="kpi-badge kpi-{{ $item->kpi_status }}">{{ K::statusLabel($item->kpi_status, (bool) $item->kpi_no_case) }}</span></span>
        <span class="kpi-hide">
            <svg width="78" height="24" role="img" aria-label="แนวโน้ม">
                @foreach($item->kpi_history as $i => $r)
                    @if($r->value !== null)
                        @php $h = max(2, ($r->value - $minV) / $span * 20); @endphp
                        <rect x="{{ $i * 13 }}" y="{{ 22 - $h }}" width="9" height="{{ $h + 1 }}" rx="1" fill="{{ $colors[K::judge($r->target_op, $r->target_value, $r->value)] }}"></rect>
                    @endif
                @endforeach
            </svg>
        </span>
        <span class="text-center">@include('smartdata.kpi.partials._item_actions', ['item' => $item, 'full' => false])</span>
    </div>
@endforeach
