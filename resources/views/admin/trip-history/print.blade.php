<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Trip Report - {{ $companyName }}</title>
    <style>
        :root {
            color-scheme: light;
            --report-green: #17653b;
            --report-soft: #edf5f0;
            --report-line: #cfd8d2;
            --report-ink: #17211b;
            --report-muted: #526158;
        }
        * { box-sizing: border-box; }
        body { margin: 0; color: var(--report-ink); background: #eef2ef; font: 13px/1.4 Arial, Helvetica, sans-serif; }
        .report-shell { width: min(1480px, calc(100% - 32px)); margin: 24px auto; padding: 28px; background: #fff; border: 1px solid var(--report-line); }
        .report-actions { display: flex; justify-content: flex-end; gap: 10px; margin-bottom: 20px; }
        .report-button { display: inline-flex; min-height: 42px; align-items: center; justify-content: center; padding: 9px 16px; border: 1px solid var(--report-green); border-radius: 8px; color: var(--report-green); background: #fff; font: inherit; font-weight: 700; text-decoration: none; cursor: pointer; }
        .report-button-primary { color: #fff; background: var(--report-green); }
        .report-button:focus-visible { outline: 3px solid rgba(23, 101, 59, .25); outline-offset: 2px; }
        .report-header { display: flex; justify-content: space-between; gap: 24px; padding-bottom: 18px; border-bottom: 3px solid var(--report-green); }
        .report-kicker { margin-bottom: 4px; color: var(--report-green); font-size: 11px; font-weight: 800; letter-spacing: .09em; text-transform: uppercase; }
        h1 { margin: 0 0 5px; font-size: 27px; line-height: 1.15; }
        h2, h3, h4, p { margin-top: 0; }
        .report-subtitle { margin: 0; color: var(--report-muted); }
        .report-generated { min-width: 240px; text-align: right; }
        .report-generated div + div { margin-top: 3px; }
        .report-section { margin-top: 22px; }
        .report-section-title { margin: 0 0 10px; color: var(--report-green); font-size: 16px; }
        .report-meta, .report-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
        .report-meta-item, .report-summary-item { min-width: 0; padding: 12px; border: 1px solid var(--report-line); border-radius: 7px; background: #fff; }
        .report-summary-item { border-left: 4px solid var(--report-green); background: var(--report-soft); }
        .report-label { display: block; margin-bottom: 4px; color: var(--report-muted); font-size: 10px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; }
        .report-value { font-weight: 700; overflow-wrap: anywhere; }
        .report-summary-total { font-size: 21px; font-weight: 800; }
        .report-day + .report-day { margin-top: 30px; padding-top: 22px; border-top: 2px solid var(--report-line); }
        .report-day-title { margin-bottom: 10px; font-size: 20px; }
        .report-period { margin-top: 22px; }
        .report-roster { margin-top: 18px; }
        .report-roster-description { margin: -3px 0 9px; color: var(--report-muted); }
        .report-boarding-table { table-layout: fixed; }
        .report-boarding-table--both th:nth-child(1) { width: 20%; }
        .report-boarding-table--both th:nth-child(2) { width: 13%; }
        .report-boarding-table--both th:nth-child(3) { width: 19%; }
        .report-boarding-table--both th:nth-child(4), .report-boarding-table--both th:nth-child(5) { width: 17%; }
        .report-boarding-table--both th:nth-child(6) { width: 14%; }
        .report-boarding-table--outbound th:nth-child(1), .report-boarding-table--return th:nth-child(1) { width: 24%; }
        .report-boarding-table--outbound th:nth-child(2), .report-boarding-table--return th:nth-child(2) { width: 14%; }
        .report-boarding-table--outbound th:nth-child(3), .report-boarding-table--return th:nth-child(3) { width: 23%; }
        .report-boarding-table--outbound th:nth-child(4), .report-boarding-table--return th:nth-child(4) { width: 39%; }
        .report-boarding-entry { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 3px 10px; margin: 2px 0; padding: 5px 7px; border: 1px solid var(--report-line); border-left: 3px solid var(--report-green); border-radius: 5px; background: #f8fbf9; }
        .report-boarding-entry--afternoon { border-left-color: #2c6a98; background: #f5f8fb; }
        .report-boarding-trip { font-weight: 700; }
        .report-boarding-time { color: var(--report-muted); white-space: nowrap; }
        .report-boarding-time-entry { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 7px; margin: 2px 0; padding: 4px 6px; border: 1px solid var(--report-line); border-radius: 5px; background: #f8fbf9; }
        .report-boarding-time-entry--afternoon { background: #f5f8fb; }
        .report-boarding-period { display: inline-block; padding: 2px 5px; border-radius: 999px; color: #17653b; background: #eaf3ed; font-size: 9px; font-weight: 700; }
        .report-boarding-period--afternoon { color: #245a82; background: #eaf1f7; }
        .report-activity-table th:nth-child(1) { width: 14%; }
        .report-activity-table th:nth-child(2) { width: 12%; }
        .report-activity-table th:nth-child(3) { width: 24%; }
        .report-actor { display: inline-block; padding: 3px 7px; border: 1px solid var(--report-line); border-radius: 999px; color: #35483c; background: #f8fbf9; }
        .report-action { font-weight: 700; }
        .report-pattern { display: inline-block; padding: 4px 9px; border: 1px solid var(--report-line); border-radius: 999px; font-size: 10px; font-weight: 700; white-space: nowrap; }
        .report-pattern-both, .report-pattern-morning { color: #17653b; background: var(--report-soft); }
        .report-pattern-afternoon { color: #245a82; background: #f1f6fa; }
        .report-period-heading { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: 6px 14px; margin-bottom: 10px; padding: 10px 12px; border: 1px solid #d4e2d9; border-left: 4px solid var(--report-green); border-radius: 7px; background: var(--report-soft); }
        .report-period--afternoon .report-period-heading { border-color: #d6e1ea; border-left-color: #2c6a98; background: #f1f6fa; }
        .report-period-heading h3 { margin: 0; color: var(--report-green); font-size: 15px; }
        .report-period--afternoon .report-period-heading h3 { color: #245a82; }
        .report-trip { margin: 12px 0; padding: 16px; border: 1px solid var(--report-line); border-radius: 7px; background: #fff; }
        .report-trip-heading { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: 5px 14px; margin-bottom: 4px; }
        .report-trip-heading h4 { margin: 0; font-size: 14px; }
        .report-trip-meta { margin-bottom: 12px; color: var(--report-muted); }
        .report-trip-facts { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin: 12px 0 16px; }
        .report-trip-fact { padding: 9px 10px; border: 1px solid var(--report-line); border-radius: 6px; background: #fbfcfb; }
        .report-record-section { margin-top: 16px; }
        .report-record-title { margin: 0 0 7px; font-size: 12px; }
        .report-empty { padding: 12px; border: 1px solid var(--report-line); border-radius: 6px; color: var(--report-muted); background: #f8faf9; }
        .report-table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { padding: 7px 6px; border: 1px solid var(--report-line); vertical-align: top; overflow-wrap: anywhere; }
        th { color: #fff; background: var(--report-green); font-size: 10px; letter-spacing: .03em; text-align: left; text-transform: uppercase; }
        tbody tr:nth-child(even) { background: #f6f8f7; }
        .report-footer { margin-top: 22px; padding-top: 12px; border-top: 1px solid var(--report-line); color: var(--report-muted); font-size: 10px; text-align: center; }

        @media (hover: hover) and (pointer: fine) {
            .report-button { transition: transform .16s ease, box-shadow .16s ease, color .16s ease, background-color .16s ease; }
            .report-button:hover { transform: translateY(-2px); box-shadow: 0 .45rem 1rem rgba(20, 70, 43, .12); }
            .report-button:not(.report-button-primary):hover { color: #fff; background: var(--report-green); }
            tbody tr { transition: background-color .16s ease; }
            tbody tr:hover { background: #eaf3ed; }
        }
        @media (max-width: 900px) {
            .report-shell { width: 100%; margin: 0; padding: 18px; border: 0; }
            .report-header { flex-direction: column; }
            .report-generated { text-align: left; }
            .report-meta, .report-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .report-trip-facts { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (prefers-reduced-motion: reduce) { .report-button, tbody tr { transition: none !important; } }
        @media print {
            @page { size: A4 landscape; margin: 10mm; }
            body { background: #fff; font-size: 9px; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .report-shell { width: 100%; margin: 0; padding: 0; border: 0; }
            .report-actions { display: none !important; }
            .report-button, tbody tr { transition: none !important; transform: none !important; box-shadow: none !important; }
            .report-header, .report-section-title, .report-day-title, .report-period-heading { break-after: avoid; }
            .report-trip { break-inside: auto; }
            .report-meta, .report-summary { grid-template-columns: repeat(4, minmax(0, 1fr)); }
            .report-trip-facts { grid-template-columns: repeat(4, minmax(0, 1fr)); }
            .report-table-wrap { overflow: visible; }
            thead { display: table-header-group; }
            tr { break-inside: avoid; }
            th, td { padding: 5px 4px; }
            a { color: inherit; text-decoration: none; }
        }
    </style>
</head>
<body>
    @php
        $dateCoverage = $date
            ? \Illuminate\Support\Carbon::parse($date)->format('M d, Y')
            : (($filters['date_from'] && $filters['date_to'])
                ? \Illuminate\Support\Carbon::parse($filters['date_from'])->format('M d, Y').' to '.\Illuminate\Support\Carbon::parse($filters['date_to'])->format('M d, Y')
                : (($filters['date_from'] || $filters['date_to'])
                    ? \Illuminate\Support\Carbon::parse($filters['date_from'] ?: $filters['date_to'])->format('M d, Y')
                    : 'All matching dates'));
        $periodCoverage = match ($filters['trip_direction']) {
            'outbound' => 'Morning only',
            'return' => 'Afternoon only',
            default => 'Morning and Afternoon',
        };
    @endphp
    <main class="report-shell">
        <div class="report-actions" aria-label="Report actions">
            <a href="{{ route('admin.trip-history.index', request()->only(['date_from', 'date_to', 'bus_id', 'driver_id', 'trip_direction'])) }}" class="report-button">Back to Trip Reports</a>
            <button type="button" class="report-button report-button-primary" onclick="window.print()">Print / Save as PDF</button>
        </div>

        <header class="report-header">
            <div>
                <div class="report-kicker">School Service Monitoring System</div>
                <h1>Daily Trip Report</h1>
                <p class="report-subtitle">{{ $periodCoverage }} service records for {{ $companyName }}.</p>
            </div>
            <div class="report-generated">
                <div><strong>Generated:</strong> {{ $generatedAt->format('M d, Y h:i A') }}</div>
                <div><strong>Generated by:</strong> {{ auth()->user()?->display_name ?? 'Company Administrator' }}</div>
                <div><strong>Role:</strong> Company Administrator</div>
            </div>
        </header>

        <section class="report-section" aria-labelledby="coverage-heading">
            <h2 id="coverage-heading" class="report-section-title">Report Coverage</h2>
            <div class="report-meta">
                <div class="report-meta-item"><span class="report-label">Company</span><span class="report-value">{{ $companyName }}</span></div>
                <div class="report-meta-item"><span class="report-label">Service Date</span><span class="report-value">{{ $dateCoverage }}</span></div>
                <div class="report-meta-item"><span class="report-label">Trip Period</span><span class="report-value">{{ $periodCoverage }}</span></div>
                <div class="report-meta-item"><span class="report-label">Bus / Driver</span><span class="report-value">{{ $selectedBusName }} / {{ $selectedDriverName }}</span></div>
            </div>
        </section>

        @if($dailyTrips->isEmpty())
            <section class="report-section"><div class="report-empty">No Trip reports matched the selected coverage.</div></section>
        @else
            @foreach($dailyTrips as $serviceDate => $trips)
                @php
                    $tripIds = $trips->pluck('id')->all();
                    $studentRows = $dailyBoardingSummaries->get($serviceDate, collect());
                    $dayWaiting = collect($waitingStates->all())->only($tripIds)->flatten(1);
                    $dayAuditLogs = collect($auditLogs->all())->only($tripIds)->flatten(1);
                    $totalWaitRequests = (int) $dayWaiting->where('action_type', 'wait_request')->count();
                    $totalBoardings = (int) $trips->sum('boarding_logs_count');
                @endphp
                <section class="report-section report-day" aria-labelledby="date-{{ $loop->index }}">
                    <h2 id="date-{{ $loop->index }}" class="report-day-title">{{ \Illuminate\Support\Carbon::parse($serviceDate)->format('F d, Y') }}</h2>
                    <div class="report-summary">
                        <div class="report-summary-item"><span class="report-label">Trips</span><span class="report-summary-total">{{ $trips->count() }}</span></div>
                        <div class="report-summary-item"><span class="report-label">Boarding Events</span><span class="report-summary-total">{{ $totalBoardings }}</span></div>
                        <div class="report-summary-item"><span class="report-label">Wait Requests</span><span class="report-summary-total">{{ $totalWaitRequests }}</span></div>
                        <div class="report-summary-item"><span class="report-label">Activity Logs</span><span class="report-summary-total">{{ $dayAuditLogs->count() }}</span></div>
                    </div>

                    <section class="report-roster" aria-labelledby="boarding-summary-{{ $loop->index }}">
                        <h3 id="boarding-summary-{{ $loop->index }}" class="report-section-title">Daily Student Boarding Summary ({{ $studentRows->count() }} unique {{ $studentRows->count() === 1 ? 'Student' : 'Students' }})</h3>
                        <p class="report-roster-description">One row per Student shows which trip period they boarded. Times and Trip numbers are listed for each boarding.</p>
                        @if($studentRows->isEmpty())
                            <div class="report-empty">No Students boarded with the selected filters.</div>
                        @else
                            <div class="report-table-wrap"><table class="report-boarding-table report-boarding-table--{{ $filters['trip_direction'] }}"><thead><tr>
                                <th scope="col">Student</th><th scope="col">Date</th><th scope="col">Time</th>
                                @if($filters['trip_direction'] !== 'return')<th scope="col">Morning Trip</th>@endif
                                @if($filters['trip_direction'] !== 'outbound')<th scope="col">Afternoon Trip</th>@endif
                                @if($filters['trip_direction'] === 'both')<th scope="col">Boarding Pattern</th>@endif
                            </tr></thead><tbody>
                                @foreach($studentRows as $studentRow)
                                    <tr>
                                        <td><strong>{{ $studentRow['student_name'] }}</strong></td>
                                        <td>{{ \Illuminate\Support\Carbon::parse($serviceDate)->format('M d, Y') }}</td>
                                        <td>@foreach($studentRow['times'] as $boardingTime)<div class="report-boarding-time-entry {{ $boardingTime['period'] === 'Afternoon' ? 'report-boarding-time-entry--afternoon' : '' }}"><span class="report-boarding-period {{ $boardingTime['period'] === 'Afternoon' ? 'report-boarding-period--afternoon' : '' }}">{{ $boardingTime['period'] }}</span><span class="report-boarding-time">{{ $boardingTime['time'] }}</span></div>@endforeach</td>
                                        @if($filters['trip_direction'] !== 'return')<td>@forelse($studentRow['morning'] as $boarding)<div class="report-boarding-entry"><span class="report-boarding-trip">Trip #{{ $boarding['trip_id'] }}</span></div>@empty<span class="muted">Not boarded</span>@endforelse</td>@endif
                                        @if($filters['trip_direction'] !== 'outbound')<td>@forelse($studentRow['afternoon'] as $boarding)<div class="report-boarding-entry report-boarding-entry--afternoon"><span class="report-boarding-trip">Trip #{{ $boarding['trip_id'] }}</span></div>@empty<span class="muted">Not boarded</span>@endforelse</td>@endif
                                        @if($filters['trip_direction'] === 'both')
                                            @php $patternClass = match ($studentRow['pattern']) { 'Both Trips' => 'report-pattern-both', 'Morning only' => 'report-pattern-morning', 'Afternoon only' => 'report-pattern-afternoon', default => '' }; @endphp
                                            <td><span class="report-pattern {{ $patternClass }}">{{ $studentRow['pattern'] }}</span></td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody></table></div>
                        @endif
                    </section>

                    @foreach(['outbound' => 'Morning Trip', 'return' => 'Afternoon Trip'] as $direction => $periodLabel)
                        @if($filters['trip_direction'] === 'both' || $filters['trip_direction'] === $direction)
                            @php
                                $periodTrips = $trips->where('trip_direction', $direction);
                                $periodBoardings = (int) $periodTrips->sum('boarding_logs_count');
                                $periodWaits = (int) $periodTrips->sum(fn ($trip) => $waitingStates->get($trip->id, collect())->where('action_type', 'wait_request')->count());
                                $periodLogs = (int) $periodTrips->sum(fn ($trip) => $auditLogs->get($trip->id, collect())->count());
                                $periodClass = $direction === 'outbound' ? 'morning' : 'afternoon';
                            @endphp
                            <section class="report-period report-period--{{ $periodClass }}">
                                <div class="report-period-heading">
                                    <h3>{{ $periodLabel }}</h3>
                                    <span>{{ $periodTrips->count() }} {{ $periodTrips->count() === 1 ? 'Trip' : 'Trips' }} | {{ $periodBoardings }} boardings | {{ $periodWaits }} Wait Requests | {{ $periodLogs }} activity logs</span>
                                </div>
                                @forelse($periodTrips as $trip)
                                    @php
                                        $tripWaitStates = $waitingStates->get($trip->id, collect());
                                        $tripAuditLogs = $auditLogs->get($trip->id, collect());
                                        $durationMinutes = $trip->started_at && $trip->ended_at && !$trip->ended_at->isBefore($trip->started_at)
                                            ? (int) floor($trip->started_at->floatDiffInMinutes($trip->ended_at))
                                            : null;
                                    @endphp
                                    <article class="report-trip">
                                        <div class="report-trip-heading">
                                            <h4>{{ $periodLabel }} - Trip #{{ $trip->id }}</h4>
                                            <strong>{{ $trip->ended_at ? 'Completed' : 'Active' }}</strong>
                                        </div>
                                        <div class="report-trip-meta">{{ $trip->bus?->bus_name ?? 'Bus unavailable' }} | {{ $trip->driver?->user?->display_name ?? $trip->driver?->full_name ?? 'Driver unavailable' }} | {{ $trip->route?->route_name ?? 'Route unavailable' }}</div>
                                        <div class="report-trip-facts">
                                            <div class="report-trip-fact"><span class="report-label">Started</span><strong>{{ $trip->started_at?->format('g:i A') ?? 'Not recorded' }}</strong></div>
                                            <div class="report-trip-fact"><span class="report-label">Ended</span><strong>{{ $trip->ended_at?->format('g:i A') ?? 'Ongoing' }}</strong></div>
                                            <div class="report-trip-fact"><span class="report-label">Duration</span><strong>{{ $durationMinutes === null ? ($trip->ended_at ? 'Needs review' : 'Ongoing') : $durationMinutes.' '.($durationMinutes === 1 ? 'minute' : 'minutes') }}</strong></div>
                                            <div class="report-trip-fact"><span class="report-label">Students Boarded</span><strong>{{ $trip->boarding_logs_count }}</strong></div>
                                        </div>

                                        <section class="report-record-section">
                                            <h4 class="report-record-title">Students Who Boarded</h4>
                                            @if($trip->boardingLogs->isEmpty())
                                                <div class="report-empty">No boarding records are linked to this Trip.</div>
                                            @else
                                                <div class="report-table-wrap"><table><thead><tr><th>Student</th><th>Pickup Point</th><th>Boarding Time</th><th>Method</th><th>Status</th></tr></thead><tbody>
                                                    @foreach($trip->boardingLogs as $log)
                                                        <tr><td>{{ $log->student?->full_name ?? 'Student unavailable' }}</td><td>{{ $log->pickupPoint?->pickup_point_name ?? 'Not recorded' }}</td><td>{{ $log->boarded_at?->format('g:i:s A') ?? 'Not recorded' }}</td><td>{{ $log->scan_source_label }}</td><td>{{ ucfirst($log->boarding_status) }}</td></tr>
                                                    @endforeach
                                                </tbody></table></div>
                                            @endif
                                        </section>

                                        <section class="report-record-section">
                                            <h4 class="report-record-title">Wait Requests and Pickup Updates</h4>
                                            @if($tripWaitStates->isEmpty())
                                                <div class="report-empty">No Wait Requests or pickup updates are linked to this Trip.</div>
                                            @else
                                                <div class="report-table-wrap"><table><thead><tr><th>Student</th><th>Activity</th><th>Pickup Point</th><th>Requested</th><th>Driver Response</th><th>Response Time</th><th>Outcome</th></tr></thead><tbody>
                                                    @foreach($tripWaitStates as $state)
                                                        <tr><td>{{ $state->student?->full_name ?? 'Student unavailable' }}</td><td>{{ $state->action_type === 'wait_request' ? 'Wait Request' : "I'm Here" }}</td><td>{{ $state->pickupPoint?->pickup_point_name ?? 'Not recorded' }}</td><td>{{ $state->requested_at?->format('M d, g:i A') ?? 'Not recorded' }}</td><td>{{ $state->driver_response ? \Illuminate\Support\Str::headline($state->driver_response) : 'No response recorded' }}</td><td>{{ $state->driver_responded_at?->format('M d, g:i A') ?? 'Not recorded' }}</td><td>{{ $state->lifecycle_status ? \Illuminate\Support\Str::headline($state->lifecycle_status) : ($state->is_active ? 'Active' : 'Closed') }}</td></tr>
                                                    @endforeach
                                                </tbody></table></div>
                                            @endif
                                        </section>

                                        <section class="report-record-section">
                                            <h4 class="report-record-title">Trip Activity Logs</h4>
                                            @if($tripAuditLogs->isEmpty())
                                                <div class="report-empty">No activity logs are linked to this Trip.</div>
                                            @else
                                                <div class="report-table-wrap"><table class="report-activity-table"><thead><tr><th>Date</th><th>Time</th><th>Performed By</th><th>Action Taken</th></tr></thead><tbody>
                                                    @foreach($tripAuditLogs as $log)
                                                        <tr><td>{{ $log->logged_at?->format('M d, Y') ?? 'Not recorded' }}</td><td>{{ $log->logged_at?->format('g:i A') ?? 'Not recorded' }}</td><td><span class="report-actor">{{ $log->performed_by_label }}</span></td><td><span class="report-action">{{ $log->action_taken_label }}</span></td></tr>
                                                    @endforeach
                                                </tbody></table></div>
                                            @endif
                                        </section>
                                    </article>
                                @empty
                                    <div class="report-empty">No {{ strtolower($periodLabel) }} recorded for this date and filter.</div>
                                @endforelse
                            </section>
                        @endif
                    @endforeach
                </section>
            @endforeach
        @endif

        <footer class="report-footer">
            Trip-linked records only. Older records without a Trip link are not assigned to a Morning or Afternoon Trip.
            Records shown are restricted to the authenticated administrator's Company.
        </footer>
    </main>
</body>
</html>
