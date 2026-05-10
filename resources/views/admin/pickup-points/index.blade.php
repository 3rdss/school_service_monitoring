@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h1 class="mb-1">Pickup Point Management</h1>
            <p class="text-muted mb-0">Manage pickup points for your barangay only.</p>
        </div>
        <a href="{{ route('admin.pickup-points.create') }}" class="btn btn-success ms-auto">
            Create Pickup Point
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <strong>Active Pickup Points</strong>
        </div>
        <div class="card-body">
            @if ($pickupPoints->isEmpty())
                <p class="mb-0 text-muted">No pickup points found.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Pickup Point Name</th>
                                <th>Route</th>
                                <th>Stop Order</th>
                                <th>Latitude</th>
                                <th>Longitude</th>
                                <th>Radius (m)</th>
                                <th>Description</th>
                                <th style="width: 220px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pickupPoints as $pickupPoint)
                                <tr>
                                    <td>{{ $pickupPoint->id }}</td>
                                    <td>{{ $pickupPoint->pickup_point_name }}</td>
                                    <td>{{ $pickupPoint->route?->route_name ?? '—' }}</td>
                                    <td>{{ $pickupPoint->stop_order }}</td>
                                    <td>{{ $pickupPoint->latitude ?? '—' }}</td>
                                    <td>{{ $pickupPoint->longitude ?? '—' }}</td>
                                    <td>{{ $pickupPoint->radius_meters ?? '—' }}</td>
                                    <td>{{ $pickupPoint->pickup_point_description ?: '—' }}</td>
                                    <td>
                                        <div class="d-flex gap-2 flex-wrap">
                                            <a href="{{ route('admin.pickup-points.edit', $pickupPoint) }}" class="btn btn-sm btn-warning">
                                                Edit
                                            </a>
                                            <form action="{{ route('admin.pickup-points.destroy', $pickupPoint) }}" method="POST" onsubmit="return confirm('Delete this pickup point?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <strong>Deleted Pickup Points</strong>
        </div>
        <div class="card-body">
            @if ($deletedPickupPoints->isEmpty())
                <p class="mb-0 text-muted">No deleted pickup points found.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Pickup Point Name</th>
                                <th>Route</th>
                                <th>Stop Order</th>
                                <th>Deleted At</th>
                                <th style="width: 220px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($deletedPickupPoints as $pickupPoint)
                                <tr>
                                    <td>{{ $pickupPoint->id }}</td>
                                    <td>{{ $pickupPoint->pickup_point_name }}</td>
                                    <td>{{ $pickupPoint->route?->route_name ?? '—' }}</td>
                                    <td>{{ $pickupPoint->stop_order }}</td>
                                    <td>{{ $pickupPoint->deleted_at }}</td>
                                    <td>
                                        <div class="d-flex gap-2 flex-wrap">
                                            <form action="{{ route('admin.pickup-points.restore', $pickupPoint->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    Restore
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.pickup-points.forceDelete', $pickupPoint->id) }}" method="POST" onsubmit="return confirm('Permanently delete this pickup point? This cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-dark">
                                                    Permanent Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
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
