@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h1 class="mb-1">Driver Management</h1>
            <p class="text-muted mb-0">Manage driver accounts for your barangay only.</p>
        </div>
        <a href="{{ route('admin.drivers.create') }}" class="btn" style="background-color: #f59e0b; color: #ffffff;">
            Create Driver
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <strong>Active Drivers</strong>
        </div>
        <div class="card-body">
            @if ($drivers->isEmpty())
                <p class="mb-0 text-muted">No drivers found.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Contact Number</th>
                                <th>License Number</th>
                                <th>Status</th>
                                <th style="width: 220px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($drivers as $driver)
                                <tr>
                                    <td>{{ $driver->id }}</td>
                                    <td>{{ $driver->full_name }}</td>
                                    <td>{{ $driver->email }}</td>
                                    <td>{{ $driver->contact_number }}</td>
                                    <td>{{ $driver->license_number }}</td>
                                    <td>
                                        @if ($driver->is_active)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-secondary">Inactive</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex gap-2 flex-wrap">
                                            <a href="{{ route('admin.drivers.edit', $driver) }}" class="btn btn-sm" style="background-color: #facc15; color: #000;">
                                                Edit
                                            </a>

                                            <form action="{{ route('admin.drivers.destroy', $driver) }}" method="POST" onsubmit="return confirm('Delete this driver?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                                @if ($driver->notes)
                                    <tr>
                                        <td></td>
                                        <td colspan="6">
                                            <strong>Notes:</strong> {{ $driver->notes }}
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <strong>Deleted Drivers</strong>
        </div>
        <div class="card-body">
            @if ($deletedDrivers->isEmpty())
                <p class="mb-0 text-muted">No deleted drivers found.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Contact Number</th>
                                <th>Deleted At</th>
                                <th style="width: 220px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($deletedDrivers as $driver)
                                <tr>
                                    <td>{{ $driver->id }}</td>
                                    <td>{{ $driver->full_name }}</td>
                                    <td>{{ $driver->email }}</td>
                                    <td>{{ $driver->contact_number }}</td>
                                    <td>{{ $driver->deleted_at }}</td>
                                    <td>
                                        <div class="d-flex gap-2 flex-wrap">
                                            <form action="{{ route('admin.drivers.restore', $driver->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    Restore
                                                </button>
                                            </form>

                                            <form action="{{ route('admin.drivers.forceDelete', $driver->id) }}" method="POST" onsubmit="return confirm('Permanently delete this driver? This cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-dark">
                                                    Permanent Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                                @if ($driver->notes)
                                    <tr>
                                        <td></td>
                                        <td colspan="5">
                                            <strong>Notes:</strong> {{ $driver->notes }}
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
            Back to Dashboard
        </a>
    </div>
</div>
@endsection