@extends('layouts.module')

@section('title', 'SmartData | ศูนย์รวม Dashboard')

@section('content')
<div class="container-fluid px-1 px-md-2">
    <div class="d-flex align-items-center gap-3 mb-4">
        <div class="rounded-4 d-flex align-items-center justify-content-center text-white shadow-sm" style="width: 48px; height: 48px; background: var(--module-gradient);">
            <i class="fas fa-tv fa-lg"></i>
        </div>
        <div>
            <h4 class="fw-bold mb-0 text-dark">ศูนย์รวม Dashboard / จอแสดงผล</h4>
            <p class="text-muted small mb-0">เลือกหน้าจอมอนิเตอร์แบบเรียลไทม์สำหรับแสดงผลบนคอมพิวเตอร์หรือจอทีวีหน้างาน</p>
        </div>
    </div>

    <div class="row g-3 g-md-4">
        @forelse($dashboards as $dash)
            <div class="col-12 col-md-6 col-xl-4">
                <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden">
                    <div style="height: 5px; background: {{ $dash['color'] }};"></div>
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="d-flex align-items-center justify-content-center rounded-4" style="width: 52px; height: 52px; background: {{ $dash['color'] }}18; color: {{ $dash['color'] }}; font-size: 1.35rem;">
                                <i class="fas {{ $dash['icon'] }}"></i>
                            </div>
                            <span class="badge rounded-pill px-3 py-2" style="background: {{ $dash['color'] }}14; color: {{ $dash['color'] }};">{{ $dash['badge'] }}</span>
                        </div>
                        <h5 class="fw-bold text-dark mb-2">{{ $dash['title'] }}</h5>
                        <p class="text-muted small flex-grow-1 mb-4">{{ $dash['description'] }}</p>
                        <a href="{{ route($dash['route']) }}" target="_blank" rel="noopener" class="btn fw-bold text-white rounded-3 py-2" style="background: {{ $dash['color'] }};">
                            <i class="fas fa-arrow-up-right-from-square me-2"></i>เปิดหน้าจอ Dashboard เต็มจอ
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                    ยังไม่มีหน้าจอ Dashboard ที่ได้รับสิทธิ์เข้าใช้งาน
                </div>
            </div>
        @endforelse
    </div>
</div>
@endsection
