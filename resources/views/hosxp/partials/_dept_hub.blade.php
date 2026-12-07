@extends('layouts.app')

@section('title', 'SmartData | ' . $title)

@push('styles')
    <style>
        .dept-hub-header {
            background: #ffffff;
            border-radius: 16px;
            padding: 1.15rem 1.4rem;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
            border: 1px solid #f1f5f9;
            margin-bottom: 1.5rem;
        }
        .dept-hub-card {
            border: 0;
            border-radius: 16px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
            overflow: hidden;
        }
        .dept-hub-card .list-group-item-action {
            transition: all 0.18s ease;
            border: 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .dept-hub-card .list-group-item-action:last-child {
            border-bottom: 0;
        }
        .dept-hub-card .list-group-item-action:hover {
            background-color: #f8fafc;
            transform: translateX(4px);
        }
    </style>
@endpush

@section('content')
<div class="container-fluid px-2 px-md-3">
    <div class="dept-hub-header d-flex align-items-center gap-3">
        <div class="rounded-4 d-flex align-items-center justify-content-center shadow-xs flex-shrink-0"
             style="width: 48px; height: 48px; background: {{ $accent }}18; color: {{ $accent }}; font-size: 1.35rem;">
            <i class="{{ $icon }}"></i>
        </div>
        <div>
            <h5 class="text-dark mb-0 fw-bold">{{ $title }}</h5>
            <div class="text-muted small mt-1">{{ $subtitle ?? 'เลือกรายงานที่ต้องการตรวจสอบข้อมูล' }}</div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        @foreach($groups as $group)
            <div class="{{ count($groups) === 1 ? 'col-lg-8' : 'col-md-6' }}">
                <div class="card dept-hub-card h-100">
                    <div class="card-header py-3 px-4 border-0"
                         style="background: {{ $group['color'] ?? $accent }}14;">
                        <h6 class="fw-bold mb-0" style="color: {{ $group['color'] ?? $accent }};">
                            <i class="{{ $group['icon'] ?? 'fas fa-folder-open' }} me-2"></i>{{ $group['title'] }}
                        </h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            @foreach($group['items'] as $item)
                                <a href="{{ route($item['route']) }}"
                                   class="list-group-item list-group-item-action py-3 px-4 d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center gap-3">
                                        @if(!empty($item['icon']))
                                            <span class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                                                  style="width: 32px; height: 32px; background: {{ $item['color'] ?? $accent }}14; color: {{ $item['color'] ?? $accent }}; font-size: 0.88rem;">
                                                <i class="{{ $item['icon'] }}"></i>
                                            </span>
                                        @endif
                                        <div>
                                            <div class="small text-dark fw-bold d-flex flex-wrap align-items-center gap-1">
                                                <span>{{ $item['label'] }}</span>
                                                @if(!empty($item['badge']))
                                                    <span class="badge rounded-pill" style="font-size:0.68rem; background:{{ $item['badge_color'] ?? ($item['color'] ?? $accent) }}; color:#fff;">{{ $item['badge'] }}</span>
                                                @endif
                                            </div>
                                            @if(!empty($item['desc']))
                                                <div class="text-muted" style="font-size: 0.72rem;">{{ $item['desc'] }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    <i class="fas fa-chevron-right text-muted" style="font-size: 0.72rem;"></i>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
