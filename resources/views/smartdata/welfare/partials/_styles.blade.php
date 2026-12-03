<link rel="stylesheet" href="{{ asset('vendor/flatpickr/flatpickr.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/datatables/jquery.dataTables.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/datatables/buttons.dataTables.min.css') }}">
<style>
    .welfare-header-card {
        background: #ffffff;
        border-radius: 16px;
        padding: 1rem 1.25rem;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        border: 1px solid #edf2f7;
        margin-bottom: 1rem;
    }
    .welfare-filter-controls {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    .welfare-date-group {
        border-radius: 8px;
        overflow: hidden;
        width: 158px;
        max-width: 100%;
    }
    .welfare-budget-group {
        border-radius: 8px;
        overflow: hidden;
        width: 220px;
        max-width: 100%;
    }
    .welfare-kpi-card {
        border-radius: 16px;
        border: 1px solid #edf2f7;
        background: #ffffff;
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }
    .welfare-kpi-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 22px rgba(15, 23, 42, 0.08) !important;
    }
    .welfare-kpi-icon {
        width: 48px;
        height: 48px;
        border-radius: 13px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
    }
    .bg-indigo {
        background-color: #6366f1 !important;
    }
    .welfare-chip-strip {
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem;
    }
    .welfare-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.35rem 0.85rem;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 600;
        text-decoration: none;
        border: 1.5px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .welfare-chip:hover {
        border-color: #0f766e;
        color: #0f766e;
    }
    .welfare-chip.active {
        background: #0f766e;
        border-color: #0f766e;
        color: #ffffff;
    }
    .overdue-row {
        background-color: #fff5f5 !important;
    }
    .staff-search-results {
        position: absolute;
        left: 0;
        right: 0;
        top: 100%;
        z-index: 1080;
        max-height: 240px;
        overflow-y: auto;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.15);
    }
    .staff-search-results .list-group-item {
        cursor: pointer;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.86rem;
    }
    .staff-search-results .list-group-item:hover {
        background: #f0fdfa;
    }
    .interest-preview-box {
        background: linear-gradient(135deg, #f0fdfa 0%, #ecfeff 100%);
        border: 1px solid #99f6e4;
        border-radius: 12px;
        padding: 0.85rem 1rem;
    }
    .welfare-notif-dropdown {
        width: 360px;
        max-width: calc(100vw - 24px);
        max-height: 440px;
        overflow-y: auto;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.16);
    }
    .welfare-notif-item {
        border-bottom: 1px solid #f1f5f9;
        padding: 0.7rem 0.9rem;
        transition: background 0.12s ease;
    }
    .welfare-notif-item.unread {
        background: #f0fdfa;
    }
    .welfare-notif-item:hover {
        background: #f8fafc;
    }

    /* DataTables Standard Overrides */
    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .dataTables_filter input {
        border: 1px solid #dee2e6 !important;
        border-radius: 0.5rem !important;
        padding: 0.2rem 0.6rem !important;
        outline: none !important;
        font-size: 0.8rem !important;
    }
    .dt-buttons .btn-success {
        background-color: #198754 !important;
        border-color: #198754 !important;
        color: #ffffff !important;
        border-radius: 0.45rem !important;
        font-weight: 500 !important;
        padding: 0.28rem 0.65rem !important;
        font-size: 0.78rem !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 0.35rem !important;
    }
    .dataTables_wrapper .dataTables_paginate .paginate_button.current {
        background: #0f766e !important;
        color: #ffffff !important;
        border: 1px solid #0f766e !important;
        border-radius: 0.5rem !important;
    }
    .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
        background: #f0fdfa !important;
        color: #0f766e !important;
        border: 1px solid #99f6e4 !important;
        border-radius: 0.5rem !important;
    }
    table.dataTable thead th {
        background-color: #f8fafc !important;
        color: #0f766e !important;
        font-weight: 700 !important;
        border-bottom: 2px solid #e2e8f0 !important;
        font-size: 0.84rem !important;
    }
    .dataTables_wrapper .dataTables_filter label {
        display: flex;
        align-items: center;
        gap: 5px;
        margin-bottom: 0;
        font-size: 0.84rem;
    }

    @media (max-width: 767.98px) {
        .welfare-date-group,
        .welfare-budget-group {
            width: 100%;
        }
        .welfare-chip-strip {
            flex-wrap: nowrap;
            overflow-x: auto;
            padding-bottom: 4px;
            scrollbar-width: none;
        }
        .welfare-chip-strip::-webkit-scrollbar {
            display: none;
        }
        .modal input,
        .modal select,
        .modal textarea {
            font-size: 16px !important;
        }
    }
</style>
