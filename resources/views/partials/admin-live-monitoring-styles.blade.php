<style>
    .admin-live-page { --live-green:#17653b; --live-line:#d7e4dc; --live-ink:#13221a; }
    .admin-live-page .card { border:1px solid var(--live-line)!important; border-radius:1rem; box-shadow:none!important; }
    .admin-live-page > .admin-live-header { background:#fff; border:1px solid var(--live-line); border-left:6px solid var(--live-green); border-radius:1rem; padding:1.5rem 1.7rem; }
    .admin-live-heading { display:flex; align-items:flex-start; gap:1rem; }
    .admin-live-icon { width:3.3rem; height:3.3rem; display:grid; place-items:center; flex:0 0 auto; color:var(--live-green); background:#e7f3eb; border-radius:.9rem; }
    .admin-live-icon svg { width:1.8rem; height:1.8rem; }
    .admin-live-eyebrow { color:#087f48; font-size:.78rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; }
    .admin-live-page .card-body { padding:1.4rem!important; }
    .admin-live-page .form-select,.admin-live-page .btn { min-height:44px; }
    .admin-live-page #adminLiveMap { height:500px!important; border-radius:1rem; }
    .admin-live-page [id^="adminLive"] { overflow-wrap:anywhere; }
    @media (hover:hover) and (pointer:fine) { .admin-live-page .btn { transition:transform .16s ease,box-shadow .16s ease; } .admin-live-page .btn:hover { transform:translateY(-2px); box-shadow:0 .45rem 1rem rgba(20,70,43,.12); } }
    @media (max-width:767.98px) {
        .admin-live-page { padding-top:1.4rem!important; }
        .admin-live-page > .admin-live-header { padding:1.15rem; border-radius:.85rem; }
        .admin-live-icon { width:3rem; height:3rem; }
        .admin-live-page .card { border-radius:.85rem; }
        .admin-live-page #adminLiveMap { height:330px!important; }
        .admin-live-page .table-responsive table,.admin-live-page .table-responsive thead,.admin-live-page .table-responsive tbody,.admin-live-page .table-responsive tr,.admin-live-page .table-responsive th,.admin-live-page .table-responsive td { display:block; width:100%; }
        .admin-live-page .table-responsive thead { position:absolute; width:1px; height:1px; overflow:hidden; clip:rect(0 0 0 0); }
        .admin-live-page .table-responsive tr { border:1px solid var(--live-line); border-radius:.75rem; padding:.55rem .8rem; margin-bottom:.65rem; }
        .admin-live-page .table-responsive td { border:0; padding:.28rem 0; overflow-wrap:anywhere; }
        .admin-live-page .table-responsive td::before { display:block; color:#607066; font-size:.7rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; }
        .admin-live-page .table-responsive td:nth-child(1)::before { content:"Pickup Point"; }
        .admin-live-page .table-responsive td:nth-child(2)::before { content:"Latitude"; }
        .admin-live-page .table-responsive td:nth-child(3)::before { content:"Longitude"; }
        .admin-live-page .table-responsive td:nth-child(4)::before { content:"Radius"; }
    }
    @media (max-width:390px) { .admin-live-page #adminLiveMap { height:290px!important; } }
    @media (prefers-reduced-motion:reduce) { .admin-live-page .btn { transition:none!important; } }
</style>
