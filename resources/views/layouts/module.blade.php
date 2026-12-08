@php
    $user = auth()->user();
    $accessibleModules = $user ? \App\Services\PermissionService::getAccessibleModules($user) : collect();
    $detectedModule = \App\Services\PermissionService::detectCurrentModule($activeModuleCode ?? null);

    // Match the detected module with the user's permission-filtered instance so sidebar only shows allowed sub-modules
    $currentModule = null;
    if ($detectedModule) {
        $currentModule = $accessibleModules->firstWhere('code', $detectedModule->code) ?? $detectedModule;
    }

    $accent = $currentModule?->color ?? ($agentConfig['accent'] ?? '#0268c7');
    $moduleCode = $currentModule?->code ?? ($activeModuleCode ?? 'global');
    $moduleName = ($currentModule?->short_name ?: $currentModule?->name) ?? ($agentConfig['short_name'] ?? 'SmartData');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="{{ $accent }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="SmartData">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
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
    @include('layouts.partials._bootstrap_fixes')

    <style>
        :root {
            --sd-sidebar-width: 268px;
            --sd-topbar-height: 60px;
            --sd-bottom-nav-height: 66px;
            --module-accent: {{ $accent }};
            --module-gradient: linear-gradient(135deg, color-mix(in srgb, {{ $accent }} 88%, #0f172a) 0%, {{ $accent }} 60%, color-mix(in srgb, {{ $accent }} 78%, #38bdf8) 100%);
        }

        html,
        body {
            overflow-x: clip;
            max-width: 100%;
            -webkit-text-size-adjust: 100%;
        }

        body {
            font-family: 'Sarabun', 'Prompt', 'Nunito', system-ui, -apple-system, sans-serif;
            background-color: #f4f6fb;
            font-size: 0.9rem;
            color: #1e293b;
            -webkit-tap-highlight-color: transparent;
        }

        /* ─── Shell Structure ─────────────────────────────── */
        #sd-shell {
            display: flex;
            min-height: 100vh;
            min-height: 100dvh;
            width: 100%;
            max-width: 100%;
            overflow-x: clip;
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
            max-width: 100%;
            margin-left: var(--sd-sidebar-width);
            display: flex;
            flex-direction: column;
            transition: margin-left 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            overflow-x: clip;
        }

        #sd-shell.sidebar-collapsed #sd-sidebar {
            transform: translateX(calc(-1 * var(--sd-sidebar-width)));
        }

        #sd-shell.sidebar-collapsed #sd-main {
            margin-left: 0;
        }

        .sd-topbar {
            min-height: calc(var(--sd-topbar-height) + env(safe-area-inset-top));
            background: var(--module-gradient);
            color: #ffffff;
            padding: env(safe-area-inset-top) 1rem 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            position: sticky;
            top: 0;
            z-index: 1030;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.12);
            width: 100%;
            max-width: 100%;
        }

        .sd-topbar-left,
        .sd-topbar-right {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            min-width: 0;
        }

        .sd-topbar-left {
            flex: 1 1 auto;
            overflow: visible;
        }

        .sd-topbar-right {
            flex: 0 0 auto;
        }

        .sd-icon-btn {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            background: rgba(255, 255, 255, 0.14);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.18s ease;
            flex-shrink: 0;
            text-decoration: none;
        }

        .sd-icon-btn:hover {
            background: rgba(255, 255, 255, 0.24);
            color: #ffffff;
        }

        .sd-icon-btn:active {
            transform: scale(0.94);
        }

        .sd-current-module-pill {
            padding: 0.34rem 0.78rem;
            border-radius: 99px;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.82rem;
            white-space: nowrap;
            max-width: 100%;
            min-width: 0;
            overflow: hidden;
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
            min-width: 0;
            max-width: 100%;
            overflow-x: clip;
            padding: 1.15rem 0.75rem 2rem;
        }

        @media (min-width: 768px) {
            .sd-content {
                padding: 1.35rem 1.25rem 2.25rem;
            }
        }

        /* ─── Native App Bottom Navigation Bar (< 992px) ──── */
        .sd-bottom-nav {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 1035;
            display: flex;
            align-items: stretch;
            justify-content: space-around;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-top: 1px solid rgba(226, 232, 240, 0.9);
            box-shadow: 0 -6px 24px rgba(15, 23, 42, 0.08);
            padding: 6px 6px calc(6px + env(safe-area-inset-bottom));
            min-height: calc(var(--sd-bottom-nav-height) + env(safe-area-inset-bottom));
        }

        .sd-bnav-item {
            flex: 1 1 0;
            min-width: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 3px;
            padding: 4px 2px;
            border: none;
            background: transparent;
            color: #64748b;
            text-decoration: none;
            border-radius: 14px;
            cursor: pointer;
            transition: color 0.18s ease, background 0.18s ease, transform 0.15s ease;
            -webkit-tap-highlight-color: transparent;
        }

        .sd-bnav-item:active {
            transform: scale(0.92);
        }

        .sd-bnav-item.active,
        .sd-bnav-item:hover {
            color: var(--module-accent);
        }

        .sd-bnav-item.active {
            background: color-mix(in srgb, var(--module-accent) 10%, transparent);
        }

        .sd-bnav-icon {
            width: 28px;
            height: 26px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.12rem;
            line-height: 1;
            position: relative;
        }

        .sd-bnav-label {
            font-size: 0.67rem;
            font-weight: 700;
            line-height: 1.1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }

        .sd-bnav-ai-wrap {
            width: 30px;
            height: 28px;
        }

        .sd-bnav-ai-img {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            object-fit: cover;
            border: 1.5px solid var(--module-accent);
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.16);
        }

        .sd-bnav-ai-badge {
            position: absolute;
            top: -3px;
            right: -6px;
            background: #dc2626;
            color: #ffffff;
            font-size: 0.5rem;
            font-weight: 800;
            padding: 1px 4px;
            border-radius: 99px;
            line-height: 1.15;
            border: 1.5px solid #ffffff;
        }

        /* iPad / Tablet Portrait: Floating iPadOS-style Dock */
        @media (min-width: 768px) and (max-width: 991.98px) {
            .sd-bottom-nav {
                left: 50%;
                right: auto;
                transform: translateX(-50%);
                width: min(520px, calc(100vw - 32px));
                bottom: calc(12px + env(safe-area-inset-bottom));
                border-radius: 22px;
                border: 1px solid rgba(226, 232, 240, 0.95);
                padding: 8px 12px;
                min-height: 64px;
                box-shadow: 0 12px 32px rgba(15, 23, 42, 0.16);
            }

            .sd-bnav-label {
                font-size: 0.72rem;
            }
        }

        /* ─── Native Bottom Sheets (Apps / Account) ───────── */
        #sd-sheet-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.48);
            backdrop-filter: blur(3px);
            -webkit-backdrop-filter: blur(3px);
            z-index: 1050;
            opacity: 0;
            transition: opacity 0.22s ease;
        }

        #sd-sheet-backdrop.show {
            display: block;
            opacity: 1;
        }

        .sd-bottom-sheet {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 1055;
            background: #ffffff;
            border-radius: 24px 24px 0 0;
            box-shadow: 0 -14px 40px rgba(15, 23, 42, 0.22);
            max-height: 82dvh;
            display: flex;
            flex-direction: column;
            transform: translateY(105%);
            transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);
            padding-bottom: env(safe-area-inset-bottom);
            pointer-events: none;
            visibility: hidden;
        }

        .sd-bottom-sheet.open {
            transform: translateY(0);
            pointer-events: auto;
            visibility: visible;
        }

        @media (min-width: 768px) and (max-width: 991.98px) {
            .sd-bottom-sheet {
                left: 50%;
                right: auto;
                width: min(560px, calc(100vw - 32px));
                transform: translate(-50%, 105%);
                border-radius: 26px 26px 0 0;
            }

            .sd-bottom-sheet.open {
                transform: translate(-50%, 0);
            }
        }

        .sd-sheet-handle-bar {
            display: flex;
            justify-content: center;
            padding: 10px 0 4px;
            cursor: pointer;
            flex-shrink: 0;
        }

        .sd-sheet-handle {
            width: 42px;
            height: 5px;
            border-radius: 99px;
            background: #cbd5e1;
        }

        .sd-sheet-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.45rem 1.15rem 0.75rem;
            border-bottom: 1px solid #f1f5f9;
            flex-shrink: 0;
        }

        .sd-sheet-close-btn {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            border: none;
            background: #f1f5f9;
            color: #475569;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
        }

        .sd-sheet-close-btn:active {
            transform: scale(0.92);
        }

        .sd-sheet-body {
            padding: 1rem 1.15rem 1.25rem;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        .sd-sheet-app-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.85rem 0.5rem;
        }

        @media (min-width: 576px) {
            .sd-sheet-app-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 1rem 0.65rem;
            }
        }

        .sd-sheet-app-tile {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            text-decoration: none;
            padding: 0.5rem 0.25rem;
            border-radius: 16px;
            color: #1e293b;
            transition: transform 0.16s ease, background 0.16s ease;
        }

        .sd-sheet-app-tile.active {
            background: color-mix(in srgb, var(--module-accent) 10%, #ffffff);
        }

        .sd-sheet-app-tile:active {
            transform: scale(0.93);
        }

        .sd-sheet-app-squircle {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 1.38rem;
            margin-bottom: 0.4rem;
            background: linear-gradient(
                145deg,
                color-mix(in srgb, var(--tile-color) 82%, #ffffff) 0%,
                var(--tile-color) 52%,
                color-mix(in srgb, var(--tile-color) 78%, #0f172a) 100%
            );
            box-shadow: 0 6px 14px color-mix(in srgb, var(--tile-color) 32%, transparent);
        }

        .sd-sheet-app-name {
            font-size: 0.74rem;
            font-weight: 700;
            line-height: 1.25;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .sd-sheet-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: var(--module-gradient);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.16);
        }

        .sd-sheet-action-list {
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
        }

        .sd-sheet-action-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 0.85rem;
            border-radius: 14px;
            background: #f8fafc;
            text-decoration: none;
            font-size: 0.88rem;
            transition: background 0.15s ease, transform 0.12s ease;
        }

        .sd-sheet-action-item:active {
            transform: scale(0.98);
            background: #f1f5f9;
        }

        .sd-sheet-action-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            flex-shrink: 0;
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

        /* ─── iPad Landscape Optimization (992px - 1199px) ── */
        @media (min-width: 992px) and (max-width: 1199.98px) {
            :root {
                --sd-sidebar-width: 236px;
            }

            .sd-content {
                padding: 1.15rem 1rem 2rem;
            }
        }

        /* ─── Mobile & Tablet Portrait App Rules (< 992px) ── */
        @media (max-width: 991.98px) {
            :root {
                --sd-topbar-height: 56px;
            }

            #sd-sidebar {
                width: min(84vw, 296px);
                transform: translateX(-105%);
                box-shadow: 6px 0 32px rgba(15, 23, 42, 0.28);
                height: 100dvh;
            }

            #sd-shell.mobile-drawer-open #sd-sidebar {
                transform: translateX(0);
            }

            .sd-sidebar-header {
                padding-top: env(safe-area-inset-top);
                height: calc(var(--sd-topbar-height) + env(safe-area-inset-top));
            }

            .sd-sidebar-footer {
                padding-bottom: calc(0.75rem + env(safe-area-inset-bottom));
            }

            #sd-main {
                margin-left: 0 !important;
            }

            .sd-topbar {
                padding: env(safe-area-inset-top) 0.65rem 0;
            }

            .sd-content {
                padding: 0.85rem 0.6rem calc(var(--sd-bottom-nav-height) + 22px + env(safe-area-inset-bottom));
            }

            .sd-content > .container-fluid {
                padding-left: 0.35rem !important;
                padding-right: 0.35rem !important;
            }

            .sd-current-module-pill {
                padding: 0.3rem 0.68rem;
                font-size: 0.82rem;
            }

            .page-header-container,
            .page-header-box {
                padding: 0.85rem !important;
                border-radius: 16px !important;
            }

            .page-header-container {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 0.75rem;
            }

            .page-header-container form {
                width: 100%;
                flex-wrap: wrap !important;
                gap: 0.5rem;
            }

            .header-form-controls {
                width: 100% !important;
                flex-wrap: wrap !important;
                align-items: stretch !important;
                margin-top: 0.35rem !important;
                gap: 0.5rem !important;
            }

            .input-group-date,
            .input-group-budget {
                width: 100% !important;
                margin-bottom: 0 !important;
            }

            /* Prevent multi-select department dropdowns from overflowing small screens */
            .dropdown-menu-multiselect {
                min-width: min(320px, calc(100vw - 24px)) !important;
                max-width: calc(100vw - 24px) !important;
            }

            /* Global Overflow Guardrails for Touch Devices */
            .sd-content .card,
            .sd-content .row > [class*="col"] {
                min-width: 0;
            }

            .sd-content .table-responsive,
            .sd-content .dataTables_wrapper {
                max-width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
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

            /* Prevent iOS Safari zoom on input focus while keeping compact app UI */
            .sd-content input[type="text"],
            .sd-content input[type="search"],
            .sd-content input[type="number"],
            .sd-content input[type="email"],
            .sd-content input[type="password"],
            .sd-content textarea {
                font-size: max(16px, 0.9rem);
            }
        }

        /* Smartphone App Polish (< 768px) */
        @media (max-width: 767.98px) {
            .page-header-container .input-group,
            .header-form-controls .input-group,
            .header-form-controls .dropdown,
            .header-form-controls .dropdown-toggle-dept,
            .page-header-container form > select {
                width: 100% !important;
                min-width: 0 !important;
                max-width: 100% !important;
            }

            /* Swipeable app-style tab bars */
            .sd-content .nav-tabs,
            .sd-content .nav-tabs-custom,
            .sd-content .month-nav-scroll {
                flex-wrap: nowrap !important;
                overflow-x: auto !important;
                overflow-y: hidden;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: none;
                -ms-overflow-style: none;
            }

            .sd-content .nav-tabs::-webkit-scrollbar,
            .sd-content .nav-tabs-custom::-webkit-scrollbar,
            .sd-content .month-nav-scroll::-webkit-scrollbar {
                display: none;
            }

            .sd-content .nav-tabs .nav-item,
            .sd-content .nav-tabs-custom .nav-item {
                flex-shrink: 0;
            }

            .sd-content .nav-tabs .nav-link,
            .sd-content .nav-tabs-custom .nav-link {
                white-space: nowrap;
                padding: 0.6rem 0.95rem;
                font-size: 0.85rem;
            }

            /* DataTables Mobile Toolbar & Pagination */
            .sd-content .dataTables_wrapper .dataTables_length,
            .sd-content .dataTables_wrapper .dataTables_filter,
            .sd-content .dataTables_wrapper .dt-buttons {
                float: none !important;
                text-align: left !important;
                width: 100%;
                margin-bottom: 0.5rem !important;
            }

            .sd-content .dataTables_wrapper .dataTables_filter label {
                display: flex !important;
                align-items: center;
                gap: 0.4rem;
                width: 100%;
            }

            .sd-content .dataTables_wrapper .dataTables_filter input {
                flex: 1 1 auto;
                min-width: 0;
                margin-left: 0 !important;
            }

            .sd-content .dataTables_wrapper .dataTables_info,
            .sd-content .dataTables_wrapper .dataTables_paginate {
                float: none !important;
                text-align: center !important;
                width: 100%;
            }

            .sd-content .dataTables_wrapper .dataTables_paginate .pagination {
                justify-content: center;
                flex-wrap: wrap;
                gap: 2px;
            }
        }

        /* Smartphone Extra Compact (< 576px) */
        @media (max-width: 575.98px) {
            .sd-content {
                padding: 0.65rem 0.4rem calc(var(--sd-bottom-nav-height) + 20px + env(safe-area-inset-bottom));
            }

            .sd-content > .container-fluid {
                padding-left: 0.25rem !important;
                padding-right: 0.25rem !important;
            }
        }
    </style>
    @include('layouts.partials._datatables_style')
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

    @include('layouts.partials._mobile_bottom_nav')
    @include('layouts.partials._change_password_modal')

    <!-- Scripts -->
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const shell = document.getElementById('sd-shell');
            const sidebar = document.getElementById('sd-sidebar');
            const toggleBtn = document.getElementById('sdMenuToggle');
            const bottomMenuBtn = document.getElementById('sdBottomMenuBtn');
            const closeBtn = document.getElementById('sdSidebarClose');
            const backdrop = document.getElementById('sd-backdrop');
            const sheetBackdrop = document.getElementById('sd-sheet-backdrop');

            const isMobile = () => window.innerWidth < 992;

            // Restore desktop sidebar state
            if (!isMobile() && localStorage.getItem('sd_sidebar_collapsed') === '1') {
                shell.classList.add('sidebar-collapsed');
            }

            function closeAllSheets() {
                document.querySelectorAll('.sd-bottom-sheet.open').forEach(el => {
                    el.classList.remove('open');
                    el.setAttribute('aria-hidden', 'true');
                });
                document.querySelectorAll('.sd-bnav-item[data-sd-sheet]').forEach(btn => btn.classList.remove('active'));
                if (sheetBackdrop) sheetBackdrop.classList.remove('show');
                if (!shell.classList.contains('mobile-drawer-open')) {
                    document.body.style.overflow = '';
                }
            }

            function openSheet(sheetId, triggerBtn) {
                const target = document.getElementById(sheetId);
                if (!target) return;
                const wasOpen = target.classList.contains('open');
                closeMobileDrawer();
                closeAllSheets();
                if (wasOpen) return;

                target.classList.add('open');
                target.setAttribute('aria-hidden', 'false');
                if (sheetBackdrop) sheetBackdrop.classList.add('show');
                if (triggerBtn) triggerBtn.classList.add('active');
                document.body.style.overflow = 'hidden';
            }

            function closeMobileDrawer() {
                shell.classList.remove('mobile-drawer-open');
                backdrop.classList.remove('show');
                bottomMenuBtn?.classList.remove('active');
                if (!document.querySelector('.sd-bottom-sheet.open')) {
                    document.body.style.overflow = '';
                }
            }

            function openMobileDrawer() {
                closeAllSheets();
                shell.classList.add('mobile-drawer-open');
                backdrop.classList.add('show');
                bottomMenuBtn?.classList.add('active');
                document.body.style.overflow = 'hidden';
            }

            function toggleMobileDrawer() {
                if (shell.classList.contains('mobile-drawer-open')) {
                    closeMobileDrawer();
                } else {
                    openMobileDrawer();
                }
            }

            if (toggleBtn) {
                toggleBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    if (isMobile()) {
                        toggleMobileDrawer();
                    } else {
                        shell.classList.toggle('sidebar-collapsed');
                        localStorage.setItem('sd_sidebar_collapsed', shell.classList.contains('sidebar-collapsed') ? '1' : '0');
                    }
                });
            }

            if (bottomMenuBtn) {
                bottomMenuBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    toggleMobileDrawer();
                });
            }

            // Bottom Sheet triggers & closers
            document.querySelectorAll('[data-sd-sheet]').forEach(btn => {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    openSheet(this.getAttribute('data-sd-sheet'), this);
                });
            });

            document.querySelectorAll('[data-sd-sheet-close]').forEach(el => {
                el.addEventListener('click', closeAllSheets);
            });

            if (sheetBackdrop) {
                sheetBackdrop.addEventListener('click', closeAllSheets);
            }

            // Mobile Account Sheet -> Change Password Modal handoff
            document.getElementById('sdMobileOpenChangePw')?.addEventListener('click', function () {
                closeAllSheets();
                setTimeout(() => {
                    const modalEl = document.getElementById('changePasswordModal');
                    if (modalEl) new bootstrap.Modal(modalEl).show();
                }, 200);
            });

            // Touch swipe-left to close mobile drawer smoothly
            if (sidebar) {
                let touchStartX = 0;
                let touchStartY = 0;
                sidebar.addEventListener('touchstart', function (e) {
                    if (e.touches.length === 1) {
                        touchStartX = e.touches[0].clientX;
                        touchStartY = e.touches[0].clientY;
                    }
                }, { passive: true });
                sidebar.addEventListener('touchend', function (e) {
                    if (!shell.classList.contains('mobile-drawer-open') || !e.changedTouches.length) return;
                    const dx = e.changedTouches[0].clientX - touchStartX;
                    const dy = Math.abs(e.changedTouches[0].clientY - touchStartY);
                    if (dx < -60 && dy < 70) {
                        closeMobileDrawer();
                    }
                }, { passive: true });
            }

            if (closeBtn) {
                closeBtn.addEventListener('click', closeMobileDrawer);
            }

            if (backdrop) {
                backdrop.addEventListener('click', closeMobileDrawer);
            }

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    if (shell.classList.contains('mobile-drawer-open')) closeMobileDrawer();
                    closeAllSheets();
                }
            });

            window.addEventListener('resize', function () {
                if (!isMobile()) {
                    closeMobileDrawer();
                    closeAllSheets();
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
        @if(\App\Models\AiSetting::isCopilotEnabled() && auth()->user()->hasAccessCopilot() && !request()->routeIs('ai.chat*')
            && app(\App\Services\Ai\Modules\ModuleAgentRegistry::class)->has($moduleCode))
            @include('ai.partials._floating_widget', [
                'aiModuleCode' => $moduleCode,
                'aiModuleName' => $moduleName,
            ])
        @endif
    @endauth

    @include('layouts.partials._date_thai_js')
    @stack('scripts')
</body>

</html>
