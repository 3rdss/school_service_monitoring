<style>
    :root { --owner-navy: #0f172a; --owner-gold: #f4c542; }
    body { padding-top: 73px; }
    .owner-mobile-header { display:flex; position:fixed; inset:0 0 auto; z-index:1030; height:73px; align-items:center; justify-content:center; padding:0 1rem; color:#fff; background:linear-gradient(135deg,#0f172a,#172033); box-shadow:0 .75rem 1.5rem rgba(15,23,42,.22); }
    .owner-header-inner { display:flex; align-items:center; justify-content:space-between; width:100%; max-width:1320px; margin:0 auto; padding:0; }
    .owner-mobile-menu-toggle,.owner-mobile-notification { display:inline-flex; align-items:center; justify-content:center; width:40px; height:40px; flex:0 0 40px; color:#fff; border:0; border-radius:50%; background:transparent; text-decoration:none; transition:transform .16s ease,background-color .16s ease,box-shadow .16s ease; }
    .owner-mobile-menu-toggle:hover,.owner-mobile-menu-toggle:focus-visible,.owner-mobile-notification:hover,.owner-mobile-notification:focus-visible,.owner-mobile-notification.active { color:#fff; background:rgba(255,255,255,.14); box-shadow:0 0 0 .18rem rgba(244,197,66,.18); transform:translateY(-1px); }
    .owner-mobile-menu-toggle:active,.owner-mobile-notification:active { transform:scale(.94); }
    .owner-mobile-title { font-size:1.05rem; font-weight:800; line-height:1.1; }
    .owner-mobile-subtitle { color:rgba(255,255,255,.74); font-size:.8rem; line-height:1.1; }
    .owner-mobile-avatar { display:inline-flex; align-items:center; justify-content:center; width:40px; height:40px; flex:0 0 40px; border-radius:50%; color:#111827; background:var(--owner-gold); font-weight:800; text-decoration:none; transition:transform .14s ease,box-shadow .14s ease; }
    .owner-mobile-avatar:hover,.owner-mobile-avatar:focus-visible { color:#111827; box-shadow:0 0 0 .25rem rgba(244,197,66,.3); transform:translateY(-1px); }
    .owner-mobile-avatar:active { transform:scale(.94); }
    .owner-menu-offcanvas { width:300px !important; max-width:calc(100vw - 1rem); color:#fff; background:linear-gradient(180deg,#0f172a,#172033); }
    .owner-menu-offcanvas .offcanvas-body { overflow-y:auto; overscroll-behavior:contain; }
    .owner-menu-brand { display:flex; align-items:center; gap:.85rem; }
    .owner-menu-mark { width:52px; height:52px; flex:0 0 52px; }
    .owner-menu-muted { color:rgba(255,255,255,.72); }
    .owner-menu-link,.owner-menu-button { position:relative; display:flex; align-items:center; justify-content:space-between; width:100%; min-height:50px; padding:.85rem 1rem; border:0; border-radius:.75rem; color:#fff; background:transparent; font-size:1rem; font-weight:600; text-align:left; text-decoration:none; transition:transform .16s ease,background-color .16s ease,color .16s ease; }
    .owner-menu-link:hover,.owner-menu-link:focus,.owner-menu-button:hover,.owner-menu-button:focus { color:#fff; background:rgba(255,255,255,.12); transform:translateX(.2rem); }
    .owner-menu-link:active,.owner-menu-button:active { transform:translateX(.2rem) scale(.98); }
    .owner-menu-link.active { color:#fff; background:rgba(244,197,66,.16); }
    .owner-menu-link.active::before { position:absolute; inset:.7rem auto .7rem .35rem; width:3px; border-radius:999px; background:var(--owner-gold); content:""; }
    .owner-menu-link.owner-menu-sublink { min-height:42px; padding:.55rem 1rem .55rem 2rem; color:rgba(255,255,255,.86); font-size:.92rem; }
    .owner-menu-section-label { margin:.85rem 0 .35rem; color:rgba(255,255,255,.58); font-size:.72rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; }
    .owner-mobile-actions { display:flex; align-items:center; gap:.5rem; }
    @media(prefers-reduced-motion:reduce){.owner-mobile-menu-toggle,.owner-mobile-notification,.owner-mobile-avatar,.owner-menu-link,.owner-menu-button{transition:none!important}}
    @media(max-width:575.98px){.owner-mobile-header{padding-inline:.25rem}.owner-header-inner{padding-inline:.75rem}.owner-mobile-title{font-size:0}.owner-mobile-title::after{content:"Service Monitor";font-size:.95rem}.owner-mobile-subtitle{font-size:.72rem}.owner-mobile-actions{gap:.25rem}}
</style>

<header class="owner-mobile-header">
    <div class="owner-header-inner">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <button class="btn owner-mobile-menu-toggle p-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#ownerEditMenu" aria-controls="ownerEditMenu" aria-label="Open super admin menu">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path fill-rule="evenodd" d="M2.5 12a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5"/></svg>
            </button>
            @include('partials.brand-logo', ['size' => 36, 'class' => 'flex-shrink-0', 'alt' => ''])
            <div class="min-w-0"><div class="owner-mobile-title text-truncate">School Service Monitoring</div><div class="owner-mobile-subtitle text-truncate">{{ $pageLabel ?? 'Super Admin' }}</div></div>
        </div>
        <div class="owner-mobile-actions"><a href="{{ route('notifications.index') }}" class="owner-mobile-notification {{ request()->routeIs('notifications.*') ? 'active' : '' }}" aria-label="Open notifications"><svg width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></a><a href="{{ route('profile.edit') }}" class="owner-mobile-avatar" aria-label="Open Profile Settings">{{ mb_strtoupper(mb_substr(auth()->user()->display_name ?? 'S', 0, 1)) }}</a></div>
    </div>
</header>

<div class="offcanvas offcanvas-start owner-menu-offcanvas" tabindex="-1" id="ownerEditMenu" aria-labelledby="ownerEditMenuLabel">
    <div class="offcanvas-header align-items-start">
        <div class="owner-menu-brand">@include('partials.brand-logo', ['class' => 'owner-menu-mark', 'size' => 52, 'alt' => ''])<div><h2 class="h5 fw-bold mb-1" id="ownerEditMenuLabel">School Service Monitoring</h2><div class="owner-menu-muted small">Super Admin Console</div></div></div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column pt-3">
        <nav class="d-grid gap-2" aria-label="Super admin navigation">
            <div class="owner-menu-section-label">Dashboard</div>
            <a href="{{ route('superadmin.dashboard') }}" class="owner-menu-link {{ request()->routeIs('superadmin.dashboard') ? 'active' : '' }}">Overview</a>
            <div class="owner-menu-section-label">Management</div>
            <a href="{{ route('superadmin.management.companies') }}" class="owner-menu-link {{ ($active ?? '') === 'companies' ? 'active' : '' }}">Companies</a>
            <a href="{{ route('superadmin.management.companies.create') }}" class="owner-menu-link owner-menu-sublink">Register Company</a>
            <a href="{{ route('superadmin.management.admins') }}" class="owner-menu-link {{ ($active ?? '') === 'admins' ? 'active' : '' }}">Company Admins</a>
            <a href="{{ route('superadmin.management.admins.create') }}" class="owner-menu-link owner-menu-sublink">Create Company Admin</a>
            <a href="{{ route('superadmin.management.archives') }}" class="owner-menu-link {{ request()->routeIs('superadmin.management.archives') ? 'active' : '' }}">Archives</a>
            <a href="{{ route('superadmin.management.maintenance') }}" class="owner-menu-link {{ request()->routeIs('superadmin.management.maintenance') ? 'active' : '' }}">Maintenance</a>
            <a href="{{ route('superadmin.contact-requests.index') }}" class="owner-menu-link {{ request()->routeIs('superadmin.contact-requests.index') ? 'active' : '' }}">Contact Requests</a>
            <a href="{{ route('superadmin.contact-requests.archived') }}" class="owner-menu-link {{ request()->routeIs('superadmin.contact-requests.archived') ? 'active' : '' }}">Archived Contact Requests</a>
            <div class="owner-menu-section-label">Account</div>
            <a href="{{ route('notifications.index') }}" class="owner-menu-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}">Notifications</a>
            <a href="{{ route('profile.edit') }}" class="owner-menu-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">Profile</a>
            <a href="{{ route('privacy.agreement') }}" class="owner-menu-link {{ request()->routeIs('privacy.*') ? 'active' : '' }}">Privacy Notice &amp; User Agreement</a>
        </nav>
        <div class="mt-auto pt-4"><hr class="border-light opacity-25"><form method="POST" action="{{ route('logout') }}" class="mb-0" data-submit-guard="true">@csrf<button type="submit" class="owner-menu-button" data-submitting-text="Logging out...">Log Out</button></form></div>
    </div>
</div>

@include('partials.navigation-rail', ['menu' => '#ownerEditMenu', 'label' => 'Super Admin quick navigation'])
