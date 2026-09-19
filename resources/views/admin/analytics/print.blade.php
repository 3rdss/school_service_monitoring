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
