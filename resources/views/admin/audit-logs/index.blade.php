@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="mb-1">Audit Logs</h1>
            <p class="text-muted mb-0">View source records for your barangay only.</p>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
                Back to Dashboard
            </a>
            <a href="{{ route('admin.trip-history.index') }}" class="btn btn-outline-primary">
                View Trip History
            </a>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <strong>Filters</strong>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.audit-logs.index') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="action_type" class="form-label">Action Type</label>
                        <select name="action_type" id="action_type" class="form-select">
                            <option value="">All Action Types</option>
                            @foreach ($availableActionTypes as $actionType)
                                <option value="{{ $actionType['value'] }}" {{ request('action_type') === $actionType['value'] ? 'selected' : '' }}>
                                    {{ $actionType['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="logged_date" class="form-label">Logged Date</label>
                        <input
                            type="date"
                            name="logged_date"
                            id="logged_date"
                            class="form-control"
                            value="{{ request('logged_date') }}"
                        >
                    </div>

                    <div class="col-md-4">
                        <label for="search" class="form-label">Search</label>
                        <input
                            type="text"
                            name="search"
                            id="search"
                            class="form-control"
                            value="{{ request('search') }}"
                            placeholder="Search student, driver, bus, route, pickup point, or description"
                        >
                    </div>

                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            Apply Filters
                        </button>

                        <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-outline-secondary">
                            Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header">
            <strong>Audit Log Records</strong>
        </div>
        <div class="card-body">
            @if ($auditLogs->isEmpty())
                <p class="text-muted mb-0">No audit logs found for the selected filters.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Logged At</th>
                                <th>Action Type</th>
                                <th>Student</th>
                                <th>Driver</th>
                                <th>Bus</th>
                                <th>Route</th>
                                <th>Pickup Point</th>
                                <th>Activity</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($auditLogs as $log)
                                <tr>
                                    <td>{{ $log->id }}</td>
                                    <td>{{ $log->logged_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                                    <td>
                                        <span class="badge bg-dark">
                                            {{ $log->action_type_label }}
                                        </span>
                                    </td>
                                    <td>{{ $log->student?->full_name ?? '—' }}</td>
                                    <td>{{ $log->driver?->full_name ?? '—' }}</td>
                                    <td>{{ $log->bus?->bus_name ?? '—' }}</td>
                                    <td>{{ $log->route?->route_name ?? '—' }}</td>
                                    <td>{{ $log->pickupPoint?->pickup_point_name ?? '—' }}</td>
                                    <td>{{ $log->human_readable_description }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $auditLogs->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
