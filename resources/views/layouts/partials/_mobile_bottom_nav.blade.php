@auth
@php
    // ปุ่มดองกี้แสดงเฉพาะโมดูลที่มีดองกี้ประจำโมดูล (ไม่มีดองกี้กลาง)
    $canCopilot = \App\Models\AiSetting::isCopilotEnabled() && auth()->user()->hasAccessCopilot()
        && app(\App\Services\Ai\Modules\ModuleAgentRegistry::class)->has($moduleCode);
    $isAiPage = request()->routeIs('ai.chat*');
    $donkeyAvatarUrl = file_exists(public_path('images/donkey.jpg'))
        ? asset('images/donkey.jpg') . '?v=' . filemtime(public_path('images/donkey.jpg'))
        : asset('images/logo.png');
@endphp

<!-- Native App Bottom Navigation Bar (Mobile & Tablet/iPad Portrait < 992px) -->
<nav class="sd-bottom-nav d-lg-none" aria-label="แถบนำทางหลักบนมือถือ">
    <a href="{{ route('dashboard') }}"
       class="sd-bnav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <span class="sd-bnav-icon"><i class="fas fa-house"></i></span>
        <span class="sd-bnav-label">หน้าหลัก</span>
    </a>

    <button type="button"
            class="sd-bnav-item"
            id="sdBottomMenuBtn"
            aria-label="เปิดเมนูโมดูล">
        <span class="sd-bnav-icon"><i class="fas fa-bars-staggered"></i></span>
        <span class="sd-bnav-label">เมนู</span>
    </button>

    <button type="button"
            class="sd-bnav-item"
            id="sdBottomAppsBtn"
            data-sd-sheet="sdMobileAppSheet"
            aria-label="สลับแอปพลิเคชัน">
        <span class="sd-bnav-icon"><i class="fas fa-th-large"></i></span>
        <span class="sd-bnav-label">สลับแอป</span>
    </button>

    @if($canCopilot)
        @if($isAiPage)
            <a href="{{ route('ai.chat', ['module' => $moduleCode]) }}"
               class="sd-bnav-item active"
               id="sdBottomAiBtn">
                <span class="sd-bnav-icon sd-bnav-ai-wrap">
                    <img src="{{ $donkeyAvatarUrl }}" alt="ดองกี้ AI" class="sd-bnav-ai-img">
                    <span class="sd-bnav-ai-badge">AI</span>
                </span>
                <span class="sd-bnav-label">ดองกี้ AI</span>
            </a>
        @else
            <button type="button"
                    class="sd-bnav-item"
                    id="sdBottomAiBtn"
                    onclick="if (typeof toggleCopilotWidget === 'function') { toggleCopilotWidget(); } else { window.location.href='{{ route('ai.chat', ['module' => $moduleCode]) }}'; }"
                    aria-label="เปิด ดองกี้ AI">
                <span class="sd-bnav-icon sd-bnav-ai-wrap">
                    <img src="{{ $donkeyAvatarUrl }}" alt="ดองกี้ AI" class="sd-bnav-ai-img">
                    <span class="sd-bnav-ai-badge">AI</span>
                </span>
                <span class="sd-bnav-label">ดองกี้ AI</span>
            </button>
        @endif
    @endif

    <button type="button"
            class="sd-bnav-item"
            id="sdBottomAccountBtn"
            data-sd-sheet="sdMobileAccountSheet"
            aria-label="บัญชีผู้ใช้">
        <span class="sd-bnav-icon"><i class="fas fa-circle-user"></i></span>
        <span class="sd-bnav-label">บัญชี</span>
    </button>
</nav>

<!-- Mobile / Tablet Bottom Sheet Backdrop -->
<div id="sd-sheet-backdrop" class="d-lg-none" aria-hidden="true"></div>

<!-- Bottom Sheet 1: Native App Switcher Grid -->
<section id="sdMobileAppSheet" class="sd-bottom-sheet d-lg-none" aria-hidden="true" aria-label="สลับโมดูลงาน">
    <div class="sd-sheet-handle-bar" data-sd-sheet-close>
        <span class="sd-sheet-handle"></span>
    </div>
    <div class="sd-sheet-header">
        <div>
            <h6 class="fw-bold mb-0 text-dark">
                <i class="fas fa-th-large text-primary me-1"></i> แอปพลิเคชัน SmartData
            </h6>
            <div class="text-muted" style="font-size: 0.74rem;">แตะเพื่อสลับไปยังโมดูลงานอื่น</div>
        </div>
        <button type="button" class="sd-sheet-close-btn" data-sd-sheet-close aria-label="ปิด">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <div class="sd-sheet-body">
        <div class="sd-sheet-app-grid">
            @foreach($accessibleModules as $m)
                @php
                    $isCurrentMod = $currentModule && $currentModule->code === $m->code;
                @endphp
                <a href="{{ $m->resolved_entry_url }}"
                   class="sd-sheet-app-tile {{ $isCurrentMod ? 'active' : '' }}">
                    <span class="sd-sheet-app-squircle" style="--tile-color: {{ $m->color }};">
                        <i class="{{ $m->icon }}"></i>
                    </span>
                    <span class="sd-sheet-app-name">{{ $m->short_name ?: $m->name }}</span>
                </a>
            @endforeach
        </div>
        <div class="mt-3 pt-2 border-top text-center">
            <a href="{{ route('dashboard') }}" class="btn btn-light border rounded-pill px-4 py-2 fw-bold small text-primary w-100">
                <i class="fas fa-compass me-1"></i> ไปยังหน้าหลักเลือกโมดูลทั้งหมด (Hub)
            </a>
        </div>
    </div>
</section>

<!-- Bottom Sheet 2: Account & Quick Settings -->
<section id="sdMobileAccountSheet" class="sd-bottom-sheet d-lg-none" aria-hidden="true" aria-label="บัญชีผู้ใช้">
    <div class="sd-sheet-handle-bar" data-sd-sheet-close>
        <span class="sd-sheet-handle"></span>
    </div>
    <div class="sd-sheet-header border-0 pb-1">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <div class="sd-sheet-avatar flex-shrink-0">
                <i class="fas fa-user"></i>
            </div>
            <div class="min-w-0">
                <div class="fw-bold text-dark text-truncate" style="font-size: 0.96rem;">{{ Auth::user()->name }}</div>
                <div class="text-muted small text-truncate">{{ Auth::user()->username }}</div>
            </div>
        </div>
        <button type="button" class="sd-sheet-close-btn" data-sd-sheet-close aria-label="ปิด">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <div class="sd-sheet-body pt-2">
        <div class="sd-sheet-action-list">
            <a href="{{ route('dashboard') }}" class="sd-sheet-action-item">
                <span class="sd-sheet-action-icon bg-primary bg-opacity-10 text-primary">
                    <i class="fas fa-th-large"></i>
                </span>
                <span class="fw-semibold text-dark">หน้าหลักเลือกโมดูล (Hub)</span>
                <i class="fas fa-chevron-right ms-auto text-muted small"></i>
            </a>

            @if(auth()->user()->canAccessMainModule('admin'))
                <a href="{{ route('admin.dashboard') }}" class="sd-sheet-action-item">
                    <span class="sd-sheet-action-icon bg-success bg-opacity-10 text-success">
                        <i class="fas fa-shield-halved"></i>
                    </span>
                    <span class="fw-semibold text-dark">ผู้ดูแลระบบ (Admin)</span>
                    <i class="fas fa-chevron-right ms-auto text-muted small"></i>
                </a>
            @endif

            <button type="button"
                    class="sd-sheet-action-item w-100 text-start border-0"
                    id="sdMobileOpenChangePw">
                <span class="sd-sheet-action-icon bg-warning bg-opacity-10 text-warning">
                    <i class="fas fa-key"></i>
                </span>
                <span class="fw-semibold text-dark">เปลี่ยนรหัสผ่าน</span>
                <i class="fas fa-chevron-right ms-auto text-muted small"></i>
            </button>

            <button type="button"
                    class="sd-sheet-action-item w-100 text-start border-0 text-danger"
                    onclick="document.getElementById('logout-form')?.submit();">
                <span class="sd-sheet-action-icon bg-danger bg-opacity-10 text-danger">
                    <i class="fas fa-sign-out-alt"></i>
                </span>
                <span class="fw-bold text-danger">ออกจากระบบ</span>
                <i class="fas fa-chevron-right ms-auto text-danger opacity-50 small"></i>
            </button>
        </div>
    </div>
</section>
@endauth
