<style>
    .schedule-management { --sm-green:#1f6a43; --sm-line:#dbe6df; --sm-muted:#607066; --sm-soft:#f5f8f6; color:#17211b; }
    .schedule-management-header,.schedule-management-panel { border:1px solid var(--sm-line); border-radius:14px; box-shadow:0 7px 20px rgba(31,95,59,.055); }
    .schedule-management-header { border-left:5px solid var(--sm-green); }
    .schedule-management-icon { display:inline-flex; width:52px; height:52px; flex:0 0 52px; align-items:center; justify-content:center; border-radius:13px; color:var(--sm-green); background:#e6f3eb; }
    .schedule-management-icon svg { width:27px; height:27px; }
    .schedule-management-summary { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); overflow:hidden; border:1px solid var(--sm-line); border-radius:12px; background:#fff; }
    .schedule-management-stat { padding:.9rem 1rem; border-right:1px solid var(--sm-line); }
    .schedule-management-stat:last-child { border-right:0; }
    .schedule-management-stat-label { color:var(--sm-muted); font-size:.72rem; font-weight:800; letter-spacing:.03em; text-transform:uppercase; }
    .schedule-management-stat-value { margin-top:.15rem; font-size:1.35rem; font-weight:800; line-height:1; }
    .schedule-management-table-wrap { overflow:hidden; border:1px solid var(--sm-line); border-radius:12px; }
    .schedule-management-table { margin-bottom:0; vertical-align:middle; }
    .schedule-management-table thead th { padding:.85rem; color:#53645a; background:var(--sm-soft); border-bottom:1px solid var(--sm-line); font-size:.73rem; letter-spacing:.035em; text-transform:uppercase; white-space:nowrap; }
    .schedule-management-table td { padding:.9rem .85rem; border-color:#e8efeb; }
    .schedule-management-table tbody tr { transition:background-color .16s ease; }
    .schedule-management-direction { display:inline-flex; align-items:center; gap:.35rem; padding:.4rem .7rem; border-radius:999px; font-size:.77rem; font-weight:800; }
    .schedule-management-direction::before { width:.45rem; height:.45rem; border-radius:50%; background:currentColor; content:''; }
    .schedule-management-actions { min-width:175px; }
    .schedule-management .btn { display:inline-flex; align-items:center; justify-content:center; border-radius:999px; font-weight:700; line-height:1.2; transition:transform .16s ease,box-shadow .16s ease,filter .16s ease; }
    .schedule-management .btn:not(:disabled):active { transform:scale(.97); box-shadow:none; filter:brightness(.95); }
    .schedule-management .form-label { font-weight:700; }
    .schedule-management .form-control,.schedule-management .form-select { min-height:46px; border-radius:10px; border-color:#ccd9d1; }
    .schedule-management textarea.form-control { min-height:112px; }
    .schedule-management .form-check { min-height:44px; display:flex; align-items:center; gap:.45rem; padding:.55rem .75rem .55rem 2.15rem; border:1px solid var(--sm-line); border-radius:10px; background:#fbfdfc; }
    .schedule-management .form-check-input { margin-top:0; }
    .schedule-management .form-check-input:checked { background-color:var(--sm-green); border-color:var(--sm-green); }
    .schedule-management .modal-content { overflow:hidden; border:1px solid rgba(31,95,59,.12); border-radius:14px; box-shadow:0 18px 45px rgba(15,35,24,.2); }
    .schedule-management .modal-header { background:#f7faf8; } .schedule-management .modal-footer { background:#fbfdfc; }
    @media (hover:hover) and (pointer:fine) { .schedule-management-table tbody tr:hover { background:#f8fbf9; } .schedule-management .btn:not(:disabled):hover { transform:translateY(-2px); box-shadow:0 7px 15px rgba(31,95,59,.12); } }
    @media (max-width:767.98px) {
        .schedule-management { padding:1rem .65rem 1.5rem!important; }
        .schedule-management-header .card-body,.schedule-management-panel .card-body { padding:1rem!important; }
        .schedule-management-summary { grid-template-columns:repeat(2,minmax(0,1fr)); }
        .schedule-management-stat { padding:.75rem; border-bottom:1px solid var(--sm-line); }
        .schedule-management-stat:nth-child(even) { border-right:0; } .schedule-management-stat:nth-last-child(-n+2) { border-bottom:0; }
        .schedule-management-table-wrap { overflow:visible; border:0; }
        .schedule-management-table,.schedule-management-table tbody,.schedule-management-table tr,.schedule-management-table td { display:block; width:100%; }
        .schedule-management-table thead { display:none; } .schedule-management-table tbody { display:grid; gap:.85rem; }
        .schedule-management-table tbody tr { overflow:hidden; border:1px solid var(--sm-line); border-radius:12px; background:#fff; box-shadow:0 4px 12px rgba(31,95,59,.045); }
        .schedule-management-table td { display:grid; grid-template-columns:minmax(88px,.7fr) minmax(0,1.3fr); gap:.75rem; align-items:start; padding:.72rem .8rem; border:0; border-bottom:1px solid #e8efeb; }
        .schedule-management-table td:last-child { border-bottom:0; }
        .schedule-management-table td::before { color:var(--sm-muted); content:attr(data-label); font-size:.71rem; font-weight:800; letter-spacing:.025em; text-transform:uppercase; }
        .schedule-management-table td[data-label="Actions"] { display:block; padding:.85rem; background:#f7faf8; }
        .schedule-management-table td[data-label="Actions"]::before { display:block; margin-bottom:.55rem; }
        .schedule-management-actions { min-width:0; } .schedule-management .btn { min-height:44px; }
        .schedule-management .modal-dialog { margin:.75rem; } .schedule-management .modal-footer { display:grid; grid-template-columns:1fr 1fr; }
    }
    @media (prefers-reduced-motion:reduce) { .schedule-management-table tbody tr,.schedule-management .btn { transition:none!important; } .schedule-management .btn:not(:disabled):hover,.schedule-management .btn:not(:disabled):active { transform:none!important; } }
</style>
