@extends('layouts.hub')

@section('title', 'SmartData | หน้าหลักแอปพลิเคชัน')

@php
    $allModules = collect();
    foreach ($groupedModules as $gCode => $gData) {
        foreach ($gData['modules'] as $m) {
            $allModules->push($m);
        }
    }
    $donkeyModules = $donkeyModules ?? collect();
    $donkeyImgUrl = file_exists(public_path('images/donkey.jpg'))
        ? asset('images/donkey.jpg') . '?v=' . filemtime(public_path('images/donkey.jpg'))
        : asset('images/logo.png');
@endphp

@section('content')
<div class="container-lg px-3 px-md-4 py-4 py-md-5 my-auto">
    <div class="launcher-stage mx-auto">

        <!-- Brand & Compact Greeting -->
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center gap-2 mb-2">
                <img src="{{ asset('images/logo.png') }}" alt="SmartData" class="launcher-logo">
                <span class="fw-bolder fs-4 text-primary">SmartData</span>
            </div>
            <p class="text-muted small mb-0 fw-semibold">สวัสดี, {{ auth()->user()->name }}</p>
        </div>

        <!-- Smartphone / Launchpad App Icon Grid -->
        <div class="app-launcher-grid" id="appLauncherGrid">
            @foreach($allModules as $mod)
                @php
                    $appLabel = $mod->short_name ?: $mod->name;
                @endphp
                <a href="{{ $mod->resolved_entry_url }}"
                   class="app-tile"
                   data-group="{{ $mod->group_code }}"
                   title="{{ $mod->name }} — {{ $mod->description }}">
                    <div class="app-squircle" style="--app-color: {{ $mod->color }};">
                        <i class="{{ $mod->icon }}"></i>
                        <span class="app-gloss"></span>
                    </div>
                    <span class="app-name">{{ $appLabel }}</span>
                </a>
            @endforeach

            @if($donkeyModules->isNotEmpty())
                <!-- Donkey AI Launcher App Icon (opens module picker when 2+ modules, or opens chat directly when 1) -->
                @if($donkeyModules->count() === 1)
                    <a href="{{ route('ai.chat', ['module' => $donkeyModules->first()['code']]) }}"
                       class="app-tile"
                       data-group="ai"
                       title="เปิด ดองกี้ AI — {{ $donkeyModules->first()['name'] }}">
                        <div class="app-squircle donkey-squircle" style="--app-color: #0284c7;">
                            <img src="{{ $donkeyImgUrl }}" alt="ดองกี้ AI" class="donkey-tile-img">
                            <span class="donkey-tile-badge">AI</span>
                            <span class="app-gloss"></span>
                        </div>
                        <span class="app-name">ดองกี้ AI</span>
                    </a>
                @else
                    <button type="button"
                            class="app-tile border-0 bg-transparent"
                            data-group="ai"
                            data-bs-toggle="modal"
                            data-bs-target="#donkeyModulePickerModal"
                            title="เปิด ดองกี้ AI — เลือกโมดูลที่ต้องการสอบถาม">
                        <div class="app-squircle donkey-squircle" style="--app-color: #0284c7;">
                            <img src="{{ $donkeyImgUrl }}" alt="ดองกี้ AI" class="donkey-tile-img">
                            <span class="donkey-tile-badge">AI</span>
                            <span class="app-gloss"></span>
                        </div>
                        <span class="app-name">ดองกี้ AI</span>
                    </button>
                @endif
            @endif

            <!-- Account & Settings App Icon (replaces top navbar user menu) -->
            <button type="button"
                    class="app-tile border-0 bg-transparent"
                    data-group="account"
                    data-bs-toggle="modal"
                    data-bs-target="#accountSettingsModal"
                    title="บัญชีผู้ใช้ เปลี่ยนรหัสผ่าน และออกจากระบบ">
                <div class="app-squircle" style="--app-color: #64748b;">
                    <i class="fas fa-gear"></i>
                    <span class="app-gloss"></span>
                </div>
                <span class="app-name">ตั้งค่าบัญชี</span>
            </button>
        </div>

        @if($allModules->isEmpty())
            <p class="text-center text-muted small mt-3 mb-0">
                ยังไม่ได้รับสิทธิ์เข้าใช้งานโมดูลงาน กรุณาติดต่อผู้ดูแลระบบเพื่อกำหนดสิทธิ์ให้บัญชีของคุณ
            </p>
        @endif

    </div>
</div>

@if($donkeyModules->isNotEmpty())
<!-- Donkey AI Module Picker Modal -->
<div class="modal fade" id="donkeyModulePickerModal" tabindex="-1" aria-labelledby="donkeyModulePickerLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 22px; overflow: hidden;">
            <div class="modal-header border-0 px-4 pt-4 pb-2">
                <div class="d-flex align-items-center gap-3">
                    <img src="{{ $donkeyImgUrl }}" alt="ดองกี้ AI" class="rounded-circle border shadow-sm bg-white p-1" style="width: 46px; height: 46px; object-fit: cover;">
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="donkeyModulePickerLabel">
                            เลือกโมดูลที่ต้องการถามดองกี้
                        </h5>
                        <div class="text-muted small">ดองกี้แต่ละโมดูลเชี่ยวชาญข้อมูลเฉพาะด้าน และอ่านข้อมูล รพ. ร่วมกันได้</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="row g-2">
                    @foreach($donkeyModules as $dm)
                        <div class="col-12 col-sm-6 col-md-4">
                            <a href="{{ route('ai.chat', ['module' => $dm['code']]) }}"
                               class="donkey-picker-card d-flex align-items-center gap-3 p-3 rounded-4 border text-decoration-none h-100">
                                <div class="donkey-picker-icon flex-shrink-0" style="background: {{ $dm['accent'] }}1a; color: {{ $dm['accent'] }};">
                                    <i class="{{ $dm['icon'] }}"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="fw-bold text-dark small text-truncate">{{ $dm['short_name'] }}</div>
                                    <div class="text-muted text-truncate" style="font-size: 0.72rem;">{{ $dm['subtitle'] }}</div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer border-0 bg-light px-4 py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 sd-line-link-btn" data-linked-text="LINE เชื่อมแล้ว ✓ (ดูวิธีใช้/ยกเลิก)" data-unlinked-text="ผูก LINE ส่วนตัว (1:1)" data-bs-dismiss="modal" onclick="setTimeout(openLineLinkModal, 180)">
                    <i class="fab fa-line me-1"></i> <span class="line-btn-label">ผูก LINE ส่วนตัว (1:1)</span>
                </button>
                <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" data-bs-dismiss="modal">ปิด</button>
            </div>
        </div>
    </div>
</div>
@include('ai.partials._line_link_modal')
@endif

<!-- Account & Settings Modal -->
<div class="modal fade" id="accountSettingsModal" tabindex="-1" aria-labelledby="accountSettingsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 22px; overflow: hidden;">
            <div class="modal-body p-4 text-center">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle text-white shadow-sm"
                     style="width: 64px; height: 64px; background: linear-gradient(135deg, #003d80, #0ea5e9); font-size: 1.65rem;">
                    <i class="fas fa-user"></i>
                </div>
                <h6 class="fw-bold text-dark mb-1">{{ auth()->user()->name }}</h6>
                <div class="text-muted small mb-3"><code>{{ auth()->user()->username }}</code></div>

                <div class="d-grid gap-2">
                    <button type="button"
                            class="btn btn-light border rounded-pill py-2 fw-bold text-dark"
                            id="openChangePasswordFromSettings">
                        <i class="fas fa-key text-warning me-2"></i>เปลี่ยนรหัสผ่าน
                    </button>
                    <button type="button"
                            class="btn btn-outline-danger rounded-pill py-2 fw-bold"
                            onclick="document.getElementById('hub-logout-form').submit();">
                        <i class="fas fa-sign-out-alt me-2"></i>ออกจากระบบ
                    </button>
                    <button type="button" class="btn btn-link text-muted small text-decoration-none mt-1" data-bs-dismiss="modal">
                        ปิดหน้าต่าง
                    </button>
                </div>

                <form id="hub-logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .launcher-stage {
        max-width: 840px;
        width: 100%;
    }

    .launcher-logo {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: contain;
        background: #ffffff;
        padding: 2px;
        box-shadow: 0 3px 10px rgba(2, 104, 199, 0.18);
    }

    /* ─── Pill Search Box ─────────────────────────────── */
    .launcher-search {
        max-width: 460px;
        width: 100%;
    }

    .launcher-search-icon {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 0.9rem;
        pointer-events: none;
    }

    .launcher-search-input {
        height: 46px;
        border-radius: 999px;
        padding-left: 44px;
        padding-right: 40px;
        border: 1px solid rgba(203, 213, 225, 0.9);
        background: rgba(255, 255, 255, 0.92);
        backdrop-filter: blur(10px);
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
        font-size: 0.9rem;
        transition: all 0.2s ease;
    }

    .launcher-search-input:focus {
        border-color: #0ea5e9;
        background: #ffffff;
        box-shadow: 0 6px 24px rgba(2, 104, 199, 0.14);
    }

    .launcher-search-clear {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        border: none;
        background: transparent;
        color: #94a3b8;
        padding: 4px;
        cursor: pointer;
    }

    .launcher-search-clear:hover {
        color: #475569;
    }

    .launcher-search-dropdown {
        position: absolute;
        top: calc(100% + 8px);
        left: 0;
        right: 0;
        background: #ffffff;
        border-radius: 18px;
        border: 1px solid #e2e8f0;
        max-height: 340px;
        overflow-y: auto;
        z-index: 1050;
        padding: 0.45rem;
    }

    .hub-search-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.58rem 0.8rem;
        border-radius: 12px;
        text-decoration: none;
        color: #1e293b;
        transition: background 0.15s ease;
    }

    .hub-search-item:hover {
        background: #f1f5f9;
        color: #0268c7;
    }

    /* ─── Smartphone / Launchpad App Grid ─────────────── */
    .app-launcher-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 1.65rem 1.2rem;
        justify-items: center;
        padding: 1rem 0.5rem;
    }

    .app-tile {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-decoration: none;
        width: 100%;
        max-width: 132px;
        padding: 0.65rem 0.4rem;
        border-radius: 20px;
        cursor: pointer;
        transition: transform 0.22s cubic-bezier(0.34, 1.56, 0.64, 1), background 0.2s ease;
        -webkit-tap-highlight-color: transparent;
    }

    .app-tile:hover {
        transform: translateY(-6px) scale(1.04);
        background: rgba(255, 255, 255, 0.65);
    }

    .app-tile:active {
        transform: scale(0.94);
    }

    .app-squircle {
        width: 78px;
        height: 78px;
        border-radius: 22px;
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        font-size: 2rem;
        background: linear-gradient(
            145deg,
            color-mix(in srgb, var(--app-color) 82%, #ffffff) 0%,
            var(--app-color) 52%,
            color-mix(in srgb, var(--app-color) 78%, #0f172a) 100%
        );
        box-shadow:
            0 10px 22px color-mix(in srgb, var(--app-color) 32%, transparent),
            inset 0 1px 1px rgba(255, 255, 255, 0.45);
        margin-bottom: 0.65rem;
        transition: box-shadow 0.22s ease;
    }

    .app-tile:hover .app-squircle {
        box-shadow:
            0 16px 30px color-mix(in srgb, var(--app-color) 42%, transparent),
            inset 0 1px 1px rgba(255, 255, 255, 0.55);
    }

    .donkey-squircle {
        background: linear-gradient(145deg, #38bdf8 0%, #0284c7 55%, #0f172a 100%) !important;
        padding: 5px;
    }

    .donkey-tile-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 17px;
        background: #ffffff;
    }

    .donkey-tile-badge {
        position: absolute;
        top: 5px;
        right: 5px;
        background: #ef4444;
        color: #ffffff;
        font-size: 0.62rem;
        font-weight: 800;
        line-height: 1;
        padding: 3px 5px;
        border-radius: 999px;
        box-shadow: 0 2px 6px rgba(239, 68, 68, 0.45);
        z-index: 2;
    }

    .donkey-picker-card {
        background: #ffffff;
        border-color: #e2e8f0 !important;
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
    }

    .donkey-picker-card:hover {
        transform: translateY(-2px);
        border-color: #38bdf8 !important;
        box-shadow: 0 6px 16px rgba(2, 132, 199, 0.12);
        background: #f8fafc;
    }

    .donkey-picker-icon {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
    }

    .app-gloss {
        position: absolute;
        top: -28%;
        left: -20%;
        width: 140%;
        height: 60%;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.30) 0%, rgba(255, 255, 255, 0) 100%);
        border-radius: 50%;
        pointer-events: none;
    }

    .app-name {
        font-size: 0.86rem;
        font-weight: 700;
        color: #1e293b;
        text-align: center;
        line-height: 1.3;
        word-break: keep-all;
    }

    /* Tablet / iPad */
    @media (max-width: 1024px) {
        .launcher-stage {
            max-width: 720px;
        }
        .app-launcher-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1.4rem 0.9rem;
        }
    }

    /* Smartphone: Native 3-column home screen */
    @media (max-width: 575.98px) {
        .launcher-search-input {
            height: 44px;
            font-size: 16px; /* Prevent iOS Safari zoom on input focus */
        }

        .app-launcher-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1rem 0.45rem;
            padding: 0.5rem 0;
        }

        .app-tile {
            padding: 0.5rem 0.25rem;
        }

        .app-squircle {
            width: 64px;
            height: 64px;
            border-radius: 18px;
            font-size: 1.6rem;
            margin-bottom: 0.48rem;
        }

        .app-name {
            font-size: 0.78rem;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Switch smoothly from Account Settings Modal -> Change Password Modal
        document.getElementById('openChangePasswordFromSettings')?.addEventListener('click', function () {
            const accModalEl = document.getElementById('accountSettingsModal');
            const pwModalEl = document.getElementById('changePasswordModal');
            const accModal = bootstrap.Modal.getInstance(accModalEl);
            if (accModal) accModal.hide();
            setTimeout(() => {
                new bootstrap.Modal(pwModalEl).show();
            }, 220);
        });
    });
</script>
@endpush
