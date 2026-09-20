<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Log Summary Report - {{ $barangayName }}</title>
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
        body { margin: 0; color: var(--report-ink); background: #eef2ef; font-family: Arial, Helvetica, sans-serif; font-size: 13px; line-height: 1.4; }
        .report-shell { width: min(1480px, calc(100% - 32px)); margin: 24px auto; padding: 28px; background: #fff; border: 1px solid var(--report-line); }
        .report-actions { display: flex; justify-content: flex-end; gap: 10px; margin-bottom: 20px; }
        .report-button { display: inline-flex; min-height: 42px; align-items: center; justify-content: center; padding: 9px 16px; border: 1px solid var(--report-green); border-radius: 8px; color: var(--report-green); background: #fff; font: inherit; font-weight: 700; text-decoration: none; cursor: pointer; }
        .report-button-primary { color: #fff; background: var(--report-green); }
        .report-button:focus-visible { outline: 3px solid rgba(23, 101, 59, .25); outline-offset: 2px; }
        .report-header { display: flex; justify-content: space-between; gap: 24px; padding-bottom: 18px; border-bottom: 3px solid var(--report-green); }
        .report-kicker { margin-bottom: 4px; color: var(--report-green); font-size: 11px; font-weight: 800; letter-spacing: .09em; text-transform: uppercase; }
        h1 { margin: 0 0 5px; font-size: 27px; line-height: 1.15; }
        .report-subtitle { margin: 0; color: var(--report-muted); }
        .report-generated { min-width: 240px; text-align: right; }
        .report-generated div + div { margin-top: 3px; }
        .report-section { margin-top: 22px; }
        .report-section-title { margin: 0 0 10px; color: var(--report-green); font-size: 16px; }
        .report-meta { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
        .report-meta-item, .report-summary-item { padding: 12px; border: 1px solid var(--report-line); border-radius: 7px; background: #fff; }
        .report-label { display: block; margin-bottom: 4px; color: var(--report-muted); font-size: 10px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; }
        .report-value { font-weight: 700; overflow-wrap: anywhere; }
        .report-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
        .report-summary-item { border-left: 4px solid var(--report-green); background: var(--report-soft); }
        .report-summary-total { font-size: 21px; font-weight: 800; }
        .report-empty { padding: 18px; border: 1px solid var(--report-line); color: var(--report-muted); text-align: center; }
        .report-table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { padding: 7px 6px; border: 1px solid var(--report-line); vertical-align: top; overflow-wrap: anywhere; }
        th { color: #fff; background: var(--report-green); font-size: 10px; letter-spacing: .03em; text-align: left; text-transform: uppercase; }
        tbody tr:nth-child(even) { background: #f6f8f7; }
        .column-date { width: 8%; }
        .column-time { width: 7%; }
        .column-action { width: 13%; }
        .column-person { width: 10%; }
        .column-bus { width: 9%; }
        .column-route { width: 10%; }
        .column-pickup { width: 11%; }
        .column-activity { width: 26%; }
        .report-footer { margin-top: 20px; padding-top: 12px; border-top: 1px solid var(--report-line); color: var(--report-muted); font-size: 10px; text-align: center; }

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
        }

        @media (prefers-reduced-motion: reduce) {
            .report-button, tbody tr { transition: none !important; }
        }

        @media print {
            @page { size: A4 landscape; margin: 10mm; }
            body { background: #fff; font-size: 9px; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .report-shell { width: 100%; margin: 0; padding: 0; border: 0; }
            .report-actions { display: none !important; }
            .report-button, tbody tr { transition: none !important; transform: none !important; box-shadow: none !important; }
            .report-header { break-after: avoid; }
            .report-section { break-inside: avoid; }
            .report-records { break-inside: auto; }
            .report-summary { grid-template-columns: repeat(4, minmax(0, 1fr)); }
            thead { display: table-header-group; }
            tr { break-inside: avoid; }
            th, td { padding: 5px 4px; }
            a { color: inherit; text-decoration: none; }
        }
    </style>
</head>
<body>
    <main class="report-shell">
        <div class="report-actions" aria-label="Report actions">
            <a href="{{ route('admin.audit-logs.index', request()->only(['action_type', 'logged_date', 'search'])) }}" class="report-button">
                Back to Audit Logs
            </a>
            <button type="button" class="report-button report-button-primary" onclick="window.print()">
                Print / Save as PDF
            </button>
        </div>

        <header class="report-header">
            <div>
                <div class="report-kicker">School Service Monitoring System</div>
                <h1>Audit Log Summary Report</h1>
                <p class="report-subtitle">Official operational activity report for {{ $barangayName }}.</p>
            </div>
            <div class="report-generated">
                <div><strong>Generated:</strong> {{ $generatedAt->format('M d, Y h:i A') }}</div>
                <div><strong>Generated by:</strong> {{ $admin->display_name }}</div>
                <div><strong>Role:</strong> Company Administrator</div>
            </div>
        </header>

        <section class="report-section" aria-labelledby="coverage-heading">
            <h2 id="coverage-heading" class="report-section-title">Report Coverage</h2>
            <div class="report-meta">
                <div class="report-meta-item">
                    <span class="report-label">Company</span>
                    <span class="report-value">{{ $barangayName }}</span>
                </div>
                <div class="report-meta-item">
                    <span class="report-label">Action Type</span>
                    <span class="report-value">{{ $selectedActionLabel }}</span>
                </div>
                <div class="report-meta-item">
                    <span class="report-label">Logged Date</span>
                    <span class="report-value">{{ $selectedLoggedDate !== '' ? $selectedLoggedDate : 'All Dates' }}</span>
                </div>
                <div class="report-meta-item">
                    <span class="report-label">Search Condition</span>
                    <span class="report-value">{{ $selectedSearch !== '' ? $selectedSearch : 'None' }}</span>
                </div>
            </div>
        </section>

        <section class="report-section" aria-labelledby="summary-heading">
            <h2 id="summary-heading" class="report-section-title">Activity Summary</h2>
            <div class="report-summary">
                <div class="report-summary-item">
                    <span class="report-label">Total Matching Records</span>
                    <span class="report-summary-total">{{ number_format($totalMatchingRecords) }}</span>
                </div>
                @foreach ($summaryRows as $summaryRow)
                    <div class="report-summary-item">
                        <span class="report-label">{{ $summaryRow['label'] }}</span>
                        <span class="report-summary-total">{{ number_format($summaryRow['total']) }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="report-section report-records" aria-labelledby="records-heading">
            <h2 id="records-heading" class="report-section-title">Detailed Audit Records</h2>
            @if ($auditLogs->isEmpty())
                <div class="report-empty">No audit logs matched the selected report filters.</div>
            @else
                <div class="report-table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th class="column-date">Date</th>
                                <th class="column-time">Time</th>
                                <th class="column-action">Action Type</th>
                                <th class="column-person">Student</th>
                                <th class="column-person">Driver</th>
                                <th class="column-bus">Bus</th>
                                <th class="column-route">Route</th>
                                <th class="column-pickup">Pickup Point</th>
                                <th class="column-activity">Activity</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($auditLogs as $log)
                                <tr>
                                    <td>{{ $log->logged_at?->format('Y-m-d') ?? '—' }}</td>
                                    <td>{{ $log->logged_at?->format('h:i A') ?? '—' }}</td>
                                    <td>{{ $log->action_type_label }}</td>
                                    <td>{{ $log->student?->full_name ?? '—' }}</td>
                                    <td>{{ $log->driver?->full_name ?? '—' }}</td>
                                    <td>{{ $log->bus?->bus_name ?? '—' }}</td>
                                    <td>{{ $log->route?->route_name ?? '—' }}</td>
                                    <td>{{ $log->pickupPoint?->pickup_point_name ?? '—' }}</td>
                                    <td>{{ $log->human_readable_description }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <footer class="report-footer">
            System-generated internal report. Record visibility is restricted to the authenticated administrator’s Company.
        </footer>
    </main>
</body>
</html>
