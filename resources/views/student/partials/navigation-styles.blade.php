<style>
    .student-mobile-header { display:flex; position:fixed; inset:0 0 auto; z-index:1030; height:73px; align-items:center; padding:0 1rem; color:#fff; background:linear-gradient(135deg,#14532d,#1f6b43); box-shadow:0 .75rem 1.5rem rgba(20,83,45,.18); }
    .student-header-inner { display:flex; align-items:center; justify-content:space-between; width:100%; max-width:1320px; margin:0 auto; padding-inline:0; }
    .student-mobile-menu-toggle,.student-notification-link { display:inline-flex; align-items:center; justify-content:center; width:40px; height:40px; flex:0 0 40px; border:0; border-radius:50%; color:#fff; background:transparent; text-decoration:none; transition:transform .14s ease,background-color .14s ease,box-shadow .14s ease; }
    .student-mobile-menu-toggle:hover,.student-mobile-menu-toggle:focus-visible,.student-notification-link:hover,.student-notification-link:focus-visible,.student-notification-link.active { color:#fff; background:rgba(255,255,255,.14); }
    .student-mobile-menu-toggle:focus-visible,.student-notification-link:focus-visible,.student-mobile-avatar:focus-visible { outline:3px solid rgba(255,255,255,.9); outline-offset:2px; box-shadow:none; }
    .student-mobile-menu-toggle:active,.student-notification-link:active { transform:scale(.94); background:rgba(255,255,255,.2); }
    .student-mobile-title { font-size:1.05rem; font-weight:800; line-height:1.1; }
    .student-mobile-subtitle { color:rgba(255,255,255,.76); font-size:.8rem; line-height:1.1; }
    .student-header-actions { display:flex; align-items:center; gap:.5rem; flex:0 0 auto; }
    .student-mobile-avatar { display:inline-flex; align-items:center; justify-content:center; width:40px; height:40px; flex:0 0 40px; border-radius:50%; color:#17211b; background:#f4c542; font-weight:800; text-decoration:none; transition:transform .14s ease,box-shadow .14s ease; }
    .student-mobile-avatar:hover,.student-mobile-avatar:focus-visible,.student-mobile-avatar.active { color:#17211b; transform:translateY(-1px); box-shadow:0 0 0 .25rem rgba(244,197,66,.3); }
    .student-mobile-avatar:active { transform:scale(.94); }
    .student-menu-offcanvas { width:300px!important; max-width:calc(100vw - 1rem); color:#fff; background:linear-gradient(180deg,#14532d,#0f3f23); }
    .student-menu-offcanvas .offcanvas-body { overflow-y:auto; overscroll-behavior:contain; }
    .student-menu-mark { width:52px; height:52px; flex:0 0 52px; }
    .student-menu-brand { display:flex; align-items:center; gap:.9rem; }
    .student-menu-muted { color:rgba(255,255,255,.7); }
    .student-menu-account { padding:.9rem 1rem; border:1px solid rgba(255,255,255,.16); border-radius:.9rem; background:rgba(255,255,255,.08); }
    .student-menu-section-label { margin:.85rem 0 .35rem; color:rgba(255,255,255,.58); font-size:.72rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; }
    .student-menu-link,.student-menu-button { position:relative; display:flex; align-items:center; width:100%; min-height:50px; padding:.85rem 1rem; border:0; border-radius:.75rem; color:#fff; background:transparent; font-size:1rem; font-weight:600; line-height:1.35; text-align:left; text-decoration:none; }
    .student-menu-link:hover,.student-menu-link:focus-visible,.student-menu-button:hover,.student-menu-button:focus-visible { color:#fff; background:rgba(255,255,255,.12); outline:none; }
    .student-menu-link:active,.student-menu-button:active { transform:scale(.98); background:rgba(255,255,255,.18); }
    .student-menu-link.section-active { color:#fff; background:rgba(244,197,66,.16); }
    .student-menu-link.section-active::before { position:absolute; inset:.7rem auto .7rem .35rem; width:3px; border-radius:999px; background:#f4c542; content:""; }
    .student-menu-section-label + .student-menu-link,.student-menu-link + .student-menu-link { width:calc(100% - .35rem); margin-left:.35rem; }
    .student-authenticated-page { min-height:100vh; padding-top:73px; }
    @media (max-width:575.98px) {
        .student-mobile-header { padding-inline:.25rem; }
        .student-header-inner { padding-inline:.75rem; }
        .student-header-brand { gap:.55rem!important; }
        .student-header-brand .brand-logo-inline { width:34px!important; height:34px!important; }
        .student-mobile-title { max-width:10.5rem; font-size:0; white-space:nowrap; }
        .student-mobile-title::after { content:"Service Monitor"; font-size:.95rem; }
        .student-mobile-subtitle { max-width:10.5rem; font-size:.72rem; }
        .student-header-actions { gap:.25rem; }
    }
    @media (prefers-reduced-motion:reduce) { .student-mobile-menu-toggle,.student-notification-link,.student-mobile-avatar { transition:none; } }
</style>
