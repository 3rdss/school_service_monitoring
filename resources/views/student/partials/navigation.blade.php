@php
    $studentNavigationOnDashboard = request()->routeIs('student.dashboard');
    $studentNavigationDashboardUrl = route('student.dashboard');
    $studentNavigationSelectedBus = $selectedBus ?? null;
    $studentNavigationHasSelectedBus = (bool) (($student ?? null)?->selected_bus_id);
@endphp

<header class="student-mobile-header">
    <div class="student-header-inner">
        <div class="student-header-brand d-flex align-items-center gap-3 min-w-0">
            <button
                class="btn student-mobile-menu-toggle p-0"
                type="button"
                aria-controls="studentDashboardMobileMenu"
                aria-expanded="false"
                aria-label="Open student menu"
                id="studentDashboardMobileMenuToggle"
                data-bs-toggle="offcanvas"
                data-bs-target="#studentDashboardMobileMenu"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                    <path fill-rule="evenodd" d="M2.5 12a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5"/>
                </svg>
            </button>
            @include('partials.brand-logo', ['size' => 36, 'class' => 'flex-shrink-0', 'alt' => ''])
            <div class="min-w-0">
                <div class="student-mobile-title text-truncate">School Service Monitoring</div>
                <div class="student-mobile-subtitle text-truncate">{{ $pageLabel ?? 'Student Dashboard' }}</div>
            </div>
        </div>
        <div class="student-header-actions">
            <a href="{{ route('notifications.index') }}" class="student-notification-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" aria-label="Open notifications" title="Notifications" @if(request()->routeIs('notifications.*')) aria-current="page" @endif>
                <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                    <path d="M8 16a2 2 0 0 0 1.985-1.75h-3.97A2 2 0 0 0 8 16m.104-14.804A1 1 0 0 0 7 2v.086A4.5 4.5 0 0 0 3.5 6.5v2.793l-.854 1.853A.5.5 0 0 0 3.1 12h9.8a.5.5 0 0 0 .454-.854L12.5 9.293V6.5A4.5 4.5 0 0 0 9 2.086V2a1 1 0 0 0-.896-.804M8 3a3.5 3.5 0 0 1 3.5 3.5v2.902l.737 1.598H3.763L4.5 9.402V6.5A3.5 3.5 0 0 1 8 3"/>
                </svg>
            </a>
            <a href="{{ route('profile.edit') }}" class="student-mobile-avatar {{ request()->routeIs('profile.*') ? 'active' : '' }}" aria-label="Open profile" @if(request()->routeIs('profile.*')) aria-current="page" @endif>
                {{ mb_strtoupper(mb_substr(auth()->user()->display_name ?? 'S', 0, 1)) }}
            </a>
        </div>
    </div>
</header>

<div class="offcanvas offcanvas-start student-menu-offcanvas" tabindex="-1" id="studentDashboardMobileMenu" aria-labelledby="studentDashboardMobileMenuLabel">
    <div class="offcanvas-header align-items-start">
        <div class="student-menu-brand">
            @include('partials.brand-logo', ['size' => 52, 'class' => 'student-menu-mark', 'alt' => ''])
            <div>
                <h2 class="h5 fw-bold mb-1" id="studentDashboardMobileMenuLabel">School Service Monitoring</h2>
                <div class="student-menu-muted small">Student</div>
            </div>
        </div>
        <button type="button" class="btn-close btn-close-white" aria-label="Close" id="studentDashboardMobileMenuClose" data-bs-dismiss="offcanvas"></button>
    </div>

    <div class="offcanvas-body d-flex flex-column pt-3">
        @if ($student ?? null)
            <div class="student-menu-account mb-3">
                <div class="fw-bold text-truncate">{{ $student->full_name }}</div>
                <div class="student-menu-muted small">
                    Student
                    @if ($student->status)
                        - {{ \Illuminate\Support\Str::title($student->status) }}
                    @endif
                </div>
            </div>
        @endif

        <nav class="d-grid gap-2" aria-label="Student dashboard navigation">
            <div class="student-menu-section-label">Dashboard</div>
            <a href="{{ $studentNavigationOnDashboard ? '#studentDashboardTop' : $studentNavigationDashboardUrl }}" class="student-menu-link {{ $studentNavigationOnDashboard ? 'section-active' : '' }}">Overview</a>
            @if (($student ?? null) && $student->status === 'approved')
                <a href="{{ $studentNavigationOnDashboard ? '#studentRequestStatusCardWrapper' : $studentNavigationDashboardUrl.'#studentRequestStatusCardWrapper' }}" class="student-menu-link">Today Status</a>
                @if ($studentNavigationHasSelectedBus)
                    <a href="{{ $studentNavigationOnDashboard ? '#studentLiveTracking' : $studentNavigationDashboardUrl.'#studentLiveTracking' }}" class="student-menu-link">Live Bus Tracking</a>
                @endif
                <a href="{{ $studentNavigationOnDashboard ? '#studentUpdates' : $studentNavigationDashboardUrl.'#studentUpdates' }}" class="student-menu-link d-none d-lg-flex">Schedules &amp; Announcements</a>
                <a href="{{ $studentNavigationOnDashboard ? '#studentSchedules' : $studentNavigationDashboardUrl.'#studentSchedules' }}" class="student-menu-link d-flex d-lg-none">Schedules</a>
                <a href="{{ $studentNavigationOnDashboard ? '#studentAnnouncements' : $studentNavigationDashboardUrl.'#studentAnnouncements' }}" class="student-menu-link d-flex d-lg-none">Announcements</a>
                <a href="{{ route('student.feedback.index') }}" class="student-menu-link student-menu-action {{ request()->routeIs('student.feedback.*') ? 'section-active' : '' }}" @if(request()->routeIs('student.feedback.*')) aria-current="page" @endif>Feedback / Reports</a>
            @endif

            <div class="student-menu-section-label">Account</div>
            <a href="{{ route('student.qr.index', $studentNavigationSelectedBus ? ['bus_id' => $studentNavigationSelectedBus->id] : []) }}" class="student-menu-link student-menu-action {{ request()->routeIs('student.qr.*') ? 'section-active' : '' }}">My QR</a>
            <a href="{{ route('notifications.index') }}" class="student-menu-link student-menu-action {{ request()->routeIs('notifications.*') ? 'section-active' : '' }}">Notifications</a>
            <a href="{{ route('profile.edit') }}" class="student-menu-link student-menu-action {{ request()->routeIs('profile.*') ? 'section-active' : '' }}">Profile</a>
            <a href="{{ route('privacy.agreement') }}" class="student-menu-link {{ request()->routeIs('privacy.*') ? 'section-active' : '' }}">Privacy Notice &amp; User Agreement</a>
        </nav>

        <div class="mt-3 pt-3">
            <hr class="border-light opacity-25">
            <form method="POST" action="{{ route('logout') }}" class="mb-0" data-submit-guard="true">
                @csrf
                <button type="submit" class="student-menu-button" data-submitting-text="Logging out...">Log Out</button>
            </form>
        </div>
    </div>
</div>

<script>
    function initializeStudentNavigation() {
        const mobileMenuToggle = document.getElementById('studentDashboardMobileMenuToggle');
        const offcanvasElement = document.getElementById('studentDashboardMobileMenu');

        if (!offcanvasElement || !window.bootstrap?.Offcanvas || offcanvasElement.dataset.navigationInitialized === 'true') return false;

        offcanvasElement.dataset.navigationInitialized = 'true';
        const offcanvas = window.bootstrap.Offcanvas.getOrCreateInstance(offcanvasElement);
        const setMenuExpanded = (isExpanded) => mobileMenuToggle?.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');

        offcanvasElement.addEventListener('shown.bs.offcanvas', () => setMenuExpanded(true));
        offcanvasElement.addEventListener('hidden.bs.offcanvas', () => setMenuExpanded(false));

        const registerStudentNavigation = function () {
            if (!window.registerDashboardMobileMenuNavigation) return false;
            window.registerDashboardMobileMenuNavigation({
                menuSelector: '#studentDashboardMobileMenu',
                linkSelector: '.student-menu-link[href^="#"]',
                headerSelector: '.student-mobile-header',
                topTarget: '#studentDashboardTop',
            });
            return true;
        };

        if (!registerStudentNavigation()) window.addEventListener('load', registerStudentNavigation, { once: true });
        return true;
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (!initializeStudentNavigation()) {
            window.addEventListener('load', initializeStudentNavigation, { once: true });
        }
    });
</script>

@include('partials.navigation-rail', ['menu' => '#studentDashboardMobileMenu', 'label' => 'Student quick navigation'])
