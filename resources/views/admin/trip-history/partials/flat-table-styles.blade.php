@once
<style>
    /* Spreadsheet-style flat tables shared by the Trip History page and its print view. */
    .trip-flat-wrap { overflow:auto; max-height:72vh; border:1px solid #b9c9bf; border-radius:.5rem; background:#fff; }
    table.trip-flat { width:100%; min-width:max-content; margin:0; border-collapse:separate; border-spacing:0; color:#17211b; font-size:.875rem; font-variant-numeric:tabular-nums; }
    .trip-flat th, .trip-flat td { padding:.55rem .75rem; border-right:1px solid #d4dfd8; border-bottom:1px solid #d4dfd8; text-align:left; vertical-align:top; }
    .trip-flat th:last-child, .trip-flat td:last-child { border-right:0; }
    .trip-flat thead th { position:sticky; top:0; z-index:1; color:#1d3a2a; background:#e9f1ec; font-size:.78rem; font-weight:800; letter-spacing:.02em; white-space:nowrap; }
    .trip-flat tbody tr:nth-child(even) td { background:#f9fbfa; }
    .trip-flat .trip-flat-nowrap { white-space:nowrap; }
    .trip-flat .trip-flat-trip { font-weight:800; white-space:nowrap; }
    .trip-flat a { color:#1f6a43; font-weight:800; text-decoration:none; }
    .trip-flat a:hover, .trip-flat a:focus-visible { text-decoration:underline; }
    .trip-flat .trip-flat-muted { color:#6b7a71; }
    .trip-flat .trip-flat-action { font-weight:800; }
    .trip-flat .trip-flat-alert { color:#b42318; font-weight:800; }
    .trip-flat-empty { padding:1.25rem!important; color:#607066; text-align:center!important; }
    .trip-flat .trip-flat-strong { font-weight:700; }
    .trip-flat .trip-flat-entry + .trip-flat-entry { margin-top:.35rem; padding-top:.35rem; border-top:1px dashed #d4dfd8; }
    .trip-flat .trip-flat-trip-ref { margin-left:.2rem; color:#527061; font-weight:700; font-style:italic; }
    .trip-flat .trip-flat-none { color:#7a8780; font-style:italic; }
    /* One colour per session everywhere: Morning amber, Afternoon blue; both sessions green. Text always says it too. */
    .trip-flat-session, .trip-flat-status { display:inline-flex; align-items:center; gap:.4rem; padding:.18rem .6rem; border:1px solid transparent; border-radius:999px; font-size:.8rem; font-weight:700; white-space:nowrap; }
    .trip-flat-session::before, .trip-flat-status::before { width:.55rem; height:.55rem; flex:0 0 .55rem; border-radius:50%; background:currentColor; content:''; }
    .trip-flat-session.is-morning, .trip-flat-status.is-morning { color:#8a5a00; border-color:#f1dca7; background:#fff7e3; }
    .trip-flat-session.is-afternoon, .trip-flat-status.is-afternoon { color:#245a82; border-color:#c9dbea; background:#eef5fb; }
    .trip-flat-status.is-both { color:#17653b; border-color:#c3e0cd; background:#eaf6ef; }
    .trip-flat thead .trip-flat-session-head.is-morning { box-shadow:inset 0 -3px 0 #e8b94c; }
    .trip-flat thead .trip-flat-session-head.is-afternoon { box-shadow:inset 0 -3px 0 #5b8fbd; }
    .trip-history-jump { display:flex; flex-wrap:wrap; gap:.5rem; }
    .trip-history-jump a { display:inline-flex; align-items:center; gap:.45rem; padding:.45rem .85rem; border:1px solid #cfdcd4; border-radius:999px; color:#1d3a2a; background:#fff; font-size:.875rem; font-weight:700; text-decoration:none; }
    .trip-history-jump a:hover, .trip-history-jump a:focus-visible { border-color:#1f6a43; color:#1f6a43; background:#f2f8f4; }
    .trip-history-jump a:focus-visible { outline:3px solid rgba(31,106,67,.3); outline-offset:2px; }
    .trip-history-jump .badge { color:#174f32; background:#e6f3eb; }
    .trip-history-section-title { display:flex; flex-wrap:wrap; align-items:center; gap:.5rem; }
    .trip-history-section-title .badge { color:#174f32; background:#e6f3eb; font-size:.75rem; }
    [data-trip-section] { scroll-margin-top:5.5rem; }
    /* Table cards: the whole header is the Show / Hide control; the table opens below it. */
    .trip-flat-section { overflow:hidden; }
    .trip-flat-section-heading { margin:0; font-size:inherit; }
    .trip-flat-section-toggle { display:flex; width:100%; align-items:center; gap:.9rem; padding:1.1rem 1.5rem; border:0; color:#17211b; background:#fff; text-align:left; transition:background-color .15s ease; }
    .trip-flat-section-toggle:focus-visible { outline:0; box-shadow:inset 0 0 0 3px rgba(31,106,67,.35); }
    .trip-flat-section-toggle:not(.collapsed) { border-bottom:1px solid #e3ebe6; background:#f5faf7; }
    .trip-flat-section-icon { display:inline-flex; width:42px; height:42px; flex:0 0 42px; align-items:center; justify-content:center; border-radius:12px; color:#1f6a43; background:#e6f3eb; }
    .trip-flat-section-icon svg { width:22px; height:22px; }
    .trip-flat-section-text { display:flex; min-width:0; flex:1 1 auto; flex-direction:column; gap:.2rem; }
    .trip-flat-section-title { display:flex; flex-wrap:wrap; align-items:center; gap:.5rem; font-size:1.1rem; font-weight:800; line-height:1.25; }
    .trip-flat-section .trip-flat-section-count { color:#174f32; background:#e6f3eb; font-size:.75rem; font-weight:800; }
    .trip-flat-section-subtitle { color:#607066; font-size:.85rem; line-height:1.35; }
    /* Show / Hide pill: soft green while closed, solid green while open; the arrow sits in a white circle and flips. */
    .trip-flat-toggle-pill { display:inline-flex; flex:0 0 auto; align-items:center; justify-content:space-between; gap:.6rem; min-width:6.5rem; min-height:2.5rem; padding:.3rem .35rem .3rem 1.1rem; border:1px solid #cfe3d6; border-radius:999px; color:#174f32; background:#eaf5ee; font-size:.9rem; font-weight:800; letter-spacing:.01em; white-space:nowrap; transition:color .15s ease, background-color .15s ease, border-color .15s ease, box-shadow .15s ease, transform .15s ease; }
    .trip-flat-section-toggle:not(.collapsed) .trip-flat-toggle-pill { border-color:#1f6a43; color:#fff; background:#1f6a43; }
    .trip-flat-section-toggle:active .trip-flat-toggle-pill { transform:translateY(1px); }
    .trip-flat-toggle-hide, .trip-flat-section-toggle:not(.collapsed) .trip-flat-toggle-show { display:none; }
    .trip-flat-section-toggle:not(.collapsed) .trip-flat-toggle-hide { display:inline; }
    .trip-flat-toggle-icon { display:inline-flex; width:1.75rem; height:1.75rem; flex:0 0 1.75rem; align-items:center; justify-content:center; border-radius:50%; color:#1f6a43; background:#fff; box-shadow:0 1px 3px rgba(23,33,27,.14); transition:transform .2s ease; }
    .trip-flat-toggle-icon::before { width:.42rem; height:.42rem; border-right:2px solid currentColor; border-bottom:2px solid currentColor; transform:translateY(-1px) rotate(45deg); content:''; }
    .trip-flat-section-toggle:not(.collapsed) .trip-flat-toggle-icon { transform:rotate(180deg); }
    .trip-flat-section-body { padding:1.1rem 1.5rem 1.5rem; }
    /* Table footer: what is shown on the left, round page buttons on the right; centred and stacked on phones. */
    .trip-flat-pager { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.75rem 1rem; margin-top:1rem; padding-top:1rem; border-top:1px solid #e3ebe6; }
    .trip-flat-pager-summary { display:flex; flex-wrap:wrap; align-items:center; gap:.35rem .6rem; color:#526158; font-size:.875rem; }
    .trip-flat-pager-summary strong { color:#17211b; font-weight:800; }
    .trip-flat-pager-page { display:inline-flex; align-items:center; padding:.15rem .6rem; border-radius:999px; color:#174f32; background:#e6f3eb; font-size:.78rem; font-weight:800; }
    .trip-history .trip-flat-pagination { gap:.35rem; }
    .trip-history .trip-flat-pagination .page-link { display:inline-flex; min-width:2.3rem; height:2.3rem; align-items:center; justify-content:center; gap:.35rem; margin-left:0; padding:0 .8rem; border:1px solid #cfdcd4; border-radius:999px!important; color:#1f6a43; background:#fff; font-size:.875rem; font-weight:700; line-height:1; transition:color .15s ease, background-color .15s ease, border-color .15s ease, box-shadow .15s ease; }
    .trip-history .trip-flat-pagination .page-link:focus-visible { outline:3px solid rgba(31,106,67,.3); outline-offset:2px; box-shadow:none; }
    .trip-history .trip-flat-pagination .active > .page-link { border-color:#1f6a43; color:#fff; background:#1f6a43; box-shadow:0 .3rem .7rem rgba(31,106,67,.25); }
    .trip-history .trip-flat-pagination .disabled > .page-link { border-color:#e3ebe6; color:#a3b0a8; background:#f5f8f6; }
    .trip-history .trip-flat-pagination .trip-flat-page-gap > .page-link { min-width:1.5rem; padding:0; border-color:transparent; background:transparent; }
    .trip-history .trip-flat-pagination .trip-flat-page-position { display:none; }
    @media (hover:hover) and (pointer:fine) {
        .trip-flat-section-toggle:hover { background:#f2f8f4; }
        .trip-flat-section-toggle:hover .trip-flat-toggle-pill { border-color:#1f6a43; color:#fff; background:#1f6a43; box-shadow:0 .35rem .8rem rgba(31,106,67,.22); }
        .trip-flat-section-toggle:not(.collapsed):hover .trip-flat-toggle-pill { background:#174f32; }
        .trip-history .trip-flat-pagination a.page-link:hover { border-color:#1f6a43; color:#174f32; background:#eef6f1; }
    }
    @media (max-width:575.98px) {
        .trip-flat-section-toggle { flex-wrap:wrap; padding:1rem; }
        .trip-flat-section-text { flex-basis:0; }
        .trip-flat-toggle-pill { width:100%; padding-left:1.35rem; }
        .trip-flat-section-body { padding:1rem; }
        .trip-flat-pager { flex-direction:column; align-items:stretch; }
        .trip-flat-pager-summary { justify-content:center; }
        .trip-history .trip-flat-pagination { flex-wrap:nowrap; justify-content:space-between; }
        .trip-history .trip-flat-pagination .trip-flat-page-number { display:none; }
        .trip-history .trip-flat-pagination .trip-flat-page-position { display:block; }
    }
    @media (prefers-reduced-motion:reduce) { .trip-flat-section-toggle, .trip-flat-toggle-pill, .trip-flat-toggle-icon, .trip-history .trip-flat-pagination .page-link { transition:none; } }
    /* The summary is wide: Date and Student Name stay pinned on screen while the sessions scroll sideways. */
    @media screen and (min-width:576px) {
        .trip-flat-summary th:nth-child(-n+2), .trip-flat-summary td:nth-child(-n+2) { position:sticky; z-index:1; background:#fff; }
        .trip-flat-summary tbody tr:nth-child(even) td:nth-child(-n+2) { background:#f9fbfa; }
        .trip-flat-summary th:nth-child(1), .trip-flat-summary td:nth-child(1) { left:0; width:8rem; min-width:8rem; max-width:8rem; }
        .trip-flat-summary th:nth-child(2), .trip-flat-summary td:nth-child(2) { left:8rem; box-shadow:4px 0 6px -4px rgba(23,33,27,.25); }
        .trip-flat-summary thead th:nth-child(-n+2) { z-index:3; background:#e9f1ec; }
    }
    @media (hover:hover) and (pointer:fine) { .trip-flat tbody tr:hover td { background:#eef6f1; } }
    @media print {
        .trip-flat-wrap { overflow:visible; max-height:none; border:0; border-radius:0; }
        /* Excel-style grid on paper: every cell outlined, header shaded, header repeated on each page. */
        table.trip-flat { min-width:0; border:1px solid #8c9a91; border-collapse:collapse; font-size:8.5pt; }
        .trip-flat th, .trip-flat td { padding:4px 6px; border:1px solid #8c9a91; white-space:normal; overflow-wrap:anywhere; }
        /* Headers wrap at spaces on paper so the narrow page width goes to the data, not to one-line headers. */
        .trip-flat thead th { position:static; color:#000; background:#d9e7de; white-space:normal; overflow-wrap:normal; }
        .trip-flat thead { display:table-header-group; }
        .trip-flat tbody tr:nth-child(even) td { background:#f4f7f5; }
        .trip-flat tr { break-inside:avoid; }
        .trip-flat a { color:inherit; font-weight:800; }
        .trip-flat-session, .trip-flat-status { padding:1px 5px; font-size:7.5pt; }
        .trip-flat thead .trip-flat-session-head.is-morning, .trip-flat thead .trip-flat-session-head.is-afternoon { box-shadow:none; }
        .trip-flat .trip-flat-entry + .trip-flat-entry { margin-top:2px; padding-top:2px; }
    }
</style>
@endonce
