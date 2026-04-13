@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="mb-1">Analytics Groundwork</h1>
            <p class="text-muted mb-0">Summary analytics for your barangay only.</p>
        </div>

        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
            Back to Dashboard
        </a>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="text-muted small">Approved Students</div>
                    <div class="display-6 fw-bold">{{ $studentCount }}</div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="text-muted small">Approved Parents</div>
                    <div class="display-6 fw-bold">{{ $parentCount }}</div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="text-muted small">Drivers</div>
                    <div class="display-6 fw-bold">{{ $driverCount }}</div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="text-muted small">Buses</div>
                    <div class="display-6 fw-bold">{{ $busCount }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="text-muted small">Available Buses</div>
                    <div class="display-6 fw-bold">{{ $availableBusCount }}</div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="text-muted small">Schedules</div>
                    <div class="display-6 fw-bold">{{ $scheduleCount }}</div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="text-muted small">Active Waiting States</div>
                    <div class="display-6 fw-bold">{{ $activeWaitingStateCount }}</div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="text-muted small">Boarding Logs</div>
                    <div class="display-6 fw-bold">{{ $boardingLogCount }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-4 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="text-muted small">Trips</div>
                    <div class="display-6 fw-bold">{{ $tripCount }}</div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="text-muted small">Active Trips</div>
                    <div class="display-6 fw-bold">{{ $activeTripCount }}</div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-12">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="text-muted small">Audit Log Records</div>
                    <div class="display-6 fw-bold">{{ $auditLogCount }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <strong>Latest Audit Activity</strong>
        </div>
        <div class="card-body">
            @if ($latestAuditLogs->isEmpty())
                <p class="mb-0 text-muted">No audit activity found yet.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Logged At</th>
                                <th>Action Type</th>
                                <th>Student</th>
                                <th>Driver</th>
                                <th>Bus</th>
                                <th>Pickup Point</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($latestAuditLogs as $log)
                                <tr>
                                    <td>{{ $log->logged_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                                    <td>{{ $log->action_type }}</td>
                                    <td>{{ $log->student?->full_name ?? '—' }}</td>
                                    <td>{{ $log->driver?->full_name ?? '—' }}</td>
                                    <td>{{ $log->bus?->bus_name ?? '—' }}</td>
                                    <td>{{ $log->pickupPoint?->pickup_point_name ?? '—' }}</td>
                                    <td>{{ $log->description ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection