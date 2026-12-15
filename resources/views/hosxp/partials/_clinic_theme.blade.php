@php
    $accent = $accent ?? '#f97316';
    $accentDark = $accentDark ?? '#ea580c';
    $accentLight = $accentLight ?? '#fff7ed';
    $accentBorder = $accentBorder ?? '#fed7aa';
@endphp
@once
@push('styles')
<style>
    :root {
        --clinic-accent: {{ $accent }};
        --clinic-accent-dark: {{ $accentDark }};
        --clinic-accent-light: {{ $accentLight }};
        --clinic-accent-border: {{ $accentBorder }};
    }

    .clinic-header {
        background: #fff;
        border-radius: 14px;
        padding: 1rem 1.25rem;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        margin-bottom: 1.25rem;
        border: 1px solid #f1f5f9;
    }

    .text-clinic { color: var(--clinic-accent-dark) !important; }
    .bg-clinic { background-color: var(--clinic-accent) !important; }
    .bg-pastel-clinic { background-color: var(--clinic-accent-light) !important; }

    .btn-clinic {
        background-color: var(--clinic-accent) !important;
        border-color: var(--clinic-accent) !important;
        color: #fff !important;
        transition: all 0.2s ease;
    }
    .btn-clinic:hover {
        background-color: var(--clinic-accent-dark) !important;
        border-color: var(--clinic-accent-dark) !important;
    }

    .clinic-filter-form {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
    }

    .clinic-date-group { width: 155px; }
    .clinic-shift-group { width: 230px; }
    .clinic-budget-group { width: 235px; }

    /* Module theme override only (standard DataTables CSS is loaded globally from _datatables_style) */
    .dataTables_wrapper .dataTables_paginate .paginate_button.current,
    .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
        background: var(--clinic-accent) !important;
        border-color: var(--clinic-accent) !important;
        color: #fff !important;
    }
    table.dataTable thead th {
        color: var(--clinic-accent-dark) !important;
    }

    .clinic-tabs-wrap {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
    }
    .clinic-tabs-wrap::-webkit-scrollbar { display: none; }
    .clinic-tabs-wrap .nav { flex-wrap: nowrap; }
    .clinic-tabs-wrap .nav-link { white-space: nowrap; }

    .clinic-kpi-card {
        border: 1px solid #f1f5f9;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        transition: transform 0.2s ease;
        height: 100%;
    }
    .clinic-kpi-card:hover { transform: translateY(-2px); }
    .clinic-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }

    .flatpickr-today-button {
        padding: 10px;
        text-align: center;
        border-top: 1px solid #e6e6e6;
        cursor: pointer;
        font-weight: 700;
        color: var(--clinic-accent-dark);
        background: #f8f9fa;
    }
    .flatpickr-today-button:hover { background: var(--clinic-accent-light); }

    @media (max-width: 991.98px) {
        .clinic-filter-form { width: 100%; }
        .clinic-date-group,
        .clinic-shift-group,
        .clinic-budget-group {
            width: 100%;
            max-width: 100%;
        }
        .clinic-filter-form .form-control,
        .clinic-filter-form .form-select {
            font-size: 16px !important;
        }
    }
</style>
@endpush
@endonce
