@extends('layouts.app')

@section('title', 'KPI ทีมนำ - Smart KPI')

@push('styles')
    @include('smartdata.kpi.partials._styles')
@endpush

@section('content')
<div class="container-fluid py-3">
    @include('smartdata.kpi.partials._header', ['title' => 'KPI ทีมนำ', 'icon' => 'fa-users', 'subtitle' => 'เลือกทีม'])

    <div class="row g-3">
        @forelse($teams as $team)
            @php
                $list = $byTeam->get($team->code, collect());
                $stratList = $list->where('kpi_is_strategic', true);
                $focusCount = $list->where('kpi_is_focus', true)->count();
                $stratChips = $stratList
                    ->flatMap(fn ($i) => $i->kpi_strategy_badges ?? [])
                    ->unique('strategy_code')
                    ->values();
            @endphp
            <div class="col-sm-6 col-lg-4">
                <a href="{{ route('kpi.team', [$team->code, 'year' => $year]) }}" class="kpi-card d-block h-100 text-decoration-none text-dark">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div class="fs-5 fw-bold">{{ $team->name }}</div>
                        @if($stratList->isNotEmpty())
                            <div class="d-flex flex-wrap gap-1 justify-content-end">
                                @foreach($stratChips as $sc)
                                    <span class="kpi-sp-chip" style="background:{{ $sc['strategy_color'] }}">{{ $sc['strategy_code'] }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <div class="small text-muted mb-2">{{ $team->full_name }}</div>
                    @if($list->isEmpty())
                        <span class="kpi-badge kpi-na">ยังไม่มีตัวชี้วัด</span>
                    @else
                        <div class="d-flex flex-wrap gap-1">
                            <span class="kpi-badge kpi-ok">ผ่าน {{ $list->where('kpi_status', 'ok')->count() }}</span>
                            <span class="kpi-badge kpi-no">ไม่ผ่าน {{ $list->where('kpi_status', 'no')->count() }}</span>
                            <span class="kpi-badge kpi-wait">ค้าง {{ $list->where('kpi_status', 'wait')->count() }}</span>
                        </div>
                        <div class="small text-muted mt-2 d-flex flex-wrap justify-content-between align-items-center gap-1">
                            <span>ทั้งหมด <b>{{ $list->count() }}</b> ตัว</span>
                            @if($stratList->isNotEmpty())
                                <span class="text-primary fw-semibold">
                                    <i class="fas fa-compass me-1"></i>เชื่อมยุทธศาสตร์ {{ $stratList->count() }} ตัว
                                    @if($focusCount > 0)<span class="kpi-focus-chip ms-1">★ {{ $focusCount }}</span>@endif
                                </span>
                            @endif
                        </div>
                    @endif
                </a>
            </div>
        @empty
            <div class="col-12"><div class="kpi-card">ยังไม่มีทีมนำ เพิ่มได้ที่เมนูตั้งค่า</div></div>
        @endforelse
    </div>
</div>
@endsection
