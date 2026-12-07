@php use App\Services\Kpi\KpiService as K; @endphp
<div class="kpi-row head"><span>ตัวชี้วัด</span><span>เป้า</span><span>ล่าสุด</span><span>สถานะ</span><span>แนวโน้ม</span><span class="text-center">ทำรายการ</span></div>
@foreach($list as $item)
    @php
        $t = $item->template;
        $latest = $item->kpi_latest;
        $max = max(0.000001, (float) $item->kpi_history->max('value'));
        $colors = ['ok' => '#16a34a', 'no' => '#dc2626', 'na' => '#94a3b8'];
    @endphp
    <div class="kpi-row" data-status="{{ $item->kpi_status }}">
        <span>
            <a href="{{ route('kpi.show', $item) }}" class="text-decoration-none text-dark kpi-open-result">{{ $t->name }}</a>
            @if($item->kpi_streak >= 3)
                <small class="text-danger">ไม่ผ่านติดกัน {{ $item->kpi_streak }} รอบ</small>
            @else
                <small>{{ K::FREQUENCIES[$t->frequency] ?? '' }}@if($latest) · {{ K::periodLabel($latest->period, $t->frequency) }}@endif</small>
            @endif
        </span>
        <span class="kpi-hide">{{ K::targetText($item->target_op, $item->target_value, $t->multiplier) }}</span>
        <span>
            <b>{{ $latest ? K::formatValue($latest->value, $t->multiplier, $latest->no_case) : '-' }}</b>
            @if($item->kpi_latest_is_old)<small>รอบก่อน</small>@endif
        </span>
        <span><span class="kpi-badge kpi-{{ $item->kpi_status }}">{{ K::statusLabel($item->kpi_status, (bool) $item->kpi_no_case) }}</span></span>
        <span class="kpi-hide">
            <svg width="78" height="24" role="img" aria-label="แนวโน้ม">
                @foreach($item->kpi_history as $i => $r)
                    @if($r->value !== null)
                        @php $h = $r->value / $max * 20; @endphp
                        <rect x="{{ $i * 13 }}" y="{{ 22 - $h }}" width="9" height="{{ $h + 2 }}" rx="1" fill="{{ $colors[K::judge($r->target_op, $r->target_value, $r->value)] }}"></rect>
                    @endif
                @endforeach
            </svg>
        </span>
        <span class="text-center">@include('smartdata.kpi.partials._item_actions', ['item' => $item, 'full' => false])</span>
    </div>
@endforeach
