<style>
    .pickup-management { --pm-green:#1f6a43; --pm-line:#dbe6df; --pm-muted:#607066; --pm-soft:#f5f8f6; color:#17211b; }
    .pickup-management-header,.pickup-management-panel { border:1px solid var(--pm-line); border-radius:14px; box-shadow:0 7px 20px rgba(31,95,59,.055); }
    .pickup-management-header { border-left:5px solid var(--pm-green); }
    .pickup-management-icon { display:inline-flex; width:52px; height:52px; flex:0 0 52px; align-items:center; justify-content:center; border-radius:13px; color:var(--pm-green); background:#e6f3eb; }
    .pickup-management-icon svg { width:27px; height:27px; }
    .pickup-management-summary { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); overflow:hidden; border:1px solid var(--pm-line); border-radius:12px; background:#fff; }
    .pickup-management-stat { padding:.9rem 1rem; border-right:1px solid var(--pm-line); }
    .pickup-management-stat:last-child { border-right:0; }
    .pickup-management-stat-label { color:var(--pm-muted); font-size:.72rem; font-weight:800; letter-spacing:.03em; text-transform:uppercase; }
    .pickup-management-stat-value { margin-top:.15rem; font-size:1.35rem; font-weight:800; line-height:1; }
    .pickup-management-table-wrap { overflow:hidden; border:1px solid var(--pm-line); border-radius:12px; }
    .pickup-management-table { margin-bottom:0; vertical-align:middle; }
    .pickup-management-table thead th { padding:.85rem; color:#53645a; background:var(--pm-soft); border-bottom:1px solid var(--pm-line); font-size:.73rem; letter-spacing:.035em; text-transform:uppercase; white-space:nowrap; }
    .pickup-management-table td { padding:.9rem .85rem; border-color:#e8efeb; }
    .pickup-management-table tbody tr { transition:background-color .16s ease; }
    .pickup-management-location { display:inline-flex; align-items:center; gap:.35rem; padding:.38rem .65rem; border-radius:999px; font-size:.77rem; font-weight:800; }
    .pickup-management-location::before { width:.45rem; height:.45rem; border-radius:50%; background:currentColor; content:''; }
    .pickup-management-actions { min-width:175px; }
    .pickup-management .btn { display:inline-flex; align-items:center; justify-content:center; border-radius:999px; font-weight:700; line-height:1.2; transition:transform .16s ease,box-shadow .16s ease,filter .16s ease; }
    .pickup-management .btn:not(:disabled):active { transform:scale(.97); box-shadow:none; filter:brightness(.95); }
    .pickup-management .form-label { font-weight:700; }
    .pickup-management .form-control,.pickup-management .form-select { min-height:46px; border-radius:10px; border-color:#ccd9d1; }
    .pickup-management textarea.form-control { min-height:112px; }
    .pickup-management .form-control:focus,.pickup-management .form-select:focus { border-color:#6aaa83; box-shadow:0 0 0 .2rem rgba(31,106,67,.12); }
    .pickup-management #pickupPointMapPicker { overflow:hidden; border-color:var(--pm-line)!important; border-radius:12px!important; }
    .pickup-management .modal-content { overflow:hidden; border:1px solid rgba(31,95,59,.12); border-radius:14px; box-shadow:0 18px 45px rgba(15,35,24,.2); }
    .pickup-management .modal-header { background:#f7faf8; } .pickup-management .modal-footer { background:#fbfdfc; }
    @media (hover:hover) and (pointer:fine) { .pickup-management-table tbody tr:hover { background:#f8fbf9; } .pickup-management .btn:not(:disabled):hover { transform:translateY(-2px); box-shadow:0 7px 15px rgba(31,95,59,.12); } }
    @media (max-width:767.98px) {
        .pickup-management { padding:1rem .65rem 1.5rem!important; }
        .pickup-management-header .card-body,.pickup-management-panel .card-body { padding:1rem!important; }
        .pickup-management-summary { grid-template-columns:repeat(2,minmax(0,1fr)); }
        .pickup-management-stat { padding:.75rem; border-bottom:1px solid var(--pm-line); }
        .pickup-management-stat:nth-child(even) { border-right:0; } .pickup-management-stat:last-child { grid-column:1 / -1; border-bottom:0; }
        .pickup-management-table-wrap { overflow:visible; border:0; }
        .pickup-management-table,.pickup-management-table tbody,.pickup-management-table tr,.pickup-management-table td { display:block; width:100%; }
        .pickup-management-table thead { display:none; } .pickup-management-table tbody { display:grid; gap:.85rem; }
        .pickup-management-table tbody tr { overflow:hidden; border:1px solid var(--pm-line); border-radius:12px; background:#fff; box-shadow:0 4px 12px rgba(31,95,59,.045); }
        .pickup-management-table td { display:grid; grid-template-columns:minmax(88px,.7fr) minmax(0,1.3fr); gap:.75rem; align-items:start; padding:.72rem .8rem; border:0; border-bottom:1px solid #e8efeb; }
        .pickup-management-table td:last-child { border-bottom:0; }
        .pickup-management-table td::before { color:var(--pm-muted); content:attr(data-label); font-size:.71rem; font-weight:800; letter-spacing:.025em; text-transform:uppercase; }
        .pickup-management-table td[data-label="Actions"] { display:block; padding:.85rem; background:#f7faf8; }
        .pickup-management-table td[data-label="Actions"]::before { display:block; margin-bottom:.55rem; }
        .pickup-management-actions { min-width:0; } .pickup-management .btn { min-height:44px; }
        .pickup-management #pickupPointMapPicker { height:320px!important; }
        .pickup-management .modal-dialog { margin:.75rem; } .pickup-management .modal-footer { display:grid; grid-template-columns:1fr 1fr; }
    }
    @media (max-width:575.98px) { .pickup-management #pickupPointMapPicker { height:285px!important; } }
    @media (prefers-reduced-motion:reduce) { .pickup-management-table tbody tr,.pickup-management .btn { transition:none!important; } .pickup-management .btn:not(:disabled):hover,.pickup-management .btn:not(:disabled):active { transform:none!important; } }
</style>
