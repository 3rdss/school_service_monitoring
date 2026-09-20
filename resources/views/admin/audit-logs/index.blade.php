@extends('layouts.app')

@section('content')
<style>
    .audit-admin-page { --audit-green:#17653b; --audit-soft:#e7f3eb; --audit-line:#d7e4dc; --audit-ink:#13221a; }
    .audit-admin-header,.audit-admin-panel { border:1px solid var(--audit-line)!important; border-radius:1rem; box-shadow:none!important; }
    .audit-admin-header { padding:1.55rem 1.7rem; border-left:6px solid var(--audit-green)!important; background:#fff; }
    .audit-admin-heading { display:flex; align-items:flex-start; gap:1rem; }
    .audit-admin-icon { width:3.35rem; height:3.35rem; display:grid; place-items:center; flex:0 0 auto; color:var(--audit-green); background:var(--audit-soft); border-radius:.9rem; }
    .audit-admin-icon svg { width:1.8rem; height:1.8rem; }
    .audit-admin-eyebrow { color:#087f48; font-size:.78rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; }
    .audit-admin-count { color:#516159; font-size:.88rem; font-weight:600; }
    .audit-admin-count strong { color:var(--audit-green); font-size:1rem; font-weight:800; }
    .audit-admin-page .form-control,.audit-admin-page .form-select,.audit-admin-page .btn { min-height:44px; }
    .audit-admin-actions { display:flex; flex-wrap:wrap; gap:.55rem; }
    .audit-admin-table { min-width: 1180px; }
    .audit-admin-date { width: 7rem; white-space: nowrap; }
    .audit-admin-time { width: 6rem; white-space: nowrap; }
    .audit-admin-activity { min-width:18rem; max-width:38rem; white-space:normal; overflow-wrap:anywhere; }
    .audit-admin-action-badge { display:inline-flex; width:max-content; max-width:100%; padding:.36rem .68rem; border:1px solid #c9d9cf; border-radius:999px; color:#245b3b; background:#edf5f0; font-size:.76rem; font-weight:700; white-space:normal; }
    .audit-print-only {
        display: none;
    }

    @media (hover:hover) and (pointer:fine) { .audit-admin-page .btn { transition:transform .16s ease,box-shadow .16s ease; } .audit-admin-page .btn:hover { transform:translateY(-2px); box-shadow:0 .45rem 1rem rgba(20,70,43,.12); } }

    @media (max-width:767.98px) {
        .audit-admin-page { padding-top:1.4rem!important; }
        .audit-admin-header,.audit-admin-panel { border-radius:.85rem; }
        .audit-admin-header { padding:1.15rem; }
        .audit-admin-icon { width:3rem; height:3rem; }
        .audit-admin-actions { width:100%; }
        .audit-admin-actions .btn { flex:1 1 calc(50% - .55rem); }
        .audit-admin-actions .audit-back-action { order:-1; flex-basis:100%; }
        .audit-admin-table { min-width:0; }
        .audit-admin-table,.audit-admin-table thead,.audit-admin-table tbody,.audit-admin-table tr,.audit-admin-table th,.audit-admin-table td { display:block; width:100%; }
        .audit-admin-table thead { position:absolute; width:1px; height:1px; overflow:hidden; clip:rect(0 0 0 0); }
        .audit-admin-table tbody tr { overflow:hidden; margin-bottom:.9rem; border:1px solid var(--audit-line); border-radius:.8rem; background:#fff; }
        .audit-admin-table tbody tr:last-child { margin-bottom:0; }
        .audit-admin-table td { display:grid; grid-template-columns:minmax(7.2rem,36%) minmax(0,1fr); gap:.75rem; align-items:start; padding:.72rem .85rem; border-width:0 0 1px; overflow-wrap:anywhere; }
        .audit-admin-table td:last-child { border-bottom:0; }
        .audit-admin-table td::before { color:#607066; font-size:.7rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; }
        .audit-admin-table td:nth-child(1)::before { content:"Date"; }
        .audit-admin-table td:nth-child(2)::before { content:"Time"; }
        .audit-admin-table td:nth-child(3)::before { content:"Action"; }
        .audit-admin-table td:nth-child(4)::before { content:"Student"; }
        .audit-admin-table td:nth-child(5)::before { content:"Driver"; }
        .audit-admin-table td:nth-child(6)::before { content:"Bus"; }
        .audit-admin-table td:nth-child(7)::before { content:"Route"; }
        .audit-admin-table td:nth-child(8)::before { content:"Pickup Point"; }
        .audit-admin-table td:nth-child(9)::before { content:"Activity"; }
        .audit-admin-activity { min-width:0; max-width:none; }
    }

    @media (max-width:390px) { .audit-admin-actions .btn { flex-basis:100%; } .audit-admin-table td { grid-template-columns:1fr; gap:.3rem; } }
    @media (prefers-reduced-motion:reduce) { .audit-admin-page .btn { transition:none!important; } }

    @media print {
        @page {
            margin: 12mm;
        }

        body {
            background: #ffffff !important;
        }

        .admin-navbar,
        .admin-mobile-header,
        .admin-sidebar,
        .admin-menu,
        .audit-no-print,
        .btn,
        form,
        nav {
            display: none !important;
        }

        .container {
            max-width: none !important;
            width: 100% !important;
            padding: 0 !important;
        }

        .audit-print-only {
            display: block !important;
        }

        .card {
            break-inside: avoid;
            box-shadow: none !important;
            border: 1px solid #dee2e6 !important;
        }

        .card-header,
        .card-body {
            padding: .75rem !important;
        }

        .table {
            font-size: .76rem;
        }

        .badge {
            border: 1px solid #adb5bd;
            color: #000000 !important;
            background: #ffffff !important;
        }
    }
</style>

@php
    $selectedActionType = request('action_type');
    $selectedActionLabel = $selectedActionType
        ? collect($availableActionTypes)->firstWhere('value', $selectedActionType)['label'] ?? $selectedActionType
        : 'All Action Types';
@endphp

<div class="container py-5 audit-admin-page">
    <div class="audit-admin-header d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div class="audit-admin-heading">
            <span class="audit-admin-icon">@include('partials.admin-dashboard-icon', ['name' => 'audit'])</span>
            <div>
                <div class="audit-admin-eyebrow mb-1">Operational Records</div>
                <h1 class="h2 fw-bold mb-1">Audit Logs</h1>
                <p class="text-muted mb-0">Review recorded transport activity within your Company.</p>
            </div>
        </div>

        <div class="audit-admin-actions audit-no-print">
            <a
                href="{{ route('admin.audit-logs.print', request()->only(['action_type', 'logged_date', 'search'])) }}"
                class="btn btn-outline-success audit-print-action"
            >
                Print Report
            </a>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary audit-back-action">
                Back to Dashboard
            </a>
            <a href="{{ route('admin.trip-history.index') }}" class="btn btn-outline-primary audit-history-action">
                View Trip History
            </a>
        </div>
    </div>

    <div class="audit-print-only mb-3 small text-muted">
        <div><strong>Printed:</strong> {{ now('Asia/Manila')->format('M d, Y h:i A') }}</div>
        <div><strong>Action Type:</strong> {{ $selectedActionLabel }}</div>
        <div><strong>Logged Date:</strong> {{ request('logged_date') ?: 'All Dates' }}</div>
        <div><strong>Search:</strong> {{ request('search') ?: 'None' }}</div>
    </div>

    <div class="card audit-admin-panel mb-4 audit-no-print">
        <div class="card-header">
            <strong>Filters</strong>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.audit-logs.index') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="action_type" class="form-label">Action Type</label>
                        <select name="action_type" id="action_type" class="form-select">
                            <option value="">All Action Types</option>
                            @foreach ($availableActionTypes as $actionType)
                                <option value="{{ $actionType['value'] }}" {{ request('action_type') === $actionType['value'] ? 'selected' : '' }}>
                                    {{ $actionType['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="logged_date" class="form-label">Logged Date</label>
                        <input
                            type="date"
                            name="logged_date"
                            id="logged_date"
                            class="form-control"
                            value="{{ request('logged_date') }}"
                        >
                    </div>

                    <div class="col-md-4">
                        <label for="search" class="form-label">Search</label>
                        <input
                            type="text"
                            name="search"
                            id="search"
                            class="form-control"
                            value="{{ request('search') }}"
                            placeholder="Search student, driver, bus, route, pickup point, or description"
                        >
                    </div>

                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-success flex-fill">
                            Apply Filters
                        </button>

                        <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-outline-secondary flex-fill">
                            Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card audit-admin-panel">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <strong>Audit Log Records</strong>
            <span class="audit-admin-count"><strong>{{ $auditLogs->count() }}</strong> {{ Str::plural('record', $auditLogs->count()) }} shown on this page</span>
        </div>
        <div class="card-body">
            @if ($auditLogs->isEmpty())
                <p class="text-muted mb-0">No audit logs found for the selected filters.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered align-middle audit-admin-table">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Action Type</th>
                                <th>Student</th>
                                <th>Driver</th>
                                <th>Bus</th>
                                <th>Route</th>
                                <th>Pickup Point</th>
                                <th>Activity</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($auditLogs as $log)
                                <tr>
                                    <td class="audit-admin-date">{{ $log->logged_at?->format('Y-m-d') ?? '—' }}</td>
                                    <td class="audit-admin-time">{{ $log->logged_at?->format('h:i A') ?? '—' }}</td>
                                    <td>
                                        <span class="audit-admin-action-badge">
                                            {{ $log->action_type_label }}
                                        </span>
                                    </td>
                                    <td>{{ $log->student?->full_name ?? '—' }}</td>
                                    <td>{{ $log->driver?->full_name ?? '—' }}</td>
                                    <td>{{ $log->bus?->bus_name ?? '—' }}</td>
                                    <td>{{ $log->route?->route_name ?? '—' }}</td>
                                    <td>{{ $log->pickupPoint?->pickup_point_name ?? '—' }}</td>
                                    <td class="audit-admin-activity">{{ $log->human_readable_description }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $auditLogs->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
