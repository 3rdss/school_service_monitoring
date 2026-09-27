@extends('layouts.app')

@section('content')
<style>
    .analytics-page { --analytics-green:#17653b; --analytics-line:#d7e4dc; --analytics-ink:#13221a; }

    .analytics-page-header {
        padding: 1.55rem 1.7rem;
        border: 1px solid var(--analytics-line);
        border-left: 6px solid var(--analytics-green);
        border-radius: 1rem;
        background: #ffffff;
    }

    .analytics-page-heading { display:flex; align-items:flex-start; gap:1rem; }
    .analytics-page-icon { width:3.35rem; height:3.35rem; display:grid; place-items:center; flex:0 0 auto; color:var(--analytics-green); background:#e7f3eb; border-radius:.9rem; }
    .analytics-page-icon svg { width:1.8rem; height:1.8rem; }
    .analytics-eyebrow { color:#087f48; font-size:.78rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; }

    .analytics-chart-card {
        border: 1px solid var(--analytics-line);
        border-radius: 16px;
        box-shadow: none !important;
    }

    .analytics-chart-bar {
        min-width: 2%;
        transition: width 0.2s ease;
    }

    .analytics-progress {
        height: 9px;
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
        min-height: 160px;
    }

    .analytics-day-chart-item {
        flex: 1 0 56px;
        min-width: 56px;
    }

    .analytics-insight {
        border: 1px solid rgba(13, 110, 253, 0.18);
        border-radius: 12px;
        background: #f5f9ff;
    }

    .analytics-summary-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.9rem; }
    .analytics-summary-card { min-width:0; padding:1rem; border:1px solid var(--analytics-line); border-radius:.85rem; background:#fff; }
    .analytics-summary-title { margin-bottom:.75rem; color:var(--analytics-ink); font-size:1rem; font-weight:800; }
    .analytics-summary-stat { display:flex; align-items:center; justify-content:space-between; gap:.75rem; padding:.48rem 0; border-top:1px solid #edf2ef; }
    .analytics-summary-stat:first-of-type { padding-top:0; border-top:0; }
    .analytics-summary-label { min-width:0; color:#52645a; font-size:.875rem; line-height:1.3; }
    .analytics-summary-value { flex:0 0 auto; min-width:2.15rem; color:var(--analytics-green); font-size:1.15rem; font-weight:800; text-align:right; }
    .analytics-summary-value.is-success { color:#087f48; }
    .analytics-summary-value.is-danger { color:#b42318; }
    .analytics-summary-value.is-warning { color:#9a6700; }
    .analytics-counting-details { border:1px solid var(--analytics-line); border-radius:.75rem; background:#f8fbf9; }
    .analytics-counting-details summary { padding:.8rem 1rem; color:#315442; cursor:pointer; font-weight:700; }
    .analytics-counting-details[open] summary { border-bottom:1px solid var(--analytics-line); }
    .analytics-counting-body { padding:.9rem 1rem; }
    .analytics-counting-list { margin:0; padding-left:1.1rem; color:#64748b; font-size:.875rem; }
    .analytics-counting-list li + li { margin-top:.45rem; }

    .analytics-donut-layout {
        display: grid;
        grid-template-columns: minmax(130px, 160px) 1fr;
        gap: 1rem;
        align-items: center;
    }

    .analytics-donut {
        position: relative;
        width: min(160px, 100%);
        aspect-ratio: 1;
        margin-inline: auto;
        border-radius: 50%;
        background: conic-gradient(var(--analytics-donut-segments, #e9ecef 0 100%));
    }

    .analytics-donut::after {
        position: absolute;
        inset: 22%;
        border-radius: 50%;
        background: #ffffff;
        content: "";
    }

    .analytics-donut-center {
        position: absolute;
        inset: 28%;
        z-index: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
    }

    .analytics-donut-total {
        font-size: 1.65rem;
        font-weight: 800;
        line-height: 1;
    }

    .analytics-donut-caption {
        color: #6c757d;
        font-size: .72rem;
        line-height: 1.15;
    }

    .analytics-legend-dot {
        width: .75rem;
        height: .75rem;
        flex: 0 0 .75rem;
        border-radius: 999px;
        background: var(--legend-color, #6c757d);
    }

    .analytics-print-only {
        display: none;
    }

    @media print {
        @page {
            margin: 12mm;
        }

        body {
            background: #ffffff !important;
        }

        *,
        *::before,
        *::after {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .admin-navbar,
        .admin-mobile-header,
        .admin-sidebar,
        .admin-menu,
        .analytics-no-print,
        .btn,
        form {
            display: none !important;
        }

        .container {
            max-width: none !important;
            width: 100% !important;
            padding: 0 !important;
        }

        .row {
            display: block !important;
            margin: 0 !important;
        }

        .row > [class*="col-"] {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            padding: 0 !important;
            margin-bottom: .65rem !important;
        }

        .analytics-print-only {
            display: block !important;
        }

        .analytics-print-section-heading {
            break-after: avoid;
            page-break-after: avoid;
            margin-top: .85rem !important;
            margin-bottom: .45rem !important;
        }

        .card,
        .analytics-chart-card,
        .analytics-insight {
            break-inside: avoid;
            box-shadow: none !important;
            border: 1px solid #dee2e6 !important;
            height: auto !important;
            margin-bottom: .65rem !important;
        }

        .card-body,
        .card-header {
            padding: .75rem !important;
        }

        .table {
            font-size: .78rem;
        }

        .analytics-day-chart-scroll {
            overflow: visible !important;
            max-width: none !important;
        }

        .analytics-day-chart-scroll + .text-muted {
            display: none !important;
        }

        .analytics-day-chart-track {
            min-height: 120px !important;
            gap: .35rem !important;
        }

        .analytics-day-chart-item {
            flex: 1 1 34px !important;
            min-width: 34px !important;
        }

        .analytics-day-chart-item .bg-success,
        .analytics-chart-bar,
        .progress-bar {
            background-color: #198754 !important;
            opacity: 1 !important;
        }

        .analytics-progress {
            background-color: #e9ecef !important;
            height: 7px !important;
        }

        .analytics-donut-layout {
            grid-template-columns: 120px 1fr !important;
            gap: .75rem !important;
            align-items: center !important;
        }

        .analytics-donut {
            width: 120px !important;
            max-width: 120px !important;
            background: conic-gradient(var(--analytics-donut-segments, #e9ecef 0 100%)) !important;
        }

        .analytics-donut::after {
            background: #ffffff !important;
        }

        .analytics-legend-dot {
            background: var(--legend-color, #6c757d) !important;
        }

        .badge {
            border: 1px solid #adb5bd;
            color: #000000 !important;
            background: #ffffff !important;
        }
    }

    @media (max-width: 575.98px) {
        .analytics-page { padding-top:1.4rem !important; }
        .analytics-page-header { padding:1.15rem; border-radius:.85rem; }
        .analytics-page-icon { width:3rem; height:3rem; }
        .analytics-page-header .analytics-no-print { width:100%; }
        .analytics-page-header .analytics-no-print .btn { flex:1 1 0; min-height:44px; }
        .analytics-page .card { border-radius:.85rem; }
        .analytics-page .form-select,.analytics-page .form-control,.analytics-page .btn { min-height:44px; }
        .analytics-donut-layout {
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .analytics-donut {
            width: 140px;
        }

        .analytics-summary-grid { grid-template-columns:1fr; }
        .analytics-operational-table,
        .analytics-operational-table thead,
        .analytics-operational-table tbody,
        .analytics-operational-table tr,
        .analytics-operational-table th,
        .analytics-operational-table td { display:block; width:100%; }
        .analytics-operational-table thead { position:absolute; width:1px; height:1px; overflow:hidden; clip:rect(0 0 0 0); }
        .analytics-operational-table tbody tr { overflow:hidden; margin-bottom:.75rem; border:1px solid var(--analytics-line); border-radius:.7rem; background:#fff; }
        .analytics-operational-table tbody tr:last-child { margin-bottom:0; }
        .analytics-operational-table td { display:grid; grid-template-columns:minmax(7rem,38%) minmax(0,1fr); gap:.65rem; padding:.65rem .75rem; border-width:0 0 1px; overflow-wrap:anywhere; }
        .analytics-operational-table td:last-child { border-bottom:0; }
        .analytics-operational-table td::before { color:#607066; content:attr(data-label); font-size:.72rem; font-weight:800; letter-spacing:.04em; text-transform:uppercase; }
    }

    @media (min-width: 576px) and (max-width: 1199.98px) {
        .analytics-summary-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
    }

    @media (hover:hover) and (pointer:fine) {
        .analytics-page .btn { transition:transform .16s ease,box-shadow .16s ease; }
        .analytics-page .btn:hover { transform:translateY(-2px); box-shadow:0 .45rem 1rem rgba(20,70,43,.12); }
    }

    @media (prefers-reduced-motion:reduce) {
        .analytics-chart-bar,.analytics-page .btn { transition:none !important; }
    }
</style>

<div class="container py-5 analytics-page">
    <div class="analytics-page-header d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div class="analytics-page-heading">
            <span class="analytics-page-icon">@include('partials.admin-dashboard-icon', ['name' => 'analytics'])</span>
            <div>
                <div class="analytics-eyebrow mb-1">Reports and Insights</div>
                <h1 class="h2 fw-bold mb-1">Analytics Dashboard</h1>
            <p class="text-muted mb-0">Behavioral, safety, boarding, and waiting-request reports for your Company only.</p>
            </div>
        </div>

        <div class="d-flex gap-2 analytics-no-print">
            <a
                href="{{ route('admin.analytics.print', request()->only(['analytics_range', 'start_date', 'end_date'])) }}"
                class="btn btn-outline-success d-inline-flex align-items-center justify-content-center text-center"
            >
                Print Report
            </a>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
                Back to Dashboard
            </a>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-1">Analytics Date Range</h2>
                    <p class="text-muted mb-1">Showing analytics for: <strong>{{ $analyticsRangeLabel }}</strong></p>
                    <p class="text-muted small mb-0">Applies to all analytics charts, tables, and insights on this page.</p>
                </div>
                <div class="analytics-print-only small text-muted">
                    Printed: {{ now('Asia/Manila')->format('M d, Y h:i A') }}
                </div>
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

                <div class="col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-success rounded-pill px-4 flex-grow-1">Apply Filter</button>
                    <a href="{{ route('admin.analytics.index') }}" class="btn btn-outline-secondary rounded-pill px-3 analytics-no-print">Reset</a>
                </div>
            </form>
        </div>
    </div>

    @php
        $operationalMetricTotals = $operationalMetricRows->pluck('total', 'label');
        $analyticsSummaryGroups = [
            [
                'title' => 'Trips',
                'stats' => [
                    ['label' => 'Started', 'value' => $operationalMetricTotals->get('Trips / tracking sessions', 0)],
                    ['label' => 'Completed', 'value' => $operationalMetricTotals->get('Completed tracking sessions', 0), 'tone' => 'success'],
                ],
            ],
            [
                'title' => 'QR Boarding',
                'stats' => [
                    ['label' => 'Successful', 'value' => $operationalMetricTotals->get('QR boarding successes', 0), 'tone' => 'success'],
                    ['label' => 'Failed', 'value' => $operationalMetricTotals->get('QR boarding failures', 0), 'tone' => 'danger'],
                ],
            ],
            [
                'title' => 'Notifications',
                'stats' => [
                    ['label' => 'Delivered', 'value' => $operationalMetricTotals->get('Notifications delivered', 0), 'tone' => 'success'],
                    ['label' => 'Failed or partial', 'value' => $operationalMetricTotals->get('Notification failures', 0), 'tone' => 'danger'],
                    ['label' => 'Pending', 'value' => $operationalMetricTotals->get('Notifications pending', 0), 'tone' => 'warning'],
                ],
            ],
            [
                'title' => 'Safety & Requests',
                'stats' => [
                    ['label' => 'Wait requests', 'value' => $operationalMetricTotals->get('Wait Requests', 0)],
                    ['label' => 'Overspeed events', 'value' => $operationalMetricTotals->get('Overspeed events', 0), 'tone' => 'danger'],
                    ['label' => 'Trips with delayed updates', 'value' => $operationalMetricTotals->get('Stale-location incidents', 0), 'tone' => 'warning'],
                ],
            ],
        ];
    @endphp

    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-2 mb-3 analytics-print-section-heading">
        <div>
            <h2 class="h4 fw-bold mb-1">Activity Summary</h2>
            <p class="text-muted mb-0">{{ $analyticsRangeLabel }}</p>
        </div>
    </div>

    <div class="card analytics-chart-card shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-2 mb-3">
                <div>
                    <h3 class="h5 fw-bold mb-1">Key Activity</h3>
                    <p class="text-muted small mb-0">A quick view of trips, boarding, notifications, and safety records for this period.</p>
                </div>
            </div>
            <div class="analytics-summary-grid">
                @foreach ($analyticsSummaryGroups as $group)
                    <section class="analytics-summary-card" aria-labelledby="analytics-summary-{{ $loop->index }}">
                        <h4 class="analytics-summary-title" id="analytics-summary-{{ $loop->index }}">{{ $group['title'] }}</h4>
                        @foreach ($group['stats'] as $stat)
                            <div class="analytics-summary-stat">
                                <span class="analytics-summary-label">{{ $stat['label'] }}</span>
                                <span class="analytics-summary-value {{ isset($stat['tone']) ? 'is-'.$stat['tone'] : '' }}">{{ number_format($stat['value']) }}</span>
                            </div>
                        @endforeach
                    </section>
                @endforeach
            </div>

            <details class="analytics-counting-details mt-3">
                <summary>How these numbers are counted</summary>
                <div class="analytics-counting-body">
                    <ul class="analytics-counting-list">
                        @foreach ($operationalMetricRows as $metric)
                            @if ($metric['label'] === 'Stale-location incidents')
                                <li><strong>Trips with delayed updates:</strong> Distinct active Trips that had no new bus location for at least 10 minutes and generated a bus-delay notice.</li>
                            @else
                                <li><strong>{{ $metric['label'] }}:</strong> {{ $metric['definition'] }}</li>
                            @endif
                        @endforeach
                    </ul>
                    <div class="small mt-3">
                        <strong>Recorded QR and notification outcomes:</strong>
                        {{ number_format($measuredSuccessfulTransactionCount) }} successful and {{ number_format($measuredFailedTransactionCount) }} failed or partially failed.
                        These totals do not represent every action performed in the system.
                    </div>
                </div>
            </details>
        </div>
    </div>

    <div class="card analytics-chart-card shadow-sm mb-4">
        <div class="card-body p-4">
            <h3 class="h5 fw-bold mb-1">View Detailed Records</h3>
            <p class="text-muted small mb-3">Open a category to view up to 20 of its newest records for this period.</p>
            <div class="accordion" id="operationalRecordsAccordion">
                @foreach ([
                    ['id' => 'tracking', 'title' => 'Trips / Tracking Sessions', 'rows' => $latestTrackingSessions],
                    ['id' => 'qr', 'title' => 'QR Boarding Attempts', 'rows' => $latestQrBoardingAttempts],
                    ['id' => 'wait', 'title' => 'Wait Requests', 'rows' => $latestWaitRequests],
                    ['id' => 'notifications', 'title' => 'Notification Delivery', 'rows' => $latestNotificationEvents],
                    ['id' => 'overspeed', 'title' => 'Overspeed Events', 'rows' => $latestOverspeedEvents],
                ] as $section)
                    <div class="accordion-item">
                        <h4 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#operational-{{ $section['id'] }}" aria-expanded="false" aria-controls="operational-{{ $section['id'] }}">
                                {{ $section['title'] }} <span class="badge text-bg-light border ms-2">{{ $section['rows']->count() }} {{ Str::plural('record', $section['rows']->count()) }}</span>
                            </button>
                        </h4>
                        <div id="operational-{{ $section['id'] }}" class="accordion-collapse collapse" data-bs-parent="#operationalRecordsAccordion">
                            <div class="accordion-body">
                                @if ($section['rows']->isEmpty())
                                    <p class="text-muted mb-0">No {{ strtolower($section['title']) }} found in this date range.</p>
                                @else
                                    <div class="table-responsive"><table class="table table-sm table-bordered align-middle mb-0 analytics-operational-table"><thead class="table-light">
                                        @if ($section['id'] === 'tracking')<tr><th>Date</th><th>Time</th><th>Driver</th><th>Bus</th><th>Route</th><th>Status</th></tr>
                                        @elseif ($section['id'] === 'qr')<tr><th>Date</th><th>Time</th><th>Result</th><th>Student</th><th>Driver</th><th>Bus</th></tr>
                                        @elseif ($section['id'] === 'wait')<tr><th>Date</th><th>Time</th><th>Student</th><th>Bus</th><th>Pickup Point</th><th>Outcome</th></tr>
                                        @elseif ($section['id'] === 'notifications')<tr><th>Date</th><th>Time</th><th>Type</th><th>Recipient</th><th>Delivery</th><th>Trip</th></tr>
                                        @else<tr><th>Date</th><th>Time</th><th>Driver</th><th>Bus</th><th>Speed</th><th>Limit</th></tr>@endif
                                    </thead><tbody>
                                    @foreach ($section['rows'] as $row)
                                        @if ($section['id'] === 'tracking')
                                            <tr><td data-label="Date">{{ $row->started_at?->format('Y-m-d') ?? '—' }}</td><td data-label="Time">{{ $row->started_at?->format('h:i A') ?? '—' }}</td><td data-label="Driver">{{ $row->driver?->full_name ?? 'Unavailable' }}</td><td data-label="Bus">{{ $row->bus?->bus_name ?? 'Unavailable' }}</td><td data-label="Route">{{ $row->route?->route_name ?? 'Not specified' }}</td><td data-label="Status">{{ $row->ended_at ? 'Completed' : ucfirst($row->trip_status) }}</td></tr>
                                        @elseif ($section['id'] === 'qr')
                                            <tr><td data-label="Date">{{ $row->logged_at?->format('Y-m-d') ?? '—' }}</td><td data-label="Time">{{ $row->logged_at?->format('h:i A') ?? '—' }}</td><td data-label="Result">{{ $row->action_type_label }}</td><td data-label="Student">{{ $row->student?->full_name ?? 'Not identified' }}</td><td data-label="Driver">{{ $row->driver?->full_name ?? 'Unavailable' }}</td><td data-label="Bus">{{ $row->bus?->bus_name ?? 'Unavailable' }}</td></tr>
                                        @elseif ($section['id'] === 'wait')
                                            <tr><td data-label="Date">{{ $row->requested_at?->format('Y-m-d') ?? '—' }}</td><td data-label="Time">{{ $row->requested_at?->format('h:i A') ?? '—' }}</td><td data-label="Student">{{ $row->student?->full_name ?? 'Unavailable' }}</td><td data-label="Bus">{{ $row->bus?->bus_name ?? 'Unavailable' }}</td><td data-label="Pickup Point">{{ $row->pickupPoint?->pickup_point_name ?? 'Unavailable' }}</td><td data-label="Outcome">{{ $row->lifecycle_status ? ucwords(str_replace('_', ' ', $row->lifecycle_status)) : ($row->driver_response ? ucwords(str_replace('_', ' ', $row->driver_response)) : 'Pending') }}</td></tr>
                                        @elseif ($section['id'] === 'notifications')
                                            @php $delivery = $row->failed_at ? ($row->sent_at ? 'Partial failure' : 'Failed') : ($row->sent_at ? 'Delivered' : 'Pending'); @endphp
                                            <tr><td data-label="Date">{{ $row->created_at?->format('Y-m-d') ?? '—' }}</td><td data-label="Time">{{ $row->created_at?->format('h:i A') ?? '—' }}</td><td data-label="Type">{{ ucwords(str_replace('_', ' ', $row->type)) }}</td><td data-label="Recipient">{{ $row->user?->display_name ?? 'Unavailable' }}</td><td data-label="Delivery">{{ $delivery }}</td><td data-label="Trip">{{ $row->trip_id ? '#'.$row->trip_id : '—' }}</td></tr>
                                        @else
                                            <tr><td data-label="Date">{{ $row->detected_at?->format('Y-m-d') ?? '—' }}</td><td data-label="Time">{{ $row->detected_at?->format('h:i A') ?? '—' }}</td><td data-label="Driver">{{ $row->driver?->full_name ?? 'Unavailable' }}</td><td data-label="Bus">{{ $row->bus?->bus_name ?? 'Unavailable' }}</td><td data-label="Speed">{{ $row->detected_speed_kmh }} km/h</td><td data-label="Limit">{{ $row->speed_limit_kmh }} km/h</td></tr>
                                        @endif
                                    @endforeach
                                    </tbody></table></div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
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
                        <div class="analytics-day-chart-track d-flex align-items-end gap-2">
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
                        <div class="d-grid gap-2">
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

                    @php
                        $waitRequestStatusTotal = (int) $waitRequestStatusChart->sum('total');
                        $waitRequestDonutColors = [
                            'Wait 5 minutes' => '#198754',
                            'Wait 10 minutes' => '#75b798',
                            'Cannot wait' => '#ffc107',
                            'Done' => '#0d6efd',
                        ];
                        $waitRequestDonutPosition = 0;
                        $waitRequestDonutSegments = [];

                        foreach ($waitRequestStatusChart as $item) {
                            $itemTotal = (int) $item['total'];
                            $itemPercent = $waitRequestStatusTotal > 0 ? ($itemTotal / $waitRequestStatusTotal) * 100 : 0;
                            $segmentEnd = $waitRequestDonutPosition + $itemPercent;

                            if ($itemTotal > 0) {
                                $waitRequestDonutSegments[] = sprintf(
                                    '%s %.4f%% %.4f%%',
                                    $waitRequestDonutColors[$item['label']] ?? '#6c757d',
                                    $waitRequestDonutPosition,
                                    $segmentEnd
                                );
                            }

                            $waitRequestDonutPosition = $segmentEnd;
                        }

                        $waitRequestDonutStyle = $waitRequestDonutSegments === []
                            ? '#e9ecef 0 100%'
                            : implode(', ', $waitRequestDonutSegments);
                    @endphp

                    <div class="analytics-donut-layout">
                        <div class="analytics-donut" style="--analytics-donut-segments: {{ $waitRequestDonutStyle }};">
                            <div class="analytics-donut-center">
                                <div class="analytics-donut-total">{{ $waitRequestStatusTotal }}</div>
                                <div class="analytics-donut-caption">requests</div>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            @foreach ($waitRequestStatusChart as $item)
                                @php
                                    $itemTotal = (int) $item['total'];
                                    $itemPercent = $waitRequestStatusTotal > 0 ? round(($itemTotal / $waitRequestStatusTotal) * 100) : 0;
                                @endphp
                                <div class="d-flex align-items-center justify-content-between gap-3">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="analytics-legend-dot" style="--legend-color: {{ $waitRequestDonutColors[$item['label']] ?? '#6c757d' }};"></span>
                                        <span class="fw-semibold text-truncate">{{ $item['label'] }}</span>
                                    </div>
                                    <span class="text-muted small text-nowrap">{{ $itemTotal }} ({{ $itemPercent }}%)</span>
                                </div>
                            @endforeach
                        </div>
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
                        <div class="d-grid gap-2">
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

    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-2 mb-3 analytics-print-section-heading">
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
                        <div class="d-grid gap-2">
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
                        <div class="d-grid gap-2">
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

    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-2 mb-3 analytics-print-section-heading">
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

    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-2 mb-3 analytics-print-section-heading">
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
                        @php
                            $boardingSourceDonutColors = [
                                'QR Boardings' => '#198754',
                                'Non-QR Boardings' => '#ffc107',
                                'Other Sources' => '#6c757d',
                            ];
                            $boardingSourceDonutPosition = 0;
                            $boardingSourceDonutSegments = [];

                            foreach ($boardingSourceBreakdown as $item) {
                                $itemTotal = (int) $item['total'];
                                $itemPercent = $totalFilteredBoardingCount > 0 ? ($itemTotal / $totalFilteredBoardingCount) * 100 : 0;
                                $segmentEnd = $boardingSourceDonutPosition + $itemPercent;

                                if ($itemTotal > 0) {
                                    $boardingSourceDonutSegments[] = sprintf(
                                        '%s %.4f%% %.4f%%',
                                        $boardingSourceDonutColors[$item['label']] ?? '#6c757d',
                                        $boardingSourceDonutPosition,
                                        $segmentEnd
                                    );
                                }

                                $boardingSourceDonutPosition = $segmentEnd;
                            }

                            $boardingSourceDonutStyle = $boardingSourceDonutSegments === []
                                ? '#e9ecef 0 100%'
                                : implode(', ', $boardingSourceDonutSegments);
                        @endphp

                        <div class="analytics-donut-layout">
                            <div class="analytics-donut" style="--analytics-donut-segments: {{ $boardingSourceDonutStyle }};">
                                <div class="analytics-donut-center">
                                    <div class="analytics-donut-total">{{ $totalFilteredBoardingCount }}</div>
                                    <div class="analytics-donut-caption">boardings</div>
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                @foreach ($boardingSourceBreakdown as $item)
                                    @php
                                        $itemTotal = (int) $item['total'];
                                        $itemPercent = $totalFilteredBoardingCount > 0 ? round(($itemTotal / $totalFilteredBoardingCount) * 100) : 0;
                                        $shouldHideEmptyOtherSource = $item['label'] === 'Other Sources' && $itemTotal === 0;
                                    @endphp
                                    @continue($shouldHideEmptyOtherSource)
                                    <div class="d-flex align-items-center justify-content-between gap-3">
                                        <div class="d-flex align-items-center gap-2 min-w-0">
                                            <span class="analytics-legend-dot" style="--legend-color: {{ $boardingSourceDonutColors[$item['label']] ?? '#6c757d' }};"></span>
                                            <span class="fw-semibold text-truncate">{{ $item['label'] }}</span>
                                        </div>
                                        <span class="text-muted small text-nowrap">{{ $itemTotal }} ({{ $itemPercent }}%)</span>
                                    </div>
                                @endforeach
                            </div>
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
</div>
@endsection
