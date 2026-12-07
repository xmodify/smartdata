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
            @php $list = $byTeam->get($team->code, collect()); @endphp
            <div class="col-sm-6 col-lg-4">
                <a href="{{ route('kpi.team', [$team->code, 'year' => $year]) }}" class="kpi-card d-block h-100 text-decoration-none text-dark">
                    <div class="fs-5 fw-bold">{{ $team->name }}</div>
                    <div class="small text-muted mb-2">{{ $team->full_name }}</div>
                    @if($list->isEmpty())
                        <span class="kpi-badge kpi-na">ยังไม่มีตัวชี้วัด</span>
                    @else
                        <span class="kpi-badge kpi-ok">ผ่าน {{ $list->where('kpi_status', 'ok')->count() }}</span>
                        <span class="kpi-badge kpi-no">ไม่ผ่าน {{ $list->where('kpi_status', 'no')->count() }}</span>
                        <span class="kpi-badge kpi-wait">ค้าง {{ $list->where('kpi_status', 'wait')->count() }}</span>
                        <div class="small text-muted mt-1">ทั้งหมด {{ $list->count() }} ตัว</div>
                    @endif
                </a>
            </div>
        @empty
            <div class="col-12"><div class="kpi-card">ยังไม่มีทีมนำ เพิ่มได้ที่เมนูตั้งค่า</div></div>
        @endforelse
    </div>
</div>
@endsection
