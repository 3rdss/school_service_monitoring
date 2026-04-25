<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Management</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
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

    <div class="container py-5">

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

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <h1 class="h3 fw-bold mb-3">Super Admin Management</h1>
                <p class="text-muted mb-0">
                    Create and manage barangays and barangay admins.
                </p>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">Route Path Maintenance</h2>
                <p class="text-muted mb-3">
                    These maintenance commands are for system-level route path backfill or regeneration. Barangay admins do not need to use terminal commands for normal route management.
                </p>

                <div class="alert alert-secondary mb-3">
                    <div><strong>When to run this:</strong> run these commands when a route shows <strong>Straight Fallback Only</strong>, or after Google Routes API issues were fixed and you want to save the road-following path later.</div>
                    <div class="mt-2"><strong>What Straight Fallback Only means:</strong> the route already has complete start and end coordinates, so the maps still work, but no saved road-following polyline is stored yet.</div>
                    <div class="mt-2"><strong>When to use --force:</strong> use it when you want to regenerate an existing saved route path on purpose, such as after changing route coordinates or after correcting route path data.</div>
                </div>

                <div class="row g-3">
                    <div class="col-lg-4">
                        <div class="border rounded p-3 h-100 bg-light">
                            <div class="fw-semibold mb-2">Backfill Missing Paths Only</div>
                            <div class="small text-muted mb-2">
                                Use this for routes that still need their first saved road-following path.
                            </div>
                            <code>php artisan routes:backfill-polylines</code>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="border rounded p-3 h-100 bg-light">
                            <div class="fw-semibold mb-2">Regenerate One Route</div>
                            <div class="small text-muted mb-2">
                                Use this when you want to refresh one specific route by ID.
                            </div>
                            <code>php artisan routes:backfill-polylines 12 --force</code>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="border rounded p-3 h-100 bg-light">
                            <div class="fw-semibold mb-2">Regenerate All Eligible Routes</div>
                            <div class="small text-muted mb-2">
                                Use this carefully when you want to rebuild saved paths for all eligible routes.
                            </div>
                            <code>php artisan routes:backfill-polylines --force</code>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-4">Create Barangay</h2>

                        <form method="POST" action="{{ route('superadmin.barangays.store') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="name" class="form-label">Barangay Name</label>
                                <input type="text" name="name" id="name" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label for="code" class="form-label">Code</label>
                                <input type="text" name="code" id="code" class="form-control">
                            </div>

                            <div class="mb-3">
                                <label for="contact_number" class="form-label">Contact Number</label>
                                <input type="text" name="contact_number" id="contact_number" class="form-control">
                            </div>

                            <div class="mb-3">
                                <label for="address" class="form-label">Address</label>
                                <input type="text" name="address" id="address" class="form-control">
                            </div>

                            <button type="submit" class="btn btn-primary">
                                Create Barangay
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-4">Create Barangay Admin</h2>

                        <form method="POST" action="{{ route('superadmin.admins.store') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="admin_name" class="form-label">Full Name</label>
                                <input type="text" name="name" id="admin_name" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label for="admin_email" class="form-label">Email</label>
                                <input type="email" name="email" id="admin_email" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label for="admin_contact_number" class="form-label">Contact Number</label>
                                <input type="text" name="contact_number" id="admin_contact_number" class="form-control">
                            </div>

                            <div class="mb-3">
                                <label for="barangay_id" class="form-label">Assigned Barangay</label>
                                <select name="barangay_id" id="barangay_id" class="form-select" required>
                                    <option value="">-- Select Barangay --</option>
                                    @foreach ($activeBarangays as $barangay)
                                        <option value="{{ $barangay->id }}">{{ $barangay->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" name="password" id="password" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label for="password_confirmation" class="form-label">Confirm Password</label>
                                <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required>
                            </div>

                            <button type="submit" class="btn btn-success">
                                Create Barangay Admin
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-4">List of Barangays</h2>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Barangay Name</th>
                                <th>Code</th>
                                <th>Contact Number</th>
                                <th>Address</th>
                                <th>Status</th>
                                <th style="min-width: 170px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($barangays as $barangay)
                                <tr>
                                    <td>{{ $barangay->id }}</td>
                                    <td>{{ $barangay->name }}</td>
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
                                            <a href="{{ route('superadmin.barangays.edit', $barangay->id) }}"
                                               class="btn btn-warning btn-sm">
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
                                    <td colspan="7" class="text-center">No barangays found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-4">Deleted Barangays</h2>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Barangay Name</th>
                                <th style="min-width: 220px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($deletedBarangays as $barangay)
                                <tr>
                                    <td>{{ $barangay->id }}</td>
                                    <td>{{ $barangay->name }}</td>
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
                                    <td colspan="3" class="text-center">No deleted barangays found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-4">List of Barangay Admins</h2>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Barangay</th>
                                <th>Contact Number</th>
                                <th>Status</th>
                                <th style="min-width: 170px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($admins as $admin)
                                <tr>
                                    <td>{{ $admin->id }}</td>
                                    <td>{{ $admin->name }}</td>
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
                                            <a href="{{ route('superadmin.admins.edit', $admin->id) }}"
                                               class="btn btn-warning btn-sm">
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
                                    <td colspan="7" class="text-center">No admins found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-4">Deleted Barangay Admins</h2>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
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
                                    <td>{{ $admin->name }}</td>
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
                                    <td colspan="4" class="text-center">No deleted admins found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <a href="{{ route('superadmin.dashboard') }}" class="btn btn-outline-secondary">
                        Back to Dashboard
                    </a>
                </div>
            </div>
        </div>

    </div>

</body>
</html>
