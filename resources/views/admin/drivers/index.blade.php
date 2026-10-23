@extends('layouts.app')

@section('content')
@php
    $activeDriverCount = $drivers->filter(fn ($driver) => (bool) $driver->user?->is_active)->count();
    $deactivatedDriverCount = $drivers->count() - $activeDriverCount;
    $assignedDriverCount = $drivers->whereNotNull('bus_id')->count();
    $unassignedDriverCount = $drivers->count() - $assignedDriverCount;
@endphp

@include('partials.admin-driver-management-styles')

<div class="driver-management driver-management-wide container py-4 py-lg-5">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="driver-management-header card mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div class="d-flex align-items-start gap-3">
                    <div class="driver-management-icon" aria-hidden="true">@include('partials.admin-dashboard-icon', ['name' => 'driver'])</div>
                    <div>
                        <div class="text-uppercase small fw-bold text-success mb-1">Transport Personnel</div>
                        <h1 class="h3 fw-bold mb-2">Driver Management</h1>
                        <p class="text-muted mb-0">Manage driver accounts, bus assignments, and account availability for your Company.</p>
                    </div>
                </div>
                <div class="d-flex flex-column flex-sm-row gap-2">
                    <a href="{{ route('admin.drivers.create') }}" class="btn btn-success">Create Driver</a>
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">Back to Dashboard</a>
                </div>
            </div>
        </div>
    </div>

    <div class="driver-management-summary mb-4" aria-label="Driver record totals">
        <div class="driver-management-stat"><div class="driver-management-stat-label">Active</div><div class="driver-management-stat-value text-success">{{ $activeDriverCount }}</div></div>
        <div class="driver-management-stat"><div class="driver-management-stat-label">Deactivated</div><div class="driver-management-stat-value text-secondary">{{ $deactivatedDriverCount }}</div></div>
        <div class="driver-management-stat"><div class="driver-management-stat-label">Assigned</div><div class="driver-management-stat-value">{{ $assignedDriverCount }}</div></div>
        <div class="driver-management-stat"><div class="driver-management-stat-label">Unassigned</div><div class="driver-management-stat-value text-warning">{{ $unassignedDriverCount }}</div></div>
        <div class="driver-management-stat"><div class="driver-management-stat-label">Archived</div><div class="driver-management-stat-value text-danger">{{ $deletedDrivers->count() }}</div></div>
    </div>

    <section class="driver-management-panel card mb-4">
        <div class="card-body p-4">
            <div class="mb-4"><h2 class="h5 fw-bold mb-1">Current Drivers</h2><p class="small text-muted mb-0">Active and inactive driver records, newest first.</p></div>
            @if ($drivers->isEmpty())
                <div class="text-center text-muted py-5">No current drivers found for this Company.</div>
            @else
                <div class="driver-management-table-wrap">
                    <table class="driver-management-table table align-middle">
                        <thead><tr><th>Driver</th><th>Contact</th><th>License</th><th>Bus Assignment</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody>
                            @foreach ($drivers as $driver)
                                <tr>
                                    <td data-label="Driver"><div class="fw-bold">{{ $driver->full_name }}</div></td>
                                    <td data-label="Contact"><div><div class="small fw-semibold text-break">{{ $driver->email }}</div><div class="small text-muted mt-1">{{ $driver->contact_number }}</div></div></td>
                                    <td data-label="License">
                                        <div>
                                            <div class="fw-semibold">{{ $driver->license_number }}</div>
                                            @if ($driver->hasExpiredLicense())
                                                <span class="badge bg-danger mt-1" data-license-expired-badge>License expired {{ $driver->license_expiry_date->format('M d, Y') }}</span>
                                            @elseif ($driver->license_expiry_date)
                                                <div class="small text-muted mt-1">Expires {{ $driver->license_expiry_date->format('M d, Y') }}</div>
                                            @endif
                                            @if ($driver->license_document)
                                                <a href="{{ route('files.driver-license', $driver) }}" target="_blank" rel="noopener" class="btn btn-outline-success btn-sm mt-2" aria-label="View license document for {{ $driver->full_name }}" title="View private license document">
                                                    <svg class="driver-inline-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h9l3 3v15H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/></svg>
                                                    View License
                                                </a>
                                            @else
                                                <div class="small text-warning-emphasis mt-1">License not uploaded</div>
                                            @endif
                                        </div>
                                    </td>
                                    <td data-label="Assigned Bus">
                                        @if ($driver->bus)
                                            <div>
                                                <div class="fw-semibold">{{ $driver->bus->bus_name }}</div>
                                                <div class="small text-muted mt-1">Bus assigned</div>
                                            </div>
                                        @else
                                            <span class="small text-warning-emphasis fw-semibold">Not assigned yet</span>
                                        @endif
                                    </td>
                                    <td data-label="Status">
                                        @if ($driver->user?->is_active)
                                            <span class="driver-management-status bg-success-subtle text-success">Active</span>
                                        @else
                                            <span class="driver-management-status bg-secondary-subtle text-secondary">Deactivated</span>
                                        @endif
                                        @if ($driver->user && ! $driver->user->hasVerifiedEmail())
                                            <span class="driver-management-status bg-warning-subtle text-warning-emphasis mt-1" data-driver-email-unconfirmed>Email not confirmed</span>
                                        @endif
                                    </td>
                                    <td data-label="Actions">
                                        <div class="driver-management-actions d-flex gap-2 justify-content-end">
                                            <a href="{{ route('admin.drivers.edit', $driver) }}" class="btn btn-outline-success btn-sm driver-action-icon" aria-label="Edit {{ $driver->full_name }}" title="Edit Driver"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h4l11-11-4-4L4 16zM13.5 6.5l4 4"/></svg></a>
                                            @if ($driver->user && ! $driver->user->hasVerifiedEmail())
                                                <form method="POST" action="{{ route('admin.drivers.resend-verification', $driver) }}" class="d-inline" data-submit-guard="true">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline-success btn-sm driver-action-icon" aria-label="Resend confirmation email to {{ $driver->full_name }}" title="Resend confirmation email" data-submitting-text=""><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg><span class="visually-hidden">Resend confirmation</span></button>
                                                </form>
                                            @endif
                                            <button type="button" class="btn {{ $driver->user?->is_active ? 'btn-outline-warning' : 'btn-outline-success' }} btn-sm driver-action-icon" data-bs-toggle="modal" data-bs-target="#toggleDriverStatus{{ $driver->id }}" aria-label="{{ $driver->user?->is_active ? 'Deactivate' : 'Activate' }} {{ $driver->full_name }}" title="{{ $driver->user?->is_active ? 'Deactivate Driver' : 'Activate Driver' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 3v9M6.3 6.3a8 8 0 1 0 11.4 0"/></svg></button>
                                            <button type="button" class="btn btn-outline-danger btn-sm driver-action-icon" data-bs-toggle="modal" data-bs-target="#archiveDriver{{ $driver->id }}" aria-label="Archive {{ $driver->full_name }}" title="Archive Driver"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16v14H4zM3 3h18v4H3zM9 11h6"/></svg></button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <section class="driver-management-panel card">
        <div class="card-body p-4">
            <div class="mb-4"><h2 class="h5 fw-bold mb-1">Archived Drivers</h2><p class="small text-muted mb-0">Restore a record or permanently remove it when retention is no longer required.</p></div>
            @if ($deletedDrivers->isEmpty())
                <div class="text-center text-muted py-4">No archived drivers found.</div>
            @else
                <div class="driver-management-table-wrap">
                    <table class="driver-management-table table align-middle">
                        <thead><tr><th>Driver</th><th>Contact</th><th>Previous Bus</th><th>Archived At</th><th>Actions</th></tr></thead>
                        <tbody>
                            @foreach ($deletedDrivers as $driver)
                                <tr>
                                    <td data-label="Driver"><div class="fw-bold">{{ $driver->full_name }}</div></td>
                                    <td data-label="Contact"><div><div class="small fw-semibold text-break">{{ $driver->email }}</div><div class="small text-muted mt-1">{{ $driver->contact_number }}</div></div></td>
                                    <td data-label="Previous Bus">{{ $driver->bus?->bus_name ?? 'Not assigned' }}</td>
                                    <td data-label="Archived At"><span class="small">{{ $driver->deleted_at?->format('M d, Y h:i A') ?? '—' }}</span></td>
                                    <td data-label="Actions">
                                        <div class="driver-management-actions d-flex gap-2 justify-content-end">
                                            <form action="{{ route('admin.drivers.restore', $driver->id) }}" method="POST" data-submit-guard="true">@csrf<button type="submit" class="btn btn-success btn-sm driver-action-icon" aria-label="Restore {{ $driver->full_name }}" title="Restore Driver"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12a8 8 0 1 0 2.3-5.7L4 8.6M4 4v4.6h4.6"/></svg></button></form>
                                            <button type="button" class="btn btn-outline-dark btn-sm driver-action-icon" data-bs-toggle="modal" data-bs-target="#deleteDriver{{ $driver->id }}" aria-label="Permanently delete {{ $driver->full_name }}" title="Delete Permanently"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M7 7l1 14h8l1-14M10 11v6M14 11v6"/></svg></button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    @foreach ($drivers as $driver)
        <div class="modal fade" id="toggleDriverStatus{{ $driver->id }}" tabindex="-1" aria-labelledby="toggleDriverStatusTitle{{ $driver->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                <form action="{{ route('admin.drivers.toggle-status', $driver) }}" method="POST" data-submit-guard="true">@csrf @method('PATCH')
                    <div class="modal-header"><div><div class="small fw-bold text-uppercase mb-1 {{ $driver->user?->is_active ? 'text-warning-emphasis' : 'text-success' }}">{{ $driver->user?->is_active ? 'Deactivate Driver' : 'Activate Driver' }}</div><h2 class="modal-title h5 fw-bold" id="toggleDriverStatusTitle{{ $driver->id }}">{{ $driver->full_name }}</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                    <div class="modal-body">
                        <p class="mb-0">{{ $driver->user?->is_active ? 'This Driver will no longer be able to start a new Trip. If a Trip is currently active, access remains available only to finish it safely.' : 'This Driver will regain account access and may start a Trip when all normal requirements are met.' }}</p>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn {{ $driver->user?->is_active ? 'btn-warning' : 'btn-success' }}" data-submitting-text="Saving...">{{ $driver->user?->is_active ? 'Deactivate Driver' : 'Activate Driver' }}</button></div>
                </form>
            </div></div>
        </div>

        <div class="modal fade" id="archiveDriver{{ $driver->id }}" tabindex="-1" aria-labelledby="archiveDriverTitle{{ $driver->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                <form action="{{ route('admin.drivers.destroy', $driver) }}" method="POST" data-submit-guard="true">@csrf @method('DELETE')
                    <div class="modal-header"><div><div class="small text-danger fw-bold text-uppercase mb-1">Archive Driver</div><h2 class="modal-title h5 fw-bold" id="archiveDriverTitle{{ $driver->id }}">{{ $driver->full_name }}</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                    <div class="modal-body"><p class="mb-0">This driver will be moved to Archived Drivers and account access will be disabled. You can restore the record later.</p></div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-danger" data-submitting-text="Archiving...">Archive Driver</button></div>
                </form>
            </div></div>
        </div>
    @endforeach

    @foreach ($deletedDrivers as $driver)
        <div class="modal fade" id="deleteDriver{{ $driver->id }}" tabindex="-1" aria-labelledby="deleteDriverTitle{{ $driver->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                <form action="{{ route('admin.drivers.forceDelete', $driver->id) }}" method="POST" data-submit-guard="true">@csrf @method('DELETE')
                    <div class="modal-header"><div><div class="small text-danger fw-bold text-uppercase mb-1">Permanent Delete</div><h2 class="modal-title h5 fw-bold" id="deleteDriverTitle{{ $driver->id }}">{{ $driver->full_name }}</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                    <div class="modal-body"><div class="alert alert-danger mb-0"><strong>This cannot be undone.</strong> The archived driver and linked user account will be permanently removed.</div></div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-dark" data-submitting-text="Deleting...">Delete Permanently</button></div>
                </form>
            </div></div>
        </div>
    @endforeach
</div>
@endsection
