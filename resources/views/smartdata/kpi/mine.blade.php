@extends('layouts.app')

@section('title', 'งานของฉัน - Smart KPI')

@push('styles')
    @include('smartdata.kpi.partials._styles')
@endpush

@section('content')
@php use App\Services\Kpi\KpiService as K; @endphp
<div class="container-fluid py-3">
    @include('smartdata.kpi.partials._header', ['title' => 'งานของฉัน', 'icon' => 'fa-clipboard-check', 'subtitle' => 'ค้างส่ง ' . $pending->count() . ' รายการ · กำหนดส่งภายในวันที่ ' . K::DUE_DAY . ' หลังจบรอบ', 'years' => null])

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    @forelse($pending as $row)
        @php
            $item = $row['item'];
            $t = $item->template;
            $deadline = K::deadline($row['period'], $t->frequency);
        @endphp
        <form method="POST" action="{{ route('kpi.results.store', $item) }}" class="kpi-card kpi-entry">
            @csrf
            <input type="hidden" name="period" value="{{ $row['period']->format('Y-m-d') }}">
            <div class="d-flex flex-wrap justify-content-between gap-2">
                <div>
                    @if(!empty($item->kpi_strategy_badges))
                        <div class="d-flex flex-wrap gap-1 mb-1">
                            @foreach($item->kpi_strategy_badges as $sb)
                                <span class="kpi-sp-chip" style="background:{{ $sb['strategy_color'] }}">{{ $sb['sp_code'] ?: $sb['strategy_code'] }}</span>
                                @if($sb['is_focus'])<span class="kpi-focus-chip">★ เข็มมุ่ง {{ $item->budget_year }}</span>@endif
                                <span class="badge text-bg-light border fw-normal text-muted">{{ $sb['strategy_code'] }} · {{ $sb['tactic_code'] }} {{ $sb['tactic_name'] }}</span>
                            @endforeach
                        </div>
                    @endif
                    <b>{{ $t->name }}</b>
                    <div class="small text-muted">
                        {{ K::periodLabel($row['period'], $t->frequency) }} · เป้า {{ K::targetText($item->target_op, $item->target_value, $t->multiplier, $t->unit_label, $t->scale_labels) }}
                    </div>
                </div>
                <div class="small {{ $deadline->lt(today()) ? 'text-danger fw-bold' : 'text-muted' }}">
                    {{ $deadline->lt(today()) ? 'เกินกำหนด' : 'ส่งภายใน' }} {{ DateThai($deadline->format('Y-m-d')) }}
                </div>
            </div>
            @include('smartdata.kpi.partials._entry_fields', ['item' => $item, 'result' => null])
            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('kpi.show', $item) }}" class="btn btn-link btn-sm kpi-open-result">ดูนิยาม</a>
                <button type="button" class="btn btn-outline-primary btn-sm kpi-open-entry" data-url="{{ route('kpi.show', [$item, 'modal' => 'entry']) }}">
                    <i class="fas fa-table me-1"></i>ตารางทั้งปี
                </button>
                <button class="btn btn-primary btn-sm px-3">ยืนยัน</button>
            </div>
        </form>
    @empty
        <div class="kpi-card">
            @if($items->isEmpty())
                ยังไม่มีตัวชี้วัดที่คุณรับผิดชอบ — ดูผลของหน่วยงานได้ที่ <a href="{{ route('kpi.unit') }}">KPI หน่วยงาน</a>
            @else
                ✓ ส่งครบแล้ว ไม่มีรายการค้าง
            @endif
        </div>
    @endforelse

    @if($items->isNotEmpty())
        <details class="kpi-card">
            <summary>ตัวชี้วัดที่ฉันรับผิดชอบทั้งหมด ({{ $items->count() }})</summary>
            @include('smartdata.kpi.partials._list', ['list' => $items])
        </details>
    @endif

    @include('smartdata.kpi.partials._modal_host')
</div>
@endsection
