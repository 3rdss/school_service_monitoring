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
