<style>
    .announcement-admin-page { --announcement-green:#17653b; --announcement-soft:#e7f3eb; --announcement-line:#d7e4dc; --announcement-ink:#13221a; }
    .announcement-admin-header,.announcement-admin-panel { border:1px solid var(--announcement-line)!important; border-radius:1rem; box-shadow:none!important; }
    .announcement-admin-header { padding:1.55rem 1.7rem; border-left:6px solid var(--announcement-green)!important; background:#fff; }
    .announcement-admin-heading { display:flex; align-items:flex-start; gap:1rem; }
    .announcement-admin-icon { width:3.35rem; height:3.35rem; display:grid; place-items:center; flex:0 0 auto; color:var(--announcement-green); background:var(--announcement-soft); border-radius:.9rem; }
    .announcement-admin-icon svg { width:1.8rem; height:1.8rem; }
    .announcement-admin-eyebrow { color:#087f48; font-size:.78rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; }
    .announcement-admin-count { color:#516159; font-size:.88rem; font-weight:600; }
    .announcement-admin-count strong { color:var(--announcement-green); font-size:1rem; font-weight:800; }
    .announcement-admin-recipient-note { border:1px solid #cfe2d6; border-radius:.8rem; background:#f2f8f4; color:#345e45; }
    .announcement-admin-record { padding:1.15rem; border:1px solid var(--announcement-line); border-radius:.85rem; background:#fff; }
    .announcement-admin-record-title { color:var(--announcement-ink); font-weight:800; overflow-wrap:anywhere; }
    .announcement-admin-message { white-space:pre-line; overflow-wrap:anywhere; }
    .announcement-admin-record-actions { display:flex; flex-wrap:wrap; align-items:center; gap:.55rem; }
    .announcement-admin-record-actions .btn {
        min-width:6.25rem;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        padding:.65rem 1rem;
        font-weight:700;
        line-height:1.15;
    }
    .announcement-admin-page .form-control,.announcement-admin-page .btn { min-height:44px; }
    .announcement-admin-page .btn { transition:transform .14s ease,box-shadow .14s ease,filter .14s ease; }
    .announcement-admin-page .btn:not(:disabled):active { transform:translateY(1px) scale(.98); box-shadow:inset 0 .15rem .35rem rgba(19,34,26,.16); filter:saturate(1.08); }
    .announcement-admin-page textarea.form-control { min-height:9rem; }
    @media (hover:hover) and (pointer:fine) { .announcement-admin-page .btn:hover { transform:translateY(-2px); box-shadow:0 .45rem 1rem rgba(20,70,43,.12); } }
    @media (max-width:767.98px) {
        .announcement-admin-page { padding-top:1.4rem!important; }
        .announcement-admin-header,.announcement-admin-panel { border-radius:.85rem; }
        .announcement-admin-header { padding:1.15rem; }
        .announcement-admin-icon { width:3rem; height:3rem; }
        .announcement-admin-header .btn { width:100%; }
        .announcement-admin-record { padding:1rem; }
        .announcement-admin-record-actions,.announcement-admin-record-actions > * { width:100%; }
        .announcement-admin-record-actions .btn { width:100%; }
        .announcement-admin-form-actions { display:grid!important; grid-template-columns:1fr; }
    }
    @media (prefers-reduced-motion:reduce) { .announcement-admin-page .btn { transition:none!important; } .announcement-admin-page .btn:not(:disabled):active { transform:none!important; } }
</style>
