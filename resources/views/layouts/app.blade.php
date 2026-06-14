<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'School Service Monitoring System') }}</title>
    @include('partials.brand-head')

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        .admin-topbar {
            background: linear-gradient(90deg, #17472d, #1f5f3b);
            box-shadow: 0 .5rem 1.25rem rgba(23, 71, 45, 0.18);
            padding-top: .5rem;
            padding-bottom: .5rem;
        }

        .admin-topbar > .container {
            max-width: 1180px;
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
            display: none;
            position: sticky;
            top: 0;
            z-index: 1020;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: .85rem 1rem;
            color: #ffffff;
            background: linear-gradient(135deg, #17472d, #1f5f3b);
            box-shadow: 0 .75rem 1.5rem rgba(23, 71, 45, .18);
        }

        .admin-mobile-menu-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
            color: #ffffff;
            border: 0;
            background: transparent;
        }

        .admin-mobile-menu-toggle:hover,
        .admin-mobile-menu-toggle:focus {
            color: #ffffff;
            background: transparent;
            box-shadow: none;
        }

        .admin-mobile-title {
            font-weight: 800;
            line-height: 1.1;
        }

        .admin-mobile-subtitle {
            color: rgba(255, 255, 255, .74);
            font-size: .82rem;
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
        }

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
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            min-height: 46px;
            padding: .72rem .95rem;
            border: 0;
            border-radius: .7rem;
            color: #ffffff;
            background: transparent;
            font-weight: 700;
            text-align: left;
            text-decoration: none;
        }

        .admin-menu-link:hover,
        .admin-menu-link:focus,
        .admin-menu-button:hover,
        .admin-menu-button:focus {
            color: #ffffff;
            background: rgba(255, 255, 255, .12);
        }

        .admin-menu-link.active {
            background: rgba(244, 197, 66, .18);
        }

        .admin-menu-section-label {
            margin: .85rem 0 .35rem;
            color: rgba(255, 255, 255, .58);
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        @media (max-width: 767.98px) {
            body > nav.admin-topbar {
                display: none !important;
            }

            body > main.py-4 {
                padding-top: 0 !important;
            }

            .admin-mobile-header {
                display: flex;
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
            ? ucwords(strtolower(auth()->user()->name))
            : null;
    @endphp

    <nav class="navbar navbar-expand-lg navbar-dark {{ $isAdminTopbar ? 'admin-topbar' : '' }} {{ $isParentTopbar ? 'parent-topbar' : '' }}" @if (! $isAdminTopbar && ! $isParentTopbar) style="background-color: #2f4f4f;" @endif>
        <div class="container">
            @if ($isParentTopbar)
                <a class="navbar-brand fw-semibold d-inline-flex align-items-center gap-2 min-w-0" href="{{ route('parent.dashboard') }}">
                    @include('partials.brand-logo', ['size' => 46, 'class' => 'brand-logo-inline', 'alt' => ''])
                    <span class="d-flex flex-column min-w-0">
                        <span class="text-truncate">School Service Monitoring</span>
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
                            <span class="fw-semibold">{{ auth()->user()->name }}</span>
                            <span class="opacity-75">
                                {{ auth()->user()->barangay?->name ?? 'Barangay Admin' }}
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

                        <form method="POST" action="{{ route('logout') }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-light admin-nav-btn">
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

                        <form method="POST" action="{{ route('logout') }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-light parent-nav-btn">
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

                        <form method="POST" action="{{ route('logout') }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-light">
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
                    <div class="admin-mobile-title text-truncate">School Service</div>
                    <div class="admin-mobile-subtitle text-truncate">
                        {{ auth()->user()->barangay?->name ?? 'Barangay Admin' }}
                    </div>
                </div>
            </div>
            <div class="admin-mobile-avatar" aria-hidden="true">
                {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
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
                        <h2 class="h5 fw-bold mb-1" id="adminMobileMenuLabel">School Service</h2>
                        <div class="admin-menu-muted small">Barangay Admin</div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>

            <div class="offcanvas-body d-flex flex-column pt-3">
                <nav class="d-grid gap-1" aria-label="Barangay admin mobile navigation">
                    <div class="admin-menu-section-label">Workspace</div>
                    <a href="{{ route('admin.dashboard') }}" class="admin-menu-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
                    <a href="{{ route('admin.students.index') }}" class="admin-menu-link {{ request()->routeIs('admin.students.*') ? 'active' : '' }}">Students</a>
                    <a href="{{ route('admin.parents.index') }}" class="admin-menu-link {{ request()->routeIs('admin.parents.*') ? 'active' : '' }}">Parents</a>
                    <a href="{{ route('admin.drivers.index') }}" class="admin-menu-link {{ request()->routeIs('admin.drivers.*') ? 'active' : '' }}">Drivers</a>
                    <a href="{{ route('admin.buses.index') }}" class="admin-menu-link {{ request()->routeIs('admin.buses.*') ? 'active' : '' }}">Buses</a>
                    <a href="{{ route('admin.routes.index') }}" class="admin-menu-link {{ request()->routeIs('admin.routes.*') ? 'active' : '' }}">Routes</a>
                    <a href="{{ route('admin.schedules.index') }}" class="admin-menu-link {{ request()->routeIs('admin.schedules.*') ? 'active' : '' }}">Schedules</a>
                    <a href="{{ route('admin.pickup-points.index') }}" class="admin-menu-link {{ request()->routeIs('admin.pickup-points.*') ? 'active' : '' }}">Pickup Points</a>
                    <a href="{{ route('admin.announcements.index') }}" class="admin-menu-link {{ request()->routeIs('admin.announcements.*') ? 'active' : '' }}">Announcements</a>

                    <div class="admin-menu-section-label">Monitoring</div>
                    <a href="{{ route('admin.live-monitoring.index') }}" class="admin-menu-link {{ request()->routeIs('admin.live-monitoring.*') ? 'active' : '' }}">Live Monitoring</a>
                    <a href="{{ route('admin.trip-history.index') }}" class="admin-menu-link {{ request()->routeIs('admin.trip-history.*') ? 'active' : '' }}">Trip History</a>
                    <a href="{{ route('admin.analytics.index') }}" class="admin-menu-link {{ request()->routeIs('admin.analytics.*') ? 'active' : '' }}">Analytics</a>
                    <a href="{{ route('admin.overspeed.index') }}" class="admin-menu-link {{ request()->routeIs('admin.overspeed.*') ? 'active' : '' }}">Overspeed Monitoring</a>
                    <a href="{{ route('admin.audit-logs.index') }}" class="admin-menu-link {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}">Audit Logs</a>
                    <a href="{{ route('admin.feedback.index') }}" class="admin-menu-link {{ request()->routeIs('admin.feedback.*') ? 'active' : '' }}">Reports / Feedback</a>

                    <div class="admin-menu-section-label">Account</div>
                    <a href="{{ route('notifications.index') }}" class="admin-menu-link">Notifications</a>
                    <a href="{{ route('profile.edit') }}" class="admin-menu-link">Profile</a>
                    @if (Route::has('privacy.agreement'))
                        <a href="{{ route('privacy.agreement') }}" class="admin-menu-link">Privacy Notice & User Agreement</a>
                    @endif
                </nav>

                <div class="mt-auto pt-4">
                    <hr class="border-light opacity-25">
                    <form method="POST" action="{{ route('logout') }}" class="mb-0">
                        @csrf
                        <button type="submit" class="admin-menu-button">Logout</button>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <main class="py-4">
        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    @if ($isAdminTopbar)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const offcanvasElement = document.getElementById('adminMobileMenu');
                const sectionLinks = document.querySelectorAll('#adminMobileMenu .admin-menu-link[href^="#"]');

                if (!offcanvasElement || typeof bootstrap === 'undefined') {
                    return;
                }

                const offcanvas = bootstrap.Offcanvas.getOrCreateInstance(offcanvasElement);

                sectionLinks.forEach(function (link) {
                    link.addEventListener('click', function (event) {
                        const targetId = this.getAttribute('href');
                        const targetElement = document.querySelector(targetId);

                        if (!targetElement) {
                            return;
                        }

                        event.preventDefault();

                        const scrollToTarget = function () {
                            targetElement.scrollIntoView({
                                behavior: 'smooth',
                                block: 'start',
                            });
                        };

                        if (!offcanvasElement.classList.contains('show')) {
                            scrollToTarget();
                            return;
                        }

                        offcanvasElement.addEventListener('hidden.bs.offcanvas', scrollToTarget, { once: true });
                        offcanvas.hide();
                    });
                });
            });
        </script>
    @endif

    @include('partials.toast-notifications')
    @include('partials.fcm-init')
    @include('partials.logout-freshness')

    @yield('scripts')
</body>
</html>
