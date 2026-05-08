<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Dashboard</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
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
            background: #f8fafc;
            color: #111827;
        }

        .owner-nav {
            background: rgba(15, 23, 42, .96);
            border-bottom: 1px solid rgba(244, 197, 66, .22);
        }

        .owner-panel {
            border: 1px solid rgba(216, 222, 232, .78);
            border-radius: 1rem;
            box-shadow: 0 18px 44px rgba(0, 0, 0, .18);
        }

        .owner-hero {
            color: #111827;
            background: #ffffff;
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

        @media (max-width: 767.98px) {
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
                padding-top: 1rem !important;
                padding-bottom: 1.5rem !important;
            }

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
<body>

    <nav class="navbar navbar-expand-lg navbar-dark owner-nav">
        <div class="container">
            <a class="navbar-brand" href="{{ route('superadmin.dashboard') }}">School Service Monitoring</a>

           <div class="ms-auto d-flex align-items-center gap-2">
                <span class="text-white small">Super Admin</span>

                <a href="{{ route('profile.edit') }}" class="btn btn-light btn-sm rounded-pill px-3">Profile</a>

                <form method="POST" action="{{ route('logout') }}" class="mb-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm rounded-pill px-3">Log Out</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-xl-9 col-lg-10">

                <section class="owner-panel owner-hero p-4 p-lg-5 mb-4">
                    <div class="d-flex flex-column flex-lg-row justify-content-between gap-4">
                        <div>
                            <span class="badge rounded-pill owner-badge px-3 py-2 mb-3">System Owner Console</span>
                            <h1 class="display-6 fw-bold mb-3">Super Admin Dashboard</h1>
                            <p class="text-muted mb-0">
                                Manage barangay access, review system requests, and keep ownership-level controls in one place.
                            </p>
                        </div>
                        <div class="text-lg-end align-self-lg-end">
                            <div class="small text-muted">Pending contact requests</div>
                            <div class="display-5 fw-bold">{{ $unreadContactRequests ?? 0 }}</div>
                        </div>
                    </div>
                </section>

                <section class="owner-panel bg-white p-4 p-lg-5 mb-4">
                    <div class="mb-4">
                        <h2 class="h4 fw-bold mb-1">System Health</h2>
                        <p class="text-muted mb-0">Privacy-safe totals across registered barangays.</p>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4 col-xl-3">
                            <div class="owner-stat p-3 h-100">
                                <div class="small text-muted">Barangays</div>
                                <div class="owner-stat-value">{{ $totalBarangays ?? 0 }}</div>
                                <div class="small text-muted">{{ $activeBarangays ?? 0 }} active, {{ $inactiveBarangays ?? 0 }} inactive</div>
                            </div>
                        </div>
                        <div class="col-md-4 col-xl-3">
                            <div class="owner-stat p-3 h-100">
                                <div class="small text-muted">Barangay Admins</div>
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

                <section class="owner-panel bg-white p-4 p-lg-5 mb-4">
                    <div class="mb-4">
                        <h2 class="h4 fw-bold mb-1">Owner Shortcuts</h2>
                        <p class="text-muted mb-0">Core super admin areas available right now.</p>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="owner-action h-100 p-4">
                                <div class="d-flex gap-3 align-items-start mb-3">
                                    <div class="owner-icon d-inline-flex align-items-center justify-content-center">MG</div>
                                    <div>
                                        <h3 class="h5 fw-bold mb-1">Barangay Management</h3>
                                        <p class="text-muted mb-0">
                                            Create and manage barangays and barangay admin accounts.
                                        </p>
                                    </div>
                                </div>
                                <a href="{{ route('superadmin.management') }}" class="btn btn-dark rounded-pill px-4">
                                    Open Management
                                </a>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="owner-action h-100 p-4">
                                <div class="d-flex gap-3 align-items-start mb-3">
                                    <div class="owner-icon d-inline-flex align-items-center justify-content-center">IN</div>
                                    <div>
                                        <h3 class="h5 fw-bold mb-1">Contact Requests</h3>
                                        <p class="text-muted mb-0">
                                            Review barangay or SK offices asking for system access.
                                        </p>
                                    </div>
                                </div>
                                <a href="{{ route('superadmin.contact-requests.index') }}" class="btn btn-outline-dark rounded-pill px-4">
                                    Open Inbox
                                    @if (($unreadContactRequests ?? 0) > 0)
                                        <span class="badge text-bg-warning ms-1">{{ $unreadContactRequests }}</span>
                                    @endif
                                </a>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="owner-panel bg-white p-4 p-lg-5">
                    <div class="d-flex flex-column flex-lg-row justify-content-between gap-2 mb-4">
                        <div>
                            <h2 class="h4 fw-bold mb-1">Barangay Bus Overview</h2>
                            <p class="text-muted mb-0">
                                Counts only. Student, parent, document, and detailed trip records stay inside each barangay workflow.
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
                                    <th>Barangay</th>
                                    <th>Status</th>
                                    <th>Admins</th>
                                    <th>People</th>
                                    <th>Bus</th>
                                    <th>Routes</th>
                                    <th>Active Trips</th>
                                    <th>Last Activity</th>
                                    <th>Summary</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse (($barangayFleetOverview ?? collect()) as $barangay)
                                    <tr>
                                        <td class="fw-semibold">{{ $barangay['name'] }}</td>
                                        <td>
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
                                        <td>{{ $barangay['routes'] }}</td>
                                        <td>
                                            <span class="badge {{ $barangay['active_trips'] > 0 ? 'text-bg-success' : 'text-bg-light border' }}">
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
                                            No barangays found yet.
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

</body>
</html>
