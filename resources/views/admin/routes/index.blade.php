@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h1 class="mb-1">Route Management</h1>
            <p class="text-muted mb-0">Manage routes for your barangay only.</p>
        </div>
        <a href="{{ route('admin.routes.create') }}" class="btn btn-success ms-auto">
            Create Route
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <strong>Active Routes</strong>
        </div>
        <div class="card-body">
            @if ($routes->isEmpty())
                <p class="mb-0 text-muted">No routes found.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Route Name</th>
                                <th>Description</th>
                                <th>Start / End Coordinates</th>
                                <th>Route Path Status</th>
                                <th style="width: 220px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($routes as $route)
                                <tr>
                                    <td>{{ $route->id }}</td>
                                    <td>{{ $route->route_name }}</td>
                                    <td>{{ $route->route_description ?: '—' }}</td>
                                    <td>
                                        <div class="small">
                                            <div>
                                                <strong>Start:</strong>
                                                @if (!is_null($route->start_latitude) && !is_null($route->start_longitude))
                                                    {{ $route->start_latitude }}, {{ $route->start_longitude }}
                                                @else
                                                    —
                                                @endif
                                            </div>
                                            <div>
                                                <strong>End:</strong>
                                                @if (!is_null($route->end_latitude) && !is_null($route->end_longitude))
                                                    {{ $route->end_latitude }}, {{ $route->end_longitude }}
                                                @else
                                                    —
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if ($route->routePathStatus() === 'road_following_ready')
                                            <span class="badge bg-success">Road-Following Ready</span>
                                            <div class="small text-muted mt-1">
                                                Saved polyline is available.
                                            </div>
                                        @elseif ($route->routePathStatus() === 'straight_fallback_only')
                                            <span class="badge bg-warning text-dark">Straight Fallback Only</span>
                                            <div class="small text-muted mt-1">
                                                Coordinates exist, but no saved polyline yet.
                                            </div>
                                        @else
                                            <span class="badge bg-secondary">Missing Coordinates</span>
                                            <div class="small text-muted mt-1">
                                                Saved path cannot be generated yet.
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex gap-2 flex-wrap">
                                            <a href="{{ route('admin.routes.edit', $route) }}" class="btn btn-sm btn-warning">
                                                Edit
                                            </a>

                                            <form action="{{ route('admin.routes.destroy', $route) }}" method="POST" onsubmit="return confirm('Delete this route?');">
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
            <strong>Deleted Routes</strong>
        </div>
        <div class="card-body">
            @if ($deletedRoutes->isEmpty())
                <p class="mb-0 text-muted">No deleted routes found.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Route Name</th>
                                <th>Description</th>
                                <th>Deleted At</th>
                                <th style="width: 220px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($deletedRoutes as $route)
                                <tr>
                                    <td>{{ $route->id }}</td>
                                    <td>{{ $route->route_name }}</td>
                                    <td>{{ $route->route_description ?: '—' }}</td>
                                    <td>{{ $route->deleted_at }}</td>
                                    <td>
                                        <div class="d-flex gap-2 flex-wrap">
                                            <form action="{{ route('admin.routes.restore', $route->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    Restore
                                                </button>
                                            </form>

                                            <form action="{{ route('admin.routes.forceDelete', $route->id) }}" method="POST" onsubmit="return confirm('Permanently delete this route? This cannot be undone.');">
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
