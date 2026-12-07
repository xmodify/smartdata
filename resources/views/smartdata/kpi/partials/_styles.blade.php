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
    /* ─── แผนยุทธศาสตร์ & Executive Strategy Hub ─── */
    .kpi-vision-hero { background: linear-gradient(135deg, #174a3c 0%, #0e7490 100%); color: #fff; border-radius: 18px; padding: 1.35rem 1.5rem; box-shadow: 0 8px 24px rgba(23,74,60,.16); }
    .kpi-vision-kpi-box { background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.22); border-radius: 14px; padding: .85rem 1.1rem; backdrop-filter: blur(4px); }
    .kpi-val-dot { flex: 0 0 30px; width: 30px; height: 30px; border-radius: 50%; color: #fff; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; font-size: .85rem; }
    .kpi-strat-card { background: #fff; border-radius: 16px; padding: 1rem; border: 1px solid #e2e8f0; box-shadow: 0 2px 10px rgba(15,23,42,.04); cursor: pointer; transition: transform .15s ease, box-shadow .15s ease; height: 100%; text-align: left; width: 100%; }
    .kpi-strat-card:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(15,23,42,.09); }
    .kpi-strat-card.active { outline: 2.5px solid var(--st-col, #0e7490); }
    .kpi-sp-chip { display: inline-flex; align-items: center; gap: .25rem; font-size: .72rem; font-weight: 700; padding: .1rem .5rem; border-radius: 99px; color: #fff; vertical-align: 1px; }
    .kpi-focus-chip { display: inline-flex; align-items: center; gap: .2rem; font-size: .72rem; font-weight: 700; padding: .1rem .5rem; border-radius: 99px; background: #fef3c7; color: #92400e; border: 1px solid #f6c48f; vertical-align: 1px; }
    .kpi-gauge { width: 88px; height: 88px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex: 0 0 88px; position: relative; }
    .kpi-gauge-inner { width: 68px; height: 68px; border-radius: 50%; background: #143f34; display: flex; flex-direction: column; align-items: center; justify-content: center; line-height: 1.1; }
    /* ─── Interactive Mind Map ─── */
    .kpi-mm-shell { background: #f4f6f4; border: 1px solid #d5dfda; border-radius: 16px; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 4px 16px rgba(15,23,42,.05); }
    .kpi-mm-shell.is-fullscreen { position: fixed; inset: 0; z-index: 1080; border-radius: 0; border: 0; }
    .kpi-mm-bar { background: #fff; border-bottom: 1px solid #d5dfda; padding: .6rem .9rem; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .5rem; }
    .kpi-mm-legend { background: #fff; border-bottom: 1px solid #e6ece9; padding: .4rem .9rem; font-size: 12px; color: #5d6b66; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
    .kpi-mm-dot { width: 9px; height: 9px; border-radius: 50%; display: inline-block; margin-right: 4px; }
    .kpi-mm-viewport { position: relative; overflow: hidden; cursor: grab; touch-action: none; min-height: 62vh; flex: 1; background: radial-gradient(circle at 50% 50%, #fbfcfb 0%, #f1f5f3 100%); }
    .kpi-mm-shell.is-fullscreen .kpi-mm-viewport { min-height: 0; }
    .kpi-mm-viewport.drag { cursor: grabbing; }
    .kpi-mm-world { position: absolute; left: 0; top: 0; transform-origin: 0 0; }
    .kpi-mm-links { position: absolute; left: 0; top: 0; overflow: visible; pointer-events: none; }
    .mm-node { position: absolute; border-radius: 10px; padding: 7px 11px; font-size: 12.5px; line-height: 1.42; background: #fff; border: 1.5px solid #c9d3cf; box-shadow: 0 1px 3px rgba(0,0,0,.05); user-select: none; color: #1d2b26; }
    .mm-node.has-kids, .mm-node.is-clickable { cursor: pointer; }
    .mm-node.has-kids:hover, .mm-node.is-clickable:hover { box-shadow: 0 4px 12px rgba(0,0,0,.14); }
    .mm-node .mm-sub { display: block; font-size: 11px; color: #5d6b66; margin-top: 2px; }
    .mm-node .mm-tag { display: inline-block; font-size: 10px; font-weight: 700; padding: 0 6px; border-radius: 5px; margin-right: 5px; }
    .mm-node .mm-mtag { display: inline-block; color: #fff; border-radius: 6px; font-size: 11px; padding: 0 6px; margin-right: 5px; font-weight: 700; }
    .mm-node .mm-cnt { position: absolute; top: 50%; transform: translateY(-50%); width: 20px; height: 20px; border-radius: 50%; font-size: 11px; font-weight: 700; display: flex; align-items: center; justify-content: center; color: #fff; }
    .side-r .mm-cnt { right: -11px; } .side-l .mm-cnt { left: -11px; }
    .mm-node.lv0 { background: #174a3c; color: #fff; border: none; text-align: center; padding: 14px 16px; font-size: 14.5px; font-weight: 700; }
    .mm-node.lv0 .mm-sub { color: #cfe3da; font-weight: 400; }
    .mm-node.lv1 { font-size: 12.5px; border-width: 2px; font-weight: 600; }
    .mm-node.lv2 { color: #fff; border: none; font-weight: 600; font-size: 13.5px; padding: 10px 13px; }
    .mm-node.lv2 .mm-sub { color: rgba(255,255,255,.88); font-weight: 400; }
    .mm-node.lv2 .mm-w { float: right; background: #fff; border-radius: 6px; font-size: 11.5px; font-weight: 700; padding: 0 7px; margin-left: 8px; }
    .mm-node.lv4 { font-weight: 600; }
    .mm-node.lv5 { font-size: 12px; border-width: 1px; border-style: dashed; }
    .mm-node.lv5.doc { border-style: solid; }
    .mm-node.lv5.fxn { box-shadow: 0 0 0 3px #f6c48f; }
    .mm-node .mm-src { font-size: 10px; font-weight: 600; border-radius: 5px; padding: 0 5px; margin-left: 4px; white-space: nowrap; }
    .mm-node .mm-src.fx { background: #e8892b; color: #1d2b26; }
    .mm-spc { color: #1f4e79; font-weight: 700; }
    .mm-okr { display: block; margin-top: 6px; padding: 4px 8px; border-radius: 6px; background: #fff3e0; color: #9a4a00; font-weight: 600; font-size: 11px; line-height: 1.4; }
    .mm-okr.ok { background: #dcfce7; color: #14532d; }
    .mm-okr.no { background: #fee2e2; color: #991b1b; }
    .mm-live-pill { display: inline-block; margin-top: 5px; padding: 2px 7px; border-radius: 6px; background: rgba(255,255,255,.2); color: #fff; font-size: 11px; font-weight: 600; }
    .mm-tactic-score { float: right; font-size: 11px; font-weight: 700; background: #eef2ff; color: #3730a3; padding: 0 6px; border-radius: 5px; margin-left: 4px; }
    .mm-kpi-live { display: block; margin-top: 5px; padding: 2px 6px; border-radius: 6px; font-size: 11px; }
    .mm-focus { background: #fff6ea; border: 1.5px solid #e8892b; font-size: 12px; }
    .mm-focus .hd { display: block; font-weight: 700; color: #b5651a; font-size: 12.5px; margin-bottom: 2px; }
    .mm-focus .f70 { display: block; margin-top: 7px; padding-top: 6px; border-top: 1px dashed #e8892b; }
    .mm-focus ol { margin: 2px 0 0; padding-left: 18px; }
    .mm-values { font-size: 11.5px; padding: 9px 11px; }
    .mm-values .hd { display: block; font-weight: 700; color: #174a3c; font-size: 12.5px; margin-bottom: 5px; }
    .mm-values .hd em { font-style: normal; color: #e8892b; }
    .mm-values .motto { display: block; background: #174a3c; color: #fff; border-radius: 7px; padding: 4px 8px; font-size: 12px; font-weight: 600; text-align: center; margin-bottom: 5px; }
    .mm-values .val { display: flex; gap: 7px; align-items: flex-start; margin-top: 5px; }
    .mm-values .val i { flex: none; width: 20px; height: 20px; border-radius: 50%; color: #fff; font-style: normal; font-weight: 700; display: flex; align-items: center; justify-content: center; font-size: 11px; }
    .mm-values .val b { display: block; font-size: 12px; }
    .mm-values .val span { color: #5d6b66; font-size: 11px; display: block; }
    .mm-core { background: #e6f4f1; border: 1.5px solid #0f766e; font-size: 11.5px; padding: 9px 11px; }
    .mm-core .hd { display: block; font-weight: 700; color: #0b5f58; font-size: 12.5px; margin-bottom: 5px; }
    .mm-core .hd em { font-style: normal; font-weight: 600; color: #0f766e; font-size: 11px; }
    .mm-core .cslogan { display: block; background: #0f766e; color: #fff; border-radius: 7px; padding: 4px 8px; font-size: 12px; font-weight: 600; text-align: center; margin-bottom: 5px; }
    .mm-core .cc { display: flex; gap: 7px; align-items: flex-start; margin-top: 5px; }
    .mm-core .cc i { flex: none; width: 20px; height: 20px; border-radius: 50%; background: #0f766e; color: #fff; font-style: normal; font-weight: 700; display: flex; align-items: center; justify-content: center; font-size: 11px; }
    .mm-core .cc b { display: block; font-size: 12px; color: #0b5f58; }
    .mm-core .cc span { color: #5d6b66; font-size: 11px; }
    .kpi-mm-footer { background: #fff; border-top: 1px solid #d5dfda; padding: .75rem 1rem; }
    .kpi-mm-road { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 8px; }
    .kpi-mm-yr { border-radius: 10px; padding: 7px 10px; background: #f8fafc; border-left: 4px solid #cbd5e1; font-size: 12px; }
    .kpi-mm-yr.is-now { background: #fff7ed; border-left-color: #e8892b; }
    .kpi-mm-yr b { display: block; color: #174a3c; font-size: 12.5px; }
    .kpi-mm-yr span { color: #5d6b66; font-size: 11.5px; }
    @media (max-width: 991.98px) {
        .kpi-mm-road { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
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
