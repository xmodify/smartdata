@php
    $dateThai = $dateThai ?? DateThai($selectedDate);
    $initialPayload = [
        'selectedDate' => $selectedDate,
        'dateThai' => $dateThai,
        'isToday' => $isToday,
        'currentHour' => $currentHour,
        'updatedAt' => $updatedAt,
        'kpi' => $kpi,
        'hours' => $hours,
        'totalHourlyRow' => $totalHourlyRow,
        'roomRows' => $roomRows,
        'wards' => $wards,
        'dbError' => $dbError,
    ];
    $tvHospitalName = config('app.hospital_name', 'โรงพยาบาลหัวตะพาน');
@endphp
<!DOCTYPE html>
<html lang="th" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0268c7">
    <meta name="robots" content="noindex, nofollow">
    <title>SmartData TV | สถานการณ์บริการวันนี้</title>
    <link rel="icon" href="{{ asset('images/favicon.ico') }}" type="image/x-icon">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/favicon-16x16.png') }}">

    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fonts/sarabun.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fonts/prompt.css') }}">

    <style>
        /* ─── Theme Tokens (Light default / Dark toggle for reflective TVs) ─── */
        :root,
        [data-theme="light"] {
            --tv-bg: #eef2f7;
            --tv-surface: #ffffff;
            --tv-surface-alt: #f8fafc;
            --tv-surface-head: #f1f5f9;
            --tv-border: #e2e8f0;
            --tv-border-strong: #cbd5e1;
            --tv-text: #0f172a;
            --tv-text-muted: #64748b;
            --tv-text-soft: #94a3b8;
            --tv-shadow: 0 6px 20px rgba(15, 23, 42, 0.06);
            --tv-accent: #0268c7;
            --tv-accent-grad: linear-gradient(135deg, #034ea2 0%, #0268c7 60%, #38bdf8 100%);
            --tv-chip-bg: #f1f5f9;
            --tv-chip-text: #334155;
            --tv-bar-track: #e2e8f0;
            --tv-red-0-bg: #ffffff;
            --tv-red-0-fg: #cbd5e1;
            --tv-red-1-bg: #fff1f2;
            --tv-red-1-fg: #881337;
            --tv-red-2-bg: #ffe4e6;
            --tv-red-2-fg: #9f1239;
            --tv-red-3-bg: #fecdd3;
            --tv-red-3-fg: #881337;
            --tv-red-4-bg: #fda4af;
            --tv-red-4-fg: #4c0519;
            --tv-red-5-bg: #f43f5e;
            --tv-red-5-fg: #ffffff;
            --tv-red-6-bg: #be123c;
            --tv-red-6-fg: #ffffff;
            --tv-now-th-bg: #fee2e2;
            --tv-now-th-fg: #b91c1c;
            --tv-cell-sep-line: rgba(255, 255, 255, 0.72);
            --tv-wait-bg: #fef3c7;
            --tv-wait-fg: #92400e;
            --tv-wait-border: rgba(180, 83, 9, 0.30);
            --tv-footer-bg: #f1f5f9;
            --tv-row-hover: #f8fafc;
        }

        [data-theme="dark"] {
            --tv-bg: #0b1120;
            --tv-surface: #111a2e;
            --tv-surface-alt: #16223b;
            --tv-surface-head: #1a2742;
            --tv-border: #243352;
            --tv-border-strong: #33476f;
            --tv-text: #f1f5f9;
            --tv-text-muted: #94a3b8;
            --tv-text-soft: #64748b;
            --tv-shadow: 0 8px 26px rgba(0, 0, 0, 0.35);
            --tv-accent: #38bdf8;
            --tv-accent-grad: linear-gradient(135deg, #075985 0%, #0284c7 60%, #38bdf8 100%);
            --tv-chip-bg: #1e2d4d;
            --tv-chip-text: #e2e8f0;
            --tv-bar-track: #243352;
            --tv-red-0-bg: #111a2e;
            --tv-red-0-fg: #33476f;
            --tv-red-1-bg: #3b1420;
            --tv-red-1-fg: #fda4af;
            --tv-red-2-bg: #581829;
            --tv-red-2-fg: #fecdd3;
            --tv-red-3-bg: #7f1d35;
            --tv-red-3-fg: #ffe4e6;
            --tv-red-4-bg: #be123c;
            --tv-red-4-fg: #ffffff;
            --tv-red-5-bg: #e11d48;
            --tv-red-5-fg: #ffffff;
            --tv-red-6-bg: #fb7185;
            --tv-red-6-fg: #0f172a;
            --tv-now-th-bg: #4c111d;
            --tv-now-th-fg: #fca5a5;
            --tv-cell-sep-line: rgba(11, 17, 32, 0.55);
            --tv-wait-bg: #fde047;
            --tv-wait-fg: #422006;
            --tv-wait-border: rgba(250, 204, 21, 0.45);
            --tv-footer-bg: #17233d;
            --tv-row-hover: #17233d;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            font-family: 'Sarabun', 'Prompt', system-ui, -apple-system, sans-serif;
            background: var(--tv-bg);
            color: var(--tv-text);
            -webkit-font-smoothing: antialiased;
            transition: background-color 0.25s ease, color 0.25s ease;
        }

        /* ─── TV Shell: fit cleanly into 16:9 (100dvh) on large screens ─── */
        .tv-shell {
            display: flex;
            flex-direction: column;
            gap: clamp(8px, 1.05vh, 14px);
            padding: clamp(8px, 1.2vh, 16px) clamp(10px, 1.2vw, 20px);
            min-height: 100dvh;
        }

        @media (min-width: 1100px) and (min-height: 620px) {
            html,
            body {
                overflow: hidden;
                height: 100dvh;
            }
            .tv-shell {
                height: 100dvh;
                overflow: hidden;
            }
        }

        /* ─── Top Header ─── */
        .tv-header {
            background: var(--tv-surface);
            border: 1px solid var(--tv-border);
            border-radius: 16px;
            box-shadow: var(--tv-shadow);
            padding: clamp(8px, 1.05vh, 14px) clamp(14px, 1.4vw, 22px);
            position: relative;
            overflow: hidden;
            flex-shrink: 0;
        }

        .tv-header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .tv-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .tv-logo-box {
            width: clamp(42px, 4.6vh, 52px);
            height: clamp(42px, 4.6vh, 52px);
            border-radius: 14px;
            background: var(--tv-accent-grad);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(2, 104, 199, 0.28);
        }

        .tv-logo-box i {
            color: #fff;
            font-size: clamp(18px, 2.2vh, 24px);
        }

        .tv-live-dot {
            position: absolute;
            top: -3px;
            right: -3px;
            width: 13px;
            height: 13px;
            border-radius: 50%;
            background: #ef4444;
            border: 2px solid var(--tv-surface);
            animation: tvLivePulse 1.6s infinite;
        }

        @keyframes tvLivePulse {
            0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.72); }
            70% { box-shadow: 0 0 0 9px rgba(239, 68, 68, 0); }
            100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
        }

        .tv-title {
            font-family: 'Prompt', 'Sarabun', sans-serif;
            font-weight: 700;
            font-size: clamp(1.1rem, 2.2vh, 1.55rem);
            line-height: 1.2;
            color: var(--tv-text);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .tv-live-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            color: #dc2626;
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.30);
            border-radius: 999px;
            padding: 2px 9px;
        }

        [data-theme="dark"] .tv-live-badge {
            color: #fca5a5;
            background: rgba(239, 68, 68, 0.18);
        }

        .tv-live-badge-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #ef4444;
        }

        .tv-subtitle {
            font-size: clamp(0.8rem, 1.45vh, 0.96rem);
            color: var(--tv-text-muted);
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 2px;
        }

        .tv-clock {
            font-weight: 700;
            color: var(--tv-accent);
            font-variant-numeric: tabular-nums;
        }

        .tv-controls {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .tv-status-pill {
            background: var(--tv-chip-bg);
            color: var(--tv-chip-text);
            border: 1px solid var(--tv-border);
            border-radius: 999px;
            padding: 5px 12px;
            font-size: 0.78rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-variant-numeric: tabular-nums;
        }

        .tv-btn {
            border: 1px solid var(--tv-border);
            background: var(--tv-chip-bg);
            color: var(--tv-chip-text);
            border-radius: 999px;
            padding: 5px 11px;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.18s ease;
        }

        .tv-btn:hover {
            border-color: var(--tv-accent);
            color: var(--tv-accent);
        }

        .tv-btn.active {
            background: var(--tv-accent);
            color: #fff;
            border-color: var(--tv-accent);
        }

        .tv-progress-bar {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 3px;
            background: transparent;
        }

        .tv-progress-fill {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #0284c7, #38bdf8);
            transition: width 1s linear;
        }

        /* ─── Error Banner ─── */
        .tv-alert {
            background: rgba(245, 158, 11, 0.14);
            border: 1px solid rgba(245, 158, 11, 0.45);
            color: var(--tv-text);
            border-radius: 12px;
            padding: 7px 14px;
            font-size: 0.84rem;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* ─── KPI Strip ─── */
        .tv-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: clamp(8px, 1vw, 14px);
            flex-shrink: 0;
        }

        @media (max-width: 991.98px) {
            .tv-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 520px) {
            .tv-kpi-grid {
                grid-template-columns: 1fr;
            }
        }

        .tv-kpi-card {
            background: var(--tv-surface);
            border: 1px solid var(--tv-border);
            border-radius: 16px;
            box-shadow: var(--tv-shadow);
            padding: clamp(10px, 1.4vh, 18px) clamp(14px, 1.4vw, 22px);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-width: 0;
        }

        .tv-kpi-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: clamp(4px, 0.6vh, 8px);
        }

        .tv-kpi-label {
            font-size: clamp(0.8rem, 1.4vh, 0.95rem);
            font-weight: 700;
            color: var(--tv-text-muted);
        }

        .tv-kpi-icon {
            width: clamp(34px, 3.8vh, 42px);
            height: clamp(34px, 3.8vh, 42px);
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: clamp(0.95rem, 1.7vh, 1.15rem);
            flex-shrink: 0;
        }

        .tv-kpi-value {
            font-family: 'Prompt', 'Sarabun', sans-serif;
            font-weight: 700;
            font-size: clamp(1.65rem, 3.8vh, 2.65rem);
            line-height: 1.08;
            color: var(--tv-text);
            font-variant-numeric: tabular-nums;
            margin-bottom: clamp(3px, 0.5vh, 6px);
        }

        .tv-kpi-value .tv-pipe {
            color: var(--tv-text-soft);
            font-weight: 300;
            margin: 0 6px;
        }

        .tv-kpi-sub {
            font-size: clamp(0.76rem, 1.35vh, 0.9rem);
            color: var(--tv-text-muted);
            font-variant-numeric: tabular-nums;
        }

        /* ─── Heatmap Card ─── */
        .tv-heatmap-card {
            background: var(--tv-surface);
            border: 1px solid var(--tv-border);
            border-radius: 16px;
            box-shadow: var(--tv-shadow);
            display: flex;
            flex-direction: column;
            min-height: 220px;
            flex: 1 1 auto;
            overflow: hidden;
        }

        .tv-card-header {
            padding: clamp(7px, 1vh, 12px) clamp(14px, 1.3vw, 20px);
            border-bottom: 1px solid var(--tv-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            flex-shrink: 0;
        }

        .tv-section-title {
            font-family: 'Prompt', 'Sarabun', sans-serif;
            font-weight: 700;
            font-size: clamp(0.9rem, 1.65vh, 1.12rem);
            color: var(--tv-text);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .tv-section-sub {
            font-size: clamp(0.68rem, 1.15vh, 0.78rem);
            color: var(--tv-text-muted);
        }

        .tv-heatmap-scroll {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overflow-x: auto;
            scrollbar-width: thin;
            scrollbar-color: var(--tv-border-strong) transparent;
            position: relative;
        }

        .tv-heatmap-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: clamp(0.72rem, 1.32vh, 0.88rem);
            table-layout: auto;
        }

        .tv-heatmap-table thead th {
            position: sticky;
            top: 0;
            z-index: 6;
            background: var(--tv-surface-head);
            color: var(--tv-text-muted);
            font-weight: 700;
            padding: clamp(5px, 0.8vh, 8px) 3px;
            text-align: center;
            border-bottom: 1px solid var(--tv-border-strong);
            white-space: nowrap;
        }

        .tv-heatmap-table thead th.sticky-col {
            left: 0;
            z-index: 9;
            text-align: left;
            padding-left: 14px;
            padding-right: 10px;
            min-width: 185px;
        }

        .tv-heatmap-table tbody td {
            padding: clamp(4px, 0.72vh, 8px) 2px;
            border-bottom: 1px solid var(--tv-border);
            text-align: center;
            vertical-align: middle;
        }

        .tv-heatmap-table tbody tr:hover td.sticky-col {
            background: var(--tv-row-hover);
        }

        .tv-heatmap-table tbody td.sticky-col {
            position: sticky;
            left: 0;
            z-index: 4;
            background: var(--tv-surface);
            text-align: left;
            padding-left: 14px;
            padding-right: 10px;
            font-weight: 600;
            color: var(--tv-text);
            white-space: nowrap;
            max-width: 230px;
            overflow: hidden;
            text-overflow: ellipsis;
            box-shadow: 2px 0 6px rgba(15, 23, 42, 0.05);
        }

        .tv-heatmap-table tfoot td {
            position: sticky;
            bottom: 0;
            z-index: 6;
            padding: clamp(5px, 0.8vh, 9px) 2px;
            text-align: center;
            border-top: 2px solid var(--tv-border-strong);
            background: var(--tv-footer-bg);
            font-weight: 800;
        }

        .tv-heatmap-table tfoot td.sticky-col {
            left: 0;
            bottom: 0;
            z-index: 9;
            text-align: left;
            padding-left: 14px;
            padding-right: 10px;
            background: var(--tv-footer-bg);
            color: var(--tv-text);
            box-shadow: 2px -4px 10px rgba(15, 23, 42, 0.06);
        }

        .tv-hour-col {
            min-width: 44px;
        }

        .tv-range-office .tv-hour-col {
            min-width: 62px;
        }

        .tv-range-office .tv-heatmap-table {
            font-size: clamp(0.78rem, 1.5vh, 0.98rem);
        }

        .tv-heat-cell {
            font-weight: 700;
            border-right: 1px solid var(--tv-cell-sep-line);
            white-space: nowrap;
        }

        .tv-heat-pair {
            display: inline-flex;
            align-items: baseline;
            justify-content: center;
            gap: 1px;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .tv-heat-sep {
            opacity: 0.45;
            font-weight: 400;
            font-size: 0.82em;
        }

        .tv-heat-wait {
            font-size: 0.82em;
            line-height: 1.25;
        }

        .tv-heat-wait.no-wait {
            opacity: 0.55;
            font-weight: 500;
        }

        .tv-heat-wait.has-wait {
            background: var(--tv-wait-bg);
            color: var(--tv-wait-fg);
            border: 1px solid var(--tv-wait-border);
            padding: 0 3px;
            border-radius: 4px;
            font-weight: 800;
        }

        .red-0 { background-color: var(--tv-red-0-bg) !important; color: var(--tv-red-0-fg) !important; font-weight: 400 !important; }
        .red-1 { background-color: var(--tv-red-1-bg) !important; color: var(--tv-red-1-fg) !important; }
        .red-2 { background-color: var(--tv-red-2-bg) !important; color: var(--tv-red-2-fg) !important; }
        .red-3 { background-color: var(--tv-red-3-bg) !important; color: var(--tv-red-3-fg) !important; }
        .red-4 { background-color: var(--tv-red-4-bg) !important; color: var(--tv-red-4-fg) !important; }
        .red-5 { background-color: var(--tv-red-5-bg) !important; color: var(--tv-red-5-fg) !important; }
        .red-6 { background-color: var(--tv-red-6-bg) !important; color: var(--tv-red-6-fg) !important; }

        .legend-swatch {
            display: inline-block;
            width: 18px;
            height: 13px;
            border-radius: 4px;
            border: 1px solid rgba(15, 23, 42, 0.12);
        }

        .current-hour-th {
            background: var(--tv-now-th-bg) !important;
            color: var(--tv-now-th-fg) !important;
            border-top: 2px solid #dc2626 !important;
            border-left: 1.5px solid #dc2626 !important;
            border-right: 1.5px solid #dc2626 !important;
        }

        .current-hour-td {
            border-left: 1.5px solid rgba(220, 38, 38, 0.6) !important;
            border-right: 1.5px solid rgba(220, 38, 38, 0.6) !important;
        }

        .now-pill {
            display: block;
            width: fit-content;
            margin: 1px auto 0;
            font-size: 0.6rem;
            background: #dc2626;
            color: #fff;
            padding: 0 5px;
            border-radius: 99px;
            font-weight: 700;
            line-height: 1.35;
        }

        .tv-total-sum {
            background: var(--tv-footer-bg) !important;
            color: var(--tv-text) !important;
            padding-left: 6px !important;
            padding-right: 10px !important;
            white-space: nowrap;
        }

        /* ─── IPD Ward Strip ─── */
        .tv-ward-section {
            flex-shrink: 0;
        }

        .tv-ward-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: clamp(6px, 0.7vh, 8px);
        }

        .tv-ward-summary-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(22, 163, 74, 0.12);
            color: #15803d;
            border: 1px solid rgba(22, 163, 74, 0.28);
            border-radius: 999px;
            padding: 3px 12px;
            font-size: clamp(0.75rem, 1.3vh, 0.86rem);
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        [data-theme="dark"] .tv-ward-summary-badge {
            color: #86efac;
            background: rgba(34, 197, 94, 0.16);
        }

        .tv-ward-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: clamp(8px, 1vw, 14px);
        }

        @media (max-width: 991.98px) {
            .tv-ward-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 520px) {
            .tv-ward-grid {
                grid-template-columns: 1fr;
            }
        }

        .tv-ward-card {
            background: var(--tv-surface);
            border: 1px solid var(--tv-border);
            border-radius: 14px;
            box-shadow: var(--tv-shadow);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .tv-ward-strip {
            height: 5px;
            width: 100%;
        }

        .tv-ward-body {
            padding: clamp(8px, 1.1vh, 13px) clamp(12px, 1.2vw, 16px);
            display: flex;
            flex-direction: column;
            gap: clamp(4px, 0.6vh, 6px);
        }

        .tv-ward-name {
            font-weight: 700;
            font-size: clamp(0.84rem, 1.5vh, 1rem);
            color: var(--tv-text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .tv-ward-num {
            font-family: 'Prompt', 'Sarabun', sans-serif;
            font-weight: 700;
            font-size: clamp(1.35rem, 2.7vh, 1.95rem);
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }

        .tv-progress {
            height: 7px;
            border-radius: 99px;
            background: var(--tv-bar-track);
            overflow: hidden;
        }

        .tv-progress > div {
            height: 100%;
            border-radius: 99px;
            transition: width 0.35s ease;
        }

        .tv-ward-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            font-size: clamp(0.72rem, 1.22vh, 0.82rem);
            color: var(--tv-text-muted);
            font-variant-numeric: tabular-nums;
        }

        /* ─── Semantic Text Helpers (Dark-safe) ─── */
        .c-blue { color: #0268c7; }
        .c-red { color: #dc2626; }
        .c-green { color: #16a34a; }
        .c-amber { color: #d97706; }
        .c-cyan { color: #0891b2; }
        [data-theme="dark"] .c-blue { color: #60a5fa; }
        [data-theme="dark"] .c-red { color: #f87171; }
        [data-theme="dark"] .c-green { color: #4ade80; }
        [data-theme="dark"] .c-amber { color: #fbbf24; }
        [data-theme="dark"] .c-cyan { color: #22d3ee; }

        .tv-spin {
            animation: tvSpin 0.8s linear infinite;
        }
        @keyframes tvSpin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
<div class="tv-shell" id="tvShell">

    <!-- Top Bar -->
    <header class="tv-header">
        <div class="tv-header-inner">
            <div class="tv-brand">
                <div class="tv-logo-box">
                    <i class="fas fa-tower-broadcast"></i>
                    <span class="tv-live-dot" title="LIVE"></span>
                </div>
                <div class="min-w-0">
                    <h1 class="tv-title">
                        <span>สถานการณ์บริการวันนี้</span>
                        <span class="tv-live-badge"><span class="tv-live-badge-dot"></span>LIVE</span>
                    </h1>
                    <div class="tv-subtitle">
                        <span><i class="fas fa-hospital me-1"></i>{{ $tvHospitalName }}</span>
                        <span class="tv-clock"><i class="far fa-clock me-1"></i><span id="tvLiveClock">กำลังโหลดเวลา...</span></span>
                    </div>
                </div>
            </div>

            <div class="tv-controls">
                <span class="tv-status-pill" title="เวลาที่ดึงข้อมูลล่าสุดจาก HOSxP">
                    <i class="fas fa-rotate" id="tvRefreshIcon"></i>
                    <span>อัปเดต <strong id="tvUpdatedAt">{{ $updatedAt }}</strong> น.</span>
                    <span style="opacity:0.5;">•</span>
                    <span id="tvCountdown">60s</span>
                </span>

                <div class="d-inline-flex gap-1" role="group" aria-label="เลือกช่วงชั่วโมง">
                    <button type="button" class="tv-btn" id="btnRangeOffice" onclick="setHourRange('office')" title="แสดงช่วงเวลาราชการ 06:00–20:00 น. ตัวเลขใหญ่ขึ้น">
                        06–20 น.
                    </button>
                    <button type="button" class="tv-btn active" id="btnRangeAll" onclick="setHourRange('all')" title="แสดงครบ 24 ชั่วโมง 00:00–23:00 น.">
                        00–23 น.
                    </button>
                </div>

                <button type="button" class="tv-btn" id="btnThemeToggle" onclick="toggleTheme()" title="สลับโหมดสว่าง / โหมดมืด">
                    <i class="fas fa-moon" id="themeIcon"></i>
                    <span id="themeLabel">โหมดมืด</span>
                </button>

                <button type="button" class="tv-btn" id="btnFullscreen" onclick="toggleFullscreen()" title="แสดงเต็มจอทีวี">
                    <i class="fas fa-expand" id="fsIcon"></i>
                </button>

                <button type="button" class="tv-btn" onclick="manualRefresh()" title="รีเฟรชข้อมูลเดี๋ยวนี้">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>
        </div>
        <div class="tv-progress-bar">
            <div class="tv-progress-fill" id="tvProgressFill"></div>
        </div>
    </header>

    <!-- Error Banner (shown only if HOSxP unreachable; keeps previous numbers on screen) -->
    <div class="tv-alert {{ $dbError ? '' : 'd-none' }}" id="tvDbAlert">
        <i class="fas fa-triangle-exclamation c-amber"></i>
        <span id="tvDbAlertText">{{ $dbError ? 'ไม่สามารถเชื่อมต่อฐานข้อมูล HOSxP ได้ชั่วคราว — แสดงข้อมูลล่าสุดที่มีอยู่' : '' }}</span>
    </div>

    <!-- 1. Top KPI Strip -->
    <section class="tv-kpi-grid" aria-label="สรุปตัวเลขบริการวันนี้">
        <!-- Total Visits -->
        <div class="tv-kpi-card">
            <div class="tv-kpi-top">
                <span class="tv-kpi-label">ผู้รับบริการวันนี้</span>
                <span class="tv-kpi-icon" style="background: rgba(2, 104, 199, 0.14); color: #0268c7;">
                    <i class="fas fa-users"></i>
                </span>
            </div>
            <div class="tv-kpi-value" id="kpiTotalVisits">{{ number_format($kpi['total_visits']) }}</div>
            <div class="tv-kpi-sub">
                OPD <strong class="c-blue" id="kpiOpdVisits">{{ number_format($kpi['opd_visits']) }}</strong>
                &bull; ER <strong class="c-red" id="kpiErVisits">{{ number_format($kpi['er_visits']) }}</strong>
            </div>
        </div>

        <!-- Admit | Discharge -->
        <div class="tv-kpi-card">
            <div class="tv-kpi-top">
                <span class="tv-kpi-label">Admit | Discharge</span>
                <span class="tv-kpi-icon" style="background: rgba(22, 163, 74, 0.14); color: #16a34a;">
                    <i class="fas fa-right-left"></i>
                </span>
            </div>
            <div class="tv-kpi-value">
                <span class="c-red" id="kpiAdmitToday">{{ number_format($kpi['admit_today']) }}</span><span class="tv-pipe">|</span><span class="c-green" id="kpiDischargeToday">{{ number_format($kpi['discharge_today']) }}</span>
            </div>
            <div class="tv-kpi-sub">
                Admit <strong class="c-red" id="kpiAdmitSub">{{ number_format($kpi['admit_today']) }}</strong>
                &bull; Discharge <strong class="c-green" id="kpiDischargeSub">{{ number_format($kpi['discharge_today']) }}</strong>
            </div>
        </div>

        <!-- Refer Out | Refer In -->
        <div class="tv-kpi-card">
            <div class="tv-kpi-top">
                <span class="tv-kpi-label">Refer Out | Refer In</span>
                <span class="tv-kpi-icon" style="background: rgba(220, 38, 38, 0.14); color: #dc2626;">
                    <i class="fas fa-ambulance"></i>
                </span>
            </div>
            <div class="tv-kpi-value">
                <span class="c-red" id="kpiReferOut">{{ number_format($kpi['refer_out_today']) }}</span><span class="tv-pipe">|</span><span class="c-cyan" id="kpiReferIn">{{ number_format($kpi['refer_in_today']) }}</span>
            </div>
            <div class="tv-kpi-sub">
                ส่งออก <strong class="c-red" id="kpiReferOutSub">{{ number_format($kpi['refer_out_today']) }}</strong>
                &bull; รับเข้า <strong class="c-cyan" id="kpiReferInSub">{{ number_format($kpi['refer_in_today']) }}</strong>
            </div>
        </div>

        <!-- OPD Waiting Time -->
        <div class="tv-kpi-card">
            <div class="tv-kpi-top">
                <span class="tv-kpi-label">OPD Waiting Time</span>
                <span class="tv-kpi-icon" style="background: rgba(234, 88, 12, 0.14); color: #ea580c;">
                    <i class="fas fa-stopwatch"></i>
                </span>
            </div>
            <div class="tv-kpi-value" id="kpiWaitMain">—</div>
            <div class="tv-kpi-sub" id="kpiWaitSub">กำลังคำนวณ...</div>
        </div>
    </section>

    <!-- 2. Per-Room Crowding Heatmap (No drilldown / aggregate only) -->
    <section class="tv-heatmap-card" aria-label="ความแออัดห้องตรวจ OPD รายชั่วโมง">
        <div class="tv-card-header">
            <div>
                <h2 class="tv-section-title">
                    <i class="fas fa-fire-flame-curved c-red"></i>
                    <span>ความแออัดห้องตรวจ OPD รายชั่วโมง (<span id="heatmapDateThai">{{ $dateThai }}</span>)</span>
                </h2>
                <div class="tv-section-sub">
                    ปริมาณผู้รับบริการแยกตามช่วงเวลา รูปแบบ <strong>มา|รอ</strong> (ค้างรอ ณ ปัจจุบัน) &bull; ไล่เฉดสีแดงตามความหนาแน่น
                </div>
            </div>
            <div class="d-inline-flex align-items-center gap-1" style="font-size: 0.74rem; color: var(--tv-text-muted);">
                <span class="me-1">น้อย</span>
                <span class="legend-swatch red-1"></span>
                <span class="legend-swatch red-2"></span>
                <span class="legend-swatch red-3"></span>
                <span class="legend-swatch red-4"></span>
                <span class="legend-swatch red-5"></span>
                <span class="legend-swatch red-6"></span>
                <span class="ms-1">แออัดมาก</span>
            </div>
        </div>

        <div class="tv-heatmap-scroll" id="heatmapScrollBox">
            <table class="tv-heatmap-table" id="heatmapTable">
                <thead>
                    <tr id="heatmapTheadRow"></tr>
                </thead>
                <tbody id="heatmapTbody"></tbody>
                <tfoot>
                    <tr id="heatmapTfootRow"></tr>
                </tfoot>
            </table>
        </div>
    </section>

    <!-- 3. Active IPD Patients by Ward (Non-clickable / aggregate only) -->
    <section class="tv-ward-section" aria-label="ผู้ป่วยในกำลัง Admit ปัจจุบัน">
        <div class="tv-ward-head">
            <h2 class="tv-section-title">
                <i class="fas fa-bed-pulse c-green"></i>
                <span>ผู้ป่วยในที่กำลัง Admit ปัจจุบัน (แยกตามหอผู้ป่วย)</span>
            </h2>
            <span class="tv-ward-summary-badge" id="wardSummaryBadge">
                กำลัง Admit รวม {{ number_format($kpi['active_ipd_total']) }} ราย ({{ count($wards) }} ตึก)
                @if($kpi['total_beds'] > 0)
                    &bull; ครองเตียง {{ number_format($kpi['occupancy_rate'], 1) }}%
                @endif
            </span>
        </div>
        <div class="tv-ward-grid" id="wardGrid"></div>
    </section>

</div>

<script>
(function () {
    const DATA_URL = @json(route('hosxp.tv.data'));
    const REFRESH_INTERVAL_SEC = 60;
    const THEME_KEY = 'smartdata_hosxp_tv_theme';
    const RANGE_KEY = 'smartdata_hosxp_tv_hour_range';

    let state = @json($initialPayload);
    let hourRange = localStorage.getItem(RANGE_KEY) === 'office' ? 'office' : 'all';
    let remainingSec = REFRESH_INTERVAL_SEC;
    let isFetching = false;
    let lastKnownDate = state.selectedDate || todayIsoLocal();
    let autoScrollPaused = false;
    let autoScrollDir = 1;
    let autoScrollHoldUntil = 0;

    function todayIsoLocal() {
        const d = new Date();
        const pad = n => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    }

    function escapeHtml(val) {
        return String(val ?? '').replace(/[&<>"']/g, ch => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        }[ch]));
    }

    function fmtNum(n) {
        return Number(n || 0).toLocaleString('en-US');
    }

    function heatLevel(val) {
        if (val <= 0) return 0;
        if (val <= 5) return 1;
        if (val <= 15) return 2;
        if (val <= 25) return 3;
        if (val <= 40) return 4;
        if (val <= 60) return 5;
        return 6;
    }

    function getVisibleHours() {
        if (hourRange === 'office') {
            return Array.from({ length: 15 }, (_, i) => i + 6); // 06..20
        }
        return Array.from({ length: 24 }, (_, i) => i); // 00..23
    }

    // ─── Theme & Hour Range ───
    function applyTheme(theme) {
        const normalized = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', normalized);
        const icon = document.getElementById('themeIcon');
        const label = document.getElementById('themeLabel');
        if (icon && label) {
            if (normalized === 'dark') {
                icon.className = 'fas fa-sun';
                label.textContent = 'โหมดสว่าง';
            } else {
                icon.className = 'fas fa-moon';
                label.textContent = 'โหมดมืด';
            }
        }
        try { localStorage.setItem(THEME_KEY, normalized); } catch (_) {}
    }

    window.toggleTheme = function () {
        const current = document.documentElement.getAttribute('data-theme') || 'light';
        applyTheme(current === 'dark' ? 'light' : 'dark');
    };

    window.setHourRange = function (range) {
        hourRange = range === 'office' ? 'office' : 'all';
        try { localStorage.setItem(RANGE_KEY, hourRange); } catch (_) {}
        document.getElementById('btnRangeOffice')?.classList.toggle('active', hourRange === 'office');
        document.getElementById('btnRangeAll')?.classList.toggle('active', hourRange === 'all');
        document.getElementById('tvShell')?.classList.toggle('tv-range-office', hourRange === 'office');
        renderHeatmap(state);
    };

    window.toggleFullscreen = function () {
        try {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen?.();
            } else {
                document.exitFullscreen?.();
            }
        } catch (_) {}
    };

    document.addEventListener('fullscreenchange', function () {
        const icon = document.getElementById('fsIcon');
        if (icon) {
            icon.className = document.fullscreenElement ? 'fas fa-compress' : 'fas fa-expand';
        }
    });

    // ─── Live Thai Buddhist Era Clock ───
    (function startClock() {
        const el = document.getElementById('tvLiveClock');
        const days = ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'];
        const months = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        const pad = n => String(n).padStart(2, '0');

        function tick() {
            const now = new Date();
            if (el) {
                el.textContent = `วัน${days[now.getDay()]}ที่ ${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear() + 543} • ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())} น.`;
            }
            const todayNow = todayIsoLocal();
            if (todayNow !== lastKnownDate) {
                lastKnownDate = todayNow;
                fetchData(true);
            }
        }
        tick();
        setInterval(tick, 1000);
    })();

    // ─── Renderers ───
    function renderKpis(data) {
        const k = data.kpi || {};
        document.getElementById('kpiTotalVisits').textContent = fmtNum(k.total_visits);
        document.getElementById('kpiOpdVisits').textContent = fmtNum(k.opd_visits);
        document.getElementById('kpiErVisits').textContent = fmtNum(k.er_visits);
        document.getElementById('kpiAdmitToday').textContent = fmtNum(k.admit_today);
        document.getElementById('kpiDischargeToday').textContent = fmtNum(k.discharge_today);
        document.getElementById('kpiAdmitSub').textContent = fmtNum(k.admit_today);
        document.getElementById('kpiDischargeSub').textContent = fmtNum(k.discharge_today);
        document.getElementById('kpiReferOut').textContent = fmtNum(k.refer_out_today);
        document.getElementById('kpiReferIn').textContent = fmtNum(k.refer_in_today);
        document.getElementById('kpiReferOutSub').textContent = fmtNum(k.refer_out_today);
        document.getElementById('kpiReferInSub').textContent = fmtNum(k.refer_in_today);

        const waitMain = document.getElementById('kpiWaitMain');
        const waitSub = document.getElementById('kpiWaitSub');
        if (k.opd_wait_avg_min !== null && k.opd_wait_avg_min !== undefined) {
            const totalMin = Math.round(Number(k.opd_wait_avg_min));
            const h = Math.floor(totalMin / 60);
            const m = totalMin % 60;
            const cls = totalMin > 90 ? 'c-red' : (totalMin > 60 ? 'c-amber' : 'c-green');
            const unitStyle = 'font-size:0.55em;font-weight:600;color:var(--tv-text-muted);';
            waitMain.innerHTML = h > 0
                ? `<span class="${cls}">${h} <span style="${unitStyle}">ชม.</span> ${m} <span style="${unitStyle}">นาที</span></span>`
                : `<span class="${cls}">${m} <span style="${unitStyle}">นาที</span></span>`;
        } else {
            waitMain.innerHTML = '<span style="color:var(--tv-text-soft);">&mdash;</span>';
        }

        const cases = Number(k.opd_wait_cases || 0);
        if (cases > 0) {
            const docMin = Math.round(Number(k.opd_doctor_wait_min || 0));
            const dh = Math.floor(docMin / 60);
            const dm = docMin % 60;
            const docText = dh > 0 ? `${dh} ชม. ${dm} นาที` : `${dm} นาที`;
            waitSub.innerHTML = `รอพบแพทย์ <strong style="color:var(--tv-text);">${docText}</strong> &bull; ${fmtNum(cases)} ราย`;
        } else {
            waitSub.textContent = 'ยังไม่มีข้อมูลครบขั้นตอน';
        }
    }

    function renderHeatmap(data) {
        const visibleHours = getVisibleHours();
        const curH = data.currentHour === null || data.currentHour === undefined ? null : Number(data.currentHour);
        const rooms = Array.isArray(data.roomRows) ? data.roomRows : [];
        const totalRow = data.totalHourlyRow || { hours: [], waiting_hours: [], total: 0, total_waiting: 0 };

        document.getElementById('heatmapDateThai').textContent = data.dateThai || '-';

        // Header
        let thHtml = '<th class="sticky-col">ห้องตรวจ / จุดบริการ OPD</th>';
        visibleHours.forEach(h => {
            const isNow = curH === h;
            const lbl = String(h).padStart(2, '0');
            thHtml += `<th class="tv-hour-col ${isNow ? 'current-hour-th' : ''}"><div>${lbl}</div>${isNow ? '<span class="now-pill">ตอนนี้</span>' : ''}</th>`;
        });
        thHtml += '<th style="min-width:82px;">รวม<div style="font-size:0.65em;font-weight:500;opacity:0.75;">มา|รอ</div></th>';
        document.getElementById('heatmapTheadRow').innerHTML = thHtml;

        // Body
        let tbHtml = '';
        if (rooms.length === 0) {
            tbHtml = `<tr><td colspan="${visibleHours.length + 2}" class="py-4" style="color:var(--tv-text-muted);">ยังไม่มีข้อมูลคิวห้องตรวจในวันนี้</td></tr>`;
        } else {
            rooms.forEach(room => {
                let rowHtml = `<tr><td class="sticky-col" title="${escapeHtml(room.label)}">${escapeHtml(room.label)}</td>`;
                visibleHours.forEach(h => {
                    const val = Number((room.hours && room.hours[h]) || 0);
                    const wait = Number((room.waiting_hours && room.waiting_hours[h]) || 0);
                    const lvl = heatLevel(val);
                    const isNow = curH === h;
                    if (val > 0) {
                        rowHtml += `<td class="tv-heat-cell red-${lvl} ${isNow ? 'current-hour-td' : ''}"><span class="tv-heat-pair"><span>${fmtNum(val)}</span><span class="tv-heat-sep">|</span><span class="tv-heat-wait ${wait > 0 ? 'has-wait' : 'no-wait'}">${fmtNum(wait)}</span></span></td>`;
                    } else {
                        rowHtml += `<td class="tv-heat-cell red-0 ${isNow ? 'current-hour-td' : ''}">&middot;</td>`;
                    }
                });
                const rTotal = Number(room.total_vns || 0);
                const rWait = Number(room.total_waiting || 0);
                rowHtml += `<td class="fw-bold" style="background:var(--tv-surface-alt);white-space:nowrap;padding-right:10px;"><span class="tv-heat-pair"><span>${fmtNum(rTotal)}</span><span class="tv-heat-sep">|</span><span class="tv-heat-wait ${rWait > 0 ? 'has-wait' : 'no-wait'}">${fmtNum(rWait)}</span></span></td></tr>`;
                tbHtml += rowHtml;
            });
        }
        document.getElementById('heatmapTbody').innerHTML = tbHtml;

        // Footer (Total Row)
        let tfHtml = '<td class="sticky-col"><i class="fas fa-users c-blue me-2"></i>รวมผู้รับบริการทั้งหมด</td>';
        visibleHours.forEach(h => {
            const val = Number((totalRow.hours && totalRow.hours[h]) || 0);
            const wait = Number((totalRow.waiting_hours && totalRow.waiting_hours[h]) || 0);
            const lvl = heatLevel(val);
            const isNow = curH === h;
            if (val > 0) {
                tfHtml += `<td class="tv-heat-cell red-${lvl} ${isNow ? 'current-hour-td' : ''}"><span class="tv-heat-pair"><span>${fmtNum(val)}</span><span class="tv-heat-sep">|</span><span class="tv-heat-wait ${wait > 0 ? 'has-wait' : 'no-wait'}">${fmtNum(wait)}</span></span></td>`;
            } else {
                tfHtml += `<td class="tv-heat-cell red-0 ${isNow ? 'current-hour-td' : ''}">&middot;</td>`;
            }
        });
        const gTotal = Number(totalRow.total || 0);
        const gWait = Number(totalRow.total_waiting || 0);
        tfHtml += `<td class="tv-total-sum"><span class="tv-heat-pair"><span>${fmtNum(gTotal)}</span><span class="tv-heat-sep">|</span><span class="tv-heat-wait ${gWait > 0 ? 'has-wait' : 'no-wait'}">${fmtNum(gWait)}</span></span></td>`;
        document.getElementById('heatmapTfootRow').innerHTML = tfHtml;
    }

    function renderWards(data) {
        const k = data.kpi || {};
        const wards = Array.isArray(data.wards) ? data.wards : [];
        const totalBeds = Number(k.total_beds || 0);
        const occText = totalBeds > 0 ? ` &bull; ครองเตียง ${Number(k.occupancy_rate || 0).toFixed(1)}%` : '';
        document.getElementById('wardSummaryBadge').innerHTML =
            `กำลัง Admit รวม ${fmtNum(k.active_ipd_total)} ราย (${fmtNum(wards.length)} ตึก)${occText}`;

        const grid = document.getElementById('wardGrid');
        if (wards.length === 0) {
            grid.innerHTML = '<div class="tv-ward-card p-3 text-center" style="grid-column:1/-1;color:var(--tv-text-muted);">ไม่พบข้อมูลหอผู้ป่วยในขณะนี้</div>';
            return;
        }

        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        grid.innerHTML = wards.map(w => {
            const admitCnt = Number(w.admit_count || 0);
            const bedQty = Number(w.bed_qty || 0);
            const occ = Number(w.occupancy_rate || 0);

            let color = '#94a3b8', bg = isDark ? 'rgba(148,163,184,0.16)' : '#f1f5f9', fg = isDark ? '#cbd5e1' : '#64748b', label = 'ว่าง';
            if (admitCnt > 0) {
                if (occ >= 90) {
                    color = '#dc2626';
                    bg = isDark ? 'rgba(239,68,68,0.2)' : '#fee2e2';
                    fg = isDark ? '#fca5a5' : '#b91c1c';
                    label = occ > 100 ? 'เกินเตียง' : 'หนาแน่นมาก';
                } else if (occ >= 70) {
                    color = '#ea580c';
                    bg = isDark ? 'rgba(249,115,22,0.2)' : '#ffedd5';
                    fg = isDark ? '#fdba74' : '#c2410c';
                    label = 'ค่อนข้างแน่น';
                } else {
                    color = '#16a34a';
                    bg = isDark ? 'rgba(34,197,94,0.2)' : '#dcfce7';
                    fg = isDark ? '#86efac' : '#15803d';
                    label = 'ปกติ';
                }
            }
            const barW = Math.min(100, Math.max(0, occ));
            const todayBadge = Number(w.admit_today || 0) > 0
                ? `<span class="badge rounded-pill" style="background:rgba(22,163,74,0.16);color:${isDark ? '#86efac' : '#15803d'};">+${fmtNum(w.admit_today)} วันนี้</span>`
                : '';

            return `
                <div class="tv-ward-card">
                    <div class="tv-ward-strip" style="background:${color};"></div>
                    <div class="tv-ward-body">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div class="tv-ward-name" title="${escapeHtml(w.name)}">${escapeHtml(w.name)}</div>
                            <span class="badge rounded-pill flex-shrink-0" style="background:${bg};color:${fg};font-size:0.7rem;">${label}</span>
                        </div>
                        <div class="d-flex align-items-baseline justify-content-between gap-2">
                            <div>
                                <span class="tv-ward-num" style="color:${color};">${fmtNum(admitCnt)}</span>
                                <span style="font-size:0.8rem;color:var(--tv-text-muted);font-weight:600;">ราย</span>
                            </div>
                            <div class="text-end" style="font-size:0.78rem;color:var(--tv-text-muted);line-height:1.15;">
                                ${bedQty > 0
                                    ? `<div>${fmtNum(bedQty)} เตียง</div><div class="fw-bold" style="color:${color};">${occ.toFixed(1)}%</div>`
                                    : '<span>ไม่ระบุเตียง</span>'}
                            </div>
                        </div>
                        <div class="tv-progress"><div style="width:${barW}%;background:${color};"></div></div>
                        <div class="tv-ward-meta">
                            <div class="d-inline-flex align-items-center gap-2">
                                <span><i class="fas fa-mars c-blue"></i> ${fmtNum(w.male_count)}</span>
                                <span><i class="fas fa-venus c-red"></i> ${fmtNum(w.female_count)}</span>
                            </div>
                            ${todayBadge}
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    function renderAll(data) {
        renderKpis(data);
        renderHeatmap(data);
        renderWards(data);
        document.getElementById('tvUpdatedAt').textContent = data.updatedAt || '-';

        const alertEl = document.getElementById('tvDbAlert');
        const alertText = document.getElementById('tvDbAlertText');
        if (data.dbError) {
            alertEl.classList.remove('d-none');
            alertText.textContent = 'ไม่สามารถเชื่อมต่อฐานข้อมูล HOSxP ได้ชั่วคราว — แสดงข้อมูลล่าสุดที่มีอยู่';
        } else {
            alertEl.classList.add('d-none');
        }
    }

    // Re-render ward badge colors when theme switches
    const origToggleTheme = window.toggleTheme;
    window.toggleTheme = function () {
        origToggleTheme();
        renderWards(state);
    };

    // ─── Auto Refresh (flicker-free AJAX) ───
    function updateCountdownUI() {
        const el = document.getElementById('tvCountdown');
        const bar = document.getElementById('tvProgressFill');
        if (el) el.textContent = `${remainingSec}s`;
        if (bar) {
            const pct = ((REFRESH_INTERVAL_SEC - remainingSec) / REFRESH_INTERVAL_SEC) * 100;
            bar.style.width = `${Math.max(0, Math.min(100, pct))}%`;
        }
    }

    async function fetchData(force = false) {
        if (isFetching) return;
        isFetching = true;
        const icon = document.getElementById('tvRefreshIcon');
        icon?.classList.add('tv-spin');

        try {
            const res = await fetch(DATA_URL + (force ? '?t=' + Date.now() : ''), {
                headers: { 'Accept': 'application/json' },
                cache: 'no-store'
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();

            if (data.success) {
                state = data;
                lastKnownDate = data.selectedDate || lastKnownDate;
                renderAll(state);
            } else {
                const alertEl = document.getElementById('tvDbAlert');
                const alertText = document.getElementById('tvDbAlertText');
                alertEl.classList.remove('d-none');
                alertText.textContent = 'ไม่สามารถเชื่อมต่อฐานข้อมูล HOSxP ได้ชั่วคราว — แสดงข้อมูลล่าสุดที่มีอยู่';
            }
        } catch (_) {
            const alertEl = document.getElementById('tvDbAlert');
            const alertText = document.getElementById('tvDbAlertText');
            alertEl.classList.remove('d-none');
            alertText.textContent = 'ขาดการเชื่อมต่อชั่วคราว — ระบบจะลองอัปเดตใหม่อัตโนมัติ';
        } finally {
            isFetching = false;
            remainingSec = REFRESH_INTERVAL_SEC;
            updateCountdownUI();
            icon?.classList.remove('tv-spin');
        }
    }

    window.manualRefresh = function () {
        fetchData(true);
    };

    setInterval(function () {
        if (isFetching) return;
        remainingSec -= 1;
        if (remainingSec <= 0) {
            fetchData(false);
        } else {
            updateCountdownUI();
        }
    }, 1000);

    // ─── Gentle auto-scroll only when heatmap rows overflow vertically ───
    const scrollBox = document.getElementById('heatmapScrollBox');
    if (scrollBox) {
        scrollBox.addEventListener('mouseenter', () => { autoScrollPaused = true; });
        scrollBox.addEventListener('mouseleave', () => { autoScrollPaused = false; });
        setInterval(function () {
            if (autoScrollPaused || Date.now() < autoScrollHoldUntil) return;
            const maxScroll = scrollBox.scrollHeight - scrollBox.clientHeight;
            if (maxScroll <= 10) return;

            scrollBox.scrollTop += autoScrollDir * 1;
            if (scrollBox.scrollTop >= maxScroll) {
                autoScrollDir = -1;
                autoScrollHoldUntil = Date.now() + 3500;
            } else if (scrollBox.scrollTop <= 0) {
                autoScrollDir = 1;
                autoScrollHoldUntil = Date.now() + 3500;
            }
        }, 70);
    }

    // ─── Screen Wake Lock (keeps Smart TV / tablet awake where supported) ───
    async function requestWakeLock() {
        try {
            if ('wakeLock' in navigator) {
                await navigator.wakeLock.request('screen');
            }
        } catch (_) {}
    }
    requestWakeLock();
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') requestWakeLock();
    });

    // ─── Initial Paint ───
    const savedTheme = localStorage.getItem(THEME_KEY) || 'light';
    applyTheme(savedTheme);
    setHourRange(hourRange);
    renderKpis(state);
    renderWards(state);
    updateCountdownUI();
})();
</script>
</body>
</html>
