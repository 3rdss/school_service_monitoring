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

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
            <div>
                <strong>Latest Overspeed Incidents</strong>
                <div class="text-muted small">Most recent overspeed detections for your barangay.</div>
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
