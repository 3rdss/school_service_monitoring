<style>
    .route-management { --rm-green:#1f6a43; --rm-line:#dbe6df; --rm-muted:#607066; --rm-soft:#f5f8f6; color:#17211b; }
    .route-management-header,.route-management-panel { border:1px solid var(--rm-line); border-radius:14px; box-shadow:0 7px 20px rgba(31,95,59,.055); }
    .route-management-header { border-left:5px solid var(--rm-green); }
    .route-management-icon { display:inline-flex; width:52px; height:52px; flex:0 0 52px; align-items:center; justify-content:center; border-radius:13px; color:var(--rm-green); background:#e6f3eb; }
    .route-management-icon svg { width:27px; height:27px; }
    .route-management-summary { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); overflow:hidden; border:1px solid var(--rm-line); border-radius:12px; background:#fff; }
    .route-management-stat { padding:.9rem 1rem; border-right:1px solid var(--rm-line); }
    .route-management-stat:last-child { border-right:0; }
    .route-management-stat-label { color:var(--rm-muted); font-size:.72rem; font-weight:800; letter-spacing:.03em; text-transform:uppercase; }
    .route-management-stat-value { margin-top:.15rem; font-size:1.35rem; font-weight:800; line-height:1; }
    .route-management-table-wrap { overflow:hidden; border:1px solid var(--rm-line); border-radius:12px; }
    .route-management-table { margin-bottom:0; vertical-align:middle; }
    .route-management-table thead th { padding:.85rem; color:#53645a; background:var(--rm-soft); border-bottom:1px solid var(--rm-line); font-size:.73rem; letter-spacing:.035em; text-transform:uppercase; white-space:nowrap; }
    .route-management-table td { padding:.9rem .85rem; border-color:#e8efeb; }
    .route-management-table tbody tr { transition:background-color .16s ease; }
    .route-management-status { display:inline-flex; align-items:center; gap:.35rem; padding:.4rem .7rem; border-radius:999px; font-size:.77rem; font-weight:800; }
    .route-management-status::before { width:.45rem; height:.45rem; border-radius:50%; background:currentColor; content:''; }
    .route-management-actions { min-width:175px; }
    .route-management .btn { display:inline-flex; align-items:center; justify-content:center; border-radius:999px; font-weight:700; line-height:1.2; transition:transform .16s ease,box-shadow .16s ease,filter .16s ease; }
    .route-management .btn:not(:disabled):active { transform:scale(.97); box-shadow:none; filter:brightness(.95); }
    .route-management .form-label { font-weight:700; }
    .route-management .form-control,.route-management .form-select { min-height:46px; border-radius:10px; border-color:#ccd9d1; }
    .route-management textarea.form-control { min-height:112px; }
    .route-management .form-control:focus,.route-management .form-select:focus { border-color:#6aaa83; box-shadow:0 0 0 .2rem rgba(31,106,67,.12); }
    .route-management #routeMapPicker { overflow:hidden; border-color:var(--rm-line)!important; border-radius:12px!important; }
    .route-management .modal-content { overflow:hidden; border:1px solid rgba(31,95,59,.12); border-radius:14px; box-shadow:0 18px 45px rgba(15,35,24,.2); }
    .route-management .modal-header { background:#f7faf8; }
    .route-management .modal-footer { background:#fbfdfc; }
    @media (hover:hover) and (pointer:fine) { .route-management-table tbody tr:hover { background:#f8fbf9; } .route-management .btn:not(:disabled):hover { transform:translateY(-2px); box-shadow:0 7px 15px rgba(31,95,59,.12); } }
    @media (max-width:767.98px) {
        .route-management { padding:1rem .65rem 1.5rem!important; }
        .route-management-header .card-body,.route-management-panel .card-body { padding:1rem!important; }
        .route-management-summary { grid-template-columns:repeat(2,minmax(0,1fr)); }
        .route-management-stat { padding:.75rem; border-bottom:1px solid var(--rm-line); }
        .route-management-stat:nth-child(even) { border-right:0; }
        .route-management-stat:last-child { grid-column:1 / -1; border-bottom:0; }
        .route-management-table-wrap { overflow:visible; border:0; }
        .route-management-table,.route-management-table tbody,.route-management-table tr,.route-management-table td { display:block; width:100%; }
        .route-management-table thead { display:none; }
        .route-management-table tbody { display:grid; gap:.85rem; }
        .route-management-table tbody tr { overflow:hidden; border:1px solid var(--rm-line); border-radius:12px; background:#fff; box-shadow:0 4px 12px rgba(31,95,59,.045); }
        .route-management-table td { display:grid; grid-template-columns:minmax(88px,.7fr) minmax(0,1.3fr); gap:.75rem; align-items:start; padding:.72rem .8rem; border:0; border-bottom:1px solid #e8efeb; }
        .route-management-table td:last-child { border-bottom:0; }
        .route-management-table td::before { color:var(--rm-muted); content:attr(data-label); font-size:.71rem; font-weight:800; letter-spacing:.025em; text-transform:uppercase; }
        .route-management-table td[data-label="Actions"] { display:block; padding:.85rem; background:#f7faf8; }
        .route-management-table td[data-label="Actions"]::before { display:block; margin-bottom:.55rem; }
        .route-management-actions { min-width:0; }
        .route-management .btn { min-height:44px; }
        .route-management #routeMapPicker { height:320px!important; }
        .route-management .modal-dialog { margin:.75rem; }
        .route-management .modal-footer { display:grid; grid-template-columns:1fr 1fr; }
    }
    @media (max-width:575.98px) { .route-management #routeMapPicker { height:285px!important; } }
    @media (prefers-reduced-motion:reduce) { .route-management-table tbody tr,.route-management .btn { transition:none!important; } .route-management .btn:not(:disabled):hover,.route-management .btn:not(:disabled):active { transform:none!important; } }
</style>
