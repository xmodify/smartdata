<style>
    .kpi-header { background: #fff; border: 1px solid #edf2f7; border-radius: 16px; padding: .95rem 1.25rem; box-shadow: 0 4px 16px rgba(15,23,42,.04); margin-bottom: 1rem; }
    .kpi-icon { width: 48px; height: 48px; flex: 0 0 48px; border-radius: 14px; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.3rem; background: var(--module-gradient, #0e7490); }
    .header-form-controls { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
    .kpi-unit { width: 260px; border-radius: 8px; }
    .input-group-budget { width: 250px; border-radius: 8px; overflow: hidden; }
    .input-group-date { border-radius: 8px; overflow: hidden; }
    .flatpickr-today-button { text-align: center; padding: 8px; cursor: pointer; border-top: 1px solid #e6e6e6; font-weight: 700; color: var(--module-accent); }
    .kpi-tab .nav-link { border-radius: 10px 10px 0 0; font-weight: 600; color: #6c757d; }
    .kpi-tab .nav-link.active { color: var(--module-accent); }
    .kpi-modal-header { background: var(--module-gradient, #0e7490); color: #fff; }
    .kpi-section { border: 1px solid #e2e8f0; border-radius: 14px; padding: 1rem; margin-bottom: 1rem; }
    .kpi-section-title { font-weight: 700; margin-bottom: .6rem; }
    .kpi-section-title span { display: inline-flex; width: 24px; height: 24px; margin-right: .35rem; align-items: center; justify-content: center; border-radius: 50%; background: var(--module-accent, #0e7490); color: #fff; font-size: .8rem; }
    .kpi-owner-badge { background: #e0f2fe; color: #075985; }
    .kpi-pill-active { background: var(--module-accent, #0e7490) !important; border-color: var(--module-accent, #0e7490) !important; color: #fff !important; }
    .kpi-staff-results-up { top: auto !important; bottom: 100%; margin-bottom: 4px; }
    .kpi-collapse.collapse:not(.show) { display: none; visibility: visible; }
    .kpi-collapse.collapse.show { visibility: visible; }
    a.kpi-open-result:hover { color: var(--module-accent, #0e7490) !important; }
    /* ธีมสีเขียวอมฟ้าของ Smart KPI (override เฉพาะสีตาม datatables_standard.md §1) */
    .dataTables_wrapper .dataTables_paginate .paginate_button.current { background: var(--module-accent, #0e7490) !important; border-color: var(--module-accent, #0e7490) !important; }
    .dataTables_wrapper .dataTables_paginate .paginate_button:hover { color: var(--module-accent, #0e7490) !important; }
    table.dataTable thead th { color: var(--module-accent, #0e7490) !important; }
    .kpi-tiles { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .75rem; margin-bottom: 1rem; }
    .kpi-tiles > div { border: 1px solid #e2e8f0; border-radius: 14px; padding: .75rem 1rem; }
    .kpi-tiles small { display: block; color: #64748b; }
    .kpi-tiles b { font-size: 1.5rem; color: #0f172a; }
    .kpi-chart-scroll { overflow-x: auto; }
    .kpi-chart, .kpi-axis { display: flex; gap: 2px; min-width: 520px; }
    .kpi-chart { position: relative; height: 190px; margin-top: 1.6rem; border-bottom: 1px solid #cbd5e1; }
    .kpi-col { position: relative; flex: 1; display: flex; justify-content: center; align-items: flex-end; outline: 0; }
    .kpi-col[data-tip]:hover, .kpi-col[data-tip]:focus { background: #f1f5f9; }
    .kpi-col[data-tip]:hover::after, .kpi-col[data-tip]:focus::after { content: attr(data-tip); position: absolute; top: -1.6rem; left: 50%; transform: translateX(-50%); white-space: nowrap; background: #0f172a; color: #fff; font-size: .75rem; padding: .15rem .5rem; border-radius: 6px; z-index: 3; }
    .kpi-col:first-of-type[data-tip]::after { left: 0; transform: none; }
    .kpi-col:last-of-type[data-tip]::after { left: auto; right: 0; transform: none; }
    .kpi-bar { display: block; width: min(60%, 34px); min-height: 3px; border-radius: 4px 4px 0 0; }
    .kpi-bar-ok { background: #16a34a; }
    .kpi-bar-no { background: #dc2626; }
    .kpi-bar-na { background: #64748b; }
    .kpi-mark { position: absolute; left: 0; right: 0; text-align: center; font-size: .75rem; color: #334155; margin-bottom: 4px; }
    .kpi-target { position: absolute; left: 0; right: 0; border-top: 2px dashed #475569; z-index: 2; pointer-events: none; }
    .kpi-axis span { flex: 1; text-align: center; font-size: .72rem; color: #64748b; padding-top: .35rem; }
    .kpi-key { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: .3rem; }
    .kpi-key-line { display: inline-block; width: 18px; border-top: 2px dashed #475569; vertical-align: middle; margin-right: .3rem; }
    .kpi-grid-table th { white-space: nowrap; font-size: .85rem; }
    .kpi-grid-table input[type="number"] { width: 110px; }
    .kpi-grid-analysis { min-width: 200px; }
    .kpi-grid-future { opacity: .45; }
    .kpi-card { background: #fff; border: 0; border-radius: 16px; padding: 1rem; margin-bottom: 1rem; box-shadow: 0 .125rem .25rem rgba(0,0,0,.075); }
    .kpi-badge { display: inline-block; border-radius: 99px; padding: .1rem .65rem; font-size: .78rem; font-weight: 700; }
    .kpi-ok { background: #dcfce7; color: #15803d; }
    .kpi-no { background: #fee2e2; color: #b91c1c; }
    .kpi-wait { background: #fef9c3; color: #a16207; }
    .kpi-na, .kpi-future { background: #e2e8f0; color: #475569; }
    .kpi-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; margin-bottom: 1rem; }
    .kpi-stat { margin: 0; text-align: left; width: 100%; }
    button.kpi-stat { cursor: pointer; }
    .kpi-stat b { display: block; font-size: 1.6rem; line-height: 1.3; }
    .kpi-stat.on { outline: 2px solid var(--module-accent); }
    .kpi-row { display: grid; grid-template-columns: minmax(0, 1fr) 105px 95px 120px 80px 120px; gap: .6rem; align-items: center; padding: .6rem .25rem; border-top: 1px solid #f1f5f9; color: inherit; text-decoration: none; }
    .kpi-row[data-status] { cursor: pointer; }
    .kpi-row[data-status]:hover { background: #f8fafc; }
    .kpi-row.head { border: 0; color: #94a3b8; font-size: .75rem; padding-bottom: .2rem; }
    .kpi-row small { display: block; color: #64748b; }
    .kpi-row.hidden { display: none; }
    details.kpi-card > summary { cursor: pointer; font-weight: 700; }
    .kpi-bars { display: flex; gap: .4rem; align-items: flex-end; height: 160px; overflow-x: auto; padding-top: 1rem; }
    .kpi-bars div { flex: 1; min-width: 62px; height: 100%; display: flex; flex-direction: column; justify-content: flex-end; text-align: center; font-size: .72rem; color: #64748b; }
    .kpi-bars i { display: block; min-height: 3px; border-radius: 4px 4px 0 0; }
    .kpi-matrix { font-size: .85rem; }
    .kpi-matrix th { white-space: nowrap; }
    .kpi-matrix th, .kpi-matrix td { border-color: #edf2f7; }
    table.dataTable.kpi-matrix th, table.dataTable.kpi-matrix td { padding: .35rem .3rem !important; }
    .kpi-matrix .kpi-matrix-name { min-width: 200px; }
    .kpi-matrix th.kpi-matrix-name, .kpi-matrix td.kpi-matrix-name { position: sticky; left: 0; z-index: 2; background: #fff; box-shadow: 2px 0 6px rgba(15, 23, 42, .05); }
    .kpi-matrix thead th.kpi-matrix-name { z-index: 3; background: #f8f9fc !important; }
    .kpi-matrix tbody tr:hover td.kpi-matrix-name { background: #f8fafc; }
    .kpi-matrix td.kpi-cell-ok { background: #dcfce7; color: #14532d; }
    .kpi-matrix td.kpi-cell-no { background: #fee2e2; color: #7f1d1d; font-weight: 700; }
    .kpi-matrix td.kpi-cell-wait { background: #fef9c3; color: #854d0e; }
    @media (min-width: 992px) {
        main .container-fluid { padding-bottom: 4.5rem !important; }
    }
    @media (max-width: 991.98px) {
        .container-fluid .form-control, .container-fluid .form-select { font-size: 16px; }
    }
    @media (max-width: 767.98px) {
        .header-form-controls, .input-group-budget, .kpi-unit { width: 100%; }
        .kpi-tab { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; }
        .kpi-tab::-webkit-scrollbar { display: none; }
        .kpi-tab .nav-link { white-space: nowrap; }
        .kpi-stats, .kpi-tiles { grid-template-columns: 1fr 1fr; }
        .kpi-row { grid-template-columns: 1fr auto auto; }
        .kpi-row > :first-child { grid-column: 1 / -1; }
        .kpi-row > .kpi-hide { display: none; }
        .kpi-row.head { display: none; }
    }
</style>
