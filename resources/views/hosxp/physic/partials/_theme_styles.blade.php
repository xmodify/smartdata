@once
@push('styles')
<style>
    .physic-header {
        background: #fff;
        border-radius: 14px;
        padding: 1rem 1.25rem;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        margin-bottom: 1.25rem;
        border: 1px solid #f1f5f9;
    }

    .text-orange { color: #ea580c !important; }
    .bg-orange { background-color: #f97316 !important; }
    .bg-pastel-orange { background-color: #fff7ed !important; }
    .border-orange-soft { border-color: #fed7aa !important; }

    .btn-orange {
        background-color: #f97316 !important;
        border-color: #f97316 !important;
        color: #fff !important;
        transition: all 0.2s ease;
    }
    .btn-orange:hover {
        background-color: #ea580c !important;
        border-color: #ea580c !important;
    }

    .physic-filter-form {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
    }

    .physic-date-group {
        width: 155px;
    }
    .physic-shift-group {
        width: 230px;
    }
    .physic-budget-group {
        width: 235px;
    }

    /* Orange theme override only (standard DataTables CSS is loaded globally from _datatables_style) */
    .dataTables_wrapper .dataTables_paginate .paginate_button.current,
    .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
        background: #f97316 !important;
        border-color: #f97316 !important;
        color: #fff !important;
    }
    table.dataTable thead th {
        color: #c2410c !important;
    }

    /* Mobile-friendly horizontal swipe tabs */
    .physic-tabs-wrap {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
    }
    .physic-tabs-wrap::-webkit-scrollbar { display: none; }
    .physic-tabs-wrap .nav { flex-wrap: nowrap; }
    .physic-tabs-wrap .nav-link { white-space: nowrap; }

    .physic-kpi-card {
        border: 1px solid #f1f5f9;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        transition: transform 0.2s ease;
        height: 100%;
    }
    .physic-kpi-card:hover { transform: translateY(-2px); }
    .physic-kpi-icon {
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
        color: #f97316;
        background: #f8f9fa;
    }
    .flatpickr-today-button:hover { background: #fff7ed; }

    @media (max-width: 991.98px) {
        .physic-filter-form { width: 100%; }
        .physic-date-group,
        .physic-shift-group,
        .physic-budget-group {
            width: 100%;
            max-width: 100%;
        }
        .physic-filter-form .form-control,
        .physic-filter-form .form-select {
            font-size: 16px !important;
        }
    }
</style>
@endpush
@endonce
