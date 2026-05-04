<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Management</title>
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

        .owner-anchor {
            border: 1px solid var(--owner-line);
            border-radius: 999px;
            background: #ffffff;
        }

        .owner-section-title {
            color: #475569;
            font-size: .8rem;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .owner-table th {
            color: #475569;
            font-size: .82rem;
            text-transform: uppercase;
        }

        code {
            color: #111827;
            background: #f1f5f9;
            border: 1px solid #dbe3ee;
            border-radius: .55rem;
            display: inline-block;
            padding: .45rem .6rem;
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark owner-nav">
        <div class="container">
            <a class="navbar-brand" href="{{ route('superadmin.dashboard') }}">School Service Monitoring</a>

            <div class="ms-auto d-flex gap-2">
                <a href="{{ route('profile.edit') }}" class="btn btn-outline-light btn-sm">Profile</a>

                <form method="POST" action="{{ route('logout') }}" class="mb-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm">Log Out</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <strong>Please fix the following errors:</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="owner-panel owner-hero p-4 p-lg-5 mb-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
                <div>
                    <span class="badge rounded-pill owner-badge px-3 py-2 mb-3">Owner Management</span>
                    <h1 class="display-6 fw-bold mb-3">Super Admin Management</h1>
                    <p class="text-muted mb-0">
                        Create barangays, create barangay admin accounts, and maintain owner-level records from one page.
                    </p>
                </div>
                <div class="align-self-lg-end">
                    <a href="{{ route('superadmin.dashboard') }}" class="btn btn-outline-secondary rounded-pill px-4">
                        Back to Dashboard
                    </a>
                </div>
            </div>
        </section>

        <div class="d-flex flex-wrap gap-2 mb-4">
            <a href="#createRecords" class="owner-anchor btn btn-sm px-3">Create Records</a>
            <a href="#activeRecords" class="owner-anchor btn btn-sm px-3">Active Records</a>
            <a href="#deletedRecords" class="owner-anchor btn btn-sm px-3">Deleted Records</a>
            <a href="#routeMaintenance" class="owner-anchor btn btn-sm px-3">Route Maintenance</a>
        </div>

        <section id="createRecords" class="owner-panel bg-white p-4 p-lg-5 mb-4">
            <div class="mb-4">
                <div class="owner-section-title mb-2">Create Records</div>
                <h2 class="h4 fw-bold mb-1">Barangay and Admin Setup</h2>
                <p class="text-muted mb-0">Create the barangay first, then create the barangay admin account.</p>
            </div>

            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="border rounded-4 p-4 h-100">
                        <h3 class="h5 fw-bold mb-4">Create Barangay</h3>

                        <form method="POST" action="{{ route('superadmin.barangays.store') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="name" class="form-label">Barangay Name</label>
                                <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" required>
                            </div>

                            <div class="mb-3">
                                <label for="code" class="form-label">Code</label>
                                <input type="text" name="code" id="code" class="form-control" value="{{ old('code') }}">
                            </div>

                            <div class="mb-3">
                                <label for="contact_number" class="form-label">Contact Number</label>
                                <input type="text" name="contact_number" id="contact_number" class="form-control" value="{{ old('contact_number') }}">
                            </div>

                            <div class="mb-4">
                                <label for="address" class="form-label">Address</label>
                                <input type="text" name="address" id="address" class="form-control" value="{{ old('address') }}">
                            </div>

                            <button type="submit" class="btn btn-dark rounded-pill px-4">
                                Create Barangay
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="border rounded-4 p-4 h-100">
                        <h3 class="h5 fw-bold mb-4">Create Barangay Admin</h3>

                        <form method="POST" action="{{ route('superadmin.admins.store') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="admin_name" class="form-label">Full Name</label>
                                <input type="text" name="name" id="admin_name" class="form-control" value="{{ old('name') }}" required>
                            </div>

                            <div class="mb-3">
                                <label for="admin_email" class="form-label">Email</label>
                                <input type="email" name="email" id="admin_email" class="form-control" value="{{ old('email') }}" required>
                            </div>

                            <div class="mb-3">
                                <label for="admin_contact_number" class="form-label">Contact Number</label>
                                <input type="text" name="contact_number" id="admin_contact_number" class="form-control" value="{{ old('contact_number') }}">
                            </div>

                            <div class="mb-3">
                                <label for="barangay_id" class="form-label">Assigned Barangay</label>
                                <select name="barangay_id" id="barangay_id" class="form-select" required>
                                    <option value="">-- Select Barangay --</option>
                                    @foreach ($activeBarangays as $barangay)
                                        <option value="{{ $barangay->id }}" {{ old('barangay_id') == $barangay->id ? 'selected' : '' }}>
                                            {{ $barangay->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="password" class="form-label">Password</label>
                                    <input type="password" name="password" id="password" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="password_confirmation" class="form-label">Confirm Password</label>
                                    <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-dark rounded-pill px-4 mt-4">
                                Create Barangay Admin
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <section id="activeRecords" class="owner-panel bg-white p-4 p-lg-5 mb-4">
            <div class="mb-4">
                <div class="owner-section-title mb-2">Active Records</div>
                <h2 class="h4 fw-bold mb-1">Barangays and Admins</h2>
                <p class="text-muted mb-0">Current barangay and barangay admin records.</p>
            </div>

            <div class="mb-5">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <h3 class="h5 fw-bold mb-0">List of Barangays</h3>
                    <span class="badge text-bg-light border">{{ $barangays->count() }} records</span>
                </div>

                <div class="table-responsive">
                    <table class="table owner-table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Barangay</th>
                                <th>Code</th>
                                <th>Contact</th>
                                <th>Address</th>
                                <th>Status</th>
                                <th style="min-width: 170px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($barangays as $barangay)
                                <tr>
                                    <td>{{ $barangay->id }}</td>
                                    <td class="fw-semibold">{{ $barangay->name }}</td>
                                    <td>{{ $barangay->code ?? 'N/A' }}</td>
                                    <td>{{ $barangay->contact_number ?? 'N/A' }}</td>
                                    <td>{{ $barangay->address ?? 'N/A' }}</td>
                                    <td>
                                        @if ($barangay->is_active)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-secondary">Inactive</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-2">
                                            <a href="{{ route('superadmin.barangays.edit', $barangay->id) }}" class="btn btn-warning btn-sm">
                                                Edit
                                            </a>

                                            <form method="POST" action="{{ route('superadmin.barangays.destroy', $barangay->id) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Are you sure you want to delete this barangay?')">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No barangays found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <h3 class="h5 fw-bold mb-0">List of Barangay Admins</h3>
                    <span class="badge text-bg-light border">{{ $admins->count() }} records</span>
                </div>

                <div class="table-responsive">
                    <table class="table owner-table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Barangay</th>
                                <th>Contact</th>
                                <th>Status</th>
                                <th style="min-width: 170px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($admins as $admin)
                                <tr>
                                    <td>{{ $admin->id }}</td>
                                    <td class="fw-semibold">{{ $admin->name }}</td>
                                    <td>{{ $admin->email }}</td>
                                    <td>{{ $admin->barangay->name ?? 'No Barangay' }}</td>
                                    <td>{{ $admin->contact_number ?? 'N/A' }}</td>
                                    <td>
                                        @if ($admin->is_active)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-secondary">Inactive</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-2">
                                            <a href="{{ route('superadmin.admins.edit', $admin->id) }}" class="btn btn-warning btn-sm">
                                                Edit
                                            </a>

                                            <form method="POST" action="{{ route('superadmin.admins.destroy', $admin->id) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Are you sure you want to delete this admin?')">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No admins found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section id="deletedRecords" class="owner-panel bg-white p-4 p-lg-5 mb-4">
            <div class="mb-4">
                <div class="owner-section-title mb-2">Deleted Records</div>
                <h2 class="h4 fw-bold mb-1">Restore or Permanently Delete</h2>
                <p class="text-muted mb-0">Soft-deleted records are kept here for recovery or final cleanup.</p>
            </div>

            <div class="row g-4">
                <div class="col-xl-6">
                    <div class="border rounded-4 p-4 h-100">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                            <h3 class="h5 fw-bold mb-0">Deleted Barangays</h3>
                            <span class="badge text-bg-light border">{{ $deletedBarangays->count() }} records</span>
                        </div>

                        <div class="table-responsive">
                            <table class="table owner-table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Barangay</th>
                                        <th style="min-width: 220px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($deletedBarangays as $barangay)
                                        <tr>
                                            <td>{{ $barangay->id }}</td>
                                            <td class="fw-semibold">{{ $barangay->name }}</td>
                                            <td>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <form method="POST" action="{{ route('superadmin.barangays.restore', $barangay->id) }}">
                                                        @csrf
                                                        <button type="submit" class="btn btn-primary btn-sm">
                                                            Restore
                                                        </button>
                                                    </form>

                                                    <form method="POST" action="{{ route('superadmin.barangays.forceDelete', $barangay->id) }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger btn-sm"
                                                            onclick="return confirm('Are you sure you want to permanently delete this barangay? This cannot be undone.')">
                                                            Permanently Delete
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-4">No deleted barangays found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-xl-6">
                    <div class="border rounded-4 p-4 h-100">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                            <h3 class="h5 fw-bold mb-0">Deleted Barangay Admins</h3>
                            <span class="badge text-bg-light border">{{ $deletedAdmins->count() }} records</span>
                        </div>

                        <div class="table-responsive">
                            <table class="table owner-table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th style="min-width: 220px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($deletedAdmins as $admin)
                                        <tr>
                                            <td>{{ $admin->id }}</td>
                                            <td class="fw-semibold">{{ $admin->name }}</td>
                                            <td>{{ $admin->email }}</td>
                                            <td>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <form method="POST" action="{{ route('superadmin.admins.restore', $admin->id) }}">
                                                        @csrf
                                                        <button type="submit" class="btn btn-primary btn-sm">
                                                            Restore
                                                        </button>
                                                    </form>

                                                    <form method="POST" action="{{ route('superadmin.admins.forceDelete', $admin->id) }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger btn-sm"
                                                            onclick="return confirm('Are you sure you want to permanently delete this admin? This cannot be undone.')">
                                                            Permanently Delete
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">No deleted admins found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="routeMaintenance" class="owner-panel bg-white p-4 p-lg-5 mb-4">
            <div class="mb-4">
                <div class="owner-section-title mb-2">Maintenance</div>
                <h2 class="h4 fw-bold mb-1">Route Path Maintenance</h2>
                <p class="text-muted mb-0">
                    These commands are for system-level route path backfill or regeneration. Barangay admins do not need terminal commands for normal route management.
                </p>
            </div>

            <div class="alert alert-secondary mb-4">
                <div><strong>When to run this:</strong> run these commands when a route shows <strong>Straight Fallback Only</strong>, or after Google Routes API issues were fixed and you want to save the road-following path later.</div>
                <div class="mt-2"><strong>What Straight Fallback Only means:</strong> the route already has complete start and end coordinates, so the maps still work, but no saved road-following polyline is stored yet.</div>
                <div class="mt-2"><strong>When to use --force:</strong> use it when you want to regenerate an existing saved route path on purpose, such as after changing route coordinates or after correcting route path data.</div>
            </div>

            <div class="row g-3">
                <div class="col-lg-4">
                    <div class="border rounded-4 p-3 h-100 bg-light">
                        <div class="fw-semibold mb-2">Backfill Missing Paths Only</div>
                        <div class="small text-muted mb-2">
                            Use this for routes that still need their first saved road-following path.
                        </div>
                        <code>php artisan routes:backfill-polylines</code>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="border rounded-4 p-3 h-100 bg-light">
                        <div class="fw-semibold mb-2">Regenerate One Route</div>
                        <div class="small text-muted mb-2">
                            Use this when you want to refresh one specific route by ID.
                        </div>
                        <code>php artisan routes:backfill-polylines 12 --force</code>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="border rounded-4 p-3 h-100 bg-light">
                        <div class="fw-semibold mb-2">Regenerate All Eligible Routes</div>
                        <div class="small text-muted mb-2">
                            Use this carefully when you want to rebuild saved paths for all eligible routes.
                        </div>
                        <code>php artisan routes:backfill-polylines --force</code>
                    </div>
                </div>
            </div>
        </section>

        <div class="text-center">
            <a href="{{ route('superadmin.dashboard') }}" class="btn btn-outline-secondary rounded-pill px-4">
                Back to Dashboard
            </a>
        </div>
    </main>

</body>
</html>
