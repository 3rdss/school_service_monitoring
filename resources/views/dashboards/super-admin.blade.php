<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Super Admin Dashboard</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
    <style>
        :root {
            --owner-navy: #0f172a;
            --owner-navy-soft: #172033;
            --owner-gold: #f4c542;
            --owner-line: #d8dee8;
            --owner-muted: #64748b;
        }

        body {
            min-height: 100vh;
            padding-top: 73px;
            background: #f8fafc;
            color: #111827;
        }

        .owner-nav {
            display: none;
        }

        .owner-nav-inner {
            min-height: 56px;
        }

        .owner-nav .navbar-brand {
            font-family: "Trebuchet MS", "Segoe UI", Arial, sans-serif;
            font-size: 1.35rem;
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: 0;
        }

        @media (min-width: 768px) {
            body > .container.py-5 {
                padding-top: 2rem !important;
            }

            .owner-nav-inner {
                max-width: 720px;
            }
        }

        @media (min-width: 992px) {
            .owner-nav-inner {
                max-width: 800px;
            }
        }

        @media (min-width: 1200px) {
            .owner-nav-inner {
                max-width: 855px;
            }
        }

        @media (min-width: 1400px) {
            .owner-nav-inner {
                max-width: 990px;
            }
        }

        .owner-mobile-header {
            display: flex;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1030;
            align-items: center;
            justify-content: center;
            height: 73px;
            padding: 0 1rem;
            color: #ffffff;
            background: linear-gradient(135deg, #0f172a, #172033);
            box-shadow: 0 .75rem 1.5rem rgba(15, 23, 42, .22);
        }

        .owner-header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            max-width: 1320px;
            margin: 0 auto;
            padding: 0;
        }

        .owner-mobile-menu-toggle,
        .owner-mobile-notification {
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
        }

        .owner-mobile-menu-toggle:hover,
        .owner-mobile-menu-toggle:focus-visible,
        .owner-mobile-notification:hover,
        .owner-mobile-notification:focus-visible {
            color: #ffffff;
            background: rgba(255, 255, 255, .14);
            box-shadow: none;
        }

        .owner-mobile-title {
            font-size: 1.05rem;
            font-weight: 800;
            line-height: 1.1;
        }

        .owner-mobile-subtitle {
            color: rgba(255, 255, 255, .74);
            font-size: .8rem;
            line-height: 1.1;
        }

        .owner-mobile-avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            border-radius: 50%;
            color: #111827;
            background: var(--owner-gold);
            font-weight: 800;
            text-decoration: none;
            transition: transform .14s ease, box-shadow .14s ease;
        }

        .owner-mobile-avatar:focus-visible { outline: 3px solid rgba(255, 255, 255, .9); outline-offset: 3px; }
        .owner-mobile-avatar:active { transform: scale(.94); box-shadow: inset 0 .15rem .35rem rgba(17, 24, 39, .22); }

        .owner-menu-offcanvas {
            width: 300px !important;
            color: #ffffff;
            background: #0f172a;
            background-image: linear-gradient(180deg, #0f172a, #172033);
        }

        .owner-menu-offcanvas .offcanvas-header,
        .owner-menu-offcanvas .offcanvas-body {
            background: transparent;
        }

        .owner-menu-brand {
            display: flex;
            align-items: center;
            gap: .85rem;
        }

        .owner-menu-mark {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 52px;
            height: 52px;
            flex: 0 0 52px;
        }

        .owner-menu-muted {
            color: rgba(255, 255, 255, .72);
        }

        .owner-menu-link,
        .owner-menu-button {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            min-height: 50px;
            padding: .85rem 1rem;
            border: 0;
            border-radius: .75rem;
            color: #ffffff;
            background: transparent;
            font-size: 1rem;
            font-weight: 600;
            line-height: 1.35;
            text-align: left;
            text-decoration: none;
        }

        .owner-menu-link.section-active {
            color: #ffffff;
            background: rgba(244, 197, 66, .16);
        }

        .owner-menu-link.section-active::before {
            position: absolute;
            top: .7rem;
            bottom: .7rem;
            left: .35rem;
            width: 3px;
            border-radius: 999px;
            background: var(--owner-gold);
            content: "";
        }

        .owner-menu-link:hover,
        .owner-menu-link:focus,
        .owner-menu-button:hover,
        .owner-menu-button:focus {
            color: #ffffff;
            background: rgba(255, 255, 255, .12);
        }

        .owner-menu-link.active {
            background: rgba(244, 197, 66, .18);
        }

        /* Indented create destinations under their list link. */
        .owner-menu-link.owner-menu-sublink {
            min-height: 42px;
            padding: .55rem 1rem .55rem 2rem;
            color: rgba(255, 255, 255, .86);
            font-size: .92rem;
            font-weight: 600;
        }

        .owner-menu-section-label {
            margin: .85rem 0 .35rem;
            color: rgba(255, 255, 255, .58);
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        #ownerDashboardTop,
        #ownerSystemHealth,
        #ownerShortcuts,
        #ownerBarangayOverview {
            scroll-margin-top: 92px;
        }

        .owner-panel {
            border: 1px solid rgba(216, 222, 232, .78);
            border-radius: 1rem;
            box-shadow: 0 18px 44px rgba(0, 0, 0, .18);
        }

        .owner-hero {
            color: #111827;
            background: linear-gradient(135deg, #fffdf4 0%, #ffffff 72%);
            border-left: 8px solid var(--owner-gold);
        }

        .owner-badge {
            color: #5c4300;
            background: rgba(244, 197, 66, .22);
            border: 1px solid rgba(244, 197, 66, .72);
            font-weight: 700;
        }

        .owner-action {
            border: 1px solid var(--owner-line);
            border-radius: .9rem;
            background: #ffffff;
            transition: transform .15s ease, box-shadow .15s ease;
        }

        .owner-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 30px rgba(15, 23, 42, .12);
        }

        .owner-icon {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            color: #4a3500;
            background: rgba(244, 197, 66, .28);
            font-weight: 800;
        }

        .owner-icon svg { width: 22px; height: 22px; }

        .owner-stat {
            border: 1px solid var(--owner-line);
            border-radius: .9rem;
            background: #ffffff;
        }

        .owner-stat-value {
            font-size: 2rem;
            line-height: 1;
            font-weight: 800;
        }

        .owner-table th {
            color: #475569;
            font-size: .82rem;
            text-transform: uppercase;
        }

        .owner-table .owner-count-heading,
        .owner-table .owner-count-cell {
            text-align: center;
            white-space: nowrap;
        }

        .owner-count-badge {
            display: inline-flex;
            min-width: 2rem;
            min-height: 1.75rem;
            align-items: center;
            justify-content: center;
            padding: .2rem .55rem;
            border: 1px solid var(--owner-line);
            border-radius: .55rem;
            color: #0f172a;
            background: #ffffff;
            font-size: .85rem;
            font-weight: 800;
            line-height: 1;
        }

        .owner-count-badge.is-active {
            color: #ffffff;
            border-color: #15803d;
            background: #15803d;
        }

        /* Match the established Company Admin/Student interaction language. */
        .owner-mobile-menu-toggle,
        .owner-mobile-notification,
        .owner-menu-link,
        .owner-menu-button,
        .owner-action,
        .owner-stat,
        .owner-dashboard .btn,
        .owner-table tbody tr {
            transition: transform .16s ease, box-shadow .16s ease, filter .16s ease, background-color .16s ease, border-color .16s ease;
        }

        .owner-mobile-menu-toggle:hover,
        .owner-mobile-menu-toggle:focus-visible,
        .owner-mobile-notification:hover,
        .owner-mobile-notification:focus-visible {
            box-shadow: 0 0 0 .18rem rgba(244, 197, 66, .18);
            transform: translateY(-1px);
        }

        .owner-mobile-menu-toggle:active,
        .owner-mobile-notification:active,
        .owner-mobile-avatar:active { transform: scale(.94); }

        .owner-mobile-avatar:hover { transform: translateY(-1px); box-shadow: 0 0 0 .25rem rgba(244, 197, 66, .3); }

        .owner-menu-link:hover,
        .owner-menu-link:focus,
        .owner-menu-button:hover,
        .owner-menu-button:focus { transform: translateX(.2rem); }

        .owner-menu-link:active,
        .owner-menu-button:active { transform: translateX(.2rem) scale(.98); }

        .owner-action:focus-within { border-color: rgba(244, 197, 66, .8); box-shadow: 0 0 0 .22rem rgba(244, 197, 66, .2); }

        @media (hover: hover) and (pointer: fine) {
            .owner-dashboard .btn:not(:disabled):hover { transform: translateY(-2px); box-shadow: 0 7px 15px rgba(15, 23, 42, .14); }
            .owner-action:hover { border-color: rgba(244, 197, 66, .62); }
            .owner-stat:hover { transform: translateY(-2px); border-color: rgba(244, 197, 66, .5); box-shadow: 0 10px 22px rgba(15, 23, 42, .09); }
            .owner-table tbody tr:hover { background-color: #fffdf5; box-shadow: inset 4px 0 0 rgba(244, 197, 66, .8); }
        }

        .owner-dashboard .btn:not(:disabled):active { transform: scale(.97); box-shadow: none; filter: brightness(.96); }

        .owner-shortcut-primary:hover,
        .owner-shortcut-primary:focus-visible {
            color: var(--owner-navy);
            background: #e8edf4;
            border-color: var(--owner-navy);
        }

        .owner-shortcut-secondary:hover,
        .owner-shortcut-secondary:focus-visible { color: #fff; background: var(--owner-navy); border-color: var(--owner-navy); }

        @media (prefers-reduced-motion: reduce) {
            .owner-mobile-menu-toggle,
            .owner-mobile-notification,
            .owner-mobile-avatar,
            .owner-menu-link,
            .owner-menu-button,
            .owner-action,
            .owner-stat,
            .owner-dashboard .btn,
            .owner-table tbody tr { transition: none !important; }
        }

        @media (max-width: 767.98px) {
            #ownerDashboardTop,
            #ownerSystemHealth,
            #ownerShortcuts,
            #ownerBarangayOverview {
                scroll-margin-top: 88px;
            }

            .owner-nav {
                padding-top: .55rem;
                padding-bottom: .55rem;
            }

            .owner-nav .container {
                align-items: flex-start;
                gap: .55rem;
            }

            .owner-nav .navbar-brand {
                max-width: 100%;
                white-space: normal;
                line-height: 1.1;
                font-size: 1.22rem;
                font-weight: 700;
            }

            .owner-nav .ms-auto {
                width: 100%;
                flex-wrap: wrap;
                justify-content: flex-end;
                align-items: center !important;
                gap: .4rem !important;
            }

            .owner-nav .text-white.small {
                width: auto;
                text-align: left;
                line-height: 1.1;
                padding: .42rem .75rem;
                border: 1px solid rgba(244, 197, 66, .35);
                border-radius: 999px;
                background: rgba(255, 255, 255, .08);
            }

            .owner-nav .btn {
                min-height: 38px;
                padding: .32rem .7rem;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            body > .container.py-5 {
                padding-top: 1.5rem !important;
                padding-bottom: max(4rem, 14vh) !important;
            }

            .owner-mobile-title { font-size: 0; }
            .owner-mobile-title::after { content: "Service Monitor"; font-size: .95rem; }
            .owner-mobile-subtitle { font-size: .72rem; }

            .owner-panel {
                border-radius: 14px;
                box-shadow: 0 10px 24px rgba(15, 23, 42, .10);
            }

            .owner-panel.p-4,
            .owner-panel.p-lg-5,
            .owner-action.p-4 {
                padding: 1rem !important;
            }

            .owner-hero {
                border-left-width: 6px;
            }

            .owner-hero .display-6 {
                font-size: 1.72rem;
                line-height: 1.15;
                margin-bottom: .75rem !important;
            }

            .owner-hero .display-5,
            .owner-stat-value {
                font-size: 2rem;
            }

            .owner-icon {
                width: 42px;
                height: 42px;
                font-size: .78rem;
                flex: 0 0 42px;
            }

            .owner-stat {
                border-radius: 12px;
            }

            .owner-stat.p-3 {
                padding: .85rem !important;
            }

            .owner-action {
                border-radius: 12px;
            }

            .owner-action:hover {
                transform: none;
            }

            .owner-action .btn,
            .owner-panel .btn {
                min-height: 42px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            .owner-panel.mb-4,
            .owner-hero.mb-4 {
                margin-bottom: 1rem !important;
            }

            .owner-panel h1,
            .owner-panel h2,
            .owner-panel h3,
            .owner-panel .fw-semibold,
            .owner-panel .fw-bold,
            .owner-nav .navbar-brand {
                overflow-wrap: anywhere;
            }

            .owner-panel .badge {
                white-space: normal;
                text-align: center;
            }

            .owner-table,
            .owner-table tbody,
            .owner-table tr,
            .owner-table td {
                display: block;
                width: 100%;
            }

            .owner-table thead {
                display: none;
            }

            .owner-table tbody tr {
                border: 1px solid var(--owner-line);
                border-radius: 12px;
                padding: .85rem;
                margin-bottom: .75rem;
                background: #ffffff;
            }

            .owner-table tbody tr:last-child {
                margin-bottom: 0;
            }

            .owner-table td {
                border: 0;
                padding: .25rem 0;
            }

            .owner-table td::before {
                display: block;
                color: #64748b;
                font-size: .72rem;
                font-weight: 700;
                letter-spacing: .03em;
                text-transform: uppercase;
            }

            .owner-table td:nth-child(1)::before {
                content: 'Barangay';
            }

            .owner-table td:nth-child(2)::before {
                content: 'Status';
            }

            .owner-table td:nth-child(3)::before {
                content: 'Admins';
            }

            .owner-table td:nth-child(4)::before {
                content: 'People';
            }

            .owner-table td:nth-child(5)::before {
                content: 'Bus';
            }

            .owner-table td:nth-child(6)::before {
                content: 'Routes';
            }

            .owner-table td:nth-child(7)::before {
                content: 'Active Trips';
            }

            .owner-table td:nth-child(8)::before {
                content: 'Last Activity';
            }

            .owner-table td:nth-child(9)::before {
                content: 'Summary';
            }

            .owner-table td[colspan]::before {
                content: '';
            }
        }
    </style>
</head>
<body class="owner-dashboard">

    <header class="owner-mobile-header">
        <div class="owner-header-inner">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <button
                class="btn owner-mobile-menu-toggle p-0"
                type="button"
                data-bs-toggle="offcanvas"
                data-bs-target="#ownerMobileMenu"
                aria-controls="ownerMobileMenu"
                aria-label="Open super admin menu"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                    <path fill-rule="evenodd" d="M2.5 12a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5"/>
                </svg>
            </button>
            @include('partials.brand-logo', ['size' => 36, 'class' => 'flex-shrink-0', 'alt' => ''])
            <div class="min-w-0">
                <div class="owner-mobile-title text-truncate">School Service Monitoring</div>
                <div class="owner-mobile-subtitle text-truncate">Super Admin</div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2"><a href="{{ route('notifications.index') }}" class="owner-mobile-notification text-decoration-none" aria-label="Open notifications"><svg width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></a><a href="{{ route('profile.edit') }}" class="owner-mobile-avatar" aria-label="Open profile settings" title="Profile settings">
            {{ mb_strtoupper(mb_substr(auth()->user()->display_name ?? 'S', 0, 1)) }}
        </a></div>
        </div>
    </header>

    <div
        class="offcanvas offcanvas-start owner-menu-offcanvas"
        tabindex="-1"
        id="ownerMobileMenu"
        aria-labelledby="ownerMobileMenuLabel"
    >
        <div class="offcanvas-header align-items-start">
            <div class="owner-menu-brand">
                @include('partials.brand-logo', ['size' => 52, 'class' => 'owner-menu-mark', 'alt' => ''])
                <div>
                    <h2 class="h5 fw-bold mb-1" id="ownerMobileMenuLabel">School Service Monitoring</h2>
                    <div class="owner-menu-muted small">Super Admin Console</div>
                </div>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <div class="offcanvas-body d-flex flex-column pt-3">
            <nav class="d-grid gap-2" aria-label="Super admin navigation">
                <div class="owner-menu-section-label">Dashboard</div>
                <a href="#ownerDashboardTop" class="owner-menu-link">Overview</a>
                <a href="#ownerSystemHealth" class="owner-menu-link">System Health</a>
                <a href="#ownerShortcuts" class="owner-menu-link">Owner Shortcuts</a>
                <a href="#ownerBarangayOverview" class="owner-menu-link">Company Overview</a>

                <div class="owner-menu-section-label">Modules</div>
                <a href="{{ route('superadmin.management.companies') }}" class="owner-menu-link">Companies</a>
                <a href="{{ route('superadmin.management.companies.create') }}" class="owner-menu-link owner-menu-sublink">Register Company</a>
                <a href="{{ route('superadmin.management.admins') }}" class="owner-menu-link">Company Admins</a>
                <a href="{{ route('superadmin.management.admins.create') }}" class="owner-menu-link owner-menu-sublink">Create Company Admin</a>
                <a href="{{ route('superadmin.management.archives') }}" class="owner-menu-link">Archives</a>
                <a href="{{ route('superadmin.management.maintenance') }}" class="owner-menu-link">Maintenance</a>
                <a href="{{ route('superadmin.contact-requests.index') }}" class="owner-menu-link">
                    <span>Contact Requests</span>
                    @if (($unreadContactRequests ?? 0) > 0)
                        <span class="badge text-bg-warning">{{ $unreadContactRequests }}</span>
                    @endif
                </a>

                <div class="owner-menu-section-label">Account</div>
                <a href="{{ route('notifications.index') }}" class="owner-menu-link">Notifications</a>
                <a href="{{ route('profile.edit') }}" class="owner-menu-link">Profile</a>
                @if (Route::has('privacy.agreement'))
                    <a href="{{ route('privacy.agreement') }}" class="owner-menu-link">Privacy Notice & User Agreement</a>
                @endif
            </nav>

            <div class="mt-3 pt-3">
                <hr class="border-light opacity-25">
                <form method="POST" action="{{ route('logout') }}" class="mb-0" data-submit-guard="true">
                    @csrf
                    <button type="submit" class="owner-menu-button" data-submitting-text="Logging out...">Log Out</button>
                </form>
            </div>
        </div>
    </div>
    @include('partials.navigation-rail', ['menu' => '#ownerMobileMenu', 'label' => 'Super Admin quick navigation'])

    <div class="container py-5" id="ownerDashboardTop">
        <div class="row justify-content-center">
            <div class="col-12">

                <section class="owner-panel owner-hero p-4 p-lg-5 mb-4">
                    <div class="d-flex flex-column flex-lg-row justify-content-between gap-4">
                        <div>
                            <span class="badge rounded-pill owner-badge px-3 py-2 mb-3">Owner Access</span>
                            <h1 class="display-6 fw-bold mb-3">Super Admin Dashboard</h1>
                            <p class="text-muted mb-0">
                                Manage Company access, review system requests, and keep ownership-level controls in one place.
                            </p>
                        </div>
                        <div class="text-lg-end align-self-lg-end">
                            <div class="small text-muted">Pending contact requests</div>
                            <div class="display-5 fw-bold">{{ $unreadContactRequests ?? 0 }}</div>
                        </div>
                    </div>
                </section>

                <section class="owner-panel bg-white p-4 p-lg-5 mb-4" id="ownerSystemHealth">
                    <div class="mb-4">
                        <h2 class="h4 fw-bold mb-1">System Health</h2>
                        <p class="text-muted mb-0">Privacy-safe totals across registered Companies.</p>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4 col-xl-3">
                            <div class="owner-stat p-3 h-100">
                                <div class="small text-muted">Companies</div>
                                <div class="owner-stat-value">{{ $totalBarangays ?? 0 }}</div>
                                <div class="small text-muted">{{ $activeBarangays ?? 0 }} active, {{ $inactiveBarangays ?? 0 }} inactive</div>
                            </div>
                        </div>
                        <div class="col-md-4 col-xl-3">
                            <div class="owner-stat p-3 h-100">
                                <div class="small text-muted">Company Admins</div>
                                <div class="owner-stat-value">{{ $totalBarangayAdmins ?? 0 }}</div>
                                <div class="small text-muted">{{ $activeBarangayAdmins ?? 0 }} active, {{ $inactiveBarangayAdmins ?? 0 }} inactive</div>
                            </div>
                        </div>
                        <div class="col-md-4 col-xl-3">
                            <div class="owner-stat p-3 h-100">
                                <div class="small text-muted">Students</div>
                                <div class="owner-stat-value">{{ $totalStudents ?? 0 }}</div>
                                <div class="small text-muted">Registered records</div>
                            </div>
                        </div>
                        <div class="col-md-4 col-xl-3">
                            <div class="owner-stat p-3 h-100">
                                <div class="small text-muted">Parents</div>
                                <div class="owner-stat-value">{{ $totalParents ?? 0 }}</div>
                                <div class="small text-muted">Registered records</div>
                            </div>
                        </div>
                        <div class="col-md-4 col-xl-3">
                            <div class="owner-stat p-3 h-100">
                                <div class="small text-muted">Drivers</div>
                                <div class="owner-stat-value">{{ $totalDrivers ?? 0 }}</div>
                                <div class="small text-muted">Driver records</div>
                            </div>
                        </div>
                        <div class="col-md-4 col-xl-3">
                            <div class="owner-stat p-3 h-100">
                                <div class="small text-muted">Buses</div>
                                <div class="owner-stat-value">{{ $totalBuses ?? 0 }}</div>
                                <div class="small text-muted">Bus records</div>
                            </div>
                        </div>
                        <div class="col-md-4 col-xl-3">
                            <div class="owner-stat p-3 h-100">
                                <div class="small text-muted">Routes</div>
                                <div class="owner-stat-value">{{ $totalRoutes ?? 0 }}</div>
                                <div class="small text-muted">Registered routes</div>
                            </div>
                        </div>
                        <div class="col-md-4 col-xl-3">
                            <div class="owner-stat p-3 h-100">
                                <div class="small text-muted">Active Trips</div>
                                <div class="owner-stat-value">{{ $activeTrips ?? 0 }}</div>
                                <div class="small text-muted">Running now</div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="owner-panel bg-white p-4 p-lg-5 mb-4" id="ownerShortcuts">
                    <div class="mb-4">
                        <h2 class="h4 fw-bold mb-1">Owner Shortcuts</h2>
                        <p class="text-muted mb-0">Core super admin areas available right now.</p>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="owner-action h-100 p-4">
                                <div class="d-flex gap-3 align-items-start mb-3">
                                    <div class="owner-icon d-inline-flex align-items-center justify-content-center" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M3 21h18"/><path d="M6 21V7l6-4 6 4v14"/><path d="M9 10h1"/><path d="M14 10h1"/><path d="M9 14h1"/><path d="M14 14h1"/><path d="M10 21v-3h4v3"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="h5 fw-bold mb-1">Company Management</h3>
                                        <p class="text-muted mb-0">
                                            Create and manage Companies and Company Admin accounts.
                                        </p>
                                    </div>
                                </div>
                                <a href="{{ route('superadmin.management') }}" class="btn btn-dark owner-shortcut-btn owner-shortcut-primary rounded-pill px-4">
                                    Open Management
                                </a>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="owner-action h-100 p-4">
                                <div class="d-flex gap-3 align-items-start mb-3">
                                    <div class="owner-icon d-inline-flex align-items-center justify-content-center" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M4 5h16v14H4z"/><path d="m4 8 8 6 8-6"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="h5 fw-bold mb-1">Contact Requests</h3>
                                        <p class="text-muted mb-0">
                                            Review barangay or SK offices asking for system access.
                                        </p>
                                    </div>
                                </div>
                                <a href="{{ route('superadmin.contact-requests.index') }}" class="btn btn-outline-dark owner-shortcut-btn owner-shortcut-secondary rounded-pill px-4">
                                    Open Inbox
                                    @if (($unreadContactRequests ?? 0) > 0)
                                        <span class="badge text-bg-warning ms-1">{{ $unreadContactRequests }}</span>
                                    @endif
                                </a>
                            </div>
                        </div>

                    </div>
                </section>

                <section class="owner-panel bg-white p-4 p-lg-5" id="ownerBarangayOverview">
                    <div class="d-flex flex-column flex-lg-row justify-content-between gap-2 mb-4">
                        <div>
                            <h2 class="h4 fw-bold mb-1">Company Operations Overview</h2>
                            <p class="text-muted mb-0">
                                View operational counts for each Company. Detailed student, parent, document, and trip records remain within the authorized Company workflow.
                            </p>
                        </div>
                        <span class="badge rounded-pill text-bg-light border align-self-lg-start px-3 py-2">
                            Privacy-safe view
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table owner-table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Company</th>
                                    <th>Status</th>
                                    <th>Admins</th>
                                    <th>People</th>
                                    <th>Buses</th>
                                    <th class="owner-count-heading">Routes</th>
                                    <th class="owner-count-heading">Active Trips</th>
                                    <th>Last Activity</th>
                                    <th>Summary</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse (($barangayFleetOverview ?? collect()) as $barangay)
                                    <tr>
                                        <td class="fw-semibold">{{ $barangay['name'] }}</td>
                                        <td>
                                            @if ($barangay['is_test'])
                                                <span class="badge bg-warning text-dark">TEST</span>
                                            @endif
                                            @if ($barangay['is_active'])
                                                <span class="badge text-bg-success">Active</span>
                                            @else
                                                <span class="badge text-bg-secondary">Inactive</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="small">Total: <strong>{{ $barangay['admins'] }}</strong></div>
                                            <div class="small text-success">Active: {{ $barangay['active_admins'] }}</div>
                                            <div class="small text-secondary">Inactive: {{ $barangay['inactive_admins'] }}</div>
                                        </td>
                                        <td>
                                            <div class="small">Students: <strong>{{ $barangay['students'] }}</strong></div>
                                            <div class="small">Parents: <strong>{{ $barangay['parents'] }}</strong></div>
                                            <div class="small">Drivers: <strong>{{ $barangay['drivers'] }}</strong></div>
                                        </td>
                                        <td>
                                            <div class="small">Total: <strong>{{ $barangay['buses'] }}</strong></div>
                                            <div class="small text-success">Available: {{ $barangay['available_buses'] }}</div>
                                            <div class="small text-warning">Maintenance: {{ $barangay['maintenance_buses'] }}</div>
                                            <div class="small text-secondary">Unavailable: {{ $barangay['not_available_buses'] }}</div>
                                        </td>
                                        <td class="owner-count-cell">
                                            <span class="owner-count-badge">
                                                {{ $barangay['routes'] }}
                                            </span>
                                        </td>
                                        <td class="owner-count-cell">
                                            <span class="owner-count-badge {{ $barangay['active_trips'] > 0 ? 'is-active' : '' }}">
                                                {{ $barangay['active_trips'] }}
                                            </span>
                                        </td>
                                        <td class="text-muted small">{{ $barangay['last_activity'] }}</td>
                                        <td>
                                            <a href="{{ route('superadmin.barangays.summary', $barangay['id']) }}" class="btn btn-sm btn-outline-dark rounded-pill">
                                                View Summary
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-muted py-4">
                                            No Companies found yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <div class="mt-4 text-center">
                    <a href="{{ url('/') }}" class="btn btn-outline-secondary">
                        Back to Home
                    </a>
                </div>

            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const offcanvasElement = document.getElementById('ownerMobileMenu');

            if (!offcanvasElement) {
                return;
            }

            if (window.registerDashboardMobileMenuNavigation) {
                window.registerDashboardMobileMenuNavigation({
                    menuSelector: '#ownerMobileMenu',
                    linkSelector: '.owner-menu-link[href^="#"]',
                    headerSelector: '.owner-mobile-header',
                    topTarget: '#ownerDashboardTop',
                });
            }
        });
    </script>

    @include('partials.submit-guard')
    @include('partials.toast-notifications')
    @include('partials.fcm-init')

</body>
</html>
