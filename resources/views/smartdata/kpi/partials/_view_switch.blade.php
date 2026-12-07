{{-- สลับมุมมองของหน้าติดตาม: รายการ / ตารางรายเดือน --}}
<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach(['' => ['รายการ', 'fa-list'], 'table' => ['ตารางรายเดือน', 'fa-table']] as $key => [$label, $icon])
        <a href="{{ request()->fullUrlWithQuery(['view' => $key ?: null]) }}"
           class="btn btn-sm rounded-pill px-3 {{ ($isTable ? 'table' : '') === $key ? 'kpi-pill-active' : 'btn-outline-secondary bg-white text-dark' }}">
            <i class="fas {{ $icon }} me-1"></i>{{ $label }}
        </a>
    @endforeach
</div>
