@extends('layouts.app')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 fw-bold mb-0">Trip History</h1>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
            Back to Dashboard
        </a>
    </div>
    <div class="card shadow-sm mb-4 border-0">
        <div class="card-header bg-white py-3">
            <h2 class="h6 fw-bold mb-0">Filters</h2>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.trip-history.index') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-md-2">
                        <label for="date_from" class="form-label small text-muted mb-1">Date From</label>
                        <input type="date" name="date_from" id="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                    </div>

                    <div class="col-md-2">
                        <label for="date_to" class="form-label small text-muted mb-1">Date To</label>
                        <input type="date" name="date_to" id="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
                    </div>

                    <div class="col-md-2">
                        <label for="bus_id" class="form-label small text-muted mb-1">Bus</label>
                        <select name="bus_id" id="bus_id" class="form-select form-select-sm">
                            <option value="">All Buses</option>
                            @foreach ($buses as $bus)
                                <option value="{{ $bus->id }}" {{ request('bus_id') == $bus->id ? 'selected' : '' }}>
                                    {{ $bus->bus_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label for="driver_id" class="form-label small text-muted mb-1">Driver</label>
                        <select name="driver_id" id="driver_id" class="form-select form-select-sm">
                            <option value="">All Drivers</option>
                            @foreach ($drivers as $driver)
                                <option value="{{ $driver->id }}" {{ request('driver_id') == $driver->id ? 'selected' : '' }}>
                                    {{ $driver->full_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label for="trip_direction" class="form-label small text-muted mb-1">Direction</label>
                        <select name="trip_direction" id="trip_direction" class="form-select form-select-sm">
                            <option value="">All Directions</option>
                            <option value="outbound" {{ request('trip_direction') === 'outbound' ? 'selected' : '' }}>Outbound</option>
                            <option value="return" {{ request('trip_direction') === 'return' ? 'selected' : '' }}>Return</option>
                        </select>
                    </div>

                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                            Filter
                        </button>
                        <a href="{{ route('admin.trip-history.index') }}" class="btn btn-outline-secondary btn-sm flex-grow-1">
                            Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Bus</th>
                            <th>Driver</th>
                            <th>Direction</th>
                            <th>Duration</th>
                            <th class="text-center">Students</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($trips as $trip)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $trip->started_at->format('M d, Y') }}</div>
                                    <div class="text-muted small">{{ $trip->started_at->format('g:i A') }}</div>
                                </td>
                                <td>{{ $trip->bus?->bus_name ?? '—' }}</td>
                                <td>{{ $trip->driver?->user?->name ?? '—' }}</td>
                                <td>
                                    <span class="badge {{ $trip->trip_direction === 'outbound' ? 'bg-primary' : 'bg-info' }}">
                                        {{ ucfirst($trip->trip_direction) }}
                                    </span>
                                </td>
                                <td>
                                    @if ($trip->started_at && $trip->ended_at)
                                        @if ($trip->ended_at->isBefore($trip->started_at))
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Needs cleanup</span>
                                        @else
                                            @php
                                                $durationMinutes = (int) floor($trip->started_at->floatDiffInMinutes($trip->ended_at));
                                            @endphp
                                            {{ $durationMinutes }} {{ $durationMinutes === 1 ? 'min' : 'mins' }}
                                        @endif
                                    @elseif ($trip->started_at)
                                        <span class="badge bg-warning text-dark">Active</span>
                                    @else
                                        <span class="text-muted small">N/A</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge rounded-pill bg-secondary px-3">
                                        {{ $trip->boarding_logs_count }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.trip-history.show', $trip->id) }}" class="btn btn-sm btn-outline-primary">
                                        View Details
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    No trip history found for your barangay.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-4">
        {{ $trips->links() }}
    </div>
</div>
@endsection
