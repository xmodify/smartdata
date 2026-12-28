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
            $strategicCount = $items->where('kpi_is_strategic', true)->count();
            $focusCount = $items->where('kpi_is_focus', true)->count();
            $groupBy = ($strategicCount > 0 && request('group') === 'strategy') ? 'strategy' : 'category';
        @endphp
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if($strategicCount > 0)
                    <button type="button" class="btn btn-sm rounded-pill px-3 kpi-pill-active" data-kpi-scope="all">ทั้งหมด ({{ $items->count() }})</button>
                    <button type="button" class="btn btn-sm rounded-pill px-3 btn-outline-secondary bg-white text-dark" data-kpi-scope="strategic">
                        <i class="fas fa-compass me-1 text-primary"></i>เชื่อมยุทธศาสตร์ ({{ $strategicCount }})
                    </button>
                    @if($focusCount > 0)
                        <button type="button" class="btn btn-sm rounded-pill px-3 btn-outline-secondary bg-white text-dark" data-kpi-scope="focus">
                            ★ เข็มมุ่ง ({{ $focusCount }})
                        </button>
                    @endif
                @endif
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="input-group input-group-sm" style="width: 260px; max-width: 100%;">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                    <input type="search" class="form-control border-start-0 ps-0" id="kpiQuickSearch" placeholder="ค้นหาชื่อตัวชี้วัด / รหัส SP..." aria-label="ค้นหาตัวชี้วัด">
                </div>
                @if($strategicCount > 0)
                    @php
                        // สร้าง URL จาก route() แทน request()->fullUrlWithQuery() เพื่อรักษา prefix ย่อย (เช่น /smartdata) หลัง reverse proxy
                        $kpiRoute = request()->route();
                        $kpiGroupUrl = function (?string $group) use ($kpiRoute): string {
                            $params = array_filter(
                                array_merge(request()->query(), ['group' => $group]),
                                fn ($v) => $v !== null && $v !== ''
                            );
                            $base = $kpiRoute && $kpiRoute->getName()
                                ? route($kpiRoute->getName(), $kpiRoute->parameters())
                                : url(request()->path());
                            return $base . ($params ? '?' . http_build_query($params) : '');
                        };
                    @endphp
                    <div class="btn-group btn-group-sm" role="group" aria-label="จัดกลุ่มตัวชี้วัด">
                        <a href="{{ $kpiGroupUrl(null) }}" class="btn {{ $groupBy === 'category' ? 'btn-primary' : 'btn-outline-secondary bg-white text-dark' }}">
                            <i class="fas fa-tags me-1"></i>ตามหมวด
                        </a>
                        <a href="{{ $kpiGroupUrl('strategy') }}" class="btn {{ $groupBy === 'strategy' ? 'btn-primary' : 'btn-outline-secondary bg-white text-dark' }}">
                            <i class="fas fa-compass me-1"></i>ตามยุทธศาสตร์
                        </a>
                    </div>
                @endif
            </div>
        </div>
        <div class="kpi-card text-center text-muted small d-none" id="kpiSearchEmpty">ไม่พบตัวชี้วัดที่ตรงกับคำค้นหาหรือเงื่อนไขที่เลือก</div>

        @php
            if ($groupBy === 'strategy') {
                $stratMap = [];
                $regular = collect();
                foreach ($items as $it) {
                    $badges = $it->kpi_strategy_badges ?? [];
                    if (empty($badges)) {
                        $regular->push($it);
                        continue;
                    }
                    $sb = $badges[0];
                    $key = $sb['strategy_code'] ?: 'OTHER';
                    $stratMap[$key] ??= [
                        'name' => $sb['strategy_code'] . ' ' . $sb['strategy_name'],
                        'color' => $sb['strategy_color'],
                        'list' => collect(),
                    ];
                    $stratMap[$key]['list']->push($it);
                }
                ksort($stratMap);
                $groups = collect(array_values($stratMap));
                if ($regular->isNotEmpty()) {
                    $groups->push(['name' => 'ตัวชี้วัดงานประจำทั่วไป (ไม่ได้ผูกแผนยุทธศาสตร์)', 'color' => null, 'list' => $regular]);
                }
            } else {
                $known = $categories->pluck('code');
                $groups = $categories->map(fn ($c) => ['name' => $c->name, 'color' => null, 'list' => $items->where('category_code', $c->code)])
                    ->push(['name' => 'ไม่จัดหมวด', 'color' => null, 'list' => $items->whereNotIn('category_code', $known)])
                    ->filter(fn ($g) => $g['list']->isNotEmpty())
                    ->values();
            }
        @endphp
        @foreach($groups as $group)
            @php $bad = $group['list']->where('kpi_status', 'no')->count(); @endphp
            <details class="kpi-card kpi-group" @if(!empty($group['color'])) style="border-left: 4px solid {{ $group['color'] }};" @endif @if($bad || $groups->count() === 1 || $groupBy === 'strategy') open @endif>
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

@push('scripts')
<script>
    (() => {
        const scopeBtns = [...document.querySelectorAll('[data-kpi-scope]')];
        scopeBtns.forEach(btn => btn.addEventListener('click', () => {
            window.kpiFilterState.scope = btn.dataset.kpiScope;
            scopeBtns.forEach(b => {
                const on = b === btn;
                b.classList.toggle('kpi-pill-active', on);
                b.classList.toggle('btn-outline-secondary', !on);
                b.classList.toggle('bg-white', !on);
                b.classList.toggle('text-dark', !on);
            });
            window.kpiApplyFilters?.();
        }));

        const searchEl = document.getElementById('kpiQuickSearch');
        searchEl?.addEventListener('input', () => {
            window.kpiFilterState.q = searchEl.value;
            window.kpiApplyFilters?.();
        });
    })();
</script>
@endpush
