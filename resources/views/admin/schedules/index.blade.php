@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h1 class="mb-1">Schedule Management</h1>
            <p class="text-muted mb-0">Manage schedules for your barangay only.</p>
        </div>
        <a href="{{ route('admin.schedules.create') }}" class="btn btn-success ms-auto">
            Create Schedule
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <strong>Active Schedules</strong>
        </div>
        <div class="card-body">
            @if ($schedules->isEmpty())
                <p class="mb-0 text-muted">No schedules found.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Schedule Name</th>
                                <th>Trip Direction</th>
                                <th>Route</th>
                                <th>Days</th>
                                <th>Departure</th>
                                <th>Arrival</th>
                                <th style="width: 220px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($schedules as $schedule)
                                <tr>
                                    <td>{{ $schedule->id }}</td>
                                    <td>{{ $schedule->schedule_name }}</td>
                                    <td>{{ $schedule->tripDirectionLabel() }}</td>
                                    <td>{{ $schedule->route?->route_name ?? '—' }}</td>
                                    <td>{{ $schedule->activeDaysText() }}</td>
                                    <td>{{ \Carbon\Carbon::createFromFormat('H:i:s', $schedule->departure_time)->format('h:i A') }}</td>
                                    <td>{{ \Carbon\Carbon::createFromFormat('H:i:s', $schedule->arrival_time)->format('h:i A') }}</td>
                                    <td>
                                        <div class="d-flex gap-2 flex-wrap">
                                            <a href="{{ route('admin.schedules.edit', $schedule) }}" class="btn btn-sm btn-warning">
                                                Edit
                                            </a>

                                            <form action="{{ route('admin.schedules.destroy', $schedule) }}" method="POST" onsubmit="return confirm('Delete this schedule?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                                @if ($schedule->notes)
                                    <tr>
                                        <td></td>
                                        <td colspan="7">
                                            <strong>Notes:</strong> {{ $schedule->notes }}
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
            <strong>Deleted Schedules</strong>
        </div>
        <div class="card-body">
            @if ($deletedSchedules->isEmpty())
                <p class="mb-0 text-muted">No deleted schedules found.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Schedule Name</th>
                                <th>Trip Direction</th>
                                <th>Route</th>
                                <th>Days</th>
                                <th>Deleted At</th>
                                <th style="width: 220px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($deletedSchedules as $schedule)
                                <tr>
                                    <td>{{ $schedule->id }}</td>
                                    <td>{{ $schedule->schedule_name }}</td>
                                    <td>{{ $schedule->tripDirectionLabel() }}</td>
                                    <td>{{ $schedule->route?->route_name ?? '—' }}</td>
                                    <td>{{ $schedule->activeDaysText() }}</td>
                                    <td>{{ $schedule->deleted_at }}</td>
                                    <td>
                                        <div class="d-flex gap-2 flex-wrap">
                                            <form action="{{ route('admin.schedules.restore', $schedule->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    Restore
                                                </button>
                                            </form>

                                            <form action="{{ route('admin.schedules.forceDelete', $schedule->id) }}" method="POST" onsubmit="return confirm('Permanently delete this schedule? This cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-dark">
                                                    Permanent Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                                @if ($schedule->notes)
                                    <tr>
                                        <td></td>
                                        <td colspan="6">
                                            <strong>Notes:</strong> {{ $schedule->notes }}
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
