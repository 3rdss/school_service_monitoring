@extends('layouts.app')

@section('content')
@php
    $adminUser = $user ?? auth()->user();

    $summaryCards = [
        [
            'label' => 'Total Students',
            'value' => $totalStudents ?? '&mdash;',
            'icon' => 'students',
            'route' => route('admin.students.index'),
        ],
        [
            'label' => 'Total Parents',
            'value' => $totalParents ?? '&mdash;',
            'icon' => 'parents',
            'route' => route('admin.parents.index'),
        ],
        [
            'label' => 'Total Drivers',
            'value' => $totalDrivers ?? '&mdash;',
            'icon' => 'driver',
            'route' => route('admin.drivers.index'),
        ],
        [
            'label' => 'Total Buses',
            'value' => $totalBuses ?? '&mdash;',
            'icon' => 'bus',
            'route' => route('admin.buses.index'),
        ],
    ];

    $managementModules = [
        [
            'title' => 'Manage Students',
            'description' => 'Review registrations, approvals, and student records.',
            'icon' => 'students',
            'meta' => ($totalStudents ?? '&mdash;') . ' students',
            'route' => route('admin.students.index'),
        ],
        [
            'title' => 'Manage Parents',
            'description' => 'Verify parent accounts and linked student requests.',
            'icon' => 'parents',
            'meta' => ($totalParents ?? '&mdash;') . ' parents',
            'route' => route('admin.parents.index'),
        ],
        [
            'title' => 'Manage Drivers',
            'description' => 'Create, update, restore, and maintain driver accounts.',
            'icon' => 'driver',
            'meta' => ($totalDrivers ?? '&mdash;') . ' drivers',
            'route' => route('admin.drivers.index'),
        ],
        [
            'title' => 'Manage Buses',
            'description' => 'Maintain bus records, status, capacity, and route assignment.',
            'icon' => 'bus',
            'meta' => ($totalBuses ?? '&mdash;') . ' buses',
            'route' => route('admin.buses.index'),
        ],
        [
            'title' => 'Manage Routes',
            'description' => 'Maintain route records and route map groundwork.',
            'icon' => 'route',
            'meta' => ($totalRoutes ?? '&mdash;') . ' routes',
            'route' => route('admin.routes.index'),
        ],
        [
            'title' => 'Manage Schedules',
            'description' => 'Set route schedules, active days, and operating times.',
            'icon' => 'schedule',
            'meta' => ($totalSchedules ?? '&mdash;') . ' schedules',
            'route' => route('admin.schedules.index'),
        ],
        [
            'title' => 'Pickup Points',
            'description' => 'Manage route-linked pickup points and pickup radius settings.',
            'icon' => 'pickup',
            'meta' => ($totalPickupPoints ?? '&mdash;') . ' pickup points',
            'route' => route('admin.pickup-points.index'),
        ],
    ];

    if ($adminUser?->barangay?->is_test) {
        $managementModules[] = [
            'title' => 'Reviewer Account Provisioning',
            'description' => 'Provision isolated Student and Parent accounts for authorized app-review testing.',
            'icon' => 'students',
            'meta' => 'Authorized testing only',
            'route' => route('admin.reviewer-accounts.create'),
        ];
    }

    $overviewActiveTrips = $activeTrips ?? null;
    $overviewAvailableBuses = $availableBuses ?? null;
    $overviewWaitingRequests = $waitingRequests ?? null;

    $systemOverviewCards = [
        [
            'label' => 'Active Trips',
            'value' => $overviewActiveTrips ?? '&mdash;',
            'icon' => 'trip',
            'progress' => is_numeric($overviewActiveTrips) ? min(100, max(0, (int) $overviewActiveTrips * 10)) : 0,
        ],
        [
            'label' => 'Available Buses',
            'value' => $overviewAvailableBuses ?? '&mdash;',
            'icon' => 'available-bus',
            'progress' => is_numeric($overviewAvailableBuses) ? min(100, max(0, (int) $overviewAvailableBuses * 10)) : 0,
        ],
        [
            'label' => 'Waiting Requests',
            'value' => $overviewWaitingRequests ?? '&mdash;',
            'icon' => 'waiting',
            'progress' => is_numeric($overviewWaitingRequests) ? min(100, max(0, (int) $overviewWaitingRequests * 10)) : 0,
        ],
    ];

    $systemTools = [
        [
            'title' => 'Announcements',
            'description' => 'Post and manage Company service announcements.',
            'icon' => 'announcement',
            'meta' => ($activeAnnouncements ?? '&mdash;') . ' active',
            'route' => route('admin.announcements.index'),
        ],
        [
            'title' => 'Audit Logs',
            'description' => 'Review operational source records and system actions.',
            'icon' => 'audit',
            'meta' => 'Open records',
            'route' => route('admin.audit-logs.index'),
        ],
        [
            'title' => 'Trip History',
            'description' => 'Review completed trips and boarding records.',
            'icon' => 'history',
            'meta' => ($activeTrips ?? '&mdash;') . ' active trips',
            'route' => route('admin.trip-history.index'),
        ],
        [
            'title' => 'Analytics',
            'description' => 'Open barangay-level operational summaries.',
            'icon' => 'analytics',
            'meta' => 'View summaries',
            'route' => route('admin.analytics.index'),
        ],
        [
            'title' => 'Overspeed Monitoring',
            'description' => 'Manage speed limits and review overspeed events.',
            'icon' => 'speed',
            'meta' => ($overspeedEvents ?? '&mdash;') . ' events',
            'route' => route('admin.overspeed.index'),
        ],
        [
            'title' => 'Live Monitoring',
            'description' => 'Open read-only live bus monitoring when needed.',
            'icon' => 'live',
            'meta' => 'Read-only live view',
            'route' => route('admin.live-monitoring.index'),
        ],
        [
            'title' => 'Student Feedback',
            'description' => 'Review submitted reports and student concerns.',
            'icon' => 'feedback',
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
        max-width: 1320px;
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
        border: 1px solid rgba(31, 95, 59, .12);
        border-left: 7px solid var(--psau-green);
        box-shadow: 0 7px 20px rgba(31, 95, 59, .07) !important;
    }

    .admin-card {
        border: 1px solid rgba(31, 95, 59, 0.11) !important;
        border-radius: 14px !important;
        box-shadow: 0 5px 16px rgba(31, 95, 59, .06) !important;
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    }

    @media (hover: hover) and (pointer: fine) {
        .admin-link-card:hover .admin-card {
            transform: translateY(-3px);
            box-shadow: 0 10px 22px rgba(31, 95, 59, .11) !important;
            border-color: rgba(31, 95, 59, .25) !important;
        }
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

    .admin-link-card:active .admin-card {
        transform: scale(.985);
        box-shadow: 0 3px 10px rgba(31, 95, 59, .08) !important;
    }

    .admin-icon {
        width: 52px;
        height: 52px;
        background-color: var(--psau-green-soft);
        color: var(--psau-green);
        border-radius: 14px;
    }

    .admin-icon-sm {
        width: 42px;
        height: 42px;
        background-color: var(--psau-green-soft);
        color: var(--psau-green);
        border-radius: 12px;
    }

    .admin-icon svg,
    .admin-icon-sm svg,
    .admin-date-chip-icon svg {
        width: 24px;
        height: 24px;
    }

    .admin-icon-sm svg {
        width: 20px;
        height: 20px;
    }

    .admin-date-chip {
        border-radius: 999px;
        background-color: #ffffff;
        border: 1px solid rgba(31, 95, 59, .12);
        box-shadow: 0 5px 14px rgba(31, 95, 59, .06);
    }

    .admin-date-chip-icon {
        width: 54px;
        height: 54px;
        border-radius: 14px;
        background-color: var(--psau-green-soft);
        color: var(--psau-green);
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

    .admin-dashboard .btn {
        transition: transform .16s ease, box-shadow .16s ease, filter .16s ease, background-color .16s ease, border-color .16s ease;
    }

    @media (hover: hover) and (pointer: fine) {
        .admin-dashboard .btn:not(:disabled):hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 15px rgba(31, 95, 59, .12);
        }
    }

    .admin-dashboard .btn:not(:disabled):active {
        transform: scale(.97);
        box-shadow: none;
        filter: brightness(.95);
    }

    .admin-static-card {
        border: 1px solid rgba(31, 95, 59, .10) !important;
        border-radius: 14px !important;
        box-shadow: 0 5px 16px rgba(31, 95, 59, .055) !important;
    }

    .admin-overview-item {
        border: 1px solid rgba(31, 95, 59, .08);
        border-radius: 12px !important;
        background: #f7faf8 !important;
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

        .admin-date-chip {
            align-self: flex-start;
            gap: .65rem !important;
            padding: .45rem .85rem !important;
        }

        .admin-date-chip-icon {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            font-size: .72rem;
        }

        .admin-date-chip .fw-bold.text-dark {
            font-size: .92rem;
            line-height: 1.15;
        }

        .admin-date-chip .small {
            font-size: .78rem;
        }

        .admin-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
        }

        .admin-icon-sm {
            width: 38px;
            height: 38px;
            border-radius: 10px;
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
            min-height: 44px;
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

    @media (prefers-reduced-motion: reduce) {
        .admin-card,
        .admin-dashboard .btn {
            transition: none !important;
        }

        .admin-link-card:hover .admin-card,
        .admin-link-card:active .admin-card,
        .admin-dashboard .btn:not(:disabled):hover,
        .admin-dashboard .btn:not(:disabled):active {
            transform: none !important;
        }
    }
</style>

<div class="admin-dashboard container py-4 py-lg-5">
    @if ($expiredPermitDate)
        <div class="alert alert-danger rounded-4 shadow-sm mb-4" role="alert" data-expired-permit-alert>
            <div class="fw-bold mb-1">Business Permit expired</div>
            Your Company's recorded Business Permit expired on {{ $expiredPermitDate->format('M d, Y') }}. Please submit the renewed permit to the Super Admin so the Company record can be updated.
        </div>
    @endif

    <div class="admin-hero rounded-4 shadow-sm mb-5 overflow-hidden">
        <div class="p-4 p-lg-5">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4">
                <div>
                    <div class="text-uppercase fw-semibold small mb-2" style="color: #1f5f3b; letter-spacing: .04em;">
                        Company Admin Control Center
                    </div>
                    <h1 class="display-6 fw-bold mb-3">
                        Welcome back, {{ $adminUser?->display_name ?? 'Admin' }}
                    </h1>
                    <p class="text-muted fs-6 mb-0" style="max-width: 760px;">
                        Manage approvals, transport records, communications, and Company service operations.
                    </p>
                </div>

                <div class="admin-date-chip d-inline-flex align-items-center gap-3 px-3 py-2">
                    <div class="admin-date-chip-icon d-flex align-items-center justify-content-center" aria-hidden="true">
                        @include('partials.admin-dashboard-icon', ['name' => 'calendar'])
                    </div>
                    <div>
                        <div class="fw-bold text-dark">
                            {{ now()->format('M d, Y') }}
                        </div>
                        <div class="text-muted small">
                            {{ now()->format('l, h:i A') }}
                        </div>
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
                                <div class="admin-icon d-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
                                    @include('partials.admin-dashboard-icon', ['name' => $card['icon']])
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
            <p class="text-muted mb-0">Open the main records and workflows for your Company.</p>
        </div>
    </div>

    <div class="row g-3 g-lg-4 mb-5">
        @foreach ($managementModules as $module)
            <div class="col-12 col-md-6 col-xl-4">
                <a href="{{ $module['route'] }}" class="admin-link-card text-decoration-none">
                    <div class="admin-card card shadow-sm rounded-4 h-100">
                        <div class="card-body p-4 d-flex flex-column">
                            <div class="d-flex align-items-start gap-3 mb-4">
                                <div class="admin-icon d-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
                                    @include('partials.admin-dashboard-icon', ['name' => $module['icon']])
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
            <div class="admin-static-card card h-100">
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
                                <div class="admin-overview-item p-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="admin-icon-sm d-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
                                            @include('partials.admin-dashboard-icon', ['name' => $overview['icon']])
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
            <div class="admin-static-card card h-100">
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
                                <div class="admin-icon-sm d-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
                                    @include('partials.admin-dashboard-icon', ['name' => $tool['icon']])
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
            <div class="admin-static-card card h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                        <div>
                            <h2 class="h5 fw-bold mb-1">Latest Announcements</h2>
                            <p class="text-muted small mb-0">Active announcements for this Company.</p>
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
            <div class="admin-static-card card h-100">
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
