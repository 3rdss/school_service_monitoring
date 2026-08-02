@extends('layouts.app')

@section('content')
<style>
    .overspeed-page {
        --safety-green: #1f5f3b;
        --safety-green-soft: #e8f3ec;
        --safety-red: #c93636;
        --safety-red-soft: #fff0f0;
        --safety-line: #d7e4dc;
        --safety-ink: #13221a;
    }

    .overspeed-page-header {
        padding: 1.55rem 1.7rem;
        border: 1px solid var(--safety-line);
        border-left: 6px solid var(--safety-green);
        border-radius: 1rem;
        background: #fff;
    }

    .overspeed-page-heading {
        display: flex;
        align-items: flex-start;
        gap: 1rem;
    }

    .overspeed-page-icon {
        width: 3.35rem;
        height: 3.35rem;
        display: grid;
        place-items: center;
        flex: 0 0 auto;
        color: var(--safety-green);
        background: var(--safety-green-soft);
        border-radius: .9rem;
    }

    .overspeed-page-icon svg {
        width: 1.8rem;
        height: 1.8rem;
    }

    .overspeed-eyebrow {
        color: #087f48;
        font-size: .78rem;
        font-weight: 800;
        letter-spacing: .08em;
        text-transform: uppercase;
    }

    .overspeed-hero {
        background: #f8fbf9;
        border: 1px solid var(--safety-line);
        border-left: 6px solid var(--safety-green);
        border-radius: 18px;
        box-shadow: none !important;
    }

    .speed-limit-sign {
        width: 108px;
        height: 108px;
        border: 9px solid var(--safety-red);
        border-radius: 50%;
        background: #fff;
        color: #17211b;
        flex: 0 0 108px;
    }

    .speed-limit-value {
        font-size: 2rem;
        line-height: 1;
    }

    .safety-summary-card,
    .overspeed-panel {
        border: 1px solid var(--safety-line);
        border-radius: 16px;
        box-shadow: none !important;
    }

    .safety-summary-label {
        color: #647067;
        font-size: .78rem;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase;
    }

    .safety-summary-value {
        color: #17211b;
        font-size: 1.75rem;
        font-weight: 800;
        line-height: 1.1;
    }

    .overspeed-panel .card-header {
        background: #fff;
        border-bottom-color: #e5e9e6;
        padding: 1rem 1.25rem;
    }

    .speed-setting-intro {
        background: var(--safety-green-soft);
        border: 1px solid #d2e7da;
        border-radius: 14px;
    }

    .current-limit-badge {
        background: #fff;
        border: 1px solid #bfd7c8;
        color: var(--safety-green);
        font-size: .85rem;
    }

    .overspeed-table thead th {
        background: #f5f7f6;
        white-space: nowrap;
    }

    .over-limit-badge {
        background: var(--safety-red-soft);
        border: 1px solid #efb8b8;
        color: #9d2424;
    }

    .overspeed-page .form-control,
    .overspeed-page .form-select,
    .overspeed-page .btn {
        min-height: 44px;
    }

    .overspeed-filter-actions {
        display: flex;
        gap: .65rem;
    }

    .overspeed-filter-actions > * {
        flex: 1 1 0;
    }

    .overspeed-coordinate {
        color: #69766e;
        font-size: .9rem;
    }

    @media (hover: hover) and (pointer: fine) {
        .overspeed-page .btn {
            transition: transform .16s ease, box-shadow .16s ease;
        }

        .overspeed-page .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 .45rem 1rem rgba(20, 70, 43, .12);
        }
    }

    @media (max-width: 767.98px) {
        .overspeed-page {
            padding-top: 1.4rem !important;
        }

        .overspeed-page-header {
            padding: 1.15rem;
            border-radius: .85rem;
        }

        .overspeed-page-icon {
            width: 3rem;
            height: 3rem;
        }

        .overspeed-page-header .btn {
            width: 100%;
        }

        .overspeed-hero,
        .overspeed-panel,
        .safety-summary-card {
            border-radius: .85rem;
        }

        .overspeed-table,
        .overspeed-table thead,
        .overspeed-table tbody,
        .overspeed-table tr,
        .overspeed-table th,
        .overspeed-table td {
            display: block;
            width: 100%;
        }

        .overspeed-table thead {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip: rect(0 0 0 0);
        }

        .overspeed-table tbody tr {
            overflow: hidden;
            margin-bottom: .9rem;
            border: 1px solid var(--safety-line);
            border-radius: .8rem;
            background: #fff;
        }

        .overspeed-table tbody tr:last-child {
            margin-bottom: 0;
        }

        .overspeed-table td {
            display: grid;
            grid-template-columns: minmax(7.5rem, 38%) minmax(0, 1fr);
            gap: .75rem;
            align-items: start;
            padding: .72rem .85rem;
            border-width: 0 0 1px;
            overflow-wrap: anywhere;
        }

        .overspeed-table td:last-child {
            border-bottom: 0;
        }

        .overspeed-table td::before {
            color: #607066;
            font-size: .7rem;
            font-weight: 800;
            letter-spacing: .05em;
            text-transform: uppercase;
        }

        .overspeed-table td:nth-child(1)::before { content: "Detected At"; }
        .overspeed-table td:nth-child(2)::before { content: "Driver"; }
        .overspeed-table td:nth-child(3)::before { content: "Bus"; }
        .overspeed-table td:nth-child(4)::before { content: "Trip Reference"; }
        .overspeed-table td:nth-child(5)::before { content: "Detected Speed"; }
        .overspeed-table td:nth-child(6)::before { content: "Speed Limit"; }
        .overspeed-table td:nth-child(7)::before { content: "Over By"; }
        .overspeed-table td:nth-child(8)::before { content: "Latitude"; }
        .overspeed-table td:nth-child(9)::before { content: "Longitude"; }
    }

    @media (max-width: 575.98px) {
        .speed-limit-sign {
            width: 92px;
            height: 92px;
            border-width: 7px;
            flex-basis: 92px;
        }

        .speed-limit-value {
            font-size: 1.65rem;
        }

        .overspeed-filter-actions {
            flex-direction: column;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .overspeed-page .btn {
            transition: none !important;
        }
    }
</style>

@php
    $currentSpeedLimit = (float) ($barangay->overspeed_limit_kmh ?? 40);
@endphp

<div class="container py-5 overspeed-page">
    <div class="overspeed-page-header d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div class="overspeed-page-heading">
            <span class="overspeed-page-icon">@include('partials.admin-dashboard-icon', ['name' => 'speed'])</span>
            <div>
                <div class="overspeed-eyebrow mb-1">Safety Monitoring</div>
                <h1 class="h2 fw-bold mb-1">Overspeed Monitoring</h1>
                <p class="text-muted mb-0">Set the barangay safety threshold and review detected overspeed incidents.</p>
            </div>
        </div>

        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
            Back to Dashboard
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    <section class="overspeed-hero shadow-sm p-4 p-lg-5 mb-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-5">
                <div class="d-flex align-items-center gap-4">
                    <div class="speed-limit-sign d-flex flex-column align-items-center justify-content-center text-center shadow-sm" aria-label="Current speed limit {{ number_format($currentSpeedLimit, 0) }} kilometers per hour">
                        <span class="speed-limit-value fw-bold">{{ number_format($currentSpeedLimit, 0) }}</span>
                        <span class="small fw-bold">km/h</span>
                    </div>
                    <div>
                        <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle mb-2">Safety Control</span>
                        <h2 class="h3 fw-bold mb-2">Current Barangay Speed Limit</h2>
                        <p class="text-muted mb-0">Future driver location updates above this limit can create an overspeed incident.</p>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="row g-3">
                    <div class="col-sm-4">
                        <div class="card safety-summary-card shadow-sm h-100">
                            <div class="card-body p-3">
                                <div class="safety-summary-label mb-2">Events Today</div>
                                <div class="safety-summary-value">{{ $eventsToday }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="card safety-summary-card shadow-sm h-100">
                            <div class="card-body p-3">
                                <div class="safety-summary-label mb-2">Affected Drivers</div>
                                <div class="safety-summary-value">{{ $affectedDrivers }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="card safety-summary-card shadow-sm h-100">
                            <div class="card-body p-3">
                                <div class="safety-summary-label mb-2">Highest Detected</div>
                                <div class="safety-summary-value">{{ number_format($highestDetectedSpeed, 0) }} <span class="fs-6">km/h</span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="card overspeed-panel shadow-sm mb-4">
        <div class="card-header">
            <strong>Speed Limit Setting</strong>
        </div>
        <div class="card-body p-4">
            <div class="row g-4 align-items-stretch">
                <div class="col-lg-5">
                    <div class="speed-setting-intro h-100 p-3 p-md-4">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                            <span class="badge rounded-pill bg-success">Barangay Safety Threshold</span>
                            <span class="badge rounded-pill current-limit-badge">
                                Current limit: {{ number_format($currentSpeedLimit, 0) }} km/h
                            </span>
                        </div>
                        <h3 class="h5 fw-bold mb-2">Set the detection threshold</h3>
                        <p class="text-muted mb-0">
                            Choose a limit appropriate for your barangay routes and local traffic rules. New driver location updates above the saved limit may create an overspeed incident.
                        </p>
                    </div>
                </div>

                <div class="col-lg-7">
                    <form method="POST" action="{{ route('admin.overspeed.speed-limit.update') }}" class="h-100 d-flex flex-column justify-content-center" data-submit-guard="true">
                        @csrf
                        @method('PUT')

                        <div class="row g-3 align-items-end">
                            <div class="col-sm-7">
                                <label for="overspeed_limit_kmh" class="form-label fw-semibold">New Speed Limit (km/h)</label>
                                <input
                                    type="number"
                                    step="1"
                                    min="1"
                                    max="300"
                                    name="overspeed_limit_kmh"
                                    id="overspeed_limit_kmh"
                                    class="form-control form-control-lg @error('overspeed_limit_kmh') is-invalid @enderror"
                                    value="{{ old('overspeed_limit_kmh', number_format($currentSpeedLimit, 0, '.', '')) }}"
                                    required
                                >
                                @error('overspeed_limit_kmh')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-sm-5 d-grid">
                                <button type="submit" class="btn btn-success btn-lg">
                                    Save Limit
                                </button>
                            </div>

                            <div class="col-12">
                                <div class="form-text">
                                    Applies only to future overspeed detections within your barangay.
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card overspeed-panel shadow-sm">
        <div class="card-header">
            <strong>Overspeed Records History</strong>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.overspeed.index') }}" class="row g-3 align-items-end mb-4">
                <div class="col-md-4 col-lg-4">
                    <label for="search" class="form-label">Search Driver or Bus</label>
                    <input
                        type="text"
                        name="search"
                        id="search"
                        class="form-control"
                        value="{{ $search }}"
                        placeholder="Enter driver name or bus name"
                    >
                </div>

                <div class="col-md-2 col-lg-2">
                    <label for="preset" class="form-label">Preset</label>
                    <select name="preset" id="preset" class="form-select">
                        <option value="all" {{ $preset === 'all' ? 'selected' : '' }}>All</option>
                        <option value="today" {{ $preset === 'today' ? 'selected' : '' }}>Today</option>
                        <option value="this_week" {{ $preset === 'this_week' ? 'selected' : '' }}>This Week</option>
                        <option value="this_month" {{ $preset === 'this_month' ? 'selected' : '' }}>This Month</option>
                    </select>
                </div>

                <div class="col-md-2 col-lg-2">
                    <label for="from_date" class="form-label">From Date</label>
                    <input
                        type="date"
                        name="from_date"
                        id="from_date"
                        class="form-control"
                        value="{{ $fromDate }}"
                    >
                </div>

                <div class="col-md-2 col-lg-2">
                    <label for="to_date" class="form-label">To Date</label>
                    <input
                        type="date"
                        name="to_date"
                        id="to_date"
                        class="form-control"
                        value="{{ $toDate }}"
                    >
                </div>

                <div class="col-md-4 col-lg-2 overspeed-filter-actions">
                    <button type="submit" class="btn btn-success">Apply</button>
                    <a href="{{ route('admin.overspeed.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>

            @if ($overspeedEvents->isEmpty())
                <p class="mb-0 text-muted">No overspeed records found yet.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0 overspeed-table">
                        <thead>
                            <tr>
                                <th>Detected At</th>
                                <th>Driver</th>
                                <th>Bus</th>
                                <th>Trip ID</th>
                                <th>Detected Speed</th>
                                <th>Speed Limit</th>
                                <th>Over By</th>
                                <th>Latitude</th>
                                <th>Longitude</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($overspeedEvents as $event)
                                @php
                                    $overBy = max(0, (float) $event->detected_speed_kmh - (float) $event->speed_limit_kmh);
                                @endphp
                                <tr>
                                    <td>{{ $event->detected_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                                    <td>{{ $event->driver?->full_name ?? '—' }}</td>
                                    <td>{{ $event->bus?->bus_name ?? '—' }}</td>
                                    <td>{{ $event->trip_id }}</td>
                                    <td class="fw-bold text-danger">{{ number_format((float) $event->detected_speed_kmh, 2) }} km/h</td>
                                    <td>{{ number_format((float) $event->speed_limit_kmh, 2) }} km/h</td>
                                    <td>
                                        <span class="badge rounded-pill over-limit-badge">
                                            +{{ number_format($overBy, 2) }} km/h
                                        </span>
                                    </td>
                                    <td class="overspeed-coordinate">{{ number_format((float) $event->latitude, 7) }}</td>
                                    <td class="overspeed-coordinate">{{ number_format((float) $event->longitude, 7) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $overspeedEvents->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
