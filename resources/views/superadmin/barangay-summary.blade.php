<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay Summary</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --owner-navy: #0f172a;
            --owner-gold: #f4c542;
            --owner-line: #d8dee8;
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
            <a class="navbar-brand" href="{{ route('superadmin.dashboard') }}">School Service Monitoring</a>

            <div class="ms-auto d-flex align-items-center gap-2">
                <span class="text-white small">Super Admin</span>
                <a href="{{ route('superadmin.dashboard') }}" class="btn btn-outline-light btn-sm">Dashboard</a>
                <form method="POST" action="{{ route('logout') }}" class="mb-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm">Log Out</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <section class="owner-panel owner-hero p-4 p-lg-5 mb-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
                <div>
                    <span class="badge rounded-pill owner-badge px-3 py-2 mb-3">Barangay Summary</span>
                    <h1 class="display-6 fw-bold mb-3">{{ $barangay->name }}</h1>
                    <p class="text-muted mb-0">
                        Privacy-safe operational summary. Student names, parent details, documents, QR logs, and detailed driver behavior are not shown here.
                    </p>
                </div>
                <div class="text-lg-end align-self-lg-end">
                    @if ($barangay->is_active)
                        <span class="badge text-bg-success rounded-pill px-3 py-2">Active Barangay</span>
                    @else
                        <span class="badge text-bg-secondary rounded-pill px-3 py-2">Inactive Barangay</span>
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
                                    No buses found for this barangay.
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
</body>
</html>
