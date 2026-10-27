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
    @media (hover:hover) and (pointer:fine) { .trip-flat tbody tr:hover td { background:#eef6f1; } }
    @media print {
        .trip-flat-wrap { overflow:visible; max-height:none; border:0; border-radius:0; }
        /* Excel-style grid on paper: every cell outlined, header shaded, header repeated on each page. */
        table.trip-flat { min-width:0; border:1px solid #8c9a91; border-collapse:collapse; font-size:8.5pt; }
        .trip-flat th, .trip-flat td { padding:4px 6px; border:1px solid #8c9a91; white-space:normal; overflow-wrap:anywhere; }
        .trip-flat thead th { position:static; color:#000; background:#d9e7de; }
        .trip-flat thead { display:table-header-group; }
        .trip-flat tbody tr:nth-child(even) td { background:#f4f7f5; }
        .trip-flat tr { break-inside:avoid; }
        .trip-flat a { color:inherit; font-weight:800; }
    }
</style>
@endonce
