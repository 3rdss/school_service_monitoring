@extends('layouts.app')

@section('content')
@include('partials.admin-trip-history-styles')
<div class="trip-history container py-4 py-lg-5">
    <div class="trip-history-header card mb-4"><div class="card-body p-4"><div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
        <div class="d-flex align-items-start gap-3"><div class="trip-history-icon" aria-hidden="true">@include('partials.admin-dashboard-icon',['name'=>'history'])</div><div><div class="text-uppercase small fw-bold text-success mb-1">Operational Records</div><h1 class="h3 fw-bold mb-2">Trip History</h1><p class="text-muted mb-0">Review active and completed trips, assigned personnel, duration, and boarding totals.</p></div></div>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">Back to Dashboard</a>
    </div></div></div>

    <section class="trip-history-panel card mb-4"><div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center gap-3 mb-3"><div><h2 class="h5 fw-bold mb-1">Filter Trips</h2><p class="small text-muted mb-0">Narrow the records by date, vehicle, driver, or direction.</p></div></div>
        <form method="GET" action="{{ route('admin.trip-history.index') }}" class="trip-history-filter p-3">
            <div class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg"><label for="date_from" class="form-label">Date From</label><input type="date" name="date_from" id="date_from" class="form-control" value="{{ request('date_from') }}"></div>
                <div class="col-sm-6 col-lg"><label for="date_to" class="form-label">Date To</label><input type="date" name="date_to" id="date_to" class="form-control" value="{{ request('date_to') }}"></div>
                <div class="col-sm-6 col-lg"><label for="bus_id" class="form-label">Bus</label><select name="bus_id" id="bus_id" class="form-select"><option value="">{{ $buses->isEmpty() ? 'No buses in this Company' : 'All Buses' }}</option>@foreach($buses as $bus)<option value="{{ $bus->id }}" {{ request('bus_id')==$bus->id?'selected':'' }}>{{ $bus->bus_name }} ({{ $bus->plate_number }})</option>@endforeach</select></div>
                <div class="col-sm-6 col-lg"><label for="driver_id" class="form-label">Driver</label><select name="driver_id" id="driver_id" class="form-select"><option value="">All Drivers</option>@foreach($drivers as $driver)<option value="{{ $driver->id }}" {{ request('driver_id')==$driver->id?'selected':'' }}>{{ $driver->full_name }}</option>@endforeach</select></div>
                <div class="col-sm-6 col-lg"><label for="trip_direction" class="form-label">Direction</label><select name="trip_direction" id="trip_direction" class="form-select"><option value="">All Directions</option><option value="outbound" {{ request('trip_direction')==='outbound'?'selected':'' }}>Morning Trip</option><option value="return" {{ request('trip_direction')==='return'?'selected':'' }}>Afternoon Trip</option></select></div>
                <div class="col-sm-6 col-lg-auto"><div class="d-grid d-sm-flex gap-2"><button type="submit" class="btn btn-success">Apply Filters</button><a href="{{ route('admin.trip-history.index') }}" class="btn btn-outline-secondary">Reset</a></div></div>
            </div>
        </form>
    </div></section>

    <section class="trip-history-panel card"><div class="card-body p-4">
        <div class="mb-4"><h2 class="h5 fw-bold mb-1">Trip Records</h2><p class="small text-muted mb-0">{{ $trips->total() }} {{ $trips->total()===1?'record':'records' }} found. Active trips appear first.</p></div>
        @if($trips->isEmpty())<div class="text-center text-muted py-5">No trip history found for your Company.</div>@else
        <div class="trip-history-table-wrap"><table class="trip-history-table table align-middle"><thead><tr><th>Date and Time</th><th>Bus and Driver</th><th>Direction</th><th>Duration</th><th>Boarded</th><th class="text-end">Action</th></tr></thead><tbody>
        @foreach($trips as $trip)<tr>
            <td data-label="Date and Time"><div><div class="fw-bold">{{ $trip->started_at->format('M d, Y') }}</div><div class="small text-muted mt-1">{{ $trip->started_at->format('g:i A') }}</div></div></td>
            <td data-label="Bus and Driver"><div><div class="fw-semibold">{{ $trip->bus?->bus_name ?? 'Bus unavailable' }}</div><div class="small text-muted mt-1">{{ $trip->driver?->user?->display_name ?? $trip->driver?->full_name ?? 'Driver unavailable' }}</div></div></td>
            <td data-label="Direction"><div class="trip-history-value-stack">@if($trip->trip_direction==='outbound')<span class="trip-history-status bg-success-subtle text-success">Morning Trip</span><span class="trip-history-direction-note small text-muted">Barangay to school</span>@else<span class="trip-history-status bg-primary-subtle text-primary">Afternoon Trip</span><span class="trip-history-direction-note small text-muted">School to barangay</span>@endif</div></td>
            <td data-label="Duration">@if($trip->started_at&&$trip->ended_at)@if($trip->ended_at->isBefore($trip->started_at))<span class="trip-history-status bg-danger-subtle text-danger">Needs Cleanup</span>@else @php($durationMinutes=(int)floor($trip->started_at->floatDiffInMinutes($trip->ended_at))) <div class="trip-history-value-stack is-centered"><span class="trip-history-status bg-secondary-subtle text-secondary">Completed</span><span class="small text-muted">{{ $durationMinutes }} {{ $durationMinutes===1?'minute':'minutes' }}</span></div>@endif @elseif($trip->started_at)<span class="trip-history-status bg-warning-subtle text-warning-emphasis">Active</span>@else<span class="text-muted small">Unavailable</span>@endif</td>
            <td data-label="Boarded"><div class="trip-history-boarding-count"><span class="fw-bold">{{ $trip->boarding_logs_count }}</span><span class="small text-muted">{{ $trip->boarding_logs_count===1?'student':'students' }}</span></div></td>
            <td data-label="Action" class="text-end"><a href="{{ route('admin.trip-history.show',$trip->id) }}" class="btn btn-outline-success btn-sm">View Details</a></td>
        </tr>@endforeach</tbody></table></div>@endif
    </div></section>
    <div class="mt-4">{{ $trips->links() }}</div>
</div>
@endsection
