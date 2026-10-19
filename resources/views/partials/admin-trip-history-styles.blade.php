<style>
    .trip-history { --th-green:#1f6a43; --th-line:#dbe6df; --th-muted:#607066; --th-soft:#f5f8f6; color:#17211b; }
    .trip-history-header,.trip-history-panel { border:1px solid var(--th-line); border-radius:14px; box-shadow:0 7px 20px rgba(31,95,59,.055); }
    .trip-history-header { border-left:5px solid var(--th-green); }
    .trip-period-section { overflow:hidden; border:1px solid var(--th-line); border-left:4px solid var(--th-green); border-radius:14px; background:#fff; }
    .trip-period--afternoon { border-left-color:#2c6a98; }
    .trip-period-heading { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:.8rem 1.25rem; padding:1rem 1.15rem; background:#f2f7f4; }
    .trip-period--afternoon .trip-period-heading { background:#f1f6fa; }
    .trip-period-heading h2 { color:#174f32; }
    .trip-period--afternoon .trip-period-heading h2 { color:#245a82; }
    .trip-period-counts { display:flex; flex-wrap:wrap; gap:.45rem; }
    .trip-period-count { display:inline-flex; align-items:center; min-height:30px; padding:.3rem .65rem; border:1px solid var(--th-line); border-radius:999px; color:#35483c; background:#fff; font-size:.76rem; font-weight:700; }
    .trip-period-body { padding:1rem; }
    .daily-trip-card { padding:1.1rem; border:1px solid var(--th-line); border-radius:12px; background:#fff; }
    .daily-trip-card-heading { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-start; gap:.75rem 1rem; margin-bottom:1rem; }
    .daily-trip-facts { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.65rem; margin-bottom:1.15rem; }
    .daily-trip-fact { display:flex; min-width:0; flex-direction:column; gap:.2rem; padding:.65rem .75rem; border:1px solid #e2eae5; border-radius:9px; background:#f9fbfa; }
    .trip-history-fact-label { color:var(--th-muted); font-size:.7rem; font-weight:800; letter-spacing:.025em; text-transform:uppercase; }
    .trip-history-record-section + .trip-history-record-section { margin-top:1.15rem; }
    .trip-history-record-title { display:flex; flex-wrap:wrap; align-items:center; gap:.5rem; margin-bottom:.55rem; font-size:.9rem; font-weight:800; }
    .trip-history-empty { padding:.8rem .9rem; border:1px solid #e2eae5; border-radius:9px; color:var(--th-muted); background:#f8faf9; font-size:.875rem; }
    .boarding-summary-table { table-layout:fixed; }
    .boarding-summary-table--both th:nth-child(1) { width:20%; }
    .boarding-summary-table--both th:nth-child(2) { width:13%; }
    .boarding-summary-table--both th:nth-child(3) { width:19%; }
    .boarding-summary-table--both th:nth-child(4),.boarding-summary-table--both th:nth-child(5) { width:17%; }
    .boarding-summary-table--both th:nth-child(6) { width:14%; }
    .boarding-summary-table--outbound th:first-child,.boarding-summary-table--return th:first-child { width:24%; }
    .boarding-summary-table--outbound th:nth-child(2),.boarding-summary-table--return th:nth-child(2) { width:14%; }
    .boarding-summary-table--outbound th:nth-child(3),.boarding-summary-table--return th:nth-child(3) { width:23%; }
    .boarding-summary-table--outbound th:nth-child(4),.boarding-summary-table--return th:nth-child(4) { width:39%; }
    .boarding-summary-entry { display:flex; min-width:0; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.3rem .8rem; padding:.55rem .7rem; border:1px solid #e2eae5; border-left:3px solid var(--th-green); border-radius:8px; background:#f8fbf9; }
    .boarding-summary-entry + .boarding-summary-entry { margin-top:.4rem; }
    .boarding-summary-entry--afternoon { border-left-color:#2c6a98; background:#f5f8fb; }
    .boarding-summary-trip { font-weight:700; }
    .boarding-summary-time { color:var(--th-muted); font-size:.875rem; white-space:nowrap; }
    .boarding-summary-time-entry { display:flex; flex-wrap:wrap; align-items:center; gap:.4rem; padding:.42rem .55rem; border:1px solid #e2eae5; border-radius:8px; background:#f8fbf9; }
    .boarding-summary-time-entry + .boarding-summary-time-entry { margin-top:.4rem; }
    .boarding-summary-time-entry--afternoon { background:#f5f8fb; }
    .boarding-summary-empty { display:inline-flex; padding:.35rem .6rem; border:1px solid #e2eae5; border-radius:999px; color:var(--th-muted); background:#f8faf9; font-size:.8rem; }
    .trip-history-actor { display:inline-flex; align-items:center; max-width:100%; padding:.3rem .55rem; border:1px solid #e2eae5; border-radius:999px; color:#35483c; background:#f8fbf9; font-size:.82rem; }
    .trip-history-action { font-weight:700; }
    .trip-history-icon { display:inline-flex; width:52px; height:52px; flex:0 0 52px; align-items:center; justify-content:center; border-radius:13px; color:var(--th-green); background:#e6f3eb; }
    .trip-history-icon svg { width:27px; height:27px; }
    .trip-history-filter { border:1px solid var(--th-line); border-radius:12px; background:#fbfdfc; }
    .trip-history .form-label { color:var(--th-muted); font-size:.75rem; font-weight:800; letter-spacing:.025em; text-transform:uppercase; }
    .trip-history .form-control,.trip-history .form-select { min-height:44px; border-radius:10px; border-color:#ccd9d1; }
    .trip-history-table-wrap { overflow:hidden; border:1px solid var(--th-line); border-radius:12px; }
    .trip-history-table { margin-bottom:0; vertical-align:middle; }
    .trip-history-table thead th { padding:.85rem; color:#53645a; background:var(--th-soft); border-bottom:1px solid var(--th-line); font-size:.73rem; letter-spacing:.035em; text-transform:uppercase; white-space:nowrap; }
    .trip-history-table td { padding:.9rem .85rem; border-color:#e8efeb; }
    .trip-history-table tbody tr { transition:background-color .16s ease; }
    .trip-history-status { display:inline-flex; align-items:center; gap:.35rem; padding:.4rem .7rem; border-radius:999px; font-size:.77rem; font-weight:800; }
    .trip-history-status::before { width:.45rem; height:.45rem; border-radius:50%; background:currentColor; content:''; }
    .trip-history-value-stack { display:inline-flex; min-width:0; flex-direction:column; align-items:flex-start; gap:.35rem; }
    .trip-history-value-stack.is-centered { align-items:center; text-align:center; }
    .trip-history-direction-note { padding-left:0; }
    .trip-history-boarding-count { display:inline-flex; width:auto; max-width:100%; min-width:0; align-items:baseline; gap:.35rem; flex-wrap:wrap; overflow-wrap:anywhere; }
    .trip-history-boarding-count .fw-bold { flex:0 0 auto; }
    .trip-history .btn { display:inline-flex; align-items:center; justify-content:center; border-radius:999px; font-weight:700; line-height:1.2; transition:transform .16s ease,box-shadow .16s ease,filter .16s ease; }
    .trip-history .btn:not(:disabled):active { transform:scale(.97); box-shadow:none; filter:brightness(.95); }
    .trip-history-info-list { display:grid; gap:0; overflow:hidden; border:1px solid var(--th-line); border-radius:12px; }
    .trip-history-info-row { display:grid; grid-template-columns:minmax(110px,.8fr) minmax(0,1.2fr); gap:1rem; padding:.8rem .9rem; border-bottom:1px solid #e8efeb; }
    .trip-history-info-row:last-child { border-bottom:0; }
    .trip-history-info-label { color:var(--th-muted); font-size:.73rem; font-weight:800; letter-spacing:.025em; text-transform:uppercase; }
    .trip-history-info-value { min-width:0; font-weight:700; overflow-wrap:anywhere; }
    .trip-history .pagination { margin-bottom:0; gap:.2rem; flex-wrap:wrap; }
    .trip-history .page-link { border-radius:8px!important; color:var(--th-green); }
    .trip-history .active>.page-link { border-color:var(--th-green); background:var(--th-green); color:#fff; }
    @media (hover:hover) and (pointer:fine) { .trip-history-table tbody tr:hover { background:#f8fbf9; } .trip-history .btn:not(:disabled):hover { transform:translateY(-2px); box-shadow:0 7px 15px rgba(31,95,59,.12); } }
    @media (max-width:767.98px) {
        .trip-history { padding:1rem .65rem 1.5rem!important; }
        .trip-history-header .card-body,.trip-history-panel .card-body { padding:1rem!important; }
        .trip-history-filter { padding:1rem!important; }
        .trip-period-heading { align-items:flex-start; flex-direction:column; padding:.9rem; }
        .trip-period-body { padding:.7rem; }
        .daily-trip-card { padding:.85rem; }
        .daily-trip-facts { grid-template-columns:repeat(2,minmax(0,1fr)); gap:.5rem; }
        .daily-trip-card-heading .btn { width:100%; }
        .trip-history-table-wrap { overflow:visible; border:0; }
        .trip-history-table,.trip-history-table tbody,.trip-history-table tr,.trip-history-table td { display:block; width:100%; }
        .trip-history-table thead { display:none; } .trip-history-table tbody { display:grid; gap:.85rem; }
        .trip-history-table tbody tr { overflow:hidden; border:1px solid var(--th-line); border-radius:12px; background:#fff; box-shadow:0 4px 12px rgba(31,95,59,.045); }
        .trip-history-table td { display:grid; grid-template-columns:minmax(88px,.7fr) minmax(0,1.3fr); gap:.75rem; align-items:start; padding:.72rem .8rem; border:0; border-bottom:1px solid #e8efeb; text-align:left!important; }
        .trip-history-table td:last-child { border-bottom:0; }
        .trip-history-table td::before { color:var(--th-muted); content:attr(data-label); font-size:.71rem; font-weight:800; letter-spacing:.025em; text-transform:uppercase; }
        .trip-history-table td[data-label="Action"] { display:block; padding:.85rem; background:#f7faf8; }
        .trip-history-table td[data-label="Action"]::before { display:block; margin-bottom:.55rem; }
        .trip-history-table td[data-label="Action"] .btn { width:100%; min-height:44px; }
        .trip-history-table .trip-history-value-stack { justify-self:start; }
        .trip-history .btn { min-height:44px; }
        .trip-history-info-row { grid-template-columns:minmax(88px,.7fr) minmax(0,1.3fr); gap:.75rem; }
    }
    @media (prefers-reduced-motion:reduce) { .trip-history-table tbody tr,.trip-history .btn { transition:none!important; } .trip-history .btn:not(:disabled):hover,.trip-history .btn:not(:disabled):active { transform:none!important; } }
</style>
