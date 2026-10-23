@foreach(['outbound' => 'Morning Trip', 'return' => 'Afternoon Trip'] as $direction => $periodLabel)
    @if(($filters['trip_direction'] ?? 'both') === 'both' || ($filters['trip_direction'] ?? 'both') === $direction)
        @php
            $periodTrips = $trips->where('trip_direction', $direction);
            $periodBoardings = (int) $periodTrips->sum('boarding_logs_count');
            $periodRequestCount = (int) $periodTrips->sum(fn ($trip) => $waitingStates->get($trip->id, collect())->where('action_type', 'wait_request')->count());
            $periodAuditCount = (int) $periodTrips->sum(fn ($trip) => $auditLogs->get($trip->id, collect())->count());
            $periodClass = $direction === 'outbound' ? 'morning' : 'afternoon';
        @endphp
        <section class="trip-period-section trip-period--{{ $periodClass }} mb-4" aria-labelledby="period-heading-{{ $headingKey ?? '' }}{{ $direction }}">
            <header class="trip-period-heading">
                <div>
                    <h2 id="period-heading-{{ $headingKey ?? '' }}{{ $direction }}" class="h5 fw-bold mb-1">{{ $periodLabel }}</h2>
                    <p class="small text-muted mb-0">{{ $direction === 'outbound' ? 'Outbound service' : 'Afternoon return service' }}</p>
                </div>
                <div class="trip-period-counts" aria-label="{{ $periodLabel }} summary">
                    <span class="trip-period-count">{{ $periodTrips->count() }} {{ $periodTrips->count() === 1 ? 'Trip' : 'Trips' }}</span>
                    <span class="trip-period-count">{{ $periodBoardings }} {{ $periodBoardings === 1 ? 'boarding' : 'boardings' }}</span>
                    <span class="trip-period-count">{{ $periodRequestCount }} {{ $periodRequestCount === 1 ? 'Wait Request' : 'Wait Requests' }}</span>
                    <span class="trip-period-count">{{ $periodAuditCount }} {{ $periodAuditCount === 1 ? 'activity log' : 'activity logs' }}</span>
                </div>
            </header>

            <div class="trip-period-body">
                @if($periodTrips->isEmpty())
                    <div class="trip-history-empty">No {{ strtolower($periodLabel) }} recorded for this date and filter.</div>
                @else
                    <div class="d-grid gap-3">
                        @foreach($periodTrips as $trip)
                            @php
                                $tripWaitStates = $waitingStates->get($trip->id, collect());
                                $tripAuditLogs = $auditLogs->get($trip->id, collect());
                                $durationMinutes = $trip->started_at && $trip->ended_at && !$trip->ended_at->isBefore($trip->started_at)
                                    ? (int) floor($trip->started_at->floatDiffInMinutes($trip->ended_at))
                                    : null;
                            @endphp
                            <article class="daily-trip-card">
                                <div class="daily-trip-card-heading">
                                    <div>
                                        <h3 class="h6 fw-bold mb-1">Trip #{{ $trip->id }}</h3>
                                        <div class="small text-muted">{{ $trip->bus?->bus_name ?? 'Bus unavailable' }} | {{ $trip->driver?->user?->display_name ?? $trip->driver?->full_name ?? 'Driver unavailable' }} | {{ $trip->route?->route_name ?? 'Route unavailable' }}</div>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <span class="trip-history-status {{ $trip->ended_at ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}">{{ $trip->ended_at ? 'Completed' : 'Active' }}</span>
                                        <a class="btn btn-sm btn-outline-success" href="{{ route('admin.trip-history.show', $trip->id) }}">Individual Trip Details</a>
                                    </div>
                                </div>

                                <div class="daily-trip-facts">
                                    <div class="daily-trip-fact"><span class="trip-history-fact-label">Started</span><strong>{{ $trip->started_at?->format('g:i A') ?? 'Not recorded' }}</strong></div>
                                    <div class="daily-trip-fact"><span class="trip-history-fact-label">Ended</span><strong>{{ $trip->ended_at?->format('g:i A') ?? 'Ongoing' }}</strong></div>
                                    <div class="daily-trip-fact"><span class="trip-history-fact-label">Duration</span><strong>{{ $durationMinutes === null ? ($trip->ended_at ? 'Needs review' : 'Ongoing') : $durationMinutes.' '.($durationMinutes === 1 ? 'minute' : 'minutes') }}</strong></div>
                                    <div class="daily-trip-fact"><span class="trip-history-fact-label">Students Boarded</span><strong>{{ $trip->boarding_logs_count }}</strong></div>
                                </div>

                                <section class="trip-history-record-section">
                                    <h4 class="trip-history-record-title">Students Who Boarded <span class="badge text-bg-success">{{ $trip->boarding_logs_count }}</span></h4>
                                    @if($trip->boardingLogs->isEmpty())
                                        <div class="trip-history-empty">No boarding records are linked to this Trip.</div>
                                    @else
                                        <div class="trip-history-table-wrap"><table class="trip-history-table table align-middle"><thead><tr><th>Student</th><th>Pickup Point</th><th>Boarding Time</th><th>Method</th><th>Status</th></tr></thead><tbody>
                                            @foreach($trip->boardingLogs as $log)
                                                <tr><td data-label="Student">{{ $log->student?->full_name ?? 'Student unavailable' }}</td><td data-label="Pickup Point">{{ $log->pickupPoint?->pickup_point_name ?? 'Not recorded' }}</td><td data-label="Boarding Time">{{ $log->boarded_at?->format('g:i:s A') ?? 'Not recorded' }}</td><td data-label="Method">{{ $log->scan_source_label }}</td><td data-label="Status">{{ ucfirst($log->boarding_status) }}</td></tr>
                                            @endforeach
                                        </tbody></table></div>
                                    @endif
                                </section>

                                <section class="trip-history-record-section">
                                    <h4 class="trip-history-record-title">Wait Requests and Pickup Updates <span class="badge text-bg-primary">{{ $tripWaitStates->count() }}</span></h4>
                                    @if($tripWaitStates->isEmpty())
                                        <div class="trip-history-empty">No Wait Requests or pickup updates are linked to this Trip.</div>
                                    @else
                                        <div class="trip-history-table-wrap"><table class="trip-history-table table align-middle"><thead><tr><th>Student</th><th>Activity</th><th>Pickup Point</th><th>Requested</th><th>Driver Response</th><th>Response Time</th><th>Outcome</th></tr></thead><tbody>
                                            @foreach($tripWaitStates as $state)
                                                <tr><td data-label="Student">{{ $state->student?->full_name ?? 'Student unavailable' }}</td><td data-label="Activity">{{ $state->action_type === 'wait_request' ? 'Wait Request' : "I'm Here" }}</td><td data-label="Pickup Point">{{ $state->pickupPoint?->pickup_point_name ?? 'Not recorded' }}</td><td data-label="Requested">{{ $state->requested_at?->format('M d, g:i A') ?? 'Not recorded' }}</td><td data-label="Driver Response">{{ $state->driver_response ? \Illuminate\Support\Str::headline($state->driver_response) : 'No response recorded' }}</td><td data-label="Response Time">{{ $state->driver_responded_at?->format('M d, g:i A') ?? 'Not recorded' }}</td><td data-label="Outcome">{{ $state->lifecycle_status ? \Illuminate\Support\Str::headline($state->lifecycle_status) : ($state->is_active ? 'Active' : 'Closed') }}</td></tr>
                                            @endforeach
                                        </tbody></table></div>
                                    @endif
                                </section>

                                <section class="trip-history-record-section">
                                    <h4 class="trip-history-record-title">Trip Activity Logs <span class="badge text-bg-secondary">{{ $tripAuditLogs->count() }}</span></h4>
                                    @if($tripAuditLogs->isEmpty())
                                        <div class="trip-history-empty">No audit events are linked to this Trip.</div>
                                    @else
                                        <div class="trip-history-table-wrap"><table class="trip-history-table table align-middle"><thead><tr><th>Date</th><th>Time</th><th>Performed By</th><th>Action Taken</th></tr></thead><tbody>
                                            @foreach($tripAuditLogs as $log)
                                                <tr><td data-label="Date">{{ $log->logged_at?->format('M d, Y') ?? 'Not recorded' }}</td><td data-label="Time">{{ $log->logged_at?->format('g:i A') ?? 'Not recorded' }}</td><td data-label="Performed By"><span class="trip-history-actor">{{ $log->performed_by_label }}</span></td><td data-label="Action Taken"><span class="trip-history-action">{{ $log->action_taken_label }}</span></td></tr>
                                            @endforeach
                                        </tbody></table></div>
                                    @endif
                                </section>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif
@endforeach
