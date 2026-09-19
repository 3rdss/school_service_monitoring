<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Summary</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
    <style>
        :root {
            --owner-navy: #0f172a;
            --owner-gold: #f4c542;
            --owner-line: #d8dee8;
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

        .owner-mobile-header {
            display: flex;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 73px;
            z-index: 1030;
            align-items: center;
            justify-content: center;
            gap: 1rem;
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
            padding: 0 .75rem;
            margin: 0 auto;
        }

        .owner-mobile-menu-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
            color: #ffffff;
            border: 0;
            background: transparent;
        }

        .owner-mobile-menu-toggle:hover,
        .owner-mobile-menu-toggle:focus {
            color: #ffffff;
            background: transparent;
            box-shadow: none;
        }

        .owner-mobile-title {
            font-weight: 800;
            line-height: 1.1;
        }

        .owner-mobile-subtitle {
            color: rgba(255, 255, 255, .74);
            font-size: .82rem;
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
        }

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
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            min-height: 48px;
            padding: .8rem 1rem;
            border: 0;
            border-radius: .75rem;
            color: #ffffff;
            background: transparent;
            font-weight: 700;
            text-align: left;
            text-decoration: none;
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

        .owner-menu-section-label {
            margin: .85rem 0 .35rem;
            color: rgba(255, 255, 255, .58);
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        .owner-panel {
            border: 1px solid rgba(216, 222, 232, .78);
            border-radius: 1rem;
            box-shadow: 0 18px 44px rgba(0, 0, 0, .14);
        }

        .owner-hero {
            background: #ffffff;
            border-left: 8px solid var(--owner-gold);
        }

        .owner-badge {
            color: #5c4300;
            background: rgba(244, 197, 66, .22);
            border: 1px solid rgba(244, 197, 66, .72);
            font-weight: 700;
        }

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

    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark owner-nav">
        <div class="container">
            <a class="navbar-brand d-inline-flex align-items-center gap-2" href="{{ route('superadmin.dashboard') }}">
                @include('partials.brand-logo', ['size' => 46, 'class' => 'brand-logo-inline', 'alt' => ''])
                <span>School Service Monitoring</span>
            </a>

            <div class="ms-auto d-flex align-items-center gap-2">
                <span class="text-white small">Super Admin</span>
                <a href="{{ route('superadmin.dashboard') }}" class="btn btn-outline-light btn-sm">Dashboard</a>
                <a href="{{ route('profile.edit') }}" class="btn btn-outline-light btn-sm">Profile</a>
                <form method="POST" action="{{ route('logout') }}" class="mb-0" data-submit-guard="true">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm" data-submitting-text="Logging out...">Log Out</button>
                </form>
            </div>
        </div>
    </nav>

    <header class="owner-mobile-header">
        <div class="owner-header-inner">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <button
                class="btn owner-mobile-menu-toggle p-0"
                type="button"
                data-bs-toggle="offcanvas"
                data-bs-target="#ownerSummaryMobileMenu"
                aria-controls="ownerSummaryMobileMenu"
                aria-label="Open super admin menu"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                    <path fill-rule="evenodd" d="M2.5 12a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5"/>
                </svg>
            </button>
            @include('partials.brand-logo', ['size' => 36, 'class' => 'flex-shrink-0', 'alt' => ''])
            <div class="min-w-0">
                <div class="owner-mobile-title text-truncate">School Service</div>
                <div class="owner-mobile-subtitle text-truncate">Super Admin</div>
            </div>
        </div>
        <a href="{{ route('profile.edit') }}" class="owner-mobile-avatar" aria-label="Open Profile Settings">
            {{ mb_strtoupper(mb_substr(auth()->user()->display_name ?? 'S', 0, 1)) }}
        </a>
        </div>
    </header>

    <div
        class="offcanvas offcanvas-start owner-menu-offcanvas"
        data-bs-scroll="true"
        tabindex="-1"
        id="ownerSummaryMobileMenu"
        aria-labelledby="ownerSummaryMobileMenuLabel"
    >
        <div class="offcanvas-header align-items-start">
            <div class="owner-menu-brand">
                @include('partials.brand-logo', ['size' => 52, 'class' => 'owner-menu-mark', 'alt' => ''])
                <div>
                    <h2 class="h5 fw-bold mb-1" id="ownerSummaryMobileMenuLabel">School Service</h2>
                    <div class="owner-menu-muted small">Super Admin Console</div>
                </div>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <div class="offcanvas-body d-flex flex-column pt-3">
            <nav class="d-grid gap-2" aria-label="Super admin navigation">
                <div class="owner-menu-section-label">Modules</div>
                <a href="{{ route('superadmin.dashboard') }}" class="owner-menu-link active">Dashboard</a>
                <a href="{{ route('superadmin.management') }}" class="owner-menu-link">Management</a>
                <a href="{{ route('superadmin.contact-requests.index') }}" class="owner-menu-link">Contact Requests</a>

                <div class="owner-menu-section-label">Account</div>
                <a href="{{ route('profile.edit') }}" class="owner-menu-link">Profile</a>
                @if (Route::has('privacy.agreement'))
                    <a href="{{ route('privacy.agreement') }}" class="owner-menu-link">Privacy Notice & User Agreement</a>
                @endif
            </nav>

            <div class="mt-auto pt-4">
                <hr class="border-light opacity-25">
                <form method="POST" action="{{ route('logout') }}" class="mb-0" data-submit-guard="true">
                    @csrf
                    <button type="submit" class="owner-menu-button" data-submitting-text="Logging out...">Log Out</button>
                </form>
            </div>
        </div>
    </div>

    <main class="container py-5">
        <section class="owner-panel owner-hero p-4 p-lg-5 mb-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
                <div>
                    <span class="badge rounded-pill owner-badge px-3 py-2 mb-3">Company Summary</span>
                    <h1 class="display-6 fw-bold mb-3">{{ $barangay->name }}</h1>
                    <p class="text-muted mb-0">
                        Privacy-safe operational summary. Student names, parent details, documents, QR logs, and detailed driver behavior are not shown here.
                    </p>
                </div>
                <div class="text-lg-end align-self-lg-end">
                    @if ($barangay->is_active)
                        <span class="badge text-bg-success rounded-pill px-3 py-2">Active Company</span>
                    @else
                        <span class="badge text-bg-secondary rounded-pill px-3 py-2">Inactive Company</span>
                    @endif
                </div>
            </div>
        </section>

        <section class="owner-panel bg-white p-4 p-lg-5 mb-4">
            <div class="mb-4">
                <h2 class="h4 fw-bold mb-1">Summary Counts</h2>
                <p class="text-muted mb-0">Aggregated records only.</p>
            </div>

            <div class="row g-3">
                <div class="col-md-4 col-xl-3">
                    <div class="owner-stat p-3 h-100">
                        <div class="small text-muted">Admins</div>
                        <div class="owner-stat-value">{{ $totalAdmins }}</div>
                        <div class="small text-muted">{{ $activeAdmins }} active, {{ $inactiveAdmins }} inactive</div>
                    </div>
                </div>
                <div class="col-md-4 col-xl-3">
                    <div class="owner-stat p-3 h-100">
                        <div class="small text-muted">Students</div>
                        <div class="owner-stat-value">{{ $totalStudents }}</div>
                        <div class="small text-muted">Registered records</div>
                    </div>
                </div>
                <div class="col-md-4 col-xl-3">
                    <div class="owner-stat p-3 h-100">
                        <div class="small text-muted">Parents</div>
                        <div class="owner-stat-value">{{ $totalParents }}</div>
                        <div class="small text-muted">Registered records</div>
                    </div>
                </div>
                <div class="col-md-4 col-xl-3">
                    <div class="owner-stat p-3 h-100">
                        <div class="small text-muted">Drivers</div>
                        <div class="owner-stat-value">{{ $totalDrivers }}</div>
                        <div class="small text-muted">{{ $activeDrivers }} active, {{ $inactiveDrivers }} inactive</div>
                    </div>
                </div>
                <div class="col-md-4 col-xl-3">
                    <div class="owner-stat p-3 h-100">
                        <div class="small text-muted">Buses</div>
                        <div class="owner-stat-value">{{ $totalBuses }}</div>
                        <div class="small text-muted">{{ $availableBuses }} available, {{ $maintenanceBuses }} maintenance, {{ $notAvailableBuses }} unavailable</div>
                    </div>
                </div>
                <div class="col-md-4 col-xl-3">
                    <div class="owner-stat p-3 h-100">
                        <div class="small text-muted">Routes</div>
                        <div class="owner-stat-value">{{ $totalRoutes }}</div>
                        <div class="small text-muted">Registered routes</div>
                    </div>
                </div>
                <div class="col-md-4 col-xl-3">
                    <div class="owner-stat p-3 h-100">
                        <div class="small text-muted">Active Trips</div>
                        <div class="owner-stat-value">{{ $activeTrips }}</div>
                        <div class="small text-muted">Running now</div>
                    </div>
                </div>
            </div>
        </section>

        <section class="owner-panel bg-white p-4 p-lg-5">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-2 mb-4">
                <div>
                    <h2 class="h4 fw-bold mb-1">Bus Summary</h2>
                    <p class="text-muted mb-0">Bus names, status, assigned route, assigned driver, and active trip count only.</p>
                </div>
                <span class="badge rounded-pill text-bg-light border align-self-lg-start px-3 py-2">
                    Limited owner view
                </span>
            </div>

            <div class="table-responsive">
                <table class="table owner-table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Bus</th>
                            <th>Plate</th>
                            <th>Status</th>
                            <th>Route</th>
                            <th>Driver</th>
                            <th>Active Trips</th>
                            <th>Last Activity</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($buses as $bus)
                            <tr>
                                <td class="fw-semibold">{{ $bus['name'] }}</td>
                                <td>{{ $bus['plate_number'] }}</td>
                                <td>
                                    @if ($bus['status'] === 'available')
                                        <span class="badge text-bg-success">Available</span>
                                    @elseif ($bus['status'] === 'maintenance')
                                        <span class="badge text-bg-warning">Maintenance</span>
                                    @else
                                        <span class="badge text-bg-secondary">Unavailable</span>
                                    @endif
                                </td>
                                <td>{{ $bus['route'] }}</td>
                                <td>{{ $bus['driver'] }}</td>
                                <td>
                                    <span class="badge {{ $bus['active_trips'] > 0 ? 'text-bg-success' : 'text-bg-light border' }}">
                                        {{ $bus['active_trips'] }}
                                    </span>
                                </td>
                                <td class="text-muted small">{{ $bus['last_activity'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    No buses found for this Company.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="mt-4 text-center">
            <a href="{{ route('superadmin.dashboard') }}" class="btn btn-outline-secondary">
                Back to Super Admin Dashboard
            </a>
        </div>
    </main>
    @include('partials.submit-guard')
    @include('partials.toast-notifications')
    @include('partials.fcm-init')
</body>
</html>
