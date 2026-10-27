<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trip History Report - {{ $companyName }}</title>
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
        .report-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; margin-bottom: 20px; }
        .report-button { display: inline-flex; min-height: 42px; align-items: center; justify-content: center; padding: 9px 16px; border: 1px solid var(--report-green); border-radius: 8px; color: var(--report-green); background: #fff; font: inherit; font-weight: 700; text-decoration: none; cursor: pointer; }
        .report-button-primary { color: #fff; background: var(--report-green); }
        .report-button:focus-visible { outline: 3px solid rgba(23, 101, 59, .25); outline-offset: 2px; }
        .report-header { display: flex; justify-content: space-between; gap: 24px; padding-bottom: 18px; border-bottom: 3px solid var(--report-green); }
        .report-kicker { margin-bottom: 4px; color: var(--report-green); font-size: 11px; font-weight: 800; letter-spacing: .09em; text-transform: uppercase; }
        h1 { margin: 0 0 5px; font-size: 27px; line-height: 1.15; }
        h2, p { margin-top: 0; }
        .report-subtitle { margin: 0; color: var(--report-muted); }
        .report-generated { min-width: 240px; text-align: right; }
        .report-generated div + div { margin-top: 3px; }
        .report-section { margin-top: 22px; }
        .report-section-title { margin: 0 0 10px; color: var(--report-green); font-size: 16px; }
        .report-table-heading { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: 4px 14px; margin-bottom: 8px; }
        .report-table-heading h2 { margin: 0; color: var(--report-green); font-size: 16px; }
        .report-table-heading span { color: var(--report-muted); }
        .report-meta, .report-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
        .report-meta { grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }
        .report-meta-item, .report-summary-item { min-width: 0; padding: 12px; border: 1px solid var(--report-line); border-radius: 7px; background: #fff; }
        .report-summary-item { border-left: 4px solid var(--report-green); background: var(--report-soft); }
        .report-summary-item.is-alert { border-left-color: #b42318; background: #fdf1f0; }
        .report-label { display: block; margin-bottom: 4px; color: var(--report-muted); font-size: 10px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; }
        .report-value { font-weight: 700; overflow-wrap: anywhere; }
        .report-summary-total { font-size: 21px; font-weight: 800; }
        .report-footer { margin-top: 22px; padding-top: 12px; border-top: 1px solid var(--report-line); color: var(--report-muted); font-size: 10px; text-align: center; }

        @media (hover: hover) and (pointer: fine) {
            .report-button { transition: transform .16s ease, box-shadow .16s ease, color .16s ease, background-color .16s ease; }
            .report-button:hover { transform: translateY(-2px); box-shadow: 0 .45rem 1rem rgba(20, 70, 43, .12); }
            .report-button:not(.report-button-primary):hover { color: #fff; background: var(--report-green); }
        }
        @media (max-width: 900px) {
            .report-shell { width: 100%; margin: 0; padding: 18px; border: 0; }
            .report-header { flex-direction: column; }
            .report-generated { text-align: left; }
            .report-meta, .report-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (prefers-reduced-motion: reduce) { .report-button { transition: none !important; } }
        @media print {
            @page { size: A4 landscape; margin: 10mm; }
            body { background: #fff; font-size: 9px; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .report-shell { width: 100%; margin: 0; padding: 0; border: 0; }
            .report-actions { display: none !important; }
            .report-button { transition: none !important; transform: none !important; box-shadow: none !important; }
            .report-header, .report-table-heading { break-after: avoid; }
            .report-meta { grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); }
            .report-summary { grid-template-columns: repeat(4, minmax(0, 1fr)); }
            .report-activity, .report-new-page { break-before: page; }
            a { color: inherit; text-decoration: none; }
        }
    </style>
</head>
<body>
    <main class="report-shell">
        <div class="report-actions" aria-label="Report actions">
            <a href="{{ route('admin.trip-history.index', request()->only(['date_from', 'date_to', 'bus_id', 'driver_id', 'trip_direction', 'student'])) }}" class="report-button">Back to Trip History</a>
            <button type="button" class="report-button report-button-primary" onclick="window.print()">Print / Save as PDF</button>
        </div>

        <header class="report-header">
            <div>
                <div class="report-kicker">School Service Monitoring System</div>
                <h1>Trip History Report</h1>
                <p class="report-subtitle">{{ $coverage['period'] }} service records for {{ $companyName }}.</p>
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
                <div class="report-meta-item"><span class="report-label">Service Date</span><span class="report-value">{{ $coverage['dates'] }}</span></div>
                <div class="report-meta-item"><span class="report-label">Trip</span><span class="report-value">{{ $coverage['period'] }}</span></div>
                <div class="report-meta-item"><span class="report-label">Bus</span><span class="report-value">{{ $selectedBusName }}</span></div>
                <div class="report-meta-item"><span class="report-label">Driver</span><span class="report-value">{{ $selectedDriverName }}</span></div>
                @if($filters['student'])<div class="report-meta-item"><span class="report-label">Student Search</span><span class="report-value">“{{ $filters['student'] }}”</span></div>@endif
            </div>
        </section>

        <section class="report-section" aria-labelledby="totals-heading">
            <h2 id="totals-heading" class="report-section-title">Period Summary</h2>
            <div class="report-summary">
                <div class="report-summary-item"><span class="report-label">Trips</span><span class="report-summary-total">{{ number_format($periodSummary['trips']) }}</span></div>
                <div class="report-summary-item"><span class="report-label">Boardings</span><span class="report-summary-total">{{ number_format($periodSummary['boardings']) }}</span></div>
                <div class="report-summary-item"><span class="report-label">Wait Requests</span><span class="report-summary-total">{{ number_format($periodSummary['wait_requests']) }}</span></div>
                <div class="report-summary-item {{ $periodSummary['overspeed_alerts'] > 0 ? 'is-alert' : '' }}"><span class="report-label">Overspeed Alerts</span><span class="report-summary-total">{{ number_format($periodSummary['overspeed_alerts']) }}</span></div>
            </div>
        </section>

        <section class="report-section" aria-labelledby="summary-heading">
            <div class="report-table-heading"><h2 id="summary-heading">Daily Student Summary</h2><span>{{ $summary->count() }} {{ $summary->count() === 1 ? 'row' : 'rows' }} · Students with a recorded boarding only</span></div>
            @include('admin.trip-history.partials.summary-table', ['rows' => $summary, 'printMode' => true, 'direction' => $filters['trip_direction']])
        </section>

        <section class="report-section report-new-page" aria-labelledby="waits-heading">
            <div class="report-table-heading"><h2 id="waits-heading">Wait Requests</h2><span>{{ $waits->count() }} {{ $waits->count() === 1 ? 'request' : 'requests' }}</span></div>
            @include('admin.trip-history.partials.waits-table', ['rows' => $waits, 'printMode' => true])
        </section>

        <section class="report-section report-activity" aria-labelledby="activity-heading">
            <div class="report-table-heading"><h2 id="activity-heading">Trip Activity Logs</h2><span>{{ $activity->count() }} {{ $activity->count() === 1 ? 'event' : 'events' }}</span></div>
            @include('admin.trip-history.partials.activity-table', ['rows' => $activity, 'printMode' => true])
        </section>

        <footer class="report-footer">
            Trip-linked records only. Records shown are restricted to the authenticated administrator's Company.
            Boardings are listed in the Daily Student Summary; the Trip Activity Logs list Trip events only.
        </footer>
    </main>
</body>
</html>
