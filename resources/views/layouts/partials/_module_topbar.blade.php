@php
    $moduleCode = $currentModule?->code ?? ($activeModuleCode ?? 'global');
    $moduleShortName = ($currentModule?->short_name ?: $currentModule?->name) ?? ($agentConfig['short_name'] ?? 'SmartData');
    $moduleIcon = $currentModule?->icon ?? ($agentConfig['icon'] ?? 'fas fa-cube');

    // Hide legacy topbar "ย้อนกลับ" button when the current page is a direct left-sidebar menu item
    $isDirectSidebarPage = $currentModule && $currentModule->activeSubModules->contains(function ($sub) {
        return !empty($sub->route_name) && request()->routeIs($sub->route_name);
    });
@endphp

<header class="sd-topbar">
    <div class="sd-topbar-left">
        <button type="button" class="sd-icon-btn" id="sdMenuToggle" aria-label="เปิด/ปิดเมนูด้านข้าง" title="เปิด/ปิดเมนูด้านข้าง">
            <i class="fas fa-bars"></i>
        </button>

        @auth
            <!-- App Switcher (9-dot grid - Desktop / iPad Landscape) -->
            <div class="dropdown d-none d-lg-block">
                <button type="button"
                        class="sd-icon-btn sd-switcher-btn"
                        id="appSwitcherDropdown"
                        data-bs-toggle="dropdown"
                        data-bs-auto-close="outside"
                        aria-expanded="false"
                        title="สลับโมดูลงาน">
                    <i class="fas fa-grip"></i>
                </button>
                <div class="dropdown-menu sd-switcher-menu shadow-lg border-0 p-3" aria-labelledby="appSwitcherDropdown">
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                        <span class="fw-bold text-dark small"><i class="fas fa-th-large me-1 text-primary"></i>สลับโมดูลงาน</span>
                        <a href="{{ route('dashboard') }}" class="small text-decoration-none fw-semibold">ดูหน้า Hub &rarr;</a>
                    </div>
                    <div class="sd-switcher-grid">
                        @foreach($accessibleModules as $m)
                            <a href="{{ $m->resolved_entry_url }}"
                               class="sd-switcher-item {{ ($currentModule && $currentModule->code === $m->code) ? 'active' : '' }}">
                                <div class="sd-switcher-icon" style="background: {{ $m->color }}18; color: {{ $m->color }};">
                                    <i class="{{ $m->icon }}"></i>
                                </div>
                                <span class="sd-switcher-name">{{ $m->short_name ?: $m->name }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        @endauth

        <!-- Active Module Title (Visible on Mobile, Tablet & Desktop) -->
        @if($currentModule)
            <div class="sd-current-module-pill d-inline-flex align-items-center">
                <i class="{{ $moduleIcon }} me-2 flex-shrink-0"></i>
                <span class="text-truncate">{{ $moduleShortName }}</span>
            </div>
        @else
            <div class="sd-current-module-pill d-inline-flex d-lg-none align-items-center">
                <span class="text-truncate">SmartData</span>
            </div>
        @endif

        <!-- Optional page-specific topbar actions (shown only on drill-down child pages, hidden on direct sidebar pages) -->
        @if(!$isDirectSidebarPage)
            <div class="sd-topbar-slot ms-1 ms-md-2">
                @yield('topbar_actions')
            </div>
        @endif
    </div>

    <div class="sd-topbar-right">
        @auth
            <!-- Mobile / Tablet Quick Hub Button -->
            <a href="{{ route('dashboard') }}"
               class="sd-icon-btn d-lg-none"
               title="หน้าหลักเลือกโมดูล (Hub)"
               aria-label="หน้าหลักเลือกโมดูล">
                <i class="fas fa-house"></i>
            </a>

            @if(\App\Models\AiSetting::isCopilotEnabled() && auth()->user()->hasAccessCopilot() && app(\App\Services\Ai\Modules\ModuleAgentRegistry::class)->has($moduleCode))
                <a href="{{ route('ai.chat', ['module' => $moduleCode]) }}"
                   class="sd-ai-btn d-none d-lg-inline-flex {{ request()->routeIs('ai.chat*') ? 'active' : '' }}"
                   title="เปิด ดองกี้ AI Copilot ประจำโมดูล {{ $moduleShortName }}">
                    <img src="{{ file_exists(public_path('images/donkey.jpg')) ? asset('images/donkey.jpg') . '?v=' . filemtime(public_path('images/donkey.jpg')) : asset('images/logo.png') }}"
                         class="sd-ai-avatar" alt="ดองกี้">
                    <span class="fw-bold">ดองกี้</span>
                    <span class="badge rounded-pill bg-danger px-1 py-0" style="font-size: 0.6rem; font-weight: 800;">AI</span>
                </a>
            @endif

            <div class="dropdown d-none d-lg-block">
                <a class="sd-user-btn dropdown-toggle" href="#" id="sdUserDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="sd-user-avatar">
                        <i class="fas fa-user"></i>
                    </span>
                    <span class="sd-user-name">{{ Auth::user()->name }}</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2 sd-user-menu" aria-labelledby="sdUserDropdown">
                    <li class="px-3 py-2 border-bottom">
                        <div class="fw-bold text-dark small">{{ Auth::user()->name }}</div>
                        <div class="text-muted" style="font-size: 0.72rem;">{{ Auth::user()->username }}</div>
                    </li>
                    <li>
                        <a class="dropdown-item py-2" href="{{ route('dashboard') }}">
                            <i class="fas fa-th-large me-2 text-primary"></i>หน้าหลักเลือกโมดูล (Hub)
                        </a>
                    </li>
                    @if(auth()->user()->canAccessMainModule('admin'))
                        <li>
                            <a class="dropdown-item py-2" href="{{ route('admin.dashboard') }}">
                                <i class="fas fa-shield-halved me-2 text-success"></i>ผู้ดูแลระบบ (Admin)
                            </a>
                        </li>
                    @endif
                    <li>
                        <a class="dropdown-item py-2" href="#" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                            <i class="fas fa-key me-2 text-warning"></i>เปลี่ยนรหัสผ่าน
                        </a>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <a class="dropdown-item py-2 text-danger" href="{{ route('logout') }}"
                           onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                            <i class="fas fa-sign-out-alt me-2"></i>ออกจากระบบ
                        </a>
                    </li>
                </ul>
            </div>
            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                @csrf
            </form>
        @endauth
    </div>
</header>
