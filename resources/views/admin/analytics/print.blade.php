<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Operational Analytics Summary Report - {{ $barangayName }}</title>
    <style>
        :root { --green:#17653b; --soft:#edf5f0; --line:#cfd8d2; --ink:#17211b; --muted:#526158; }
        * { box-sizing:border-box; }
        body { margin:0; color:var(--ink); background:#eef2ef; font-family:Arial,Helvetica,sans-serif; font-size:13px; line-height:1.4; }
        .report { width:min(1180px,calc(100% - 32px)); margin:24px auto; padding:28px; background:#fff; border:1px solid var(--line); }
        .actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:20px; }
        .button { display:inline-flex; min-height:42px; align-items:center; justify-content:center; padding:9px 16px; border:1px solid var(--green); border-radius:8px; color:var(--green); background:#fff; font:inherit; font-weight:700; text-decoration:none; cursor:pointer; }
        .button-primary { color:#fff; background:var(--green); }
        .button:focus-visible { outline:3px solid rgba(23,101,59,.25); outline-offset:2px; }
        .header { display:flex; justify-content:space-between; gap:24px; padding-bottom:18px; border-bottom:3px solid var(--green); }
        .kicker { margin-bottom:4px; color:var(--green); font-size:11px; font-weight:800; letter-spacing:.09em; text-transform:uppercase; }
        h1 { margin:0 0 5px; font-size:27px; line-height:1.15; }
        .subtitle,.muted { color:var(--muted); }
        .generated { min-width:240px; text-align:right; }
        .generated div+div { margin-top:3px; }
        .section { margin-top:22px; }
        .section-title { margin:0 0 10px; color:var(--green); font-size:16px; }
        .meta,.summary { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:10px; }
        .meta-item,.summary-item,.insight { padding:12px; border:1px solid var(--line); border-radius:7px; }
        .summary-item { border-left:4px solid var(--green); background:var(--soft); }
        .label { display:block; margin-bottom:4px; color:var(--muted); font-size:10px; font-weight:800; letter-spacing:.05em; text-transform:uppercase; }
        .value { font-size:20px; font-weight:800; }
        .insights { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
        .insight strong { display:block; margin-bottom:4px; color:var(--green); }
        .table-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
        .panel { break-inside:avoid; }
        .panel h3 { margin:0 0 7px; font-size:13px; }
        table { width:100%; border-collapse:collapse; }
        th,td { padding:6px; border:1px solid var(--line); vertical-align:top; overflow-wrap:anywhere; }
        th { color:#fff; background:var(--green); font-size:10px; text-align:left; text-transform:uppercase; }
        tbody tr:nth-child(even) { background:#f6f8f7; }
        .empty { padding:12px; border:1px solid var(--line); color:var(--muted); text-align:center; }
        .footer { margin-top:20px; padding-top:12px; border-top:1px solid var(--line); color:var(--muted); font-size:10px; text-align:center; }
        @media(hover:hover) and (pointer:fine){
            .button { transition:transform .16s ease,box-shadow .16s ease,color .16s ease,background-color .16s ease; }
            .button:hover { transform:translateY(-2px); box-shadow:0 .45rem 1rem rgba(20,70,43,.12); }
            .button:not(.button-primary):hover { color:#fff; background:var(--green); }
            tbody tr { transition:background-color .16s ease; }
            tbody tr:hover { background:#eaf3ed; }
        }
        @media(max-width:800px){ .report{width:100%;margin:0;padding:18px;border:0}.header{flex-direction:column}.generated{text-align:left}.meta,.summary,.insights,.table-grid{grid-template-columns:1fr} }
        @media(prefers-reduced-motion:reduce){ .button,tbody tr{transition:none!important} }
        @media print {
            @page { size:A4 portrait; margin:10mm; }
            body { background:#fff; font-size:9px; print-color-adjust:exact; -webkit-print-color-adjust:exact; }
            .report { width:100%; margin:0; padding:0; border:0; }
            .actions { display:none!important; }
            .button,tbody tr { transition:none!important; transform:none!important; box-shadow:none!important; }
            .header,.section-title { break-after:avoid; }
            .meta,.summary { grid-template-columns:repeat(4,minmax(0,1fr)); }
            .insights,.table-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
            thead { display:table-header-group; }
            tr { break-inside:avoid; }
        }
    </style>
</head>
<body>
@php
    $totalOverspeedEvents = (int) $overspeedByDayChart->sum('total');
    $totalWaitRequestOutcomes = (int) $waitRequestStatusChart->sum('total');
    $totalRouteTrips = (int) $tripUsageByRouteChart->sum('total');
    $totalRouteBoardings = (int) $boardingByRouteChart->sum('total');
    $totalExceptions = $missedBoardingIncidentCount + $unboardedPickupPresenceCount + $declinedWaitRequestCount;
@endphp
<main class="report">
    <div class="actions">
        <a href="{{ route('admin.analytics.index', request()->only(['analytics_range', 'start_date', 'end_date'])) }}" class="button">Back to Analytics</a>
        <button type="button" class="button button-primary" onclick="window.print()">Print / Save as PDF</button>
    </div>

    <header class="header">
        <div>
            <div class="kicker">School Service Monitoring System</div>
            <h1>Operational Analytics Summary Report</h1>
            <div class="subtitle">Behavioral, safety, boarding, waiting-request, route, driver, and bus insights for {{ $barangayName }}.</div>
        </div>
        <div class="generated">
            <div><strong>Generated:</strong> {{ $generatedAt->format('M d, Y h:i A') }}</div>
            <div><strong>Generated by:</strong> {{ $admin->display_name }}</div>
            <div><strong>Role:</strong> Company Administrator</div>
        </div>
    </header>

    <section class="section">
        <h2 class="section-title">Report Coverage</h2>
        <div class="meta">
            <div class="meta-item"><span class="label">Barangay</span><strong>{{ $barangayName }}</strong></div>
            <div class="meta-item"><span class="label">Selected Range</span><strong>{{ $analyticsRangeLabel }}</strong></div>
            <div class="meta-item"><span class="label">Start Date</span><strong>{{ $analyticsStartDate->copy()->setTimezone('Asia/Manila')->format('M d, Y') }}</strong></div>
            <div class="meta-item"><span class="label">End Date</span><strong>{{ $analyticsEndDate->copy()->setTimezone('Asia/Manila')->format('M d, Y') }}</strong></div>
        </div>
    </section>

    <section class="section">
        <h2 class="section-title">Executive Summary</h2>
        <div class="summary">
            <div class="summary-item"><span class="label">Overspeed Events</span><span class="value">{{ number_format($totalOverspeedEvents) }}</span></div>
            <div class="summary-item"><span class="label">Wait Outcomes</span><span class="value">{{ number_format($totalWaitRequestOutcomes) }}</span></div>
            <div class="summary-item"><span class="label">Route Trips</span><span class="value">{{ number_format($totalRouteTrips) }}</span></div>
            <div class="summary-item"><span class="label">Route Boardings</span><span class="value">{{ number_format($totalRouteBoardings) }}</span></div>
            <div class="summary-item"><span class="label">Boarding Exceptions</span><span class="value">{{ number_format($totalExceptions) }}</span></div>
            <div class="summary-item"><span class="label">All Boarding Sources</span><span class="value">{{ number_format($totalFilteredBoardingCount) }}</span></div>
            <div class="summary-item"><span class="label">Drivers Reviewed</span><span class="value">{{ number_format($driverComplianceRows->count()) }}</span></div>
            <div class="summary-item"><span class="label">Buses Reviewed</span><span class="value">{{ number_format($busUtilizationRows->count()) }}</span></div>
        </div>
    </section>

    <section class="section">
        <h2 class="section-title">Operational Metrics Overview</h2>
        <table><thead><tr><th>Metric</th><th>Total</th><th>Definition</th></tr></thead><tbody>
        @foreach ($operationalMetricRows as $metric)
            <tr><td>{{ $metric['label'] }}</td><td>{{ number_format($metric['total']) }}</td><td>{{ $metric['definition'] }}</td></tr>
        @endforeach
        </tbody></table>
        <p class="muted"><strong>Measured transactions:</strong> {{ number_format($measuredSuccessfulTransactionCount) }} successful and {{ number_format($measuredFailedTransactionCount) }} failed. These totals cover QR boarding and notification delivery only.</p>
    </section>

    <section class="section">
        <h2 class="section-title">Recent Operational Records</h2>
        <p class="muted">Up to 20 newest Company records per category in the selected range.</p>
        <div class="table-grid">
            <div class="panel"><h3>Trips / Tracking Sessions</h3>
                @if ($latestTrackingSessions->isEmpty())<div class="empty">No records in the selected range.</div>@else
                <table><thead><tr><th>Date</th><th>Time</th><th>Driver</th><th>Bus</th><th>Status</th></tr></thead><tbody>
                @foreach ($latestTrackingSessions as $row)<tr><td>{{ $row->started_at?->format('Y-m-d') }}</td><td>{{ $row->started_at?->format('h:i A') }}</td><td>{{ $row->driver?->full_name ?? 'Unavailable' }}</td><td>{{ $row->bus?->bus_name ?? 'Unavailable' }}</td><td>{{ $row->ended_at ? 'Completed' : ucfirst($row->trip_status) }}</td></tr>@endforeach
                </tbody></table>@endif
            </div>
            <div class="panel"><h3>QR Boarding Attempts</h3>
                @if ($latestQrBoardingAttempts->isEmpty())<div class="empty">No records in the selected range.</div>@else
                <table><thead><tr><th>Date</th><th>Time</th><th>Result</th><th>Student</th><th>Driver</th></tr></thead><tbody>
                @foreach ($latestQrBoardingAttempts as $row)<tr><td>{{ $row->logged_at?->format('Y-m-d') }}</td><td>{{ $row->logged_at?->format('h:i A') }}</td><td>{{ $row->action_type_label }}</td><td>{{ $row->student?->full_name ?? 'Not identified' }}</td><td>{{ $row->driver?->full_name ?? 'Unavailable' }}</td></tr>@endforeach
                </tbody></table>@endif
            </div>
            <div class="panel"><h3>Wait Requests</h3>
                @if ($latestWaitRequests->isEmpty())<div class="empty">No records in the selected range.</div>@else
                <table><thead><tr><th>Date</th><th>Time</th><th>Student</th><th>Bus</th><th>Outcome</th></tr></thead><tbody>
                @foreach ($latestWaitRequests as $row)<tr><td>{{ $row->requested_at?->format('Y-m-d') }}</td><td>{{ $row->requested_at?->format('h:i A') }}</td><td>{{ $row->student?->full_name ?? 'Unavailable' }}</td><td>{{ $row->bus?->bus_name ?? 'Unavailable' }}</td><td>{{ $row->lifecycle_status ? ucwords(str_replace('_', ' ', $row->lifecycle_status)) : ($row->driver_response ? ucwords(str_replace('_', ' ', $row->driver_response)) : 'Pending') }}</td></tr>@endforeach
                </tbody></table>@endif
            </div>
            <div class="panel"><h3>Notification Delivery</h3>
                @if ($latestNotificationEvents->isEmpty())<div class="empty">No records in the selected range.</div>@else
                <table><thead><tr><th>Date</th><th>Time</th><th>Type</th><th>Recipient</th><th>Delivery</th></tr></thead><tbody>
                @foreach ($latestNotificationEvents as $row)
                    @php $delivery = $row->failed_at ? ($row->sent_at ? 'Partial failure' : 'Failed') : ($row->sent_at ? 'Delivered' : 'Pending'); @endphp
                    <tr><td>{{ $row->created_at?->format('Y-m-d') }}</td><td>{{ $row->created_at?->format('h:i A') }}</td><td>{{ ucwords(str_replace('_', ' ', $row->type)) }}</td><td>{{ $row->user?->display_name ?? 'Unavailable' }}</td><td>{{ $delivery }}</td></tr>
                @endforeach
                </tbody></table>@endif
            </div>
            <div class="panel"><h3>Overspeed Events</h3>
                @if ($latestOverspeedEvents->isEmpty())<div class="empty">No records in the selected range.</div>@else
                <table><thead><tr><th>Date</th><th>Time</th><th>Driver</th><th>Bus</th><th>Speed</th></tr></thead><tbody>
                @foreach ($latestOverspeedEvents as $row)<tr><td>{{ $row->detected_at?->format('Y-m-d') }}</td><td>{{ $row->detected_at?->format('h:i A') }}</td><td>{{ $row->driver?->full_name ?? 'Unavailable' }}</td><td>{{ $row->bus?->bus_name ?? 'Unavailable' }}</td><td>{{ $row->detected_speed_kmh }} / {{ $row->speed_limit_kmh }} km/h</td></tr>@endforeach
                </tbody></table>@endif
            </div>
        </div>
    </section>

    <section class="section">
        <h2 class="section-title">System Insights</h2>
        <div class="insights">
            @foreach ([
                'Overspeed by Day' => $overspeedByDayInsight,
                'Overspeed by Driver' => $overspeedByDriverInsight,
                'Wait Requests' => $waitRequestInsight,
                'Pickup Point Boarding' => $boardingPickupPointInsight,
                'Trip Usage by Route' => $tripUsageRouteInsight,
                'Boarding by Route' => $boardingRouteInsight,
                'Missed Boarding' => $missedBoardingInsight,
                'Driver Compliance' => $driverComplianceInsight,
                'Bus Utilization' => $busUtilizationInsight,
                'QR vs Non-QR Boarding' => $boardingSourceInsight,
            ] as $insightTitle => $insightText)
                <div class="insight"><strong>{{ $insightTitle }}</strong>{{ $insightText }}</div>
            @endforeach
        </div>
    </section>

    <section class="section">
        <h2 class="section-title">Operational Breakdowns</h2>
        <div class="table-grid">
            @foreach ([
                'Overspeed Events by Day' => $overspeedByDayChart,
                'Overspeed Events by Driver' => $overspeedByDriverChart,
                'Wait Request Status Breakdown' => $waitRequestStatusChart,
                'Boarding Count by Pickup Point' => $boardingByPickupPointChart,
                'Trip Usage by Route' => $tripUsageByRouteChart,
                'Boarding Count by Route' => $boardingByRouteChart,
                'QR vs Non-QR Boarding' => $boardingSourceBreakdown,
            ] as $tableTitle => $rows)
                <div class="panel">
                    <h3>{{ $tableTitle }}</h3>
                    @if ($rows->isEmpty())
                        <div class="empty">No records in the selected range.</div>
                    @else
                        <table><thead><tr><th>Category</th><th>Total</th></tr></thead><tbody>
                        @foreach ($rows as $row)<tr><td>{{ $row['label'] }}</td><td>{{ number_format($row['total']) }}</td></tr>@endforeach
                        </tbody></table>
                    @endif
                </div>
            @endforeach

            <div class="panel">
                <h3>Missed Boarding Incidents</h3>
                <table><thead><tr><th>Category</th><th>Total</th></tr></thead><tbody>
                    <tr><td>Confirmed Missed Boardings</td><td>{{ number_format($missedBoardingIncidentCount) }}</td></tr>
                    <tr><td>Unboarded Pickup Presence</td><td>{{ number_format($unboardedPickupPresenceCount) }}</td></tr>
                    <tr><td>Declined Wait Requests</td><td>{{ number_format($declinedWaitRequestCount) }}</td></tr>
                </tbody></table>
            </div>
        </div>
    </section>

    <section class="section">
        <h2 class="section-title">Driver Compliance Score</h2>
        @if ($driverComplianceRows->isEmpty())<div class="empty">No driver records available.</div>@else
        <table><thead><tr><th>Driver</th><th>Completed Trips</th><th>Overspeed Events</th><th>Score</th><th>Status</th></tr></thead><tbody>
        @foreach ($driverComplianceRows as $row)<tr><td>{{ $row['driver_name'] }}</td><td>{{ $row['completed_trips'] }}</td><td>{{ $row['overspeed_events'] }}</td><td>{{ $row['score'] === null ? 'N/A' : $row['score'].'%' }}</td><td>{{ $row['status'] }}</td></tr>@endforeach
        </tbody></table>@endif
    </section>

    <section class="section">
        <h2 class="section-title">Bus Utilization</h2>
        @if ($busUtilizationRows->isEmpty())<div class="empty">No bus records available.</div>@else
        <table><thead><tr><th>Bus</th><th>Total Trips</th><th>Completed Trips</th><th>Active Trips</th><th>Boardings</th></tr></thead><tbody>
        @foreach ($busUtilizationRows as $row)<tr><td>{{ $row['bus_name'] }}</td><td>{{ $row['total_trips'] }}</td><td>{{ $row['completed_trips'] }}</td><td>{{ $row['active_trips'] }}</td><td>{{ $row['boarding_count'] }}</td></tr>@endforeach
        </tbody></table>@endif
    </section>

    <footer class="footer">System-generated internal analytics report. Calculations retain the existing Analytics meanings and authenticated Company scope.</footer>
</main>
</body>
</html>
