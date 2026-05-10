@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h1 class="mb-1">Bus Management</h1>
            <p class="text-muted mb-0">Manage buses for your barangay only.</p>
        </div>
        <a href="{{ route('admin.buses.create') }}" class="btn btn-success ms-auto">
            Create Bus
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <strong>Active Buses</strong>
        </div>
        <div class="card-body">
            @if ($buses->isEmpty())
                <p class="mb-0 text-muted">No buses found.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Bus Name</th>
                                <th>Plate Number</th>
                                <th>Status</th>
                                <th>Capacity</th>
                                <th>Route</th>
                                <th style="width: 220px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($buses as $bus)
                                <tr>
                                    <td>{{ $bus->id }}</td>
                                    <td>{{ $bus->bus_name }}</td>
                                    <td>{{ $bus->plate_number }}</td>
                                    <td>
                                        @if ($bus->status === 'available')
                                            <span class="badge bg-success">Available</span>
                                        @elseif ($bus->status === 'maintenance')
                                            <span class="badge bg-warning text-dark">Maintenance</span>
                                        @else
                                            <span class="badge bg-secondary">Not Available</span>
                                        @endif
                                    </td>
                                    <td>{{ $bus->capacity ?? '—' }}</td>
                                    <td>{{ $bus->route?->route_name ?? 'Not Assigned Yet' }}</td>
                                    <td>
                                        <div class="d-flex gap-2 flex-wrap">
                                            <a href="{{ route('admin.buses.edit', $bus) }}" class="btn btn-sm btn-warning">
                                                Edit
                                            </a>

                                            <form action="{{ route('admin.buses.destroy', $bus) }}" method="POST" onsubmit="return confirm('Delete this bus?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                                @if ($bus->notes)
                                    <tr>
                                        <td></td>
                                        <td colspan="6">
                                            <strong>Notes:</strong> {{ $bus->notes }}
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
            <strong>Deleted Buses</strong>
        </div>
        <div class="card-body">
            @if ($deletedBuses->isEmpty())
                <p class="mb-0 text-muted">No deleted buses found.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Bus Name</th>
                                <th>Plate Number</th>
                                <th>Status</th>
                                <th>Deleted At</th>
                                <th style="width: 220px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($deletedBuses as $bus)
                                <tr>
                                    <td>{{ $bus->id }}</td>
                                    <td>{{ $bus->bus_name }}</td>
                                    <td>{{ $bus->plate_number }}</td>
                                    <td>{{ ucfirst(str_replace('_', ' ', $bus->status)) }}</td>
                                    <td>{{ $bus->deleted_at }}</td>
                                    <td>
                                        <div class="d-flex gap-2 flex-wrap">
                                            <form action="{{ route('admin.buses.restore', $bus->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    Restore
                                                </button>
                                            </form>

                                            <form action="{{ route('admin.buses.forceDelete', $bus->id) }}" method="POST" onsubmit="return confirm('Permanently delete this bus? This cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-dark">
                                                    Permanent Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                                @if ($bus->notes)
                                    <tr>
                                        <td></td>
                                        <td colspan="5">
                                            <strong>Notes:</strong> {{ $bus->notes }}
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
