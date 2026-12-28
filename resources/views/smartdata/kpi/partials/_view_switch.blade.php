{{-- สลับมุมมองของหน้าติดตาม: รายการ / ตารางรายเดือน --}}
@php
    // สร้าง URL จาก route() แทน request()->fullUrlWithQuery() เพื่อรักษา prefix ย่อย (เช่น /smartdata) หลัง reverse proxy
    $kpiViewRoute = request()->route();
    $kpiViewUrl = function (string $view) use ($kpiViewRoute): string {
        $params = array_filter(
            array_merge(request()->query(), ['view' => $view ?: null]),
            fn ($v) => $v !== null && $v !== ''
        );
        $base = $kpiViewRoute && $kpiViewRoute->getName()
            ? route($kpiViewRoute->getName(), $kpiViewRoute->parameters())
            : url(request()->path());
        return $base . ($params ? '?' . http_build_query($params) : '');
    };
@endphp
<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach(['' => ['รายการ', 'fa-list'], 'table' => ['ตารางรายเดือน', 'fa-table']] as $key => [$label, $icon])
        <a href="{{ $kpiViewUrl($key) }}"
           class="btn btn-sm rounded-pill px-3 {{ ($isTable ? 'table' : '') === $key ? 'kpi-pill-active' : 'btn-outline-secondary bg-white text-dark' }}">
            <i class="fas {{ $icon }} me-1"></i>{{ $label }}
        </a>
    @endforeach
</div>
