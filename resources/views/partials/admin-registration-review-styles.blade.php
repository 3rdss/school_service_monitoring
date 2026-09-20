<style>
    .registration-review {
        --review-green: #1f5f3b;
        --review-green-dark: #17472d;
        --review-green-soft: #e8f3ec;
        --review-line: #dce7e0;
        --review-muted: #64748b;
        max-width: 1180px;
    }

    .registration-review-header,
    .registration-review-panel {
        border: 1px solid rgba(31, 95, 59, .11);
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 5px 16px rgba(31, 95, 59, .06);
    }

    .registration-review-header {
        border-left: 6px solid var(--review-green);
        background: linear-gradient(135deg, rgba(232, 243, 236, .78), #fff 62%);
    }

    .registration-review-heading-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        flex: 0 0 48px;
        border-radius: 13px;
        color: var(--review-green);
        background: var(--review-green-soft);
    }

    .registration-review-heading-icon svg {
        width: 25px;
        height: 25px;
    }

    .registration-review-summary {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        border: 1px solid var(--review-line);
        border-radius: 12px;
        overflow: hidden;
        background: #fff;
    }

    .registration-review-stat {
        min-width: 0;
        padding: .85rem 1rem;
        border-right: 1px solid var(--review-line);
    }

    .registration-review-stat:last-child {
        border-right: 0;
    }

    .registration-review-stat-label {
        color: var(--review-muted);
        font-size: .76rem;
        font-weight: 700;
        letter-spacing: .025em;
        text-transform: uppercase;
    }

    .registration-review-stat-value {
        margin-top: .15rem;
        color: #17211b;
        font-size: 1.35rem;
        font-weight: 800;
        line-height: 1;
    }

    .registration-review-table-wrap {
        border: 1px solid var(--review-line);
        border-radius: 12px;
        overflow: hidden;
    }

    .registration-review-table {
        margin-bottom: 0;
        vertical-align: middle;
    }

    .registration-review-table thead th {
        padding: .85rem;
        border-bottom: 1px solid var(--review-line);
        color: #53645a;
        background: #f5f8f6;
        font-size: .74rem;
        letter-spacing: .035em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .registration-review-table td {
        padding: .9rem .85rem;
        border-color: #e8efeb;
    }

    .registration-review-table tbody tr {
        transition: background-color .16s ease;
    }

    @media (hover: hover) and (pointer: fine) {
        .registration-review-table tbody tr:hover {
            background: #f8fbf9;
        }

        .registration-review .btn:not(:disabled):hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 15px rgba(31, 95, 59, .12);
        }
    }

    .registration-review .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        font-weight: 700;
        line-height: 1.2;
        text-align: center;
        transition: transform .16s ease, box-shadow .16s ease, filter .16s ease, background-color .16s ease, border-color .16s ease;
    }

    .registration-review .btn:not(:disabled):active {
        transform: scale(.97);
        box-shadow: none;
        filter: brightness(.95);
    }

    .registration-review-status {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        border-radius: 999px;
        padding: .4rem .7rem;
        font-size: .78rem;
        font-weight: 800;
    }

    .registration-review-status::before {
        width: .45rem;
        height: .45rem;
        border-radius: 50%;
        background: currentColor;
        content: '';
    }

    .registration-review-status-stack {
        display: flex;
        flex-wrap: wrap;
        gap: .4rem;
    }

    .registration-review-status-stack .registration-review-status {
        min-width: 116px;
        justify-content: flex-start;
    }

    .registration-review-account-status::before {
        background: currentColor;
    }

    .registration-review-reason {
        max-width: 220px;
        color: #64748b;
        font-size: .82rem;
        line-height: 1.4;
        overflow-wrap: anywhere;
    }

    .registration-review-file-name {
        max-width: 180px;
        overflow-wrap: anywhere;
    }

    .registration-review-file {
        min-width: 0;
    }

    .registration-review-proof-btn {
        gap: .35rem;
        padding-inline: .75rem;
        font-size: .82rem;
        white-space: nowrap;
    }

    .registration-review-proof-btn svg {
        flex: 0 0 16px;
    }

    .registration-review .modal-content {
        overflow: hidden;
        border: 1px solid rgba(31, 95, 59, .12);
        border-radius: 14px;
        box-shadow: 0 18px 45px rgba(15, 35, 24, .2);
    }

    .registration-review .modal-header {
        background: #f7faf8;
    }

    .registration-review .modal-footer {
        background: #fbfdfc;
    }

    .registration-review-actions {
        display: grid;
        min-width: 190px;
        gap: .45rem;
    }

    .registration-review-action-btn {
        width: 100%;
        gap: .4rem;
    }

    .registration-review-action-btn svg {
        width: 16px;
        height: 16px;
        flex: 0 0 16px;
    }

    .registration-review-action-helper {
        display: block;
        padding-inline: .35rem;
        color: #64748b;
        font-size: .8rem;
        line-height: 1.35;
        text-align: center;
    }

    .registration-review-empty {
        padding: 3rem 1rem !important;
        color: var(--review-muted) !important;
        text-align: center;
    }

    @media (max-width: 767.98px) {
        body > main.py-4 {
            padding-top: 73px !important;
        }

        .registration-review {
            padding: 1rem .65rem 1.5rem !important;
        }

        .registration-review-header,
        .registration-review-panel {
            border-radius: 13px;
        }

        .registration-review-header .card-body,
        .registration-review-panel .card-body {
            padding: 1rem !important;
        }

        .registration-review-summary {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .registration-review-stat {
            padding: .75rem;
        }

        .registration-review-stat:nth-child(2) {
            border-right: 0;
        }

        .registration-review-stat:nth-child(-n+2) {
            border-bottom: 1px solid var(--review-line);
        }

        .registration-review-table-wrap {
            border: 0;
            overflow: visible;
        }

        .registration-review-table,
        .registration-review-table tbody,
        .registration-review-table tr,
        .registration-review-table td {
            display: block;
            width: 100%;
        }

        .registration-review-table thead {
            display: none;
        }

        .registration-review-table tbody {
            display: grid;
            gap: .85rem;
        }

        .registration-review-table tbody tr {
            overflow: hidden;
            border: 1px solid var(--review-line);
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 4px 12px rgba(31, 95, 59, .045);
        }

        .registration-review-table td {
            display: grid;
            grid-template-columns: minmax(88px, .7fr) minmax(0, 1.3fr);
            gap: .75rem;
            align-items: start;
            padding: .72rem .8rem;
            border: 0;
            border-bottom: 1px solid #e8efeb;
        }

        .registration-review-table td:last-child {
            border-bottom: 0;
        }

        .registration-review-table td::before {
            color: var(--review-muted);
            content: attr(data-label);
            font-size: .71rem;
            font-weight: 800;
            letter-spacing: .025em;
            text-transform: uppercase;
        }

        .registration-review-table td[data-label="Actions"] {
            display: block;
            padding: .85rem;
            background: #f7faf8;
        }

        .registration-review-table td[data-label="Status"] {
            display: block;
            padding: .85rem;
        }

        .registration-review-table td[data-label="Actions"]::before,
        .registration-review-table td[data-label="Status"]::before {
            display: block;
            margin-bottom: .55rem;
        }

        .registration-review-table td[data-label="Status"] .registration-review-status {
            width: 100%;
        }

        .registration-review-table td[data-label="Status"] .registration-review-status-stack {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .registration-review-actions {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .registration-review-action-primary {
            grid-column: 1 / -1;
        }

        .registration-review-table td[data-label="Status"] .registration-review-reason {
            margin-top: .65rem !important;
            padding: .65rem .75rem;
            border-left: 3px solid #dc3545;
            border-radius: 0 9px 9px 0;
            background: #fff6f7;
            font-size: .88rem;
            line-height: 1.5;
        }

        .registration-review-actions,
        .registration-review-reason,
        .registration-review-file,
        .registration-review-file-name {
            min-width: 0;
            max-width: none;
        }

        .registration-review .modal-dialog {
            margin: .75rem;
        }

        .registration-review .modal-footer {
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        .registration-review .btn {
            min-height: 44px;
        }

        .registration-review-empty {
            display: block !important;
        }

        .registration-review-empty::before {
            display: none;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .registration-review-table tbody tr,
        .registration-review .btn {
            transition: none !important;
        }

        .registration-review .btn:not(:disabled):hover,
        .registration-review .btn:not(:disabled):active {
            transform: none !important;
        }
    }
</style>
