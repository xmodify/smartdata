@extends('layouts.app')

@section('title', 'KPI องค์กร - Smart KPI')

@push('styles')
    @include('smartdata.kpi.partials._styles')
@endpush

@section('content')
<div class="container-fluid py-3">
    @include('smartdata.kpi.partials._header', ['title' => 'KPI องค์กร', 'icon' => 'fa-hospital', 'subtitle' => 'ทั้งหมด ' . $items->count() . ' ตัว · กดกล่องสถานะเพื่อกรอง'])

    @if($items->isEmpty())
        <div class="kpi-card">
            ยังไม่มีตัวชี้วัดองค์กรในปีงบนี้
            @if(auth()->user()->canModule('kpi.settings', 'create'))
                <div class="mt-2">
                    <a href="{{ route('kpi.settings', ['year' => $year, 'level' => 'org', 'add' => 1]) }}" class="btn btn-sm btn-primary"><i class="fas fa-plus me-1"></i>เพิ่มตัวชี้วัดองค์กร</a>
                </div>
            @endif
        </div>
    @elseif(request('view') === 'table')
        @include('smartdata.kpi.partials._view_switch', ['isTable' => true])
        @include('smartdata.kpi.partials._matrix', ['showOwner' => true, 'exportTitle' => 'KPI องค์กร'])
    @else
        @include('smartdata.kpi.partials._view_switch', ['isTable' => false])
        @include('smartdata.kpi.partials._summary')

        @php $watch = $items->filter(fn ($i) => $i->kpi_status === 'no' || $i->kpi_streak >= 3)->sortByDesc('kpi_streak'); @endphp
        <div class="kpi-card kpi-watch-card">
            <b>ต้องติดตาม</b>
            @if($watch->isEmpty())
                <div class="text-muted mt-1">ไม่มีตัวชี้วัดที่ไม่ผ่านเกณฑ์</div>
            @else
                @include('smartdata.kpi.partials._list', ['list' => $watch])
            @endif
        </div>

        <details class="kpi-card kpi-group">
            <summary>ดูตัวชี้วัดองค์กรทั้งหมด</summary>
            @include('smartdata.kpi.partials._list', ['list' => $items])
        </details>
    @endif

    @include('smartdata.kpi.partials._modal_host')
</div>
@endsection
