@extends('layouts.app')

@section('content')
<div class="container">
    <div class="mb-4">
        <a href="{{ route('admin.trip-history.index') }}" class="btn btn-outline-secondary btn-sm mb-3">
            &larr; Back to History
        </a>
        <h1 class="h3 fw-bold">Trip Details #{{ $trip->id }}</h1>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0">Trip Information</h2>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="text-muted small">Date</div>
                        <div class="fw-semibold">{{ $trip->started_at->format('F d, Y') }}</div>
                    </div>
                    <div class="mb-3">
                        <div class="text-muted small">Bus</div>
                        <div class="fw-semibold">{{ $trip->bus?->bus_name ?? '—' }}</div>
                    </div>
                    <div class="mb-3">
                        <div class="text-muted small">Driver</div>
                        <div class="fw-semibold">{{ $trip->driver?->user?->name ?? '—' }}</div>
                    </div>
                    <div class="mb-3">
                        <div class="text-muted small">Route</div>
                        <div class="fw-semibold">{{ $trip->route?->route_name ?? '—' }}</div>
                    </div>
                    <div class="mb-3">
                        <div class="text-muted small">Direction</div>
                        <span class="badge {{ $trip->trip_direction === 'outbound' ? 'bg-primary' : 'bg-info' }}">
                            {{ ucfirst($trip->trip_direction) }}
                        </span>
                    </div>
                    <div class="mb-0">
                        <div class="text-muted small">Times</div>
                        <div class="fw-semibold">
                            {{ $trip->started_at->format('g:i A') }} - 
                            @if ($trip->ended_at)
                                {{ $trip->ended_at->format('g:i A') }}
                            @else
                                <span class="badge bg-warning text-dark">Active</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0">Students Boarded ({{ $trip->boardingLogs->count() }})</h2>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Student Name</th>
                                    <th>Pickup Point</th>
                                    <th>Boarding Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($trip->boardingLogs as $log)
                                    <tr>
                                        <td>{{ $log->student?->full_name ?? '—' }}</td>
                                        <td>{{ $log->pickupPoint?->pickup_point_name ?? '—' }}</td>
                                        <td>{{ $log->boarded_at->format('g:i:s A') }}</td>
                                        <td>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                {{ ucfirst($log->boarding_status) }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted">
                                            No boarding logs found for this trip.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
