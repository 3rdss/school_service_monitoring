@extends('layouts.app')

@section('content')
@php
    $availableBusCount = $buses->where('status', 'available')->count();
    $maintenanceBusCount = $buses->where('status', 'maintenance')->count();
    $unavailableBusCount = $buses->where('status', 'not_available')->count();
    $assignedRouteCount = $buses->whereNotNull('route_id')->count();
@endphp

@include('partials.admin-bus-management-styles')

<div class="bus-management container py-4 py-lg-5">
    @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif

    <div class="bus-management-header card mb-4"><div class="card-body p-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div class="d-flex align-items-start gap-3">
                <div class="bus-management-icon" aria-hidden="true">@include('partials.admin-dashboard-icon', ['name' => 'bus'])</div>
                <div><div class="text-uppercase small fw-bold text-success mb-1">Transport Fleet</div><h1 class="h3 fw-bold mb-2">Bus Management</h1><p class="text-muted mb-0">Manage fleet details, route assignments, capacity, and operational availability.</p></div>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2"><a href="{{ route('admin.buses.create') }}" class="btn btn-success">Create Bus</a><a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">Back to Dashboard</a></div>
        </div>
    </div></div>

    <div class="bus-management-summary mb-4" aria-label="Bus record totals">
        <div class="bus-management-stat"><div class="bus-management-stat-label">Available</div><div class="bus-management-stat-value text-success">{{ $availableBusCount }}</div></div>
        <div class="bus-management-stat"><div class="bus-management-stat-label">Maintenance</div><div class="bus-management-stat-value text-warning">{{ $maintenanceBusCount }}</div></div>
        <div class="bus-management-stat"><div class="bus-management-stat-label">Unavailable</div><div class="bus-management-stat-value text-secondary">{{ $unavailableBusCount }}</div></div>
        <div class="bus-management-stat"><div class="bus-management-stat-label">With Route</div><div class="bus-management-stat-value">{{ $assignedRouteCount }}</div></div>
        <div class="bus-management-stat"><div class="bus-management-stat-label">Archived</div><div class="bus-management-stat-value text-danger">{{ $deletedBuses->count() }}</div></div>
    </div>

    <section class="bus-management-panel card mb-4"><div class="card-body p-4">
        <div class="mb-4"><h2 class="h5 fw-bold mb-1">Current Buses</h2><p class="small text-muted mb-0">Operational fleet records for your barangay, newest first.</p></div>
        @if ($buses->isEmpty())
            <div class="text-center text-muted py-5">No current buses found for this barangay.</div>
        @else
            <div class="bus-management-table-wrap"><table class="bus-management-table table align-middle">
                <thead><tr><th>Bus</th><th>Capacity</th><th>Assigned Route</th><th>Status</th><th>Notes</th><th>Actions</th></tr></thead>
                <tbody>@foreach ($buses as $bus)<tr>
                    <td data-label="Bus"><div><div class="fw-bold">{{ $bus->bus_name }}</div><div class="small text-muted mt-1 text-break">{{ $bus->plate_number }}</div></div></td>
                    <td data-label="Capacity"><span class="fw-semibold">{{ $bus->capacity ? $bus->capacity.' seats' : 'Not specified' }}</span></td>
                    <td data-label="Assigned Route"><div><div class="fw-semibold">{{ $bus->route?->route_name ?? 'Not assigned yet' }}</div>@if ($bus->route)<div class="small text-muted mt-1">Route assigned</div>@endif</div></td>
                    <td data-label="Status">
                        @if ($bus->status === 'available') <span class="bus-management-status bg-success-subtle text-success">Available</span>
                        @elseif ($bus->status === 'maintenance') <span class="bus-management-status bg-warning-subtle text-warning-emphasis">Maintenance</span>
                        @else <span class="bus-management-status bg-secondary-subtle text-secondary">Not Available</span> @endif
                    </td>
                    <td data-label="Notes"><div class="bus-management-notes text-break">{{ $bus->notes ?: 'No notes' }}</div></td>
                    <td data-label="Actions"><div class="bus-management-actions d-flex flex-column gap-2"><a href="{{ route('admin.buses.edit', $bus) }}" class="btn btn-outline-success btn-sm w-100">Edit Bus</a><button type="button" class="btn btn-outline-danger btn-sm w-100" data-bs-toggle="modal" data-bs-target="#archiveBus{{ $bus->id }}">Archive</button></div></td>
                </tr>@endforeach</tbody>
            </table></div>
        @endif
    </div></section>

    <section class="bus-management-panel card"><div class="card-body p-4">
        <div class="mb-4"><h2 class="h5 fw-bold mb-1">Archived Buses</h2><p class="small text-muted mb-0">Restore a bus or permanently remove it when its record is no longer required.</p></div>
        @if ($deletedBuses->isEmpty())
            <div class="text-center text-muted py-4">No archived buses found.</div>
        @else
            <div class="bus-management-table-wrap"><table class="bus-management-table table align-middle">
                <thead><tr><th>Bus</th><th>Previous Route</th><th>Status</th><th>Archived At</th><th>Actions</th></tr></thead>
                <tbody>@foreach ($deletedBuses as $bus)<tr>
                    <td data-label="Bus"><div><div class="fw-bold">{{ $bus->bus_name }}</div><div class="small text-muted mt-1 text-break">{{ $bus->plate_number }}</div></div></td>
                    <td data-label="Previous Route">{{ $bus->route?->route_name ?? 'Not assigned' }}</td>
                    <td data-label="Status">{{ ucfirst(str_replace('_', ' ', $bus->status)) }}</td>
                    <td data-label="Archived At"><span class="small">{{ $bus->deleted_at?->format('M d, Y h:i A') ?? '—' }}</span></td>
                    <td data-label="Actions"><div class="bus-management-actions d-flex flex-column gap-2"><form action="{{ route('admin.buses.restore', $bus->id) }}" method="POST" data-submit-guard="true">@csrf<button type="submit" class="btn btn-success btn-sm w-100" data-submitting-text="Restoring...">Restore</button></form><button type="button" class="btn btn-outline-dark btn-sm w-100" data-bs-toggle="modal" data-bs-target="#deleteBus{{ $bus->id }}">Permanent Delete</button></div></td>
                </tr>@endforeach</tbody>
            </table></div>
        @endif
    </div></section>

    @foreach ($buses as $bus)
        <div class="modal fade" id="archiveBus{{ $bus->id }}" tabindex="-1" aria-labelledby="archiveBusTitle{{ $bus->id }}" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form action="{{ route('admin.buses.destroy', $bus) }}" method="POST" data-submit-guard="true">@csrf @method('DELETE')
            <div class="modal-header"><div><div class="small text-danger fw-bold text-uppercase mb-1">Archive Bus</div><h2 class="modal-title h5 fw-bold" id="archiveBusTitle{{ $bus->id }}">{{ $bus->bus_name }}</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body"><p class="mb-0">This bus will move to Archived Buses. You can restore the record later.</p></div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-danger" data-submitting-text="Archiving...">Archive Bus</button></div>
        </form></div></div></div>
    @endforeach

    @foreach ($deletedBuses as $bus)
        <div class="modal fade" id="deleteBus{{ $bus->id }}" tabindex="-1" aria-labelledby="deleteBusTitle{{ $bus->id }}" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form action="{{ route('admin.buses.forceDelete', $bus->id) }}" method="POST" data-submit-guard="true">@csrf @method('DELETE')
            <div class="modal-header"><div><div class="small text-danger fw-bold text-uppercase mb-1">Permanent Delete</div><h2 class="modal-title h5 fw-bold" id="deleteBusTitle{{ $bus->id }}">{{ $bus->bus_name }}</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body"><div class="alert alert-danger mb-0"><strong>This cannot be undone.</strong> The archived bus record will be permanently removed.</div></div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-dark" data-submitting-text="Deleting...">Delete Permanently</button></div>
        </form></div></div></div>
    @endforeach
</div>
@endsection
