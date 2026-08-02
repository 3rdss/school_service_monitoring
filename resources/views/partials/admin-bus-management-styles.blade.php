<style>
    .bus-management {
        --bm-green: #1f6a43;
        --bm-line: #dbe6df;
        --bm-muted: #607066;
        --bm-soft: #f5f8f6;
        color: #17211b;
    }
    .bus-management-header,
    .bus-management-panel,
    .bus-management-form-section {
        border: 1px solid var(--bm-line);
        border-radius: 14px;
        box-shadow: 0 7px 20px rgba(31, 95, 59, .055);
    }
    .bus-management-header { border-left: 5px solid var(--bm-green); }
    .bus-management-icon {
        display: inline-flex; width: 52px; height: 52px; flex: 0 0 52px;
        align-items: center; justify-content: center; border-radius: 13px;
        color: var(--bm-green); background: #e6f3eb;
    }
    .bus-management-icon svg { width: 27px; height: 27px; }
    .bus-management-summary {
        display: grid; grid-template-columns: repeat(5, minmax(0, 1fr));
        overflow: hidden; border: 1px solid var(--bm-line); border-radius: 12px; background: #fff;
    }
    .bus-management-stat { padding: .9rem 1rem; border-right: 1px solid var(--bm-line); }
    .bus-management-stat:last-child { border-right: 0; }
    .bus-management-stat-label { color: var(--bm-muted); font-size: .72rem; font-weight: 800; letter-spacing: .03em; text-transform: uppercase; }
    .bus-management-stat-value { margin-top: .15rem; font-size: 1.35rem; font-weight: 800; line-height: 1; }
    .bus-management-table-wrap { overflow: hidden; border: 1px solid var(--bm-line); border-radius: 12px; }
    .bus-management-table { margin-bottom: 0; vertical-align: middle; }
    .bus-management-table thead th { padding: .85rem; color: #53645a; background: var(--bm-soft); border-bottom: 1px solid var(--bm-line); font-size: .73rem; letter-spacing: .035em; text-transform: uppercase; white-space: nowrap; }
    .bus-management-table td { padding: .9rem .85rem; border-color: #e8efeb; }
    .bus-management-table tbody tr { transition: background-color .16s ease; }
    .bus-management-status { display: inline-flex; align-items: center; gap: .35rem; padding: .4rem .7rem; border-radius: 999px; font-size: .78rem; font-weight: 800; }
    .bus-management-status::before { width: .45rem; height: .45rem; border-radius: 50%; background: currentColor; content: ''; }
    .bus-management-notes { color: #506057; font-size: .83rem; line-height: 1.45; }
    .bus-management-actions { min-width: 170px; }
    .bus-management .btn { display: inline-flex; align-items: center; justify-content: center; border-radius: 999px; font-weight: 700; line-height: 1.2; transition: transform .16s ease, box-shadow .16s ease, filter .16s ease; }
    .bus-management .btn:not(:disabled):active { transform: scale(.97); box-shadow: none; filter: brightness(.95); }
    .bus-management .modal-content { overflow: hidden; border: 1px solid rgba(31, 95, 59, .12); border-radius: 14px; box-shadow: 0 18px 45px rgba(15, 35, 24, .2); }
    .bus-management .modal-header { background: #f7faf8; }
    .bus-management .modal-footer { background: #fbfdfc; }
    .bus-management-form-section { padding: 1.15rem; background: #fff; }
    .bus-management-section-title { color: var(--bm-green); font-size: .78rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; }
    .bus-management .form-label { font-weight: 700; }
    .bus-management .form-control,
    .bus-management .form-select { min-height: 46px; border-radius: 10px; border-color: #ccd9d1; }
    .bus-management textarea.form-control { min-height: 112px; }
    .bus-management .form-control:focus,
    .bus-management .form-select:focus { border-color: #6aaa83; box-shadow: 0 0 0 .2rem rgba(31, 106, 67, .12); }
    @media (hover: hover) and (pointer: fine) {
        .bus-management-table tbody tr:hover { background: #f8fbf9; }
        .bus-management .btn:not(:disabled):hover { transform: translateY(-2px); box-shadow: 0 7px 15px rgba(31, 95, 59, .12); }
    }
    @media (max-width: 767.98px) {
        .bus-management { padding: 1rem .65rem 1.5rem !important; }
        .bus-management-header .card-body,
        .bus-management-panel .card-body { padding: 1rem !important; }
        .bus-management-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .bus-management-stat { padding: .75rem; border-bottom: 1px solid var(--bm-line); }
        .bus-management-stat:nth-child(even) { border-right: 0; }
        .bus-management-stat:last-child { grid-column: 1 / -1; border-bottom: 0; }
        .bus-management-table-wrap { overflow: visible; border: 0; }
        .bus-management-table, .bus-management-table tbody, .bus-management-table tr, .bus-management-table td { display: block; width: 100%; }
        .bus-management-table thead { display: none; }
        .bus-management-table tbody { display: grid; gap: .85rem; }
        .bus-management-table tbody tr { overflow: hidden; border: 1px solid var(--bm-line); border-radius: 12px; background: #fff; box-shadow: 0 4px 12px rgba(31, 95, 59, .045); }
        .bus-management-table td { display: grid; grid-template-columns: minmax(88px, .7fr) minmax(0, 1.3fr); gap: .75rem; align-items: start; padding: .72rem .8rem; border: 0; border-bottom: 1px solid #e8efeb; }
        .bus-management-table td:last-child { border-bottom: 0; }
        .bus-management-table td::before { color: var(--bm-muted); content: attr(data-label); font-size: .71rem; font-weight: 800; letter-spacing: .025em; text-transform: uppercase; }
        .bus-management-table td[data-label="Actions"] { display: block; padding: .85rem; background: #f7faf8; }
        .bus-management-table td[data-label="Actions"]::before { display: block; margin-bottom: .55rem; }
        .bus-management-actions { min-width: 0; }
        .bus-management .btn { min-height: 44px; }
        .bus-management .modal-dialog { margin: .75rem; }
        .bus-management .modal-footer { display: grid; grid-template-columns: 1fr 1fr; }
    }
    @media (prefers-reduced-motion: reduce) {
        .bus-management-table tbody tr, .bus-management .btn { transition: none !important; }
        .bus-management .btn:not(:disabled):hover, .bus-management .btn:not(:disabled):active { transform: none !important; }
    }
</style>
