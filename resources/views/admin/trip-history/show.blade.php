@extends('layouts.app')

@section('content')
@include('partials.admin-trip-history-styles')
@php
    $durationMinutes = $trip->started_at && $trip->ended_at && !$trip->ended_at->isBefore($trip->started_at)
        ? (int) floor($trip->started_at->floatDiffInMinutes($trip->ended_at))
        : null;
@endphp
<div class="trip-history container py-4 py-lg-5">
    <div class="trip-history-header card mb-4"><div class="card-body p-4"><div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
        <div class="d-flex align-items-start gap-3"><div class="trip-history-icon" aria-hidden="true">@include('partials.admin-dashboard-icon',['name'=>'trip'])</div><div><div class="text-uppercase small fw-bold text-success mb-1">Trip Reference #{{ $trip->id }}</div><h1 class="h3 fw-bold mb-2">Trip Details</h1><p class="text-muted mb-0">Review the trip assignment, timing, route, and recorded student boardings.</p></div></div>
        <a href="{{ route('admin.trip-history.index') }}" class="btn btn-outline-secondary">Back to Trip History</a>
    </div></div></div>

    <div class="row g-4">
        <div class="col-lg-5"><section class="trip-history-panel card h-100"><div class="card-body p-4"><div class="mb-4"><h2 class="h5 fw-bold mb-1">Trip Information</h2><p class="small text-muted mb-0">Recorded assignment and operating time.</p></div>
            <div class="trip-history-info-list">
                <div class="trip-history-info-row"><div class="trip-history-info-label">Date</div><div class="trip-history-info-value">{{ $trip->started_at->format('F d, Y') }}</div></div>
                <div class="trip-history-info-row"><div class="trip-history-info-label">Status</div><div class="trip-history-info-value">@if(!$trip->ended_at)<span class="trip-history-status bg-warning-subtle text-warning-emphasis">Active</span>@elseif($trip->ended_at->isBefore($trip->started_at))<span class="trip-history-status bg-danger-subtle text-danger">Needs Cleanup</span>@else<span class="trip-history-status bg-secondary-subtle text-secondary">Completed</span>@endif</div></div>
                <div class="trip-history-info-row"><div class="trip-history-info-label">Direction</div><div class="trip-history-info-value">{{ $trip->trip_direction==='outbound'?'Morning Trip':'Afternoon Trip' }}</div></div>
                <div class="trip-history-info-row"><div class="trip-history-info-label">Bus</div><div class="trip-history-info-value">{{ $trip->bus?->bus_name ?? 'Unavailable' }}</div></div>
                <div class="trip-history-info-row"><div class="trip-history-info-label">Driver</div><div class="trip-history-info-value">{{ $trip->driver?->user?->name ?? 'Unavailable' }}</div></div>
                <div class="trip-history-info-row"><div class="trip-history-info-label">Route</div><div class="trip-history-info-value">{{ $trip->route?->route_name ?? 'Unavailable' }}</div></div>
                <div class="trip-history-info-row"><div class="trip-history-info-label">Time</div><div class="trip-history-info-value">{{ $trip->started_at->format('g:i A') }} – {{ $trip->ended_at?->format('g:i A') ?? 'Ongoing' }}</div></div>
                <div class="trip-history-info-row"><div class="trip-history-info-label">Duration</div><div class="trip-history-info-value">{{ is_null($durationMinutes) ? ($trip->ended_at ? 'Needs cleanup' : 'Ongoing') : $durationMinutes.' '.($durationMinutes===1?'minute':'minutes') }}</div></div>
                <div class="trip-history-info-row"><div class="trip-history-info-label">Boarded</div><div class="trip-history-info-value">{{ $trip->boardingLogs->count() }} students</div></div>
            </div>
        </div></section></div>
        <div class="col-lg-7"><section class="trip-history-panel card"><div class="card-body p-4"><div class="mb-4"><h2 class="h5 fw-bold mb-1">Student Boarding Records</h2><p class="small text-muted mb-0">Boarding confirmations linked to this trip.</p></div>
            @if($trip->boardingLogs->isEmpty())<div class="text-center text-muted py-5">No boarding logs found for this trip.</div>@else<div class="trip-history-table-wrap"><table class="trip-history-table table align-middle"><thead><tr><th>Student</th><th>Pickup Point</th><th>Boarding Time</th><th>Method</th><th>Status</th></tr></thead><tbody>
            @foreach($trip->boardingLogs as $log)<tr><td data-label="Student"><span class="fw-semibold">{{ $log->student?->full_name ?? 'Student unavailable' }}</span></td><td data-label="Pickup Point">{{ $log->pickupPoint?->pickup_point_name ?? 'Not recorded' }}</td><td data-label="Boarding Time">{{ $log->boarded_at->format('g:i:s A') }}</td><td data-label="Method"><span class="fw-semibold">{{ strtolower((string)$log->scan_source)==='qr'?'QR Scan':'Manual Confirmation' }}</span></td><td data-label="Status"><span class="trip-history-status bg-success-subtle text-success">{{ ucfirst($log->boarding_status) }}</span></td></tr>@endforeach
            </tbody></table></div>@endif
        </div></section></div>
    </div>
</div>
@endsection
