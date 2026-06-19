@extends('layouts.app')

@section('content')
@php
    $adminUser = $user ?? auth()->user();
    $barangayName = $adminUser?->barangay?->name ?? 'Barangay Admin';

    $summaryCards = [
        [
            'label' => 'Total Students',
            'value' => $totalStudents ?? '&mdash;',
            'icon' => 'ST',
            'route' => route('admin.students.index'),
        ],
        [
            'label' => 'Total Parents',
            'value' => $totalParents ?? '&mdash;',
            'icon' => 'PA',
            'route' => route('admin.parents.index'),
        ],
        [
            'label' => 'Total Drivers',
            'value' => $totalDrivers ?? '&mdash;',
            'icon' => 'DR',
            'route' => route('admin.drivers.index'),
        ],
        [
            'label' => 'Total Buses',
            'value' => $totalBuses ?? '&mdash;',
            'icon' => 'BU',
            'route' => route('admin.buses.index'),
        ],
    ];

    $managementModules = [
        [
            'title' => 'Manage Students',
            'description' => 'Review registrations, approvals, and student records.',
            'icon' => 'ST',
            'meta' => ($totalStudents ?? '&mdash;') . ' students',
            'route' => route('admin.students.index'),
        ],
        [
            'title' => 'Manage Parents',
            'description' => 'Verify parent accounts and linked student requests.',
            'icon' => 'PA',
            'meta' => ($totalParents ?? '&mdash;') . ' parents',
            'route' => route('admin.parents.index'),
        ],
        [
            'title' => 'Manage Drivers',
            'description' => 'Create, update, restore, and maintain driver accounts.',
            'icon' => 'DR',
            'meta' => ($totalDrivers ?? '&mdash;') . ' drivers',
            'route' => route('admin.drivers.index'),
        ],
        [
            'title' => 'Manage Buses',
            'description' => 'Maintain bus records, status, capacity, and route assignment.',
            'icon' => 'BU',
            'meta' => ($totalBuses ?? '&mdash;') . ' buses',
            'route' => route('admin.buses.index'),
        ],
        [
            'title' => 'Manage Routes',
            'description' => 'Maintain route records and route map groundwork.',
            'icon' => 'RT',
            'meta' => ($totalRoutes ?? '&mdash;') . ' routes',
            'route' => route('admin.routes.index'),
        ],
        [
            'title' => 'Manage Schedules',
            'description' => 'Set route schedules, active days, and operating times.',
            'icon' => 'SC',
            'meta' => ($totalSchedules ?? '&mdash;') . ' schedules',
            'route' => route('admin.schedules.index'),
        ],
        [
            'title' => 'Pickup Points',
            'description' => 'Manage route-linked pickup points and pickup radius settings.',
            'icon' => 'PP',
            'meta' => ($totalPickupPoints ?? '&mdash;') . ' pickup points',
            'route' => route('admin.pickup-points.index'),
        ],
    ];

    $overviewActiveTrips = $activeTrips ?? null;
    $overviewAvailableBuses = $availableBuses ?? null;
    $overviewWaitingRequests = $waitingRequests ?? null;

    $systemOverviewCards = [
        [
            'label' => 'Active Trips',
            'value' => $overviewActiveTrips ?? '&mdash;',
            'icon' => 'TR',
            'progress' => is_numeric($overviewActiveTrips) ? min(100, max(0, (int) $overviewActiveTrips * 10)) : 0,
        ],
        [
            'label' => 'Available Buses',
            'value' => $overviewAvailableBuses ?? '&mdash;',
            'icon' => 'AV',
            'progress' => is_numeric($overviewAvailableBuses) ? min(100, max(0, (int) $overviewAvailableBuses * 10)) : 0,
        ],
        [
            'label' => 'Waiting Requests',
            'value' => $overviewWaitingRequests ?? '&mdash;',
            'icon' => 'WR',
            'progress' => is_numeric($overviewWaitingRequests) ? min(100, max(0, (int) $overviewWaitingRequests * 10)) : 0,
        ],
    ];

    $systemTools = [
        [
            'title' => 'Announcements',
            'description' => 'Post and manage barangay service announcements.',
            'icon' => 'AN',
            'meta' => ($activeAnnouncements ?? '&mdash;') . ' active',
            'route' => route('admin.announcements.index'),
        ],
        [
            'title' => 'Audit Logs',
            'description' => 'Review operational source records and system actions.',
            'icon' => 'AL',
            'meta' => 'Open records',
            'route' => route('admin.audit-logs.index'),
        ],
        [
            'title' => 'Trip History',
            'description' => 'Review completed trips and boarding records.',
            'icon' => 'TH',
            'meta' => ($activeTrips ?? '&mdash;') . ' active trips',
            'route' => route('admin.trip-history.index'),
        ],
        [
            'title' => 'Analytics',
            'description' => 'Open barangay-level operational summaries.',
            'icon' => 'AY',
            'meta' => 'View summaries',
            'route' => route('admin.analytics.index'),
        ],
        [
            'title' => 'Overspeed Monitoring',
            'description' => 'Manage speed limits and review overspeed events.',
            'icon' => 'OS',
            'meta' => ($overspeedEvents ?? '&mdash;') . ' events',
            'route' => route('admin.overspeed.index'),
        ],
        [
            'title' => 'Live Monitoring',
            'description' => 'Open read-only live bus monitoring when needed.',
            'icon' => 'LM',
            'meta' => 'Read-only live view',
            'route' => route('admin.live-monitoring.index'),
        ],
        [
            'title' => 'Student Feedback',
            'description' => 'Review submitted reports and student concerns.',
            'icon' => 'SF',
            'meta' => ($submittedFeedback ?? '&mdash;') . ' submitted',
            'route' => route('admin.feedback.index'),
        ],
    ];
@endphp

<style>
    .admin-dashboard {
        --psau-green: #1f5f3b;
        --psau-green-dark: #17472d;
        --psau-green-soft: #e8f3ec;
        --psau-yellow: #f4c542;
    }

    body > nav.admin-topbar > .container,
    .admin-dashboard.container {
        max-width: 1180px;
    }

    body > main.py-4 {
        padding-top: 0 !important;
    }

    .admin-dashboard {
        padding-top: 2rem !important;
    }

    .admin-hero {
        background:
            linear-gradient(135deg, rgba(232, 243, 236, 0.98), rgba(255, 255, 255, 0.98)),
            linear-gradient(90deg, var(--psau-green), var(--psau-green-dark));
        border-left: 8px solid var(--psau-green);
    }

    .admin-card {
        border: 1px solid rgba(31, 95, 59, 0.06) !important;
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    }

    .admin-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 .75rem 1.5rem rgba(31, 95, 59, 0.10) !important;
        border-color: rgba(31, 95, 59, 0.22) !important;
    }

    .admin-link-card {
        color: inherit;
    }

    .admin-link-card:focus-visible {
        outline: none;
    }

    .admin-link-card:focus-visible .admin-card {
        outline: 3px solid rgba(244, 197, 66, 0.65);
        outline-offset: 3px;
    }

    .admin-icon {
        width: 52px;
        height: 52px;
        background-color: var(--psau-green-soft);
        color: var(--psau-green);
        font-size: 0.95rem;
    }

    .admin-icon-sm {
        width: 42px;
        height: 42px;
        background-color: var(--psau-green-soft);
        color: var(--psau-green);
        font-size: 0.82rem;
    }

    .admin-action-pill {
        border-radius: 999px;
        background-color: var(--psau-green);
        color: #ffffff;
    }

    .admin-action-pill:hover {
        background-color: var(--psau-green-dark);
        color: #ffffff;
    }

    .activity-table th {
        color: #475569;
        font-size: .78rem;
        letter-spacing: .03em;
        text-transform: uppercase;
    }

    .activity-table td,
    .activity-table th {
        padding-top: .9rem;
        padding-bottom: .9rem;
    }

    .activity-table tbody tr {
        transition: background-color 0.16s ease;
    }

    .activity-table tbody tr:hover {
        background-color: #f6fbf8;
    }

    @media (max-width: 767.98px) {
        body > main.py-4 {
            padding-top: 73px !important;
        }

        .admin-dashboard {
            padding-top: 1rem !important;
            padding-bottom: 1.5rem !important;
        }

        .admin-hero {
            border-left-width: 6px;
            border-radius: 14px !important;
            margin-bottom: 1rem !important;
        }

        .admin-hero .p-4,
        .admin-hero .p-lg-5 {
            padding: 1rem !important;
        }

        .admin-hero .display-6 {
            font-size: 1.7rem;
            line-height: 1.15;
            margin-bottom: .75rem !important;
        }

        .admin-dashboard .row.g-3,
        .admin-dashboard .row.g-lg-4 {
            --bs-gutter-y: 1rem;
            --bs-gutter-x: 1rem;
        }

        .admin-dashboard .mb-5 {
            margin-bottom: 1.25rem !important;
        }

        .admin-dashboard .mb-4 {
            margin-bottom: 1rem !important;
        }

        .admin-dashboard .mt-1 {
            margin-top: 1rem !important;
        }

        .admin-dashboard .rounded-4 {
            border-radius: 14px !important;
        }

        .admin-dashboard .card-body,
        .admin-dashboard .card-body.p-4 {
            padding: 1rem !important;
        }

        .admin-card:hover {
            transform: none;
        }

        .admin-icon {
            width: 44px;
            height: 44px;
            font-size: .78rem;
        }

        .admin-icon-sm {
            width: 38px;
            height: 38px;
            font-size: .7rem;
        }

        .admin-dashboard .display-5 {
            font-size: 2rem;
        }

        .admin-dashboard h2.h4 {
            font-size: 1.25rem;
        }

        .admin-dashboard h3.h5,
        .admin-dashboard h2.h5 {
            font-size: 1.08rem;
        }

        .admin-dashboard h1,
        .admin-dashboard h2,
        .admin-dashboard h3,
        .admin-dashboard .fw-semibold,
        .admin-dashboard .fw-bold {
            overflow-wrap: anywhere;
        }

        .admin-dashboard .btn {
            min-height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .admin-dashboard .d-flex.justify-content-between.align-items-start.gap-3 {
            gap: .75rem !important;
        }

        .activity-table,
        .activity-table tbody,
        .activity-table tr,
        .activity-table td {
            display: block;
            width: 100%;
        }

        .activity-table thead {
            display: none;
        }

        .activity-table tbody tr {
            border: 1px solid #e5ede8;
            border-radius: 12px;
            padding: .85rem;
            margin-bottom: .75rem;
            background: #ffffff;
        }

        .activity-table tbody tr:last-child {
            margin-bottom: 0;
        }

        .activity-table td {
            border: 0;
            padding: .2rem 0;
            text-align: left !important;
        }

        .activity-table td::before {
            display: block;
            color: #64748b;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .03em;
            text-transform: uppercase;
        }

        .activity-table td:nth-child(1)::before {
            content: 'Type';
        }

        .activity-table td:nth-child(2)::before {
            content: 'Details';
        }

        .activity-table td:nth-child(3)::before {
            content: 'Date';
        }

        .activity-table td[colspan]::before {
            content: '';
        }
    }
</style>

<div class="admin-dashboard container py-4 py-lg-5">
    <div class="admin-hero rounded-4 shadow-sm mb-5 overflow-hidden">
        <div class="p-4 p-lg-5">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4">
                <div>
                    <div class="text-uppercase fw-semibold small mb-2" style="color: #1f5f3b; letter-spacing: .04em;">
                        Barangay Admin Control Center
                    </div>
                    <h1 class="display-6 fw-bold mb-3">
                        Welcome back, {{ $adminUser?->name ?? 'Admin' }}
                    </h1>
                    <p class="text-muted fs-6 mb-0" style="max-width: 760px;">
                        Manage approvals, transport records, communications, and barangay service operations.
                    </p>
                </div>

                <div class="text-lg-end">
                    <span class="badge rounded-pill px-3 py-2 mb-2 shadow-sm" style="background-color: #1f5f3b;">
                        {{ $barangayName }}
                    </span>
                    <div class="text-muted small">
                        {{ now()->format('F d, Y') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 g-lg-4 mb-5">
        @foreach ($summaryCards as $card)
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ $card['route'] }}" class="admin-link-card text-decoration-none">
                    <div class="admin-card card shadow-sm rounded-4 h-100">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start gap-3">
                                <div>
                                    <p class="text-muted small fw-semibold mb-3">{{ $card['label'] }}</p>
                                    <div class="display-5 fw-bold lh-1 mb-2" style="color: #1f5f3b;">
                                        {!! $card['value'] !!}
                                    </div>
                                    <div class="small text-muted">Open records</div>
                                </div>
                                <div class="admin-icon rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0">
                                    {{ $card['icon'] }}
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-2 mb-3">
        <div>
            <h2 class="h4 fw-bold mb-1">Management Modules</h2>
            <p class="text-muted mb-0">Open the main records and workflows for your barangay.</p>
        </div>
    </div>

    <div class="row g-3 g-lg-4 mb-5">
        @foreach ($managementModules as $module)
            <div class="col-12 col-md-6 col-xl-4">
                <a href="{{ $module['route'] }}" class="admin-link-card text-decoration-none">
                    <div class="admin-card card shadow-sm rounded-4 h-100">
                        <div class="card-body p-4 d-flex flex-column">
                            <div class="d-flex align-items-start gap-3 mb-4">
                                <div class="admin-icon rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0">
                                    {{ $module['icon'] }}
                                </div>
                                <div>
                                    <h3 class="h5 fw-bold mb-2">{{ $module['title'] }}</h3>
                                    <p class="text-muted small mb-0 lh-base">{{ $module['description'] }}</p>
                                    <div class="small fw-semibold mt-2" style="color: #1f5f3b;">
                                        {!! $module['meta'] !!}
                                    </div>
                                </div>
                            </div>

                            <div class="mt-auto">
                                <span class="btn btn-sm admin-action-pill px-4">
                                    Manage
                                </span>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="row g-3 g-lg-4 mb-5">
        <div class="col-12 col-xl-5">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2 class="h5 fw-bold mb-1">System Overview</h2>
                            <p class="text-muted small mb-0">Light operational summary only.</p>
                        </div>
                        <span class="badge text-dark rounded-pill px-3 py-2" style="background-color: #f4c542;">Overview</span>
                    </div>

                    <div class="row g-3">
                        @foreach ($systemOverviewCards as $overview)
                            <div class="col-12 col-sm-4 col-xl-12">
                                <div class="rounded-4 p-3 bg-light">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="admin-icon-sm rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0">
                                            {{ $overview['icon'] }}
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-center gap-3 mb-2">
                                                <div class="text-muted small fw-semibold">{{ $overview['label'] }}</div>
                                                <div class="h4 fw-bold mb-0" style="color: #1f5f3b;">{!! $overview['value'] !!}</div>
                                            </div>
                                            <div class="progress" role="progressbar" aria-label="{{ $overview['label'] }}" aria-valuenow="{{ $overview['progress'] }}" aria-valuemin="0" aria-valuemax="100" style="height: 5px;">
                                                <div class="progress-bar" style="width: {{ $overview['progress'] }}%; background-color: #1f5f3b;"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-7">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
                        <div>
                            <h2 class="h5 fw-bold mb-1">Recent Activity</h2>
                            <p class="text-muted small mb-0">Approvals, trips, and boarding activity when available.</p>
                        </div>
                        <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-sm btn-outline-success rounded-pill px-3">
                            View Logs
                        </a>
                    </div>

                    <div class="table-responsive">
                        <table class="activity-table table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Type</th>
                                    <th>Details</th>
                                    <th class="text-end">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse (($recentActivities ?? []) as $activity)
                                    <tr>
                                        <td class="fw-semibold">{{ $activity['type'] ?? 'Activity' }}</td>
                                        <td>
                                            @if (isset($activity['details']))
                                                {{ $activity['details'] }}
                                            @else
                                                &mdash;
                                            @endif
                                        </td>
                                        <td class="text-end text-muted">
                                            @if (isset($activity['date']))
                                                {{ $activity['date'] }}
                                            @else
                                                &mdash;
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-5">
                                            No recent activity data is available yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-2 mb-3">
        <div>
            <h2 class="h4 fw-bold mb-1">System Tools</h2>
            <p class="text-muted mb-0">Secondary admin areas for communication, reporting, and monitoring.</p>
        </div>
    </div>

    <div class="row g-3 g-lg-4">
        @foreach ($systemTools as $tool)
            <div class="col-12 col-md-6 col-xl-4">
                <a href="{{ $tool['route'] }}" class="admin-link-card text-decoration-none">
                    <div class="admin-card card shadow-sm rounded-4 h-100">
                        <div class="card-body p-4 d-flex flex-column">
                            <div class="d-flex align-items-start gap-3 mb-3">
                                <div class="admin-icon-sm rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0">
                                    {{ $tool['icon'] }}
                                </div>
                                <div>
                                    <h3 class="h5 fw-bold mb-2">{{ $tool['title'] }}</h3>
                                    <p class="text-muted small mb-0 lh-base">{{ $tool['description'] }}</p>
                                    <div class="small fw-semibold mt-2" style="color: #1f5f3b;">
                                        {!! $tool['meta'] !!}
                                    </div>
                                </div>
                            </div>

                            <div class="mt-auto">
                                <span class="btn btn-sm btn-outline-success rounded-pill px-3">
                                    Open
                                </span>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="row g-3 g-lg-4 mt-1">
        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                        <div>
                            <h2 class="h5 fw-bold mb-1">Latest Announcements</h2>
                            <p class="text-muted small mb-0">Active announcements for this barangay.</p>
                        </div>
                        <a href="{{ route('admin.announcements.index') }}" class="btn btn-sm btn-outline-success rounded-pill px-3">
                            Manage
                        </a>
                    </div>

                    <div class="list-group list-group-flush">
                        @forelse (($recentAnnouncements ?? []) as $announcement)
                            <div class="list-group-item px-0">
                                <div class="fw-semibold">{{ $announcement->title }}</div>
                                <div class="small text-muted">
                                    {{ optional($announcement->published_at ?? $announcement->created_at)->format('M d, Y h:i A') }}
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted py-4">
                                No active announcements yet.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                        <div>
                            <h2 class="h5 fw-bold mb-1">Latest Feedback</h2>
                            <p class="text-muted small mb-0">Recent student reports and concerns.</p>
                        </div>
                        <a href="{{ route('admin.feedback.index') }}" class="btn btn-sm btn-outline-success rounded-pill px-3">
                            Review
                        </a>
                    </div>

                    <div class="list-group list-group-flush">
                        @forelse (($recentFeedback ?? []) as $feedback)
                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between align-items-start gap-3">
                                    <div>
                                        <div class="fw-semibold">{{ $feedback->subject }}</div>
                                        <div class="small text-muted">
                                            {{ $feedback->student?->full_name ?? 'Student' }} - {{ ucfirst($feedback->category) }}
                                        </div>
                                    </div>
                                    <span class="badge rounded-pill text-bg-light">
                                        {{ ucfirst($feedback->status) }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted py-4">
                                No student feedback yet.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
