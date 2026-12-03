@php
    $user = auth()->user();
    $accessibleModules = $user ? \App\Services\PermissionService::getAccessibleModules($user) : collect();
    $detectedModule = \App\Services\PermissionService::detectCurrentModule($activeModuleCode ?? null);

    // Match the detected module with the user's permission-filtered instance so sidebar only shows allowed sub-modules
    $currentModule = null;
    if ($detectedModule) {
        $currentModule = $accessibleModules->firstWhere('code', $detectedModule->code) ?? $detectedModule;
    }

    $accent = $currentModule->color ?? '#0268c7';
    $moduleCode = $currentModule->code ?? 'global';
    $moduleName = $currentModule->short_name ?: ($currentModule->name ?? 'SmartData');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SmartData | ' . $moduleName)</title>
    <link rel="icon" href="{{ asset('images/favicon.ico') }}" type="image/x-icon">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/apple-touch-icon.png') }}">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Styles -->
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --sd-sidebar-width: 268px;
            --sd-topbar-height: 64px;
            --module-accent: {{ $accent }};
            --module-gradient: linear-gradient(135deg, color-mix(in srgb, {{ $accent }} 88%, #0f172a) 0%, {{ $accent }} 60%, color-mix(in srgb, {{ $accent }} 78%, #38bdf8) 100%);
        }

        body {
            overflow-x: hidden;
            font-family: 'Sarabun', 'Prompt', 'Nunito', system-ui, -apple-system, sans-serif;
            background-color: #f4f6fb;
            font-size: 0.9rem;
            color: #1e293b;
        }

        /* ─── Shell Structure ─────────────────────────────── */
        #sd-shell {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        /* ─── Sidebar (Desktop Fixed / Mobile Drawer) ─────── */
        #sd-sidebar {
            width: var(--sd-sidebar-width);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1045;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            box-shadow: 2px 0 20px rgba(15, 23, 42, 0.08);
            transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            border-right: 1px solid #e2e8f0;
        }

        .sd-sidebar-header {
            height: var(--sd-topbar-height);
            background: var(--module-gradient);
            padding: 0 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.12);
        }

        .sd-brand-link {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            text-decoration: none !important;
            color: #ffffff !important;
            min-width: 0;
        }

        .sd-brand-logo {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: contain;
            background: #ffffff;
            padding: 2px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
            flex-shrink: 0;
        }

        .sd-brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.15;
            min-width: 0;
        }

        .sd-brand-title {
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: 0.3px;
        }

        .sd-brand-module {
            font-size: 0.72rem;
            font-weight: 600;
            opacity: 0.9;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sd-sidebar-hub-bar {
            padding: 0.75rem 0.85rem 0.5rem;
            border-bottom: 1px solid #f1f5f9;
            flex-shrink: 0;
        }

        .sd-hub-back-btn {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            padding: 0.52rem 0.8rem;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #334155;
            font-weight: 700;
            font-size: 0.8rem;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .sd-hub-back-btn:hover {
            background: color-mix(in srgb, var(--module-accent) 10%, #ffffff);
            border-color: color-mix(in srgb, var(--module-accent) 35%, #e2e8f0);
            color: var(--module-accent);
        }

        .sd-sidebar-nav {
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 0.5rem 0.65rem 1.25rem;
        }

        .sd-sidebar-nav::-webkit-scrollbar {
            width: 5px;
        }

        .sd-sidebar-nav::-webkit-scrollbar-thumb {
            background: rgba(100, 116, 139, 0.28);
            border-radius: 99px;
        }

        .sd-nav-group-label {
            padding: 0.9rem 0.75rem 0.35rem;
            font-size: 0.68rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #94a3b8;
        }

        .sd-nav-item {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            padding: 0.56rem 0.75rem;
            margin-bottom: 2px;
            border-radius: 10px;
            color: #475569;
            font-weight: 600;
            font-size: 0.84rem;
            text-decoration: none;
            transition: all 0.18s ease;
        }

        .sd-nav-item:hover {
            background: color-mix(in srgb, var(--item-color, var(--module-accent)) 9%, #ffffff);
            color: var(--item-color, var(--module-accent));
            transform: translateX(3px);
        }

        .sd-nav-item.active {
            background: color-mix(in srgb, var(--item-color, var(--module-accent)) 12%, #ffffff);
            color: var(--item-color, var(--module-accent));
            font-weight: 700;
            box-shadow: inset 3px 0 0 var(--item-color, var(--module-accent));
        }

        .sd-nav-icon-chip {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.84rem;
            flex-shrink: 0;
            transition: all 0.18s ease;
        }

        .sd-nav-item:hover .sd-nav-icon-chip {
            transform: scale(1.06);
        }

        .sd-nav-label {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sd-ext-icon {
            font-size: 0.68rem;
            opacity: 0.55;
        }

        .sd-live-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 7px;
            border-radius: 999px;
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
            font-size: 0.62rem;
            font-weight: 800;
            letter-spacing: 0.4px;
            flex-shrink: 0;
        }

        .sd-live-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #dc2626;
            display: inline-block;
            animation: sdLivePulse 1.6s infinite;
        }

        @keyframes sdLivePulse {
            0% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.75); }
            70% { box-shadow: 0 0 0 6px rgba(220, 38, 38, 0); }
            100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
        }

        .sd-sidebar-footer {
            padding: 0.65rem 1rem;
            border-top: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #fafbfd;
            flex-shrink: 0;
        }

        .sd-version-tag {
            font-size: 0.7rem;
            color: #94a3b8;
            font-weight: 600;
        }

        /* ─── Main Area & Topbar ──────────────────────────── */
        #sd-main {
            flex: 1;
            min-width: 0;
            margin-left: var(--sd-sidebar-width);
            display: flex;
            flex-direction: column;
            transition: margin-left 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        #sd-shell.sidebar-collapsed #sd-sidebar {
            transform: translateX(calc(-1 * var(--sd-sidebar-width)));
        }

        #sd-shell.sidebar-collapsed #sd-main {
            margin-left: 0;
        }

        .sd-topbar {
            height: var(--sd-topbar-height);
            background: var(--module-gradient);
            color: #ffffff;
            padding: 0 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            position: sticky;
            top: 0;
            z-index: 1030;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.12);
        }

        .sd-topbar-left,
        .sd-topbar-right {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            min-width: 0;
        }

        .sd-icon-btn {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.18s ease;
        }

        .sd-icon-btn:hover {
            background: rgba(255, 255, 255, 0.24);
            color: #ffffff;
        }

        .sd-current-module-pill {
            padding: 0.35rem 0.8rem;
            border-radius: 99px;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.82rem;
            white-space: nowrap;
        }

        /* ─── App Switcher Dropdown ───────────────────────── */
        .sd-switcher-menu {
            width: 320px;
            max-width: 92vw;
            border-radius: 16px;
            margin-top: 0.5rem !important;
        }

        .sd-switcher-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.45rem;
        }

        .sd-switcher-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: 0.6rem 0.35rem;
            border-radius: 12px;
            text-decoration: none;
            color: #334155;
            transition: all 0.18s ease;
            border: 1px solid transparent;
        }

        .sd-switcher-item:hover {
            background: #f8fafc;
            border-color: #e2e8f0;
            transform: translateY(-2px);
            color: #0f172a;
        }

        .sd-switcher-item.active {
            background: color-mix(in srgb, var(--module-accent) 10%, #ffffff);
            border-color: color-mix(in srgb, var(--module-accent) 35%, #e2e8f0);
        }

        .sd-switcher-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            margin-bottom: 0.35rem;
        }

        .sd-switcher-name {
            font-size: 0.72rem;
            font-weight: 700;
            line-height: 1.2;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        /* ─── AI & User Buttons ───────────────────────────── */
        .sd-ai-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.32rem 0.75rem;
            border-radius: 99px;
            background: #ffffff;
            color: #0f172a;
            text-decoration: none;
            font-size: 0.8rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
            transition: all 0.2s ease;
        }

        .sd-ai-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.18);
            color: var(--module-accent);
        }

        .sd-ai-avatar {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            object-fit: cover;
        }

        .sd-user-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.3rem 0.65rem;
            border-radius: 99px;
            background: rgba(255, 255, 255, 0.14);
            color: #ffffff !important;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.83rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.18s ease;
        }

        .sd-user-btn:hover {
            background: rgba(255, 255, 255, 0.24);
        }

        .sd-user-avatar {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.25);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.78rem;
        }

        .sd-user-menu {
            border-radius: 14px;
            min-width: 220px;
            overflow: hidden;
        }

        /* ─── Content & Legacy Compatibility Utility Classes ─ */
        .sd-content {
            flex: 1;
            padding: 1.25rem 0.75rem 2rem;
        }

        @media (min-width: 768px) {
            .sd-content {
                padding: 1.4rem 1.25rem 2.25rem;
            }
        }

        .bg-gradient-primary-custom {
            background: linear-gradient(135deg, #004b99 0%, #0268c7 50%, #0ea5e9 100%);
        }

        .bg-gradient-success-custom {
            background: linear-gradient(135deg, #13855c 0%, #17a6a7 100%);
        }

        .bg-pastel-blue { background-color: #e0f2fe; }
        .bg-pastel-teal { background-color: #f0fdfa; }

        .dashboard-card {
            border: none;
            border-radius: 15px;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .dashboard-card:hover {
            transform: translateY(-4px);
        }

        .icon-box-grid {
            width: 45px;
            height: 45px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .transition-hover {
            transition: all 0.2s ease-in-out;
        }

        .transition-hover:hover {
            transform: translateY(-3px);
            z-index: 10;
        }

        .hover-translate-x:hover { transform: translateX(-5px); }
        .transition-all { transition: all 0.25s ease-in-out; }

        /* ─── Mobile Drawer Backdrop ──────────────────────── */
        #sd-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(2px);
            z-index: 1040;
            opacity: 0;
            transition: opacity 0.22s ease;
        }

        #sd-backdrop.show {
            display: block;
            opacity: 1;
        }

        /* ─── Mobile Responsive Rules (< 992px) ───────────── */
        @media (max-width: 991.98px) {
            #sd-sidebar {
                transform: translateX(calc(-1 * var(--sd-sidebar-width)));
                box-shadow: 6px 0 30px rgba(15, 23, 42, 0.24);
            }

            #sd-shell.mobile-drawer-open #sd-sidebar {
                transform: translateX(0);
            }

            #sd-main {
                margin-left: 0 !important;
            }

            .sd-topbar {
                padding: 0 0.65rem;
            }

            .page-header-container {
                flex-direction: column !important;
                align-items: flex-start !important;
                padding: 1rem !important;
            }

            .header-form-controls {
                width: 100% !important;
                flex-direction: column !important;
                align-items: stretch !important;
                margin-top: 0.75rem !important;
            }

            .input-group-date,
            .input-group-budget {
                width: 100% !important;
                margin-bottom: 0.5rem !important;
            }

            .table-stats thead th,
            .table-stats tbody td,
            .table thead th,
            .table tbody td,
            .dataTable thead th,
            .dataTable tbody td {
                font-size: 0.78rem !important;
                padding: 8px 6px !important;
            }
        }
    </style>
    @stack('styles')
</head>

<body>
    <div id="sd-shell">
        <div id="sd-backdrop"></div>

        @include('layouts.partials._module_sidebar')

        <div id="sd-main">
            @include('layouts.partials._module_topbar')

            <main class="sd-content container-fluid content-area">
                @yield('content')
            </main>
        </div>
    </div>

    @include('layouts.partials._change_password_modal')

    <!-- Scripts -->
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const shell = document.getElementById('sd-shell');
            const toggleBtn = document.getElementById('sdMenuToggle');
            const closeBtn = document.getElementById('sdSidebarClose');
            const backdrop = document.getElementById('sd-backdrop');

            const isMobile = () => window.innerWidth < 992;

            // Restore desktop sidebar state
            if (!isMobile() && localStorage.getItem('sd_sidebar_collapsed') === '1') {
                shell.classList.add('sidebar-collapsed');
            }

            function closeMobileDrawer() {
                shell.classList.remove('mobile-drawer-open');
                backdrop.classList.remove('show');
                document.body.style.overflow = '';
            }

            function openMobileDrawer() {
                shell.classList.add('mobile-drawer-open');
                backdrop.classList.add('show');
                document.body.style.overflow = 'hidden';
            }

            if (toggleBtn) {
                toggleBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    if (isMobile()) {
                        if (shell.classList.contains('mobile-drawer-open')) {
                            closeMobileDrawer();
                        } else {
                            openMobileDrawer();
                        }
                    } else {
                        shell.classList.toggle('sidebar-collapsed');
                        localStorage.setItem('sd_sidebar_collapsed', shell.classList.contains('sidebar-collapsed') ? '1' : '0');
                    }
                });
            }

            if (closeBtn) {
                closeBtn.addEventListener('click', closeMobileDrawer);
            }

            if (backdrop) {
                backdrop.addEventListener('click', closeMobileDrawer);
            }

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && shell.classList.contains('mobile-drawer-open')) {
                    closeMobileDrawer();
                }
            });

            window.addEventListener('resize', function () {
                if (!isMobile()) {
                    closeMobileDrawer();
                }
            });

            // Global Session Messages
            @if(session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'สำเร็จ',
                    text: @json(session('success')),
                    timer: 2500,
                    showConfirmButton: false
                });
            @endif

            @if(session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'ข้อผิดพลาด',
                    text: @json(session('error')),
                    confirmButtonText: 'ตกลง'
                });
            @endif

            @if(session('warning'))
                Swal.fire({
                    icon: 'warning',
                    title: 'แจ้งเตือน',
                    text: @json(session('warning')),
                    confirmButtonText: 'ตกลง'
                });
            @endif

            // Change Password Form
            document.getElementById('changePasswordForm')?.addEventListener('submit', function (e) {
                e.preventDefault();
                const form = this;
                const submitBtn = form.querySelector('button[type="submit"]');
                submitBtn.disabled = true;
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>กำลังบันทึก...';

                fetch('{{ route('profile.password.update') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(Object.fromEntries(new FormData(form)))
                })
                .then(response => response.json().then(data => ({ status: response.status, data })))
                .then(({ status, data }) => {
                    if (status === 200) {
                        Swal.fire({
                            icon: 'success',
                            title: 'สำเร็จ!',
                            text: data.message,
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            const modal = bootstrap.Modal.getInstance(document.getElementById('changePasswordModal'));
                            if (modal) modal.hide();
                            form.reset();
                        });
                    } else {
                        let errorMsg = data.message;
                        if (data.errors) {
                            errorMsg = Object.values(data.errors).flat().join('\n');
                        }
                        Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: errorMsg });
                    }
                })
                .catch(() => {
                    Swal.fire({ icon: 'error', title: 'ข้อผิดพลาดระบบ', text: 'ไม่สามารถดำเนินการได้ในขณะนี้' });
                })
                .finally(() => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                });
            });
        });
    </script>

    @auth
        @if(\App\Models\AiSetting::isCopilotEnabled() && auth()->user()->hasAccessCopilot() && !request()->routeIs('ai.chat*'))
            @include('ai.partials._floating_widget', [
                'aiModuleCode' => $moduleCode,
                'aiModuleName' => $moduleName,
            ])
        @endif
    @endauth

    @stack('scripts')
</body>

</html>
