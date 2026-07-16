@extends('layouts.app')

@section('content')
<style>
    .analytics-chart-card {
        border: 0;
        border-radius: 16px;
    }

    .analytics-chart-bar {
        min-width: 2%;
        transition: width 0.2s ease;
    }

    .analytics-progress {
        height: 12px;
        border-radius: 999px;
    }

    .analytics-mini-label {
        max-width: 68%;
    }

    .analytics-day-chart-scroll {
        max-width: 100%;
        overflow-x: auto;
        overscroll-behavior-inline: contain;
        scrollbar-width: thin;
    }

    .analytics-day-chart-track {
        min-height: 180px;
    }

    .analytics-day-chart-item {
        flex: 1 0 64px;
        min-width: 64px;
    }

    .analytics-insight {
        border: 1px solid rgba(13, 110, 253, 0.18);
        border-radius: 12px;
        background: #f5f9ff;
    }
</style>

<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="mb-1">Analytics Dashboard</h1>
            <p class="text-muted mb-0">Behavioral, safety, boarding, and waiting-request reports for your barangay only.</p>
        </div>

        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
            Back to Dashboard
        </a>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-1">Operational Analytics Filter</h2>
                    <p class="text-muted mb-1">Showing analytics for: <strong>{{ $analyticsRangeLabel }}</strong></p>
                    <p class="text-muted small mb-0">Applies to charts and latest overspeed incidents only. System overview cards remain all-time totals.</p>
                </div>
                <a href="{{ route('admin.analytics.index') }}" class="btn btn-outline-secondary rounded-pill align-self-start align-self-lg-center px-4">
                    Reset
                </a>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="GET" action="{{ route('admin.analytics.index') }}" class="row g-3 align-items-end">
                <input type="hidden" name="feedback_range" value="{{ $feedbackRange }}">

                <div class="col-md-4 col-lg-3">
                    <label for="analytics_range" class="form-label">Date Range</label>
                    <select name="analytics_range" id="analytics_range" class="form-select">
                        <option value="today" {{ $analyticsRange === 'today' ? 'selected' : '' }}>Today</option>
                        <option value="this_week" {{ $analyticsRange === 'this_week' ? 'selected' : '' }}>This Week</option>
                        <option value="this_month" {{ $analyticsRange === 'this_month' ? 'selected' : '' }}>This Month</option>
                        <option value="custom" {{ $analyticsRange === 'custom' ? 'selected' : '' }}>Custom Range</option>
                    </select>
                </div>

                <div class="col-md-4 col-lg-3">
                    <label for="start_date" class="form-label">Start Date</label>
                    <input
                        type="date"
                        name="start_date"
                        id="start_date"
                        class="form-control"
                        value="{{ old('start_date', $analyticsStartInput) }}"
                    >
                </div>

                <div class="col-md-4 col-lg-3">
                    <label for="end_date" class="form-label">End Date</label>
                    <input
                        type="date"
                        name="end_date"
                        id="end_date"
                        class="form-control"
                        value="{{ old('end_date', $analyticsEndInput) }}"
                    >
                </div>

                <div class="col-lg-3">
                    <button type="submit" class="btn btn-success rounded-pill px-4 w-100">
                        Apply Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="mb-3">
        <h2 class="h4 fw-bold mb-1">System Overview</h2>
        <p class="text-muted mb-0">All-time barangay totals for quick context.</p>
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

    <div class="row g-4 mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="text-muted small">Overspeed Events</div>
                    <div class="display-6 fw-bold">{{ $overspeedEventCount }}</div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="text-muted small">Overspeed Events Today</div>
                    <div class="display-6 fw-bold">{{ $overspeedEventTodayCount }}</div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="text-muted small">Drivers With Overspeed</div>
                    <div class="display-6 fw-bold">{{ $overspeedDriverCount }}</div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="text-muted small">Buses With Overspeed</div>
                    <div class="display-6 fw-bold">{{ $overspeedBusCount }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-2 mb-3">
        <div>
            <h2 class="h4 fw-bold mb-1">Operational Analytics</h2>
            <p class="text-muted mb-0">Filtered by the selected date range.</p>
        </div>
        <span class="badge bg-success-subtle text-success border border-success-subtle align-self-start align-self-lg-center">
            MySQL source of truth
        </span>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-6">
            <div class="card analytics-chart-card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Overspeed Events by Day</h3>
                            <p class="text-muted small mb-0">Daily overspeed count for the selected date range.</p>
                        </div>
                        <span class="badge bg-light text-dark border">Safety</span>
                    </div>

                    <div class="analytics-day-chart-scroll pb-2">
                        <div class="analytics-day-chart-track d-flex align-items-end gap-3">
                            @foreach ($overspeedByDayChart as $item)
                                @php
                                    $barHeight = $item['total'] > 0 ? max(10, round(($item['total'] / $maxOverspeedByDay) * 150)) : 4;
                                @endphp
                                <div class="analytics-day-chart-item text-center">
                                    <div class="d-flex align-items-end justify-content-center mb-2" style="height: 150px;">
                                        <div class="bg-success rounded-top w-75" style="height: {{ $barHeight }}px;"></div>
                                    </div>
                                    <div class="fw-bold">{{ $item['total'] }}</div>
                                    <div class="text-muted small">{{ $item['label'] }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <p class="d-xl-none text-muted small mb-0 mt-2">Swipe horizontally to view more dates.</p>

                    <div class="analytics-insight p-3 mt-4">
                        <div class="fw-semibold small text-primary mb-1">System Insight</div>
                        <p class="small mb-0 text-muted">{{ $overspeedByDayInsight }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card analytics-chart-card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Overspeed Events by Driver</h3>
                            <p class="text-muted small mb-0">Top drivers with recorded overspeed incidents.</p>
                        </div>
                        <span class="badge bg-light text-dark border">Compliance</span>
                    </div>

                    @if ($overspeedByDriverChart->isEmpty())
                        <p class="text-muted mb-0">No overspeed driver data available yet.</p>
                    @else
                        <div class="d-grid gap-3">
                            @foreach ($overspeedByDriverChart as $item)
                                @php
                                    $barWidth = max(4, round(($item['total'] / $maxOverspeedByDriver) * 100));
                                @endphp
                                <div>
                                    <div class="d-flex justify-content-between gap-3 mb-1">
                                        <span class="fw-semibold text-truncate analytics-mini-label">{{ $item['label'] }}</span>
                                        <span class="text-muted small">{{ $item['total'] }} events</span>
                                    </div>
                                    <div class="progress analytics-progress">
                                        <div class="progress-bar bg-success analytics-chart-bar" style="width: {{ $barWidth }}%;"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="analytics-insight p-3 mt-4">
                        <div class="fw-semibold small text-primary mb-1">System Insight</div>
                        <p class="small mb-0 text-muted">{{ $overspeedByDriverInsight }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card analytics-chart-card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Wait Request Status Breakdown</h3>
                            <p class="text-muted small mb-0">Driver responses and completed waiting states.</p>
                        </div>
                        <span class="badge bg-light text-dark border">Requests</span>
                    </div>

                    <div class="d-grid gap-3">
                        @foreach ($waitRequestStatusChart as $item)
                            @php
                                $barWidth = $item['total'] > 0 ? max(4, round(($item['total'] / $maxWaitRequestStatus) * 100)) : 0;
                            @endphp
                            <div>
                                <div class="d-flex justify-content-between gap-3 mb-1">
                                    <span class="fw-semibold">{{ $item['label'] }}</span>
                                    <span class="text-muted small">{{ $item['total'] }}</span>
                                </div>
                                <div class="progress analytics-progress">
                                    <div class="progress-bar {{ $item['class'] }} analytics-chart-bar" style="width: {{ $barWidth }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="analytics-insight p-3 mt-4">
                        <div class="fw-semibold small text-primary mb-1">System Insight</div>
                        <p class="small mb-0 text-muted">{{ $waitRequestInsight }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card analytics-chart-card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Boarding Count by Pickup Point</h3>
                            <p class="text-muted small mb-0">Top pickup points based on boarding records.</p>
                        </div>
                        <span class="badge bg-light text-dark border">Boarding</span>
                    </div>

                    @if ($boardingByPickupPointChart->isEmpty())
                        <p class="text-muted mb-0">No pickup point boarding data available yet.</p>
                    @else
                        <div class="d-grid gap-3">
                            @foreach ($boardingByPickupPointChart as $item)
                                @php
                                    $barWidth = max(4, round(($item['total'] / $maxBoardingByPickupPoint) * 100));
                                @endphp
                                <div>
                                    <div class="d-flex justify-content-between gap-3 mb-1">
                                        <span class="fw-semibold text-truncate analytics-mini-label">{{ $item['label'] }}</span>
                                        <span class="text-muted small">{{ $item['total'] }} boarded</span>
                                    </div>
                                    <div class="progress analytics-progress">
                                        <div class="progress-bar bg-success analytics-chart-bar" style="width: {{ $barWidth }}%;"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="analytics-insight p-3 mt-4">
                        <div class="fw-semibold small text-primary mb-1">System Insight</div>
                        <p class="small mb-0 text-muted">{{ $boardingPickupPointInsight }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-2 mb-3">
        <div>
            <h2 class="h4 fw-bold mb-1">Route and Trip Analytics</h2>
            <p class="text-muted mb-0">Route-level usage based on existing trip and boarding records.</p>
        </div>
        <span class="badge bg-light text-dark border align-self-start align-self-lg-center">
            Existing route data only
        </span>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-6">
            <div class="card analytics-chart-card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Trip Usage by Route</h3>
                            <p class="text-muted small mb-0">All recorded trips grouped by assigned route.</p>
                        </div>
                        <span class="badge bg-light text-dark border">Trips</span>
                    </div>

                    @if ($tripUsageByRouteChart->isEmpty())
                        <p class="text-muted mb-0">No data available yet.</p>
                    @else
                        <div class="d-grid gap-3">
                            @foreach ($tripUsageByRouteChart as $item)
                                @php
                                    $barWidth = max(4, round(($item['total'] / $maxTripUsageByRoute) * 100));
                                @endphp
                                <div>
                                    <div class="d-flex justify-content-between gap-3 mb-1">
                                        <span class="fw-semibold text-truncate analytics-mini-label">{{ $item['label'] }}</span>
                                        <span class="text-muted small">{{ $item['total'] }} trips</span>
                                    </div>
                                    <div class="progress analytics-progress">
                                        <div class="progress-bar bg-success analytics-chart-bar" style="width: {{ $barWidth }}%;"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="analytics-insight p-3 mt-4">
                        <div class="fw-semibold small text-primary mb-1">System Insight</div>
                        <p class="small mb-0 text-muted">{{ $tripUsageRouteInsight }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card analytics-chart-card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Boarding Count by Route</h3>
                            <p class="text-muted small mb-0">Boarding records grouped by route.</p>
                        </div>
                        <span class="badge bg-light text-dark border">Boarding</span>
                    </div>

                    @if ($boardingByRouteChart->isEmpty())
                        <p class="text-muted mb-0">No data available yet.</p>
                    @else
                        <div class="d-grid gap-3">
                            @foreach ($boardingByRouteChart as $item)
                                @php
                                    $barWidth = max(4, round(($item['total'] / $maxBoardingByRoute) * 100));
                                @endphp
                                <div>
                                    <div class="d-flex justify-content-between gap-3 mb-1">
                                        <span class="fw-semibold text-truncate analytics-mini-label">{{ $item['label'] }}</span>
                                        <span class="text-muted small">{{ $item['total'] }} boarded</span>
                                    </div>
                                    <div class="progress analytics-progress">
                                        <div class="progress-bar bg-success analytics-chart-bar" style="width: {{ $barWidth }}%;"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="analytics-insight p-3 mt-4">
                        <div class="fw-semibold small text-primary mb-1">System Insight</div>
                        <p class="small mb-0 text-muted">{{ $boardingRouteInsight }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-2 mb-3">
        <div>
            <h2 class="h4 fw-bold mb-1">Missed Boarding Incidents</h2>
            <p class="text-muted mb-0">Confirmed after ended trips using wait requests, pickup presence, and boarding logs.</p>
        </div>
        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle align-self-start align-self-lg-center">
            Ended trips only
        </span>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-4 col-md-6">
            <div class="card analytics-chart-card shadow-sm h-100 bg-danger-subtle border border-danger-subtle">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                            <div class="text-uppercase text-danger-emphasis fw-semibold small">Confirmed Missed Boardings</div>
                            <span class="badge bg-white text-danger-emphasis border border-danger-subtle">Wait requests</span>
                        </div>
                        <div class="display-5 fw-bold text-danger-emphasis mb-2">{{ $missedBoardingIncidentCount }}</div>
                    </div>
                    <p class="text-danger-emphasis small mb-0">
                        Wait requests with no matching boarding log after the trip ended.
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6">
            <div class="card analytics-chart-card shadow-sm h-100 bg-info-subtle border border-info-subtle">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                            <div class="text-uppercase text-info-emphasis fw-semibold small">Unboarded Pickup Presence</div>
                            <span class="badge bg-white text-info-emphasis border border-info-subtle">I'm Here</span>
                        </div>
                        <div class="display-5 fw-bold text-info-emphasis mb-2">{{ $unboardedPickupPresenceCount }}</div>
                    </div>
                    <p class="text-info-emphasis small mb-0">
                        I'm Here records with no matching boarding log after the trip ended.
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-12">
            <div class="card analytics-chart-card shadow-sm h-100 bg-warning-subtle border border-warning-subtle">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                            <div class="text-uppercase text-warning-emphasis fw-semibold small">Declined Wait Requests</div>
                            <span class="badge bg-white text-warning-emphasis border border-warning-subtle">Cannot wait</span>
                        </div>
                        <div class="display-5 fw-bold text-warning-emphasis mb-2">{{ $declinedWaitRequestCount }}</div>
                    </div>
                    <p class="text-warning-emphasis small mb-0">
                        Driver cannot-wait responses, counted separately from missed boarding.
                    </p>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="analytics-insight p-3">
                <div class="fw-semibold small text-primary mb-1">System Insight</div>
                <p class="small mb-0 text-muted">{{ $missedBoardingInsight }}</p>
            </div>
        </div>

        <div class="col-12">
            <div class="card analytics-chart-card shadow-sm h-100">
                <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
                        <div>
                            <h3 class="h6 fw-bold mb-1">Latest Missed and Unboarded Records</h3>
                            <div class="text-muted small">Missed boarding uses wait requests only; pickup presence without boarding is listed separately.</div>
                        </div>
                        <span class="badge bg-light text-dark border align-self-start align-self-lg-center">
                            Filtered range
                        </span>
                    </div>
                </div>
                <div class="card-body p-4">
                    @if ($latestMissedBoardingIncidents->isEmpty())
                        <div class="border rounded-3 bg-light p-4 text-center text-muted">
                            No missed boarding incidents in selected range.
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Student</th>
                                        <th>Reason</th>
                                        <th>Bus</th>
                                        <th>Pickup Point</th>
                                        <th>Incident Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($latestMissedBoardingIncidents as $incident)
                                        <tr>
                                            <td>{{ $incident->student?->full_name ?? '—' }}</td>
                                            <td>
                                                @if ($incident->driver_response === 'cannot_wait')
                                                    <span class="badge bg-warning text-dark">Declined wait request</span>
                                                @elseif ($incident->action_type === 'im_here')
                                                    <span class="badge bg-info text-dark">Unboarded pickup presence</span>
                                                @else
                                                    <span class="badge bg-danger">Missed boarding</span>
                                                @endif
                                            </td>
                                            <td>{{ $incident->bus?->bus_name ?? 'N/A' }}</td>
                                            <td>{{ $incident->pickupPoint?->pickup_point_name ?? 'N/A' }}</td>
                                            <td>{{ $incident->missed_boarding_time?->format('Y-m-d h:i A') ?? 'N/A' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-2 mb-3">
        <div>
            <h2 class="h4 fw-bold mb-1">Driver Compliance Score</h2>
            <p class="text-muted mb-0">Initial score based on completed trips and overspeed events in the selected date range.</p>
        </div>
        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle align-self-start align-self-lg-center">
            Overspeed-Based Score
        </span>
    </div>

    <div class="card analytics-chart-card shadow-sm mb-4">
        <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
                <div>
                    <h3 class="h6 fw-bold mb-1">Driver Safety Compliance</h3>
                    <div class="text-muted small">Derived from available system data: completed trips and overspeed events.</div>
                </div>
                <span class="badge bg-light text-dark border align-self-start align-self-lg-center">
                    Filtered range
                </span>
            </div>
        </div>
        <div class="card-body p-4">
            @if ($driverComplianceRows->isEmpty())
                <div class="border rounded-3 bg-light p-4 text-center text-muted">
                    No driver records available yet.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Driver</th>
                                <th class="text-center">Completed Trips</th>
                                <th class="text-center">Overspeed Events</th>
                                <th class="text-center" style="min-width: 190px;">Compliance Score</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($driverComplianceRows as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row['driver_name'] }}</td>
                                    <td class="text-center">{{ $row['completed_trips'] }}</td>
                                    <td class="text-center">{{ $row['overspeed_events'] }}</td>
                                    <td class="text-center">
                                        @if ($row['score'] === null)
                                            <span class="text-muted">—</span>
                                        @else
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="progress analytics-progress flex-grow-1">
                                                    <div class="progress-bar {{ $row['progress_class'] }}" style="width: {{ $row['score'] }}%;"></div>
                                                </div>
                                                <span class="fw-semibold">{{ $row['score'] }}%</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge {{ $row['status_class'] }}">{{ $row['status'] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="analytics-insight p-3 mt-4">
                <div class="fw-semibold small text-primary mb-1">System Insight</div>
                <p class="small mb-0 text-muted">{{ $driverComplianceInsight }}</p>
            </div>
        </div>
    </div>

    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-2 mb-3">
        <div>
            <h2 class="h4 fw-bold mb-1">Bus Utilization</h2>
            <p class="text-muted mb-0">Trips and boarding counts per bus in the selected date range.</p>
        </div>
        <span class="badge bg-light text-dark border align-self-start align-self-lg-center">
            Trips + boarding logs
        </span>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <div class="card analytics-chart-card shadow-sm h-100">
                <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
                        <div>
                            <h3 class="h6 fw-bold mb-1">Bus Activity Summary</h3>
                            <div class="text-muted small">Safe version: raw trip and boarding counts only.</div>
                        </div>
                        <span class="badge bg-light text-dark border align-self-start align-self-lg-center">
                            Filtered range
                        </span>
                    </div>
                </div>
                <div class="card-body p-4">
                    @if ($busUtilizationRows->isEmpty())
                        <div class="border rounded-3 bg-light p-4 text-center text-muted">
                            No bus records available yet.
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Bus</th>
                                        <th class="text-center">Total Trips</th>
                                        <th class="text-center">Completed</th>
                                        <th class="text-center">Active</th>
                                        <th class="text-center">Boardings</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($busUtilizationRows as $row)
                                        <tr>
                                            <td class="fw-semibold">{{ $row['bus_name'] }}</td>
                                            <td class="text-center">{{ $row['total_trips'] }}</td>
                                            <td class="text-center">{{ $row['completed_trips'] }}</td>
                                            <td class="text-center">{{ $row['active_trips'] }}</td>
                                            <td class="text-center">{{ $row['boarding_count'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <div class="analytics-insight p-3 mt-4">
                        <div class="fw-semibold small text-primary mb-1">System Insight</div>
                        <p class="small mb-0 text-muted">{{ $busUtilizationInsight }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card analytics-chart-card shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
                        <div>
                            <h3 class="h5 fw-bold mb-1">QR vs Non-QR Boarding</h3>
                            <p class="text-muted small mb-0">Boarding records grouped by QR-token use or fallback source.</p>
                        </div>
                        <span class="badge bg-light text-dark border">Total: {{ $totalFilteredBoardingCount }}</span>
                    </div>

                    @if ($totalFilteredBoardingCount === 0)
                        <div class="border rounded-3 bg-light p-4 text-center text-muted">
                            No boarding records in selected range.
                        </div>
                    @else
                        <div class="d-grid gap-3">
                            @foreach ($boardingSourceBreakdown as $item)
                                @php
                                    $barWidth = $item['total'] > 0 ? max(4, round(($item['total'] / $maxBoardingSourceCount) * 100)) : 0;
                                @endphp
                                <div>
                                    <div class="d-flex justify-content-between gap-3 mb-1">
                                        <span class="fw-semibold">{{ $item['label'] }}</span>
                                        <span class="text-muted small">{{ $item['total'] }}</span>
                                    </div>
                                    <div class="progress analytics-progress">
                                        <div class="progress-bar {{ $item['class'] }} analytics-chart-bar" style="width: {{ $barWidth }}%;"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="analytics-insight p-3 mt-4">
                        <div class="fw-semibold small text-primary mb-1">System Insight</div>
                        <p class="small mb-0 text-muted">{{ $boardingSourceInsight }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
            <div>
                <strong>Latest Overspeed Incidents</strong>
                <div class="text-muted small">Most recent overspeed detections for the selected date range.</div>
            </div>
            <a href="{{ route('admin.overspeed.index') }}" class="btn btn-outline-primary btn-sm">
                Open Overspeed Monitoring
            </a>
        </div>
        <div class="card-body">
            @if ($latestOverspeedEvents->isEmpty())
                <p class="mb-0 text-muted">No overspeed incidents found yet.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Detected At</th>
                                <th>Driver</th>
                                <th>Bus</th>
                                <th>Detected Speed</th>
                                <th>Speed Limit</th>
                                <th>Location</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($latestOverspeedEvents as $event)
                                <tr>
                                    <td>{{ $event->detected_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                                    <td>{{ $event->driver?->full_name ?? '—' }}</td>
                                    <td>{{ $event->bus?->bus_name ?? '—' }}</td>
                                    <td>{{ number_format((float) $event->detected_speed_kmh, 2) }} km/h</td>
                                    <td>{{ number_format((float) $event->speed_limit_kmh, 2) }} km/h</td>
                                    <td>
                                        @if (!is_null($event->latitude) && !is_null($event->longitude))
                                            <div class="small">
                                                {{ $event->latitude }}, {{ $event->longitude }}
                                            </div>
                                            <a
                                                href="https://www.google.com/maps?q={{ $event->latitude }},{{ $event->longitude }}"
                                                target="_blank"
                                                rel="noopener"
                                                class="small"
                                            >
                                                View Map
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
            <div>
                <strong>Student Feedback Summary</strong>
                <div class="text-muted small">Quick counts for the selected feedback time range.</div>
            </div>
            <span class="badge bg-light text-dark border align-self-start align-self-lg-center">
                Range: {{ $feedbackRangeLabel }}
            </span>
        </div>

        <div class="card-body p-4">
            <form method="GET" action="{{ route('admin.analytics.index') }}" class="row g-3 align-items-end mb-4">
                <input type="hidden" name="analytics_range" value="{{ $analyticsRange }}">
                <input type="hidden" name="start_date" value="{{ $analyticsStartInput }}">
                <input type="hidden" name="end_date" value="{{ $analyticsEndInput }}">

                <div class="col-md-4 col-lg-3">
                    <label for="feedback_range" class="form-label">Feedback Range</label>
                    <select name="feedback_range" id="feedback_range" class="form-select">
                        <option value="today" {{ $feedbackRange === 'today' ? 'selected' : '' }}>Today</option>
                        <option value="this_week" {{ $feedbackRange === 'this_week' ? 'selected' : '' }}>This Week</option>
                        <option value="this_month" {{ $feedbackRange === 'this_month' ? 'selected' : '' }}>This Month</option>
                    </select>
                </div>

                <div class="col-md-3 col-lg-2">
                    <button type="submit" class="btn btn-primary w-100">Apply</button>
                </div>
            </form>

                        <div class="row g-3">
                <div class="col-lg-4">
                    <div class="border rounded p-3 bg-white h-100">
                        <div class="text-muted small">Total Feedback Submitted</div>
                        <div class="display-6 fw-bold">{{ $feedbackSubmittedCount }}</div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="border rounded p-3 bg-white h-100">
                        <div class="text-muted small mb-3">Feedback by Category</div>

                        <div class="row g-3">
                            <div class="col-sm-6 col-lg-4">
                                <div class="border rounded p-2 h-100">
                                    <div class="text-muted small">Bus Delay</div>
                                    <div class="h4 fw-bold mb-0">{{ $feedbackBusDelayCount }}</div>
                                </div>
                            </div>

                            <div class="col-sm-6 col-lg-4">
                                <div class="border rounded p-2 h-100">
                                    <div class="text-muted small">Driver Behavior</div>
                                    <div class="h4 fw-bold mb-0">{{ $feedbackDriverBehaviorCount }}</div>
                                </div>
                            </div>

                            <div class="col-sm-6 col-lg-4">
                                <div class="border rounded p-2 h-100">
                                    <div class="text-muted small">Safety Concern</div>
                                    <div class="h4 fw-bold mb-0">{{ $feedbackSafetyConcernCount }}</div>
                                </div>
                            </div>

                            <div class="col-sm-6 col-lg-4">
                                <div class="border rounded p-2 h-100">
                                    <div class="text-muted small">Service Suggestion</div>
                                    <div class="h4 fw-bold mb-0">{{ $feedbackServiceSuggestionCount }}</div>
                                </div>
                            </div>

                            <div class="col-sm-6 col-lg-4">
                                <div class="border rounded p-2 h-100">
                                    <div class="text-muted small">Other</div>
                                    <div class="h4 fw-bold mb-0">{{ $feedbackOtherCount }}</div>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="text-muted small mb-3">Feedback by Status</div>

                        <div class="row g-3">
                            <div class="col-sm-6 col-lg-3">
                                <div class="border rounded p-2 h-100">
                                    <div class="text-muted small">Submitted</div>
                                    <div class="h4 fw-bold mb-0">{{ $feedbackSubmittedStatusCount }}</div>
                                </div>
                            </div>

                            <div class="col-sm-6 col-lg-3">
                                <div class="border rounded p-2 h-100">
                                    <div class="text-muted small">In Progress</div>
                                    <div class="h4 fw-bold mb-0">{{ $feedbackInProgressStatusCount }}</div>
                                </div>
                            </div>

                            <div class="col-sm-6 col-lg-3">
                                <div class="border rounded p-2 h-100">
                                    <div class="text-muted small">Resolved</div>
                                    <div class="h4 fw-bold mb-0">{{ $feedbackResolvedStatusCount }}</div>
                                </div>
                            </div>

                            <div class="col-sm-6 col-lg-3">
                                <div class="border rounded p-2 h-100">
                                    <div class="text-muted small">Dismissed</div>
                                    <div class="h4 fw-bold mb-0">{{ $feedbackDismissedStatusCount }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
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
                                <th>Activity</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($latestAuditLogs as $log)
                                <tr>
                                    <td>{{ $log->logged_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                                    <td>
                                        <span class="badge bg-dark">
                                            {{ $log->action_type_label }}
                                        </span>
                                    </td>
                                    <td>{{ $log->student?->full_name ?? '—' }}</td>
                                    <td>{{ $log->driver?->full_name ?? '—' }}</td>
                                    <td>{{ $log->bus?->bus_name ?? '—' }}</td>
                                    <td>{{ $log->pickupPoint?->pickup_point_name ?? '—' }}</td>
                                    <td>{{ $log->human_readable_description }}</td>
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
