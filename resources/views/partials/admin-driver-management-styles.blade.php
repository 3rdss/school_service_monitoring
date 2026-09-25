<style>
    .driver-management {
        --dm-green: #1f5f3b;
        --dm-green-dark: #17472d;
        --dm-green-soft: #e8f3ec;
        --dm-line: #dce7e0;
        --dm-muted: #64748b;
        max-width: 1180px;
    }

    .driver-management.driver-management-wide {
        max-width: 1320px;
    }

    .driver-management.driver-management-form-wide {
        max-width: 1320px;
    }

    .driver-management-header,
    .driver-management-panel {
        border: 1px solid rgba(31, 95, 59, .11);
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 5px 16px rgba(31, 95, 59, .06);
    }

    .driver-management-header {
        border-left: 6px solid var(--dm-green);
        background: linear-gradient(135deg, rgba(232, 243, 236, .78), #fff 62%);
    }

    .driver-management-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        flex: 0 0 48px;
        border-radius: 13px;
        color: var(--dm-green);
        background: var(--dm-green-soft);
    }

    .driver-management-icon svg { width: 25px; height: 25px; }

    .driver-management-summary {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        overflow: hidden;
        border: 1px solid var(--dm-line);
        border-radius: 12px;
        background: #fff;
    }

    .driver-management-stat {
        min-width: 0;
        padding: .85rem 1rem;
        border-right: 1px solid var(--dm-line);
    }

    .driver-management-stat:last-child { border-right: 0; }
    .driver-management-stat-label { color: var(--dm-muted); font-size: .73rem; font-weight: 800; letter-spacing: .025em; text-transform: uppercase; }
    .driver-management-stat-value { margin-top: .15rem; color: #17211b; font-size: 1.35rem; font-weight: 800; line-height: 1; }

    .driver-management-table-wrap { overflow: hidden; border: 1px solid var(--dm-line); border-radius: 12px; }
    .driver-management-table { margin-bottom: 0; vertical-align: middle; }
    .driver-management-table thead th { padding: .85rem; color: #53645a; background: #f5f8f6; border-bottom: 1px solid var(--dm-line); font-size: .74rem; letter-spacing: .035em; text-transform: uppercase; white-space: nowrap; }
    .driver-management-table td { padding: .9rem .85rem; border-color: #e8efeb; }
    .driver-management-table tbody tr { transition: background-color .16s ease; }

    .driver-management-status { display: inline-flex; align-items: center; gap: .35rem; padding: .4rem .7rem; border-radius: 999px; font-size: .78rem; font-weight: 800; }
    .driver-management-status::before { width: .45rem; height: .45rem; border-radius: 50%; background: currentColor; content: ''; }
    .driver-management-actions { min-width: 142px; }
    .driver-action-icon { width: 42px; height: 42px; flex: 0 0 42px; padding: 0; }
    .driver-action-icon svg { width: 19px; height: 19px; }
    .driver-inline-icon { width: 16px; height: 16px; margin-right: .35rem; }

    .driver-management .btn { display: inline-flex; align-items: center; justify-content: center; border-radius: 999px; font-weight: 700; line-height: 1.2; text-align: center; transition: transform .16s ease, box-shadow .16s ease, filter .16s ease, background-color .16s ease, border-color .16s ease; }
    .driver-management .btn:not(.driver-password-toggle):not(:disabled):active { transform: scale(.97); box-shadow: none; filter: brightness(.95); }

    .driver-management .modal-content { overflow: hidden; border: 1px solid rgba(31, 95, 59, .12); border-radius: 14px; box-shadow: 0 18px 45px rgba(15, 35, 24, .2); }
    .driver-management .modal-header { background: #f7faf8; }
    .driver-management .modal-footer { background: #fbfdfc; }

    .driver-form-section-title { margin: .35rem 0 0; color: var(--dm-green); font-size: .78rem; font-weight: 800; letter-spacing: .035em; text-transform: uppercase; }
    .driver-form-section-rule { margin-top: .45rem; border-top: 1px solid var(--dm-line); }
    .driver-management .form-label { font-weight: 700; }
    .driver-management .form-control,
    .driver-management .form-select { min-height: 46px; border-radius: 10px; border-color: #ccd9d1; }
    .driver-management textarea.form-control { min-height: 112px; }
    .driver-form-actions { display: flex; flex-wrap: wrap; gap: .65rem; padding-top: 1rem; border-top: 1px solid var(--dm-line); }

    .driver-password-field { position: relative; }
    .driver-password-field .form-control { padding-right: 3.25rem; }
    .driver-password-toggle { position: absolute; top: 50%; right: .35rem; z-index: 5; width: 2.5rem; height: 2.5rem; min-height: 0 !important; padding: 0; color: #6c757d; background: transparent; border: 0; transform: translateY(-50%) !important; }
    .driver-password-toggle:hover,
    .driver-password-toggle:focus { color: var(--dm-green-dark); background: transparent; box-shadow: none !important; }
    .driver-password-toggle .icon-visible { display: none; }
    .driver-password-toggle.is-visible .icon-hidden { display: none; }
    .driver-password-toggle.is-visible .icon-visible { display: inline-flex; }
    .driver-password-field .form-control::-ms-reveal,
    .driver-password-field .form-control::-ms-clear { display: none; }

    @media (hover: hover) and (pointer: fine) {
        .driver-management-table tbody tr:hover { background: #f8fbf9; }
        .driver-management .btn:not(.driver-password-toggle):not(:disabled):hover { transform: translateY(-2px); box-shadow: 0 7px 15px rgba(31, 95, 59, .12); }
    }

    @media (max-width: 767.98px) {
        body > main.py-4 { padding-top: 73px !important; }
        .driver-management { padding: 1rem .65rem 1.5rem !important; }
        .driver-management-header .card-body,
        .driver-management-panel .card-body { padding: 1rem !important; }
        .driver-management-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .driver-management-stat { padding: .75rem; border-bottom: 1px solid var(--dm-line); }
        .driver-management-stat:nth-child(even) { border-right: 0; }
        .driver-management-stat:last-child { grid-column: 1 / -1; border-bottom: 0; }
        .driver-management-table-wrap { overflow: visible; border: 0; }
        .driver-management-table,
        .driver-management-table tbody,
        .driver-management-table tr,
        .driver-management-table td { display: block; width: 100%; }
        .driver-management-table thead { display: none; }
        .driver-management-table tbody { display: grid; gap: .85rem; }
        .driver-management-table tbody tr { overflow: hidden; border: 1px solid var(--dm-line); border-radius: 12px; background: #fff; box-shadow: 0 4px 12px rgba(31, 95, 59, .045); }
        .driver-management-table td { display: grid; grid-template-columns: minmax(88px, .7fr) minmax(0, 1.3fr); gap: .75rem; align-items: start; padding: .72rem .8rem; border: 0; border-bottom: 1px solid #e8efeb; }
        .driver-management-table td:last-child { border-bottom: 0; }
        .driver-management-table td::before { color: var(--dm-muted); content: attr(data-label); font-size: .71rem; font-weight: 800; letter-spacing: .025em; text-transform: uppercase; }
        .driver-management-table td[data-label="Actions"] { display: grid; padding: .85rem; background: #f7faf8; }
        .driver-management-table td[data-label="Actions"]::before { margin-bottom: 0; }
        .driver-management-actions { min-width: 0; justify-content: flex-end !important; }
        .driver-action-icon { width: 44px; height: 44px; flex-basis: 44px; }
        .driver-management .btn { min-height: 44px; }
        .driver-management .modal-dialog { margin: .75rem; }
        .driver-management .modal-footer { display: grid; grid-template-columns: 1fr 1fr; }
        .driver-form-actions { display: grid; grid-template-columns: 1fr; }
    }

    @media (prefers-reduced-motion: reduce) {
        .driver-management-table tbody tr,
        .driver-management .btn { transition: none !important; }
        .driver-management .btn:not(:disabled):hover,
        .driver-management .btn:not(:disabled):active { transform: none !important; }
        .driver-password-toggle { transform: translateY(-50%) !important; }
    }
</style>
