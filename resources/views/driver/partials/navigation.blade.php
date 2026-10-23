@php
    $driverOnDashboard = request()->routeIs('driver.dashboard');
    $driverDashboardUrl = route('driver.dashboard');
@endphp
<header class="driver-role-header">
    <div class="driver-role-header-inner">
        <div class="driver-role-brand">
            <button class="driver-role-menu-toggle" type="button" data-bs-toggle="offcanvas" data-bs-target="#driverRoleMenu" aria-controls="driverRoleMenu" aria-expanded="false" aria-label="Open driver menu">
                <svg width="28" height="28" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path fill-rule="evenodd" d="M2.5 12a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5"/></svg>
            </button>
            @include('partials.brand-logo',['size'=>36,'class'=>'brand-logo-inline flex-shrink-0','alt'=>''])
            <div class="min-w-0"><div class="driver-role-title text-truncate">School Service Monitoring</div><div class="driver-role-subtitle text-truncate">{{ $pageLabel ?? 'Driver Dashboard' }}</div></div>
        </div>
        <div class="driver-role-actions">
            <a href="{{ route('notifications.index') }}" class="driver-role-notification {{ request()->routeIs('notifications.*') ? 'active' : '' }}" aria-label="Open notifications" title="Notifications"><svg width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></a>
            <a href="{{ route('profile.edit') }}" class="driver-role-avatar {{ request()->routeIs('profile.*') ? 'active' : '' }}" aria-label="Open profile">{{ mb_strtoupper(mb_substr(auth()->user()->display_name ?? 'D',0,1)) }}</a>
        </div>
    </div>
</header>
<div class="offcanvas offcanvas-start driver-role-offcanvas" tabindex="-1" id="driverRoleMenu" aria-labelledby="driverRoleMenuLabel">
    <div class="offcanvas-header align-items-start"><div class="d-flex align-items-center gap-3">@include('partials.brand-logo',['size'=>52,'alt'=>''])<div><h2 class="h5 fw-bold mb-1" id="driverRoleMenuLabel">School Service Monitoring</h2><div class="driver-role-muted small">Driver</div></div></div><button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button></div>
    <div class="offcanvas-body d-flex flex-column pt-3">
        @if($driver ?? null)<div class="driver-role-account mb-3"><div class="fw-bold text-truncate">{{ $driver->full_name }}</div><div class="driver-role-muted small">Driver</div></div>@endif
        <nav class="d-grid gap-2" aria-label="Driver navigation">
            <div class="driver-role-section">Dashboard</div>
            <a href="{{ $driverOnDashboard ? '#driverOverview' : $driverDashboardUrl }}" class="driver-role-link {{ $driverOnDashboard ? 'section-active' : '' }}">Overview</a>
            <a href="{{ $driverOnDashboard ? '#driverTripPanels' : $driverDashboardUrl.'#driverTripPanels' }}" class="driver-role-link">Trip Controls</a>
            <a href="{{ $driverOnDashboard ? '#driverMapPanel' : $driverDashboardUrl.'#driverMapPanel' }}" class="driver-role-link">Live Tracking</a>
            <a href="{{ $driverOnDashboard ? '#driverWaitingPanel' : $driverDashboardUrl.'#driverWaitingPanel' }}" class="driver-role-link">Waiting Requests</a>
            <a href="{{ $driverOnDashboard ? '#driverQrPanel' : $driverDashboardUrl.'#driverQrPanel' }}" class="driver-role-link">QR Scanner</a>
            <a href="{{ $driverOnDashboard ? '#driverNonQrBoardingPanel' : $driverDashboardUrl.'#driverNonQrBoardingPanel' }}" class="driver-role-link">Non-QR Fallback</a>
            <a href="{{ route('driver.boarding-history.index') }}" class="driver-role-link {{ request()->routeIs('driver.boarding-history.*') ? 'section-active' : '' }}">Boarding History</a>
            <a href="{{ $driverOnDashboard ? '#driverUpdatesPanels' : $driverDashboardUrl.'#driverUpdatesPanels' }}" class="driver-role-link d-none d-lg-flex">Schedules &amp; Announcements</a>
            <a href="{{ $driverOnDashboard ? '#driverSchedulesPanel' : $driverDashboardUrl.'#driverSchedulesPanel' }}" class="driver-role-link d-flex d-lg-none">Schedules</a>
            <a href="{{ $driverOnDashboard ? '#driverAnnouncementsPanel' : $driverDashboardUrl.'#driverAnnouncementsPanel' }}" class="driver-role-link d-flex d-lg-none">Announcements</a>
            <div class="driver-role-section">Account</div>
            <a href="{{ route('notifications.index') }}" class="driver-role-link {{ request()->routeIs('notifications.*') ? 'section-active' : '' }}">Notifications</a>
            <a href="{{ route('profile.edit') }}" class="driver-role-link {{ request()->routeIs('profile.*') ? 'section-active' : '' }}">Profile</a>
            <a href="{{ route('privacy.agreement') }}" class="driver-role-link {{ request()->routeIs('privacy.*') ? 'section-active' : '' }}">Privacy Notice &amp; User Agreement</a>
        </nav>
        <div class="mt-3 pt-3"><hr class="border-light opacity-25"><form method="POST" action="{{ route('logout') }}" class="m-0" data-submit-guard="true">@csrf<button type="submit" class="driver-role-button" data-submitting-text="Logging out...">Log Out</button></form></div>
    </div>
</div>
<script>document.addEventListener('DOMContentLoaded',function(){const menu=document.getElementById('driverRoleMenu');if(menu&&window.registerDashboardMobileMenuNavigation){window.registerDashboardMobileMenuNavigation({menuSelector:'#driverRoleMenu',linkSelector:'.driver-role-link[href^="#"]',headerSelector:'.driver-role-header',topTarget:'#driverOverview'});}});</script>
@include('partials.navigation-rail', ['menu' => '#driverRoleMenu', 'label' => 'Driver quick navigation'])
