@extends('layouts.app')

@section('title', $title . ' - Smart KPI')

@push('styles')
    @include('smartdata.kpi.partials._styles')
@endpush

@section('topbar_actions')
    @if($type === 'team')
        <a href="{{ route('kpi.teams', ['year' => $year]) }}" class="btn btn-light btn-sm fw-bold shadow-sm" style="border-radius: 10px; padding: 5px 15px;">
            <i class="fas fa-chevron-left me-1"></i> ทุกทีม
        </a>
    @endif
@endsection

@section('content')
<div class="container-fluid py-3">
    @include('smartdata.kpi.partials._header', ['title' => $title, 'icon' => $type === 'team' ? 'fa-users' : 'fa-sitemap', 'subtitle' => $subtitle ?: 'กดกล่องสถานะเพื่อกรอง'])

    @if($items->isEmpty())
        <div class="kpi-card">{{ $type === 'unit' && !$units ? 'ยังไม่มีรายชื่อหน่วยงาน เพิ่มหรือดึงจาก Backoffice ได้ที่เมนูตั้งค่า แท็บรายชื่อหน่วยงาน' : 'ยังไม่มีตัวชี้วัดในปีงบนี้ เพิ่มได้ที่เมนูตั้งค่า' }}</div>
    @elseif(request('view') === 'table')
        @include('smartdata.kpi.partials._view_switch', ['isTable' => true])
        @include('smartdata.kpi.partials._matrix', ['exportTitle' => 'KPI ' . $title])
    @else
        @include('smartdata.kpi.partials._view_switch', ['isTable' => false])
        @include('smartdata.kpi.partials._summary')

        @php
            $known = $categories->pluck('code');
            $groups = $categories->map(fn ($c) => ['name' => $c->name, 'list' => $items->where('category_code', $c->code)])
                ->push(['name' => 'ไม่จัดหมวด', 'list' => $items->whereNotIn('category_code', $known)])
                ->filter(fn ($g) => $g['list']->isNotEmpty())
                ->values();
        @endphp
        @foreach($groups as $group)
            @php $bad = $group['list']->where('kpi_status', 'no')->count(); @endphp
            <details class="kpi-card kpi-group" @if($bad || $groups->count() === 1) open @endif>
                <summary>
                    {{ $group['name'] }} <span class="text-muted fw-normal">{{ $group['list']->count() }} ตัว</span>
                    @if($bad)<span class="kpi-badge kpi-no">ไม่ผ่าน {{ $bad }}</span>@endif
                </summary>
                @include('smartdata.kpi.partials._list', ['list' => $group['list']])
            </details>
        @endforeach
    @endif

    @include('smartdata.kpi.partials._modal_host')
</div>
@endsection
