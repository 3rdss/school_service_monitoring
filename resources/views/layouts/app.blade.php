<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'School Service Monitoring System') }}</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')

    <style>
        .admin-topbar {
            background: linear-gradient(90deg, #17472d, #1f5f3b);
            box-shadow: 0 .5rem 1.25rem rgba(23, 71, 45, 0.18);
            padding-top: .5rem;
            padding-bottom: .5rem;
        }

        .admin-topbar > .container {
            max-width: 1320px;
            min-height: 56px;
        }

        .admin-topbar .navbar-brand {
            letter-spacing: .01em;
        }

        .admin-account-pill {
            background-color: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.20);
            border-radius: 999px;
            color: #ffffff;
            padding: .35rem .75rem;
        }

        .admin-nav-btn {
            border-radius: 999px;
            padding-left: .95rem;
            padding-right: .95rem;
        }

        .admin-mobile-header {
            display: flex;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1030;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            height: 73px;
            padding: 0 1rem;
            color: #ffffff;
            background: linear-gradient(135deg, #17472d, #1f5f3b);
            box-shadow: 0 .75rem 1.5rem rgba(23, 71, 45, .18);
        }

        .admin-header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            max-width: 1320px;
            margin: 0 auto;
            padding: 0;
        }

        .admin-mobile-menu-toggle,
        .admin-mobile-notification {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            border-radius: 50%;
            color: #ffffff;
            border: 0;
            background: transparent;
            text-decoration: none;
        }

        .admin-mobile-menu-toggle:hover,
        .admin-mobile-menu-toggle:focus,
        .admin-mobile-notification:hover,
        .admin-mobile-notification:focus-visible,
        .admin-mobile-notification.active {
            color: #ffffff;
            background: rgba(255, 255, 255, .14);
            box-shadow: none;
        }

        .admin-mobile-title {
            font-size: 1.05rem;
            font-weight: 800;
            line-height: 1.1;
        }

        @media (max-width: 575.98px) {
            .admin-mobile-title {
                font-size: 0;
                white-space: nowrap;
            }

            .admin-mobile-title::after {
                content: "Service Monitor";
                font-size: .95rem;
            }
        }

        .admin-mobile-subtitle {
            color: rgba(255, 255, 255, .74);
            font-size: .8rem;
            line-height: 1.1;
        }

        .admin-mobile-avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            border-radius: 50%;
            color: #17211b;
            background: #f4c542;
            font-weight: 800;
            text-decoration: none;
            transition: transform .14s ease, box-shadow .14s ease;
        }

        .admin-mobile-avatar:hover,
        .admin-mobile-avatar:focus-visible { color:#17211b; transform:translateY(-1px); box-shadow:0 0 0 .25rem rgba(244,197,66,.3); }
        .admin-mobile-avatar:focus-visible { outline: 3px solid rgba(255, 255, 255, .9); outline-offset: 3px; }
        .admin-mobile-avatar:active { transform: scale(.94); box-shadow: inset 0 .15rem .35rem rgba(23, 33, 27, .2); }

        .admin-menu-offcanvas {
            width: 300px !important;
            color: #ffffff;
            background: #17472d;
            background-image: linear-gradient(180deg, #17472d, #0f3f23);
        }

        .admin-menu-offcanvas .offcanvas-header,
        .admin-menu-offcanvas .offcanvas-body {
            background: transparent;
        }

        .admin-menu-brand {
            display: flex;
            align-items: center;
            gap: .85rem;
        }

        .admin-menu-mark {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            flex: 0 0 44px;
            border: 2px solid rgba(255, 255, 255, .52);
            border-radius: 50%;
            font-weight: 800;
        }

        .admin-menu-muted {
            color: rgba(255, 255, 255, .72);
        }

        .admin-menu-link,
        .admin-menu-button {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            min-height: 50px;
            padding: .85rem 1rem;
            border: 0;
            border-radius: .7rem;
            color: #ffffff;
            background: transparent;
            font-size: 1rem;
            font-weight: 600;
            line-height: 1.35;
            text-align: left;
            text-decoration: none;
        }

        .admin-menu-link.section-active {
            color: #ffffff;
            background: rgba(244, 197, 66, .16);
        }

        .admin-menu-link.section-active::before {
            position: absolute;
            top: .65rem;
            bottom: .65rem;
            left: .35rem;
            width: 3px;
            border-radius: 999px;
            background: #f4c542;
            content: "";
        }

        .admin-menu-link:hover,
        .admin-menu-link:focus,
        .admin-menu-button:hover,
        .admin-menu-button:focus {
            color: #ffffff;
            background: rgba(255, 255, 255, .12);
        }

        .admin-menu-link.active {
            color: #ffffff;
            background: rgba(244, 197, 66, .16);
        }

        .admin-menu-link.active::before {
            position: absolute;
            top: .65rem;
            bottom: .65rem;
            left: .35rem;
            width: 3px;
            border-radius: 999px;
            background: #f4c542;
            content: "";
        }

        .admin-menu-section-label {
            margin: .85rem 0 .35rem;
            color: rgba(255, 255, 255, .58);
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        .admin-menu-section-label + .admin-menu-link,
        .admin-menu-link + .admin-menu-link {
            margin-left: .35rem;
            width: calc(100% - .35rem);
        }

        .admin-menu-offcanvas,
        .parent-menu-offcanvas,
        #driverMobileSidebar {
            height: 100vh;
            height: 100dvh;
            max-height: 100dvh;
            overflow: hidden;
            overscroll-behavior: contain;
        }

        .admin-menu-offcanvas .offcanvas-body,
        .parent-menu-offcanvas .offcanvas-body,
        #driverMobileSidebar .offcanvas-body {
            overflow-y: auto;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
        }

        .admin-menu-offcanvas .offcanvas-body > .mt-auto,
        .parent-menu-offcanvas .offcanvas-body > .mt-auto {
            margin-top: 1.5rem !important;
        }

        body > nav.admin-topbar {
            display: none !important;
        }

        .admin-mobile-header ~ main.py-4 {
            padding-top: 4.5rem !important;
        }

        @media (max-width: 767.98px) {
            .admin-mobile-header ~ main.py-4 {
                padding-bottom: max(4rem, 14vh) !important;
            }
        }

        .parent-topbar {
            background: linear-gradient(90deg, #14532d, #1f6b43);
            box-shadow: 0 .5rem 1.25rem rgba(20, 83, 45, 0.16);
        }

        .parent-brand-subtitle {
            color: rgba(255, 255, 255, 0.74);
            font-size: .78rem;
            line-height: 1;
        }

        .parent-brand-copy {
            min-height: 46px;
            justify-content: center;
            gap: .18rem;
        }

        .parent-brand-title {
            line-height: 1.05;
        }

        .parent-account-pill {
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #ffffff;
        }

        .parent-account-pill {
            background-color: rgba(255, 255, 255, 0.12);
            padding: .35rem .75rem;
        }

        .parent-nav-btn {
            border-radius: 999px;
            padding-left: .95rem;
            padding-right: .95rem;
        }
    </style>
</head>
<body class="bg-light">
    @php
        $isAdminTopbar = auth()->check()
            && auth()->user()->role === 'admin'
            && request()->routeIs('admin.*');
        $isParentTopbar = auth()->check()
            && auth()->user()->role === 'parent'
            && request()->routeIs('parent.*');
        $displayUserName = auth()->check()
            ? auth()->user()->display_name
            : null;
    @endphp

    <nav class="navbar navbar-expand-lg navbar-dark {{ $isAdminTopbar ? 'admin-topbar' : '' }} {{ $isParentTopbar ? 'parent-topbar' : '' }}" @if (! $isAdminTopbar && ! $isParentTopbar) style="background-color: #2f4f4f;" @endif>
        <div class="container">
            @if ($isParentTopbar)
                <a class="navbar-brand fw-semibold d-inline-flex align-items-center gap-2 min-w-0" href="{{ route('parent.dashboard') }}">
                    @include('partials.brand-logo', ['size' => 46, 'class' => 'brand-logo-inline', 'alt' => ''])
                    <span class="parent-brand-copy d-flex flex-column min-w-0">
                        <span class="parent-brand-title text-truncate">School Service Monitoring</span>
                        <span class="parent-brand-subtitle text-truncate">Parent Dashboard</span>
                    </span>
                </a>
            @else
                <a class="navbar-brand fw-semibold d-inline-flex align-items-center gap-2" href="{{ route('dashboard') }}">
                    @include('partials.brand-logo', ['size' => $isAdminTopbar ? 46 : 40, 'class' => 'brand-logo-inline', 'alt' => ''])
                    <span>School Service Monitoring</span>
                </a>
            @endif

            <div class="ms-auto d-flex align-items-center gap-2 flex-wrap justify-content-end">
                @auth
                    @if ($isAdminTopbar)
                        <span class="admin-account-pill small d-none d-sm-inline-flex align-items-center gap-2">
                            <span class="fw-semibold">{{ $displayUserName }}</span>
                            <span class="opacity-75">
                                {{ auth()->user()->barangay?->name ?? 'Company Admin' }}
                            </span>
                        </span>

                        <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-outline-light admin-nav-btn">
                            Notifications
                        </a>

                        <a href="{{ route('profile.edit') }}" class="btn btn-sm btn-light admin-nav-btn">
                            Profile
                        </a>

                        <a href="{{ route('privacy.agreement') }}" class="btn btn-sm btn-outline-light admin-nav-btn">
                            Privacy
                        </a>

                        <form method="POST" action="{{ route('logout') }}" class="d-inline" data-submit-guard="true">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-light admin-nav-btn" data-submitting-text="Logging out...">
                                Logout
                            </button>
                        </form>
                    @elseif ($isParentTopbar)
                        <span class="parent-account-pill small d-inline-flex align-items-center gap-2">
                            <span class="fw-semibold">{{ $displayUserName }}</span>
                            <span class="opacity-75">Parent</span>
                        </span>

                        <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-outline-light parent-nav-btn">
                            Notifications
                        </a>

                        <a href="{{ route('profile.edit') }}" class="btn btn-sm btn-light parent-nav-btn">
                            Profile
                        </a>

                        <a href="{{ route('privacy.agreement') }}" class="btn btn-sm btn-outline-light parent-nav-btn">
                            Privacy
                        </a>

                        <form method="POST" action="{{ route('logout') }}" class="d-inline" data-submit-guard="true">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-light parent-nav-btn" data-submitting-text="Logging out...">
                                Logout
                            </button>
                        </form>
                    @else
                        <span class="text-white small">
                            {{ $displayUserName }}
                        </span>

                        <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-outline-light">
                            Notifications
                        </a>

                        <a href="{{ route('profile.edit') }}" class="btn btn-sm btn-light">
                            Profile
                        </a>

                        <a href="{{ route('privacy.agreement') }}" class="btn btn-sm btn-outline-light">
                            Privacy Notice & User Agreement
                        </a>

                        <form method="POST" action="{{ route('logout') }}" class="d-inline" data-submit-guard="true">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-light" data-submitting-text="Logging out...">
                                Logout
                            </button>
                        </form>
                    @endif
                @endauth
            </div>
        </div>
    </nav>

    @if ($isAdminTopbar)
        <header class="admin-mobile-header">
            <div class="admin-header-inner">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <button
                    class="btn admin-mobile-menu-toggle p-0"
                    type="button"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#adminMobileMenu"
                    aria-controls="adminMobileMenu"
                    aria-label="Open admin menu"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                        <path fill-rule="evenodd" d="M2.5 12a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5"/>
                    </svg>
                </button>
                @include('partials.brand-logo', ['size' => 36, 'class' => 'flex-shrink-0', 'alt' => ''])
                <div class="min-w-0">
                    <div class="admin-mobile-title text-truncate">School Service Monitoring</div>
                    <div class="admin-mobile-subtitle text-truncate">
                        {{ auth()->user()->barangay?->name ?? 'Company Admin' }}
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
            <a href="{{ route('notifications.index') }}" class="admin-mobile-notification {{ request()->routeIs('notifications.*') ? 'active' : '' }}" aria-label="Open notifications" title="Notifications"><svg width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></a>
            <a href="{{ route('profile.edit') }}" class="admin-mobile-avatar" aria-label="Open profile">
                {{ mb_strtoupper(mb_substr($displayUserName ?: 'A', 0, 1)) }}
            </a>
            </div>
            </div>
        </header>

        <div
            class="offcanvas offcanvas-start admin-menu-offcanvas"
            tabindex="-1"
            id="adminMobileMenu"
            aria-labelledby="adminMobileMenuLabel"
        >
            <div class="offcanvas-header align-items-start">
                <div class="admin-menu-brand">
                    @include('partials.brand-logo', ['size' => 52, 'class' => 'brand-logo-inline', 'alt' => ''])
                    <div>
                        <h2 class="h5 fw-bold mb-1" id="adminMobileMenuLabel">School Service Monitoring</h2>
                        <div class="admin-menu-muted small">Company Admin</div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>

            <div class="offcanvas-body d-flex flex-column pt-3">
                <nav class="d-grid gap-1" aria-label="Company admin mobile navigation">
                    <div class="admin-menu-section-label">Dashboard</div>
                    <a href="{{ route('admin.dashboard') }}" class="admin-menu-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>

                    <div class="admin-menu-section-label">Management</div>
                    <a href="{{ route('admin.students.index') }}" class="admin-menu-link {{ request()->routeIs('admin.students.*') ? 'active' : '' }}">Students</a>
                    <a href="{{ route('admin.parents.index') }}" class="admin-menu-link {{ request()->routeIs('admin.parents.*') ? 'active' : '' }}">Parents</a>
                    <a href="{{ route('admin.drivers.index') }}" class="admin-menu-link {{ request()->routeIs('admin.drivers.*') ? 'active' : '' }}">Drivers</a>
                    <a href="{{ route('admin.buses.index') }}" class="admin-menu-link {{ request()->routeIs('admin.buses.*') ? 'active' : '' }}">Buses</a>

                    <div class="admin-menu-section-label">Operations</div>
                    <a href="{{ route('admin.routes.index') }}" class="admin-menu-link {{ request()->routeIs('admin.routes.*') ? 'active' : '' }}">Routes</a>
                    <a href="{{ route('admin.schedules.index') }}" class="admin-menu-link {{ request()->routeIs('admin.schedules.*') ? 'active' : '' }}">Schedules</a>
                    <a href="{{ route('admin.pickup-points.index') }}" class="admin-menu-link {{ request()->routeIs('admin.pickup-points.*') ? 'active' : '' }}">Pickup Points</a>
                    <a href="{{ route('admin.announcements.index') }}" class="admin-menu-link {{ request()->routeIs('admin.announcements.*') ? 'active' : '' }}">Announcements</a>

                    <a href="{{ route('admin.live-monitoring.index') }}" class="admin-menu-link {{ request()->routeIs('admin.live-monitoring.*') ? 'active' : '' }}">Live Monitoring</a>
                    <a href="{{ route('admin.trip-history.index') }}" class="admin-menu-link {{ request()->routeIs('admin.trip-history.*') ? 'active' : '' }}">Trip History</a>
                    <a href="{{ route('admin.overspeed.index') }}" class="admin-menu-link {{ request()->routeIs('admin.overspeed.*') ? 'active' : '' }}">Overspeed Monitoring</a>

                    <div class="admin-menu-section-label">Reports</div>
                    <a href="{{ route('admin.analytics.index') }}" class="admin-menu-link {{ request()->routeIs('admin.analytics.*') ? 'active' : '' }}">Analytics</a>
                    <a href="{{ route('admin.audit-logs.index') }}" class="admin-menu-link {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}">Audit Logs</a>
                    <a href="{{ route('admin.feedback.index') }}" class="admin-menu-link {{ request()->routeIs('admin.feedback.*') ? 'active' : '' }}">Reports / Feedback</a>

                    <div class="admin-menu-section-label">Account</div>
                    <a href="{{ route('notifications.index') }}" class="admin-menu-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}">Notifications</a>
                    <a href="{{ route('profile.edit') }}" class="admin-menu-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">Profile</a>
                    @if (Route::has('privacy.agreement'))
                        <a href="{{ route('privacy.agreement') }}" class="admin-menu-link {{ request()->routeIs('privacy.*') ? 'active' : '' }}">Privacy Notice & User Agreement</a>
                    @endif
                </nav>

                <div class="mt-3 pt-3">
                    <hr class="border-light opacity-25">
                    <form method="POST" action="{{ route('logout') }}" class="mb-0" data-submit-guard="true">
                        @csrf
                        <button type="submit" class="admin-menu-button" data-submitting-text="Logging out...">Logout</button>
                    </form>
                </div>
            </div>
        </div>
        @include('partials.navigation-rail', ['menu' => '#adminMobileMenu', 'label' => 'Company Admin quick navigation'])
    @endif

    <main class="py-4">
        @yield('content')
    </main>

    @if ($isAdminTopbar)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const offcanvasElement = document.getElementById('adminMobileMenu');

                if (!offcanvasElement || typeof bootstrap === 'undefined') {
                    return;
                }

                if (window.registerDashboardMobileMenuNavigation) {
                    window.registerDashboardMobileMenuNavigation({
                        menuSelector: '#adminMobileMenu',
                        linkSelector: '.admin-menu-link[href^="#"]',
                        headerSelector: '.admin-mobile-header',
                        topTarget: '#adminDashboardTop',
                    });
                }
            });
        </script>
    @endif

    @include('partials.submit-guard')
    @include('partials.toast-notifications')
    @include('partials.fcm-init')
    @include('partials.logout-freshness')

    @yield('scripts')
</body>
</html>
