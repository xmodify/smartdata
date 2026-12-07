<style>
    .mra-card { border:none; border-radius:16px; box-shadow:0 4px 16px rgba(15,23,42,.05); }
    .case-info dt { font-size:.75rem; color:#6c757d; font-weight:600; }
    .case-info dd { font-size:.9rem; margin-bottom:.4rem; }
    .section-head { background:#f8fafc; cursor:pointer; }
    .section-head .sec-score { font-weight:700; }
    .crit-table td { vertical-align:middle; font-size:.86rem; }
    .crit-table .btn-group .btn { font-size:.75rem; padding:.2rem .55rem; }
    .crit-table tr.is-na td { opacity:.55; }
    .crit-note { font-size:.78rem; color:#64748b; margin-top:.15rem; }
    .section-head small { font-size:.75rem; font-weight:400; }
    .doc-guide summary { cursor:pointer; }
    .sec-status-msg.st-na { background:#f1f5f9; color:#475569; }
    .sec-status-msg.st-missing { background:#fffbeb; color:#92400e; }
    .sec-status-msg.st-no { background:#fef2f2; color:#991b1b; }
    .score-sticky { position:sticky; top:70px; z-index:5; }
    #mraFormModal .score-sticky { top:.5rem; }
    #mraFormModal .modal-body { background:#f8fafc; }
    #mraFormModal .mra-modal-header { background: var(--module-gradient, linear-gradient(135deg, #e11d48, #be123c)); border-bottom: none; }
    @media (min-width: 992px) {
        #mraFormModal .mra-modal-dialog { max-width: min(1680px, 95vw); width: 95vw; height: 92vh; margin: 4vh auto; }
        #mraFormModal .mra-modal-content { height: 100%; border-radius: 16px; overflow: hidden; }
    }
    .big-score { font-size:2rem; font-weight:800; }
    .ai-item-hint { font-size:.78rem; padding:.25rem .5rem; border-radius:8px; background:#f5f3ff; border:1px solid #ddd6fe; color:#4c1d95; }
    .ai-item-hint.ai-pass { background:#f0fdf4; border-color:#bbf7d0; color:#166534; }
    .ai-item-hint.ai-fail { background:#fef2f2; border-color:#fecaca; color:#991b1b; }
    .ai-item-hint.ai-na { background:#f8fafc; border-color:#cbd5e1; color:#475569; }
    .ai-banner { background:linear-gradient(135deg,#f5f3ff 0%,#eff6ff 100%); border:1px solid #c7d2fe; border-radius:14px; }
</style>
