@extends('layouts.app')

@section('content')
@include('partials.admin-registration-review-styles')
@include('partials.admin-trip-history-styles')

@php
    $accountStatus = !$student->user
        ? 'No linked account'
        : ($student->user->is_active ? 'Active' : 'Inactive');
    $waitingStatusLabel = static function ($state): string {
        return match ($state->lifecycle_status) {
            'pending' => 'Pending Driver Response',
            'waiting' => 'Driver Will Wait',
            'cannot_wait' => 'Cannot Wait',
            'expired' => 'Expired',
            'cancelled' => 'Cancelled',
            'boarded' => 'Boarded',
            'trip_ended' => 'Trip Ended',
            'account_deactivated' => 'Account Deactivated',
            default => $state->is_active ? 'Active' : 'Completed',
        };
    };
@endphp

<div class="registration-review trip-history container py-4 py-lg-5">
    <div class="registration-review-header card mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div class="d-flex align-items-start gap-3">
                    <div class="registration-review-heading-icon" aria-hidden="true">
                        @include('partials.admin-dashboard-icon', ['name' => 'students'])
                    </div>
                    <div>
                        <div class="text-uppercase small fw-bold text-success mb-1">Student Record #{{ $student->id }}</div>
                        <h1 class="h3 fw-bold mb-2">{{ $student->full_name }}</h1>
                        <p class="text-muted mb-0">Review this Student's account activity, Wait Requests, and recorded Trips.</p>
                    </div>
                </div>
                <a href="{{ route('admin.students.index') }}" class="btn btn-outline-secondary">Back to Student Management</a>
            </div>
        </div>
    </div>

    <section class="trip-history-panel card mb-4">
        <div class="card-body p-4">
            <div class="mb-3"><h2 class="h5 fw-bold mb-1">Student Overview</h2><p class="small text-muted mb-0">Current registration and account information.</p></div>
            <div class="row g-3">
                <div class="col-sm-6 col-lg-3"><div class="p-3 rounded border h-100"><div class="small text-muted">Student ID</div><div class="fw-semibold text-break">{{ $student->student_id_number }}</div></div></div>
                <div class="col-sm-6 col-lg-3"><div class="p-3 rounded border h-100">@if ($student->isHighSchool())<div class="small text-muted">High School · Grade Level</div><div class="fw-semibold">{{ $student->grade_level ?? 'Not recorded' }}</div>@else<div class="small text-muted">Course / Year</div><div class="fw-semibold">{{ $student->course ?? 'Not recorded' }}{{ $student->year_level ? ' · '.$student->year_level : '' }}</div>@endif</div></div>
                <div class="col-sm-6 col-lg-3"><div class="p-3 rounded border h-100"><div class="small text-muted">Registration</div><div class="fw-semibold">{{ ucfirst($student->status) }}</div></div></div>
                <div class="col-sm-6 col-lg-3"><div class="p-3 rounded border h-100"><div class="small text-muted">Account</div><div class="fw-semibold">{{ $accountStatus }}</div></div></div>
            </div>
        </div>
    </section>

    <section class="trip-history-panel card mb-4" id="activity-history">
        <div class="card-body p-4">
            <div class="mb-4"><h2 class="h5 fw-bold mb-1">Activity History</h2><p class="small text-muted mb-0">Account, boarding, and request activity already recorded for this Student.</p></div>
            @if ($activityLogs->isEmpty())
                <div class="text-center text-muted py-4">No activity history has been recorded for this Student.</div>
            @else
                <div class="trip-history-table-wrap"><table class="trip-history-table table align-middle"><thead><tr><th>Date</th><th>Time</th><th>Performed By</th><th>Action Taken</th></tr></thead><tbody>
                    @foreach ($activityLogs as $activity)
                        <tr><td data-label="Date">{{ $activity->logged_at?->format('M d, Y') ?? 'Not recorded' }}</td><td data-label="Time">{{ $activity->logged_at?->format('g:i A') ?? 'Not recorded' }}</td><td data-label="Performed By">{{ $activity->performed_by_label }}</td><td data-label="Action Taken"><span class="fw-semibold">{{ $activity->action_taken_label }}</span></td></tr>
                    @endforeach
                </tbody></table></div>
                <div class="mt-3">{{ $activityLogs->links() }}</div>
            @endif
        </div>
    </section>

    <section class="trip-history-panel card mb-4" id="wait-request-history">
        <div class="card-body p-4">
            <div class="mb-4"><h2 class="h5 fw-bold mb-1">Wait Request History</h2><p class="small text-muted mb-0">Request outcomes are preserved even after they close.</p></div>
            @if ($waitingHistory->isEmpty())
                <div class="text-center text-muted py-4">No Wait Request or pickup-point status history found.</div>
            @else
                <div class="trip-history-table-wrap"><table class="trip-history-table table align-middle"><thead><tr><th>Date</th><th>Time</th><th>Action</th><th>Bus / Pickup Point</th><th>Status</th></tr></thead><tbody>
                    @foreach ($waitingHistory as $state)
                        <tr><td data-label="Date">{{ $state->requested_at?->format('M d, Y') ?? 'Not recorded' }}</td><td data-label="Time">{{ $state->requested_at?->format('g:i A') ?? 'Not recorded' }}</td><td data-label="Action">{{ $state->action_type === 'wait_request' ? 'Wait Request' : "I'm at the Pick-up Point" }}</td><td data-label="Bus / Pickup Point"><div class="fw-semibold">{{ $state->bus?->bus_name ?? 'Bus unavailable' }}</div><div class="small text-muted">{{ $state->pickupPoint?->pickup_point_name ?? 'Pickup point not recorded' }}</div></td><td data-label="Status"><span class="trip-history-status {{ $state->is_active ? 'bg-warning-subtle text-warning-emphasis' : 'bg-secondary-subtle text-secondary' }}">{{ $waitingStatusLabel($state) }}</span></td></tr>
                    @endforeach
                </tbody></table></div>
                <div class="mt-3">{{ $waitingHistory->links() }}</div>
            @endif
        </div>
    </section>

    <section class="trip-history-panel card" id="student-trips">
        <div class="card-body p-4">
            <div class="mb-4"><h2 class="h5 fw-bold mb-1">Student Trips</h2><p class="small text-muted mb-0">Trips with a recorded boarding confirmation for this Student.</p></div>
            @if ($studentTrips->isEmpty())
                <div class="text-center text-muted py-4">No recorded Student Trips found.</div>
            @else
                <div class="trip-history-table-wrap"><table class="trip-history-table table align-middle"><thead><tr><th>Date</th><th>Time</th><th>Trip</th><th>Bus / Driver</th><th>Pickup Point</th><th>Boarding Method</th></tr></thead><tbody>
                    @foreach ($studentTrips as $boarding)
                        <tr><td data-label="Date">{{ $boarding->boarded_at?->format('M d, Y') ?? 'Not recorded' }}</td><td data-label="Time">{{ $boarding->boarded_at?->format('g:i A') ?? 'Not recorded' }}</td><td data-label="Trip">@if ($boarding->trip)<a href="{{ route('admin.trip-history.show', $boarding->trip->id) }}" class="fw-semibold">Trip #{{ $boarding->trip->id }}</a><div class="small text-muted">{{ $boarding->trip->trip_direction === 'outbound' ? 'Morning Trip' : ($boarding->trip->trip_direction === 'return' ? 'Afternoon Trip' : 'Direction not recorded') }}</div>@else<span class="text-muted">Historical trip unavailable</span>@endif</td><td data-label="Bus / Driver"><div class="fw-semibold">{{ $boarding->bus?->bus_name ?? 'Bus unavailable' }}</div><div class="small text-muted">{{ $boarding->driver?->full_name ?? 'Driver unavailable' }}</div></td><td data-label="Pickup Point">{{ $boarding->pickupPoint?->pickup_point_name ?? 'Not recorded' }}</td><td data-label="Boarding Method">{{ $boarding->scan_source_label }}</td></tr>
                    @endforeach
                </tbody></table></div>
                <div class="mt-3">{{ $studentTrips->links() }}</div>
            @endif
        </div>
    </section>
</div>
@endsection
