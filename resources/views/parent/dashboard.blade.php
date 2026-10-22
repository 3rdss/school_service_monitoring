@extends('layouts.app')

@section('content')
<style>
    .parent-dashboard {
        --parent-green: #14532d;
        --parent-green-mid: #1f6b43;
        --parent-green-soft: #ecfdf5;
        --parent-blue: #2563eb;
        --parent-blue-soft: #eff6ff;
        --parent-line: #e5ede8;
        --parent-muted: #66756d;
        min-height: calc(100vh - 56px);
        background:
            linear-gradient(135deg, rgba(236, 253, 245, .92), rgba(248, 250, 252, .96)),
            #f5f8f6;
    }

    .parent-shell {
        max-width: 1320px;
    }

    body > nav.parent-topbar > .container {
        max-width: 1320px;
    }

    body > main.py-4 {
        padding-top: 0 !important;
    }

    .parent-dashboard.py-5 {
        padding-top: 2rem !important;
    }

    .parent-mobile-header {
        display: flex;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        z-index: 1030;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        height: 73px;
        padding: 0 1rem;
        color: #ffffff;
        background: linear-gradient(135deg, #14532d, #1f6b43);
        box-shadow: 0 .75rem 1.5rem rgba(20, 83, 45, .16);
    }

    .parent-header-inner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        max-width: 1320px;
        margin: 0 auto;
        padding: 0;
    }

    .parent-mobile-menu-toggle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        flex: 0 0 40px;
        border-radius: 50%;
        color: #ffffff;
        border: 0;
        background: transparent;
        text-decoration: none;
        transition: transform .14s ease, background-color .14s ease, box-shadow .14s ease;
    }

    .parent-mobile-menu-toggle:hover,
    .parent-mobile-menu-toggle:focus-visible {
        color: #ffffff;
        background: rgba(255, 255, 255, .14);
        box-shadow: none;
    }

    .parent-mobile-menu-toggle:focus-visible {
        outline: 3px solid rgba(255, 255, 255, .9);
        outline-offset: 2px;
    }

    .parent-mobile-menu-toggle:active {
        background: rgba(255, 255, 255, .2);
        transform: scale(.94);
    }

    .parent-mobile-title {
        font-size: 1.05rem;
        font-weight: 800;
        line-height: 1.1;
    }

    .parent-mobile-subtitle {
        color: rgba(255, 255, 255, .74);
        font-size: .8rem;
        line-height: 1.1;
    }

    @media (max-width: 575.98px) {
        .parent-mobile-title { font-size: 0; }
        .parent-mobile-title::after { content: "Service Monitor"; font-size: .95rem; }
        .parent-header-inner { padding-inline: .75rem; }
    }

    .parent-mobile-avatar {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        flex: 0 0 40px;
        border-radius: 50%;
        color: #0f2f22;
        background: #dbeafe;
        font-weight: 800;
        text-decoration: none;
        transition: transform .14s ease, box-shadow .14s ease;
    }

    .parent-mobile-avatar:hover,
    .parent-mobile-avatar:focus-visible { color:#0f2f22; transform:translateY(-1px); box-shadow:0 0 0 .25rem rgba(219,234,254,.32); }
    .parent-mobile-avatar:focus-visible { outline: 3px solid rgba(255, 255, 255, .9); outline-offset: 3px; }
    .parent-mobile-avatar:active { transform: scale(.94); box-shadow: inset 0 .15rem .35rem rgba(15, 47, 34, .2); }

    .parent-menu-offcanvas {
        width: 300px !important;
        color: #ffffff;
        background: #14532d;
        background-image: linear-gradient(180deg, #14532d, #0f3f23);
    }

    .parent-menu-offcanvas .offcanvas-header,
    .parent-menu-offcanvas .offcanvas-body {
        background: transparent;
    }

    .parent-menu-brand {
        display: flex;
        align-items: center;
        gap: .85rem;
    }

    .parent-menu-mark {
        width: 52px;
        height: 52px;
        flex: 0 0 52px;
    }

    .parent-menu-muted {
        color: rgba(255, 255, 255, .72);
    }

    .parent-menu-link,
    .parent-menu-button {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        min-height: 50px;
        padding: .85rem 1rem;
        border: 0;
        border-radius: .75rem;
        color: #ffffff;
        background: transparent;
        font-size: 1rem;
        font-weight: 600;
        line-height: 1.35;
        text-align: left;
        text-decoration: none;
    }

    .parent-menu-link.section-active {
        color: #ffffff;
        background: rgba(244, 197, 66, .16);
    }

    .parent-menu-link.section-active::before {
        position: absolute;
        top: .7rem;
        bottom: .7rem;
        left: .35rem;
        width: 3px;
        border-radius: 999px;
        background: #f4c542;
        content: "";
    }

    .parent-menu-link:hover,
    .parent-menu-link:focus,
    .parent-menu-button:hover,
    .parent-menu-button:focus {
        color: #ffffff;
        background: rgba(255, 255, 255, .12);
    }

    .parent-menu-section-label {
        margin: .85rem 0 .35rem;
        color: rgba(255, 255, 255, .58);
        font-size: .72rem;
        font-weight: 800;
        letter-spacing: .06em;
        text-transform: uppercase;
    }

    .parent-menu-section-label + .parent-menu-link,
    .parent-menu-link + .parent-menu-link {
        margin-left: .35rem;
        width: calc(100% - .35rem);
    }

    #parentDashboardTop,
    #parentChildStatusSection,
    #parentLiveTrackingSection,
    #parentAnnouncementsSection {
        scroll-margin-top: 92px;
    }

    .parent-hero,
    .parent-card {
        border: 1px solid rgba(20, 83, 45, .09);
        border-radius: 12px;
        box-shadow: 0 6px 18px rgba(20, 83, 45, .06);
    }

    .parent-hero {
        background:
            linear-gradient(135deg, rgba(236, 253, 245, .98), rgba(255, 255, 255, .96)),
            linear-gradient(90deg, var(--parent-green), var(--parent-green-mid));
        border-left: 6px solid var(--parent-green);
    }

    .parent-status-card {
        background: linear-gradient(135deg, var(--parent-green-soft), #ffffff);
    }

    .parent-mini-card {
        border: 1px solid var(--parent-line);
        border-radius: 11px;
        background: #ffffff;
    }

    .parent-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        border-radius: 50%;
        color: var(--parent-green);
        background: #d1fae5;
        font-weight: 800;
        font-size: .8rem;
    }

    .parent-icon svg {
        width: 52%;
        height: 52%;
        stroke: currentColor;
    }

    .parent-interactive-control,
    .parent-menu-action {
        transition: transform .16s ease, box-shadow .16s ease, filter .16s ease, background-color .16s ease, border-color .16s ease;
    }

    @media (hover: hover) and (pointer: fine) {
        .parent-interactive-control:hover {
            transform: translateY(-3px);
            box-shadow: 0 .65rem 1.15rem rgba(20, 83, 45, .2);
        }
    }

    .parent-interactive-control:active {
        transform: translateY(1px) scale(.97);
        box-shadow: none !important;
        filter: brightness(.96);
    }

    .parent-menu-action:active {
        background-color: rgba(255, 255, 255, .16);
        transform: scale(.98);
    }

    @media (prefers-reduced-motion: reduce) {
        .parent-interactive-control,
        .parent-menu-action {
            transition: none;
        }
    }

    .parent-blue {
        color: var(--parent-blue);
    }

    .parent-blue-panel {
        border-color: #bfdbfe !important;
        background: var(--parent-blue-soft);
    }

    .parent-map-frame {
        min-height: 420px;
        height: 420px;
        width: 100%;
        overflow: hidden;
        border-radius: 0 0 1rem 1rem;
        background: var(--parent-green-soft);
    }

    .parent-registration-detail-row {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
    }

    .parent-registration-detail-value {
        max-width: 65%;
        text-align: right;
        overflow-wrap: anywhere;
    }

    body > nav.parent-topbar {
        display: none !important;
    }

    .parent-dashboard.py-5 {
        padding-top: 5rem !important;
    }

    #parentDashboardTop,
    #parentChildStatusSection,
    #parentLiveTrackingSection,
    #parentAnnouncementsSection {
        scroll-margin-top: 88px;
    }

    @media (max-width: 767.98px) {

        body > main.py-4 {
            padding-top: 0 !important;
            padding-bottom: 0 !important;
        }

        .parent-dashboard {
            min-height: calc(100vh - 56px);
        }

        .parent-dashboard.py-5 {
            padding-bottom: max(4rem, 14vh) !important;
        }

        .parent-shell {
            padding-left: .9rem;
            padding-right: .9rem;
        }

        .parent-dashboard .row {
            --bs-gutter-y: 1rem;
            --bs-gutter-x: 1rem;
        }

        .parent-dashboard .row.g-4 {
            --bs-gutter-y: 1rem;
            --bs-gutter-x: 1rem;
        }

        .parent-dashboard .mb-4 {
            margin-bottom: 1rem !important;
        }

        .parent-dashboard .mt-3 {
            margin-top: .85rem !important;
        }

        .parent-hero {
            padding: 1rem !important;
            border-left-width: 6px;
            border-radius: 11px;
        }

        .parent-hero .display-6 {
            font-size: 1.72rem;
            line-height: 1.15;
        }

        .parent-hero .gap-4 {
            gap: 1rem !important;
        }

        .parent-card {
            border-radius: 11px;
        }

        .parent-card .card-body,
        .parent-card .card-body.p-4 {
            padding: 1rem !important;
        }

        .parent-mini-card {
            border-radius: 10px;
        }

        .parent-mini-card.p-3 {
            padding: .85rem !important;
        }

        .parent-icon {
            width: 42px;
            height: 42px;
            font-size: .72rem;
            flex: 0 0 42px;
        }

        .parent-status-card .d-flex.align-items-start.justify-content-between {
            flex-direction: column;
            align-items: flex-start !important;
        }

        .parent-dashboard h1,
        .parent-dashboard h2,
        .parent-dashboard h3,
        .parent-dashboard .fw-semibold,
        .parent-dashboard .fw-bold {
            overflow-wrap: anywhere;
        }

        .parent-dashboard .badge {
            white-space: normal;
            text-align: center;
        }

        .parent-dashboard .btn {
            min-height: 42px;
        }

        .parent-registration-detail-row {
            flex-direction: column;
            gap: .25rem;
        }

        .parent-registration-detail-value {
            max-width: 100%;
            text-align: left;
        }

        .parent-dashboard a.btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .parent-dashboard .alert {
            padding: .85rem;
            border-radius: 12px;
        }

        .parent-blue-panel .fs-5 {
            font-size: 1.05rem !important;
            line-height: 1.25;
        }

        .parent-card.overflow-hidden .d-flex.flex-column.flex-lg-row {
            align-items: flex-start !important;
        }

        .parent-card.overflow-hidden .badge.text-bg-primary {
            width: auto;
            align-self: flex-start;
            padding: .45rem .9rem !important;
        }

        .parent-card.overflow-hidden .row.g-3 {
            --bs-gutter-y: .65rem;
        }

        .parent-live-summary > .col-md-6 {
            flex: 0 0 auto;
            width: 38%;
        }

        .parent-live-summary > .col-md-6:first-child {
            width: 62%;
        }

        .parent-card.overflow-hidden .row.g-3.mt-3 {
            margin-top: .65rem !important;
        }

        .parent-card.overflow-hidden .row.g-3.mt-3 > .col-md-6 {
            width: 100%;
        }

        .parent-map-frame {
            min-height: 320px;
            height: 320px;
            border-radius: 0 0 11px 11px;
        }
    }
</style>

<header class="parent-mobile-header">
    <div class="parent-header-inner">
    <div class="d-flex align-items-center gap-3 min-w-0">
        <button
            class="btn parent-mobile-menu-toggle p-0"
            type="button"
            data-bs-toggle="offcanvas"
            data-bs-target="#parentDashboardMobileMenu"
            aria-controls="parentDashboardMobileMenu"
            aria-label="Open parent menu"
        >
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                <path fill-rule="evenodd" d="M2.5 12a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5"/>
            </svg>
        </button>
        @include('partials.brand-logo', ['size' => 36, 'class' => 'flex-shrink-0', 'alt' => ''])
        <div class="min-w-0">
            <div class="parent-mobile-title text-truncate">School Service Monitoring</div>
            <div class="parent-mobile-subtitle text-truncate">Parent Dashboard</div>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2">
    <a href="{{ route('notifications.index') }}" class="parent-mobile-menu-toggle text-decoration-none" aria-label="Open notifications" title="Notifications"><svg width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></a>
    <a href="{{ route('profile.edit') }}" class="parent-mobile-avatar" aria-label="Open profile">
        {{ mb_strtoupper(mb_substr(auth()->user()->display_name ?? 'P', 0, 1)) }}
    </a>
    </div>
    </div>
</header>

<div
    class="offcanvas offcanvas-start parent-menu-offcanvas"
    tabindex="-1"
    id="parentDashboardMobileMenu"
    aria-labelledby="parentDashboardMobileMenuLabel"
>
    <div class="offcanvas-header align-items-start">
        <div class="parent-menu-brand">
            @include('partials.brand-logo', ['size' => 52, 'class' => 'parent-menu-mark', 'alt' => ''])
            <div>
                <h2 class="h5 fw-bold mb-1" id="parentDashboardMobileMenuLabel">School Service Monitoring</h2>
                <div class="parent-menu-muted small">Parent Dashboard</div>
            </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>

    <div class="offcanvas-body d-flex flex-column pt-3">
        <nav class="d-grid gap-2" aria-label="Parent mobile dashboard navigation">
            <div class="parent-menu-section-label">Dashboard</div>
            <a href="#parentDashboardTop" class="parent-menu-link">Overview</a>
            @if ($parent && $parent->status === 'approved')
                <a href="#parentChildStatusSection" class="parent-menu-link">Child Status</a>
                @if ($canUseParentTracking && $linkedStudent && $assignedBus)
                    <a href="#parentLiveTrackingSection" class="parent-menu-link">Live Tracking</a>
                @endif
                <a href="#parentAnnouncementsSection" class="parent-menu-link">Announcements</a>
            @endif

            <div class="parent-menu-section-label">Account</div>
            <a href="{{ route('notifications.index') }}" class="parent-menu-link parent-menu-action">Notifications</a>
            <a href="{{ route('profile.edit') }}" class="parent-menu-link parent-menu-action">Profile</a>
            @if (Route::has('privacy.agreement'))
                <a href="{{ route('privacy.agreement') }}" class="parent-menu-link">Privacy Notice & User Agreement</a>
            @endif
        </nav>

        <div class="mt-3 pt-3">
            <hr class="border-light opacity-25">
            <form method="POST" action="{{ route('logout') }}" class="mb-0" data-submit-guard="true">
                @csrf
                <button type="submit" class="parent-menu-button" data-submitting-text="Logging out...">Logout</button>
            </form>
        </div>
    </div>
</div>
@include('partials.navigation-rail', ['menu' => '#parentDashboardMobileMenu', 'label' => 'Parent quick navigation'])

<div class="parent-dashboard py-5" id="parentDashboardTop">
    <div class="container parent-shell">
        @if (!$parent)
            <div class="card parent-card">
                <div class="card-body p-4">
                    <h1 class="h3 fw-bold mb-3">Parent Dashboard</h1>
                    <div class="alert alert-warning mb-0">
                        No parent registration record was found for this account.
                    </div>
                </div>
            </div>
        @elseif ($parent->status === 'pending')
            <div class="card parent-card">
                <div class="card-body p-4">
                    <h1 class="h3 fw-bold mb-3">Parent Dashboard</h1>

                    <div class="parent-mini-card p-3 d-grid gap-3 mb-4">
                        <div class="parent-registration-detail-row"><span class="text-muted">Full Name</span><strong class="parent-registration-detail-value">{{ $parent->full_name }}</strong></div>
                        <div class="parent-registration-detail-row"><span class="text-muted">Email</span><strong class="parent-registration-detail-value">{{ $parent->email }}</strong></div>
                        <div class="parent-registration-detail-row"><span class="text-muted">Contact Number</span><strong class="parent-registration-detail-value">{{ $parent->contact_number ?? 'N/A' }}</strong></div>
                        <div class="parent-registration-detail-row"><span class="text-muted">Linked Student ID</span><strong class="parent-registration-detail-value">{{ $parent->student_id_number }}</strong></div>
                        <div class="parent-registration-detail-row"><span class="text-muted">Relationship</span><strong class="parent-registration-detail-value">{{ $parent->relationship ?? 'N/A' }}</strong></div>
                        <div class="parent-registration-detail-row"><span class="text-muted">Status</span><span class="parent-registration-detail-value"><span class="badge bg-warning text-dark">Pending</span></span></div>
                        <div class="parent-registration-detail-row"><span class="text-muted">School Proof</span><span class="parent-registration-detail-value">@if ($parent->proof_document)<a href="{{ route('files.parent-proof', $parent->id) }}?v={{ urlencode($parent->updated_at) }}" target="_blank" rel="noopener" class="btn btn-outline-success rounded-pill btn-sm d-inline-flex align-items-center"><svg class="me-1" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h9l3 3v15H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/></svg>View School Proof</a>@else<span class="text-muted">No file uploaded</span>@endif</span></div>
                    </div>

                    <div class="alert alert-warning mb-4">
                        Your registration is currently pending approval. You cannot use parent features yet.
                    </div>

                    <a href="{{ route('parent.registration.edit') }}" class="btn btn-success rounded-pill px-4 parent-interactive-control">
                        Review / Edit Registration
                    </a>
                </div>
            </div>
        @elseif ($parent->status === 'rejected')
            <div class="card parent-card">
                <div class="card-body p-4">
                    <h1 class="h3 fw-bold mb-3">Parent Dashboard</h1>

                    <div class="parent-mini-card p-3 d-grid gap-3 mb-4">
                        <div class="parent-registration-detail-row"><span class="text-muted">Full Name</span><strong class="parent-registration-detail-value">{{ $parent->full_name }}</strong></div>
                        <div class="parent-registration-detail-row"><span class="text-muted">Email</span><strong class="parent-registration-detail-value">{{ $parent->email }}</strong></div>
                        <div class="parent-registration-detail-row"><span class="text-muted">Contact Number</span><strong class="parent-registration-detail-value">{{ $parent->contact_number ?? 'N/A' }}</strong></div>
                        <div class="parent-registration-detail-row"><span class="text-muted">Linked Student ID</span><strong class="parent-registration-detail-value">{{ $parent->student_id_number }}</strong></div>
                        <div class="parent-registration-detail-row"><span class="text-muted">Relationship</span><strong class="parent-registration-detail-value">{{ $parent->relationship ?? 'N/A' }}</strong></div>
                        <div class="parent-registration-detail-row"><span class="text-muted">Status</span><span class="parent-registration-detail-value"><span class="badge bg-danger">Rejected</span></span></div>
                        <div class="parent-registration-detail-row"><span class="text-muted">School Proof</span><span class="parent-registration-detail-value">@if ($parent->proof_document)<a href="{{ route('files.parent-proof', $parent->id) }}?v={{ urlencode($parent->updated_at) }}" target="_blank" rel="noopener" class="btn btn-outline-success rounded-pill btn-sm d-inline-flex align-items-center"><svg class="me-1" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h9l3 3v15H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/></svg>View School Proof</a>@else<span class="text-muted">No file uploaded</span>@endif</span></div>
                    </div>

                    <div class="alert alert-danger mb-4">
                        <strong>Your registration was rejected.</strong><br>
                        Reason: {{ $parent->rejection_reason ?? 'No reason provided.' }}
                    </div>

                    <a href="{{ route('parent.registration.edit') }}" class="btn btn-success rounded-pill px-4 parent-interactive-control">
                        Review / Edit Registration
                    </a>
                </div>
            </div>
        @else
            @php
                $formatName = function (?string $name, string $fallback = 'N/A') {
                    $cleanName = trim((string) $name);

                    return $cleanName !== '' ? $cleanName : $fallback;
                };

                $parentName = $formatName($parent->full_name);
                $studentName = $linkedStudent
                    ? $formatName($linkedStudent->full_name)
                    : 'No linked student';
                $studentNumber = $linkedStudent?->student_id_number ?? $parent->student_id_number ?? 'N/A';
                $busName = $assignedBus?->bus_name ?? 'No bus context';
                $routeName = $assignedBus?->route?->route_name ?? 'No route assigned';
                $driverName = $formatName($assignedBus?->driver?->full_name ?? $trackedTrip?->driver?->full_name);
                $tripStatus = $trackedTrip?->trip_status
                    ? ucwords(str_replace('_', ' ', $trackedTrip->trip_status))
                    : ($canUseParentTracking ? 'Not Started' : 'No Active Trip');
                $lastBoardingTripId = $lastBoardingStop['trip_id'] ?? null;
                $lastBoardingMatchesTrackedTrip = $trackedTrip
                    && $lastBoardingTripId
                    && (int) $lastBoardingTripId === (int) $trackedTrip->id;
                $childStatus = 'No Active Trip';
                $childStatusClass = 'bg-secondary';
                $driverResponseLabel = 'No response yet';
                $statusHelper = 'There is no active tracked trip right now.';
                $hasActiveTrackedTrip = $trackedTrip?->trip_status === 'active' && $trackedTrip?->ended_at === null;
                $activeWaitPickup = $activeWaitingState?->pickupPoint?->pickup_point_name
                    ?? ($latestClosedCannotWaitState?->pickupPoint?->pickup_point_name ?? 'N/A');

                if ($activeWaitingState) {
                    $driverResponseLabel = match ($activeWaitingState->driver_response) {
                        'wait_5_minutes' => 'Driver will wait 5 minutes',
                        'wait_10_minutes' => 'Driver will wait 10 minutes',
                        'cannot_wait' => 'Driver cannot wait',
                        default => 'Waiting for driver response',
                    };
                    $childStatus = $activeWaitingState->driver_response ? $driverResponseLabel : 'Waiting';
                    $childStatusClass = match ($activeWaitingState->driver_response) {
                        'wait_5_minutes', 'wait_10_minutes' => 'bg-success',
                        'cannot_wait' => 'bg-danger',
                        default => 'bg-warning text-dark',
                    };
                    $statusHelper = $activeWaitingState->driver_response
                        ? 'Your child has an active request with a driver response.'
                        : 'Your child has an active request. Waiting for driver response.';
                } elseif ($latestClosedCannotWaitState) {
                    $driverResponseLabel = 'Driver cannot wait';
                    $childStatus = 'Driver cannot wait';
                    $childStatusClass = 'bg-danger';
                    $statusHelper = 'The latest child request was closed by the driver.';
                } elseif ($hasActiveTrackedTrip) {
                    if ($lastBoardingMatchesTrackedTrip) {
                        $childStatus = 'Boarded';
                        $childStatusClass = 'bg-primary';
                        $statusHelper = 'Child status is based on the current active trip.';
                    } else {
                        $childStatus = 'Bus Active';
                        $childStatusClass = 'bg-success';
                        $statusHelper = 'Child status is based on the current active trip.';
                    }
                } elseif ($trackedTrip?->trip_status === 'ended' && $lastBoardingMatchesTrackedTrip) {
                    $childStatus = 'Last Trip Boarded';
                    $childStatusClass = 'bg-info text-dark';
                    $statusHelper = 'The latest boarding record belongs to the last tracked trip.';
                }

                $lastBoardingPoint = isset($lastBoardingStop['name'])
                    ? $formatName($lastBoardingStop['name'])
                    : 'N/A';
                $lastBoardingTime = isset($lastBoardingStop['boarded_at'])
                    ? optional($lastBoardingStop['boarded_at'])->format('Y-m-d h:i A')
                    : 'N/A';
            @endphp

            <section class="parent-hero mb-4 p-4 p-lg-5">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                            <span class="badge rounded-pill text-bg-success px-3 py-2">Read-only</span>
                            <span class="badge rounded-pill text-bg-light border px-3 py-2">Tracking Mode</span>
                        </div>
                        <h1 class="display-6 fw-bold mb-2">Welcome, {{ $parentName }}</h1>
                        <p class="text-muted fs-6 mb-0">
                            Monitoring {{ $studentName }} with calm, read-only transport updates.
                        </p>
                    </div>
                </div>
            </section>

            <div class="row g-4 mb-4" id="parentChildStatusSection">
                <div class="col-xl-7">
                    <div class="card parent-card parent-status-card h-100">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-start justify-content-between gap-3 mb-4">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="parent-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="8" r="3"/><path d="M5.5 20a6.5 6.5 0 0 1 13 0M8 20v-2M16 20v-2"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="text-uppercase text-success fw-semibold small mb-1">Child Status Summary</p>
                                        <h2 class="h4 fw-bold mb-0">{{ $studentName }}</h2>
                                    </div>
                                </div>
                                <span id="parentCardChildStatusBadge" class="badge {{ $childStatusClass }} rounded-pill px-3 py-2">{{ $childStatus }}</span>
                            </div>

                            <div class="row g-3">
                                <div class="col-sm-6 col-lg-4">
                                    <div class="parent-mini-card p-3 h-100">
                                        <div class="text-muted small mb-1">Student ID</div>
                                        <div class="fw-semibold">{{ $studentNumber }}</div>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-4">
                                    <div class="parent-mini-card p-3 h-100">
                                        <div class="text-muted small mb-1">Current Status</div>
                                        <div class="fw-semibold" id="parentCurrentStatusValue">{{ $childStatus }}</div>
                                        <div class="small text-muted mt-1" id="parentStatusHelperText">{{ $statusHelper }}</div>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-4">
                                    <div class="parent-mini-card p-3 h-100">
                                        <div class="text-muted small mb-1">Wait Pickup Point</div>
                                        <div class="fw-semibold" id="parentWaitPickupPointValue">{{ $activeWaitPickup }}</div>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-4">
                                    <div class="parent-mini-card p-3 h-100">
                                        <div class="text-muted small mb-1">Last Boarding Pickup Point</div>
                                        <div class="fw-semibold">{{ $lastBoardingPoint }}</div>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-4">
                                    <div class="parent-mini-card p-3 h-100">
                                        <div class="text-muted small mb-1">Last Boarding Time</div>
                                        <div class="fw-semibold">{{ $lastBoardingTime }}</div>
                                    </div>
                                </div>
                            </div>

                            @if (!$linkedStudent)
                                <div class="alert alert-warning mt-3 mb-0">
                                    No linked student record was found for this parent account yet.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-xl-5">
                    <div class="card parent-card h-100">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center gap-3 mb-4">
                                <div class="parent-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M6 17h12M7 17v2M17 17v2M5 14V7a3 3 0 0 1 3-3h8a3 3 0 0 1 3 3v7a3 3 0 0 1-3 3H8a3 3 0 0 1-3-3Z"/>
                                        <path d="M5 10h14M8 13h.01M16 13h.01"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-uppercase text-success fw-semibold small mb-1">Bus / Trip Summary</p>
                                    <h2 class="h5 fw-bold mb-0">{{ $busName }}</h2>
                                </div>
                            </div>

                            <div class="d-grid gap-3">
                                <div class="parent-mini-card p-3">
                                    <div class="text-muted small">Route Name</div>
                                    <div class="fw-semibold">{{ $routeName }}</div>
                                </div>
                                <div class="parent-mini-card p-3">
                                    <div class="text-muted small">Trip Status</div>
                                    <div class="fw-semibold">{{ $tripStatus }}</div>
                                </div>
                                <div class="parent-mini-card p-3">
                                    <div class="text-muted small">Driver</div>
                                    <div class="fw-semibold">{{ $driverName }}</div>
                                </div>
                            </div>

                            @if (!$assignedBus)
                                <div class="alert alert-warning mt-3 mb-0">No readable bus context is available yet.</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            @if ($parentTrackingMessage)
                <div class="alert alert-warning shadow-sm mb-4">
                    {{ $parentTrackingMessage }}
                </div>
            @endif

            @if ($canUseParentTracking && $linkedStudent && $assignedBus)
                <div class="card parent-card mb-4 overflow-hidden" id="parentLiveTrackingSection">
                    <div class="card-body p-4">
                        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2 mb-4">
                            <div class="d-flex align-items-center gap-3">
                                <div class="parent-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m3 6 5-2 8 3 5-2v13l-5 2-8-3-5 2V6Z"/><path d="M8 4v13M16 7v13"/>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="h5 fw-bold mb-1">Live Tracking</h3>
                                    <p class="text-muted mb-0">Read-only live bus status and ETA for your child.</p>
                                </div>
                            </div>
                            <span class="badge rounded-pill px-3 py-2 text-bg-primary">Live Info</span>
                        </div>

                        <div class="row g-3 parent-live-summary">
                            <div class="col-md-6">
                                <div class="parent-mini-card p-3 h-100">
                                    <div class="text-muted small">Bus Status</div>
                                    <div class="fw-semibold" id="parentLiveTripStatus">Waiting for live data...</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="parent-mini-card p-3 h-100">
                                    <div class="text-muted small">Speed (km/h)</div>
                                    <div class="fw-semibold" id="parentLiveSpeed">N/A</div>
                                </div>
                            </div>
                        </div>
                        <div class="d-none">
                            <span id="parentLiveLatitude">N/A</span>
                            <span id="parentLiveLongitude">N/A</span>
                        </div>

                        <div class="row g-3 mt-3">
                            <div class="col-md-6">
                                <div class="parent-mini-card parent-blue-panel p-3 h-100" id="parentDestinationEtaCard">
                                    <div class="text-muted small" id="parentDestinationEtaTitle">Destination ETA (School)</div>
                                    <div class="fw-bold parent-blue fs-5" id="parentDestinationEtaLabel">Waiting for trip...</div>
                                    <div class="text-muted" id="parentDestinationEtaSubtitle" style="font-size: .75rem;">Automatic to Route End (Outbound)</div>
                                    <div id="parentDestinationEtaStatus" class="mt-2"></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="parent-mini-card parent-blue-panel p-3 h-100">
                                    <div class="text-muted small">Child's Stop ETA & Distance</div>
                                    <div class="fw-bold parent-blue fs-5" id="parentChildStopEtaLabel">N/A</div>
                                    <div class="text-muted" id="parentChildStopDistanceLabel" style="font-size: .75rem;">N/A</div>
                                    <div id="parentChildStopEtaStatus" class="mt-2"></div>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-secondary mt-3 mb-0" id="parentLiveReadStatusMessage">
                            Preparing live tracking...
                        </div>
                    </div>

                    <div class="card-body p-0">
                        <div id="parentLiveMap" class="parent-map-frame"></div>
                    </div>
                </div>
            @endif

            <div class="row g-4 mb-4" id="parentAnnouncementsSection">
                <div class="col-12">
                    <div class="card parent-card h-100">
                        <div class="card-body p-4">
                            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-start gap-2 mb-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="parent-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M4 13V9l11-4v12L4 13Z"/><path d="M15 9a4 4 0 0 1 0 4M6 13l1 6h3l-1-5"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h2 class="h5 fw-bold mb-1">Company Announcements</h2>
                                        <p class="text-muted small mb-0">Transport updates and reminders from your Company.</p>
                                    </div>
                                </div>
                                <span class="badge text-bg-light border rounded-pill px-3 py-2">{{ $announcements->count() }} active</span>
                            </div>

                            @if ($announcements->isEmpty())
                                <div class="text-muted">No announcements available right now.</div>
                            @else
                                <div class="d-grid gap-3">
                                    @foreach ($announcements->take(4) as $announcement)
                                        <div class="parent-mini-card p-3">
                                            <h3 class="h6 fw-bold mb-1">{{ $announcement->title }}</h3>
                                            <div class="text-muted small mb-2">
                                                {{ optional($announcement->published_at)->format('M d, Y h:i A') ?? 'N/A' }}
                                            </div>
                                            <p class="mb-0 text-muted">{{ $announcement->message }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>

@if ($parent && $parent->status === 'approved' && $canUseParentTracking && $linkedStudent && $assignedBus)
    <script type="module">
        import { initializeApp } from 'https://www.gstatic.com/firebasejs/10.12.2/firebase-app.js';
        import { getAuth, signInWithCustomToken } from 'https://www.gstatic.com/firebasejs/10.12.2/firebase-auth.js';
        import { getFirestore, doc, onSnapshot } from 'https://www.gstatic.com/firebasejs/10.12.2/firebase-firestore.js';

        document.addEventListener('DOMContentLoaded', async function () {
            function loadGoogleMapsApi(apiKey) {
                return new Promise(function (resolve, reject) {
                    if (window.google && window.google.maps) {
                        resolve(window.google.maps);
                        return;
                    }

                    if (!apiKey) {
                        reject(new Error('Google Maps API key is missing.'));
                        return;
                    }

                    const script = document.createElement('script');
                    script.src = `https://maps.googleapis.com/maps/api/js?key=${apiKey}&libraries=geometry`;
                    script.async = true;
                    script.defer = true;
                    script.onload = function () {
                        if (window.google && window.google.maps) {
                            resolve(window.google.maps);
                        } else {
                            reject(new Error('Google Maps JavaScript API failed to initialize.'));
                        }
                    };
                    script.onerror = function () {
                        reject(new Error('Google Maps JavaScript API failed to load.'));
                    };

                    document.head.appendChild(script);
                });
            }

            const parentBarangayId = @json($parent->barangay_id);
            const assignedBusId = @json($assignedBus->id);
            const googleMapsApiKey = @json(config('services.google_maps.api_key'));
            const pickupPoints = @json($pickupPointsForMap ?? []);
            const routeStartLat = @json($routeStartLat);
            const routeStartLng = @json($routeStartLng);
            const routeEndLat = @json($routeEndLat);
            const routeEndLng = @json($routeEndLng);
            const routeEncodedPolyline = @json($assignedBus?->route?->route_polyline ?? null);
            const activeWaitingState = @json($activeWaitingState);
            const lastBoardingStop = @json($lastBoardingStop);

            const parentLiveTripStatus = document.getElementById('parentLiveTripStatus');
            const parentLiveLatitude = document.getElementById('parentLiveLatitude');
            const parentLiveLongitude = document.getElementById('parentLiveLongitude');
            const parentLiveSpeed = document.getElementById('parentLiveSpeed');
            const parentLiveReadStatusMessage = document.getElementById('parentLiveReadStatusMessage');
            const mapContainer = document.getElementById('parentLiveMap');

            let map = null;
            let busMarker = null;
            let routePolyline = null;
            let busMarkerAnimationFrameId = null;
            let busMarkerLastPosition = null;
            let busMarkerLiveSnapshotCount = 0;
            let busMarkerLastAcceptedLocationTimestampMs = null;
            let latestLocationTimestampMs = null;
            let liveMapUserMoved = false;
            let authoritativeHasActiveTrip = @json((bool) ($trackedTrip?->trip_status === 'active' && $trackedTrip?->ended_at === null));
            let requiresNewActiveLocation = !authoritativeHasActiveTrip;

            const BUS_MARKER_ANIMATION_MS = 4500;
            const LOCATION_FRESH_MS = 20000;
            const LOCATION_DELAYED_MS = 60000;
            const LOCATION_VERY_STALE_MS = 5 * 60 * 1000;

            function clearParentLiveTripPresentation() {
                latestLocationTimestampMs = null;
                busMarkerLastPosition = null;
                busMarkerLiveSnapshotCount = 0;
                requiresNewActiveLocation = true;

                if (busMarkerAnimationFrameId !== null) {
                    cancelAnimationFrame(busMarkerAnimationFrameId);
                    busMarkerAnimationFrameId = null;
                }

                if (busMarker) {
                    busMarker.setMap(null);
                }

                parentLiveTripStatus.textContent = 'No active trip';
                parentLiveLatitude.textContent = 'N/A';
                parentLiveLongitude.textContent = 'N/A';
                parentLiveSpeed.textContent = 'N/A';
                document.getElementById('parentDestinationEtaLabel').textContent = 'Waiting for active trip...';
                document.getElementById('parentChildStopEtaLabel').textContent = 'N/A';
                document.getElementById('parentDestinationEtaStatus').innerHTML = '';
                document.getElementById('parentChildStopEtaStatus').innerHTML = '';
            }

            function setParentAuthoritativeActiveTrip(hasActiveTrip) {
                const nextValue = hasActiveTrip === true;
                const changed = authoritativeHasActiveTrip !== nextValue;
                authoritativeHasActiveTrip = nextValue;

                if (!nextValue) {
                    clearParentLiveTripPresentation();
                } else if (changed) {
                    latestLocationTimestampMs = null;
                    parentLiveTripStatus.textContent = 'Active — waiting for current location';
                    document.getElementById('parentDestinationEtaLabel').textContent = 'Waiting for current Bus location...';
                    document.getElementById('parentChildStopEtaLabel').textContent = 'N/A';
                    document.getElementById('parentDestinationEtaStatus').innerHTML = '';
                    document.getElementById('parentChildStopEtaStatus').innerHTML = '';
                }
            }

            window.syncParentLiveTripState = setParentAuthoritativeActiveTrip;

            function refreshLocationFreshness() {
                if (latestLocationTimestampMs === null) {
                    return;
                }

                const ageMs = Math.max(0, Date.now() - latestLocationTimestampMs);
                let alertClass = null;
                let message = '';
                let markerOpacity = 1;

                if (ageMs > LOCATION_VERY_STALE_MS) {
                    alertClass = 'danger';
                    message = 'Very stale — no location update for more than 5 minutes. Showing the last known location.';
                    markerOpacity = 0.45;
                } else if (ageMs > LOCATION_DELAYED_MS) {
                    alertClass = 'warning';
                    message = 'Last known location — no update for more than 1 minute.';
                    markerOpacity = 0.55;
                } else if (ageMs > LOCATION_FRESH_MS) {
                    alertClass = 'info';
                    message = 'Updating slowly — the last location is 20–60 seconds old.';
                    markerOpacity = 0.75;
                }

                parentLiveReadStatusMessage.className = alertClass
                    ? `alert alert-${alertClass} mt-3 mb-0`
                    : 'd-none';
                parentLiveReadStatusMessage.textContent = message;
                if (busMarker) {
                    busMarker.setOpacity(markerOpacity);
                }
            }

            window.setInterval(refreshLocationFreshness, 5000);
            const BUS_MARKER_TINY_MOVEMENT_METERS = 8;
            const BUS_MARKER_MAX_ANIMATION_METERS = 350;
            const BUS_MARKER_MAX_VISUAL_SPEED_KMH = 70;
            const BUS_MARKER_LOW_SPEED_KMH = 3;
            const BUS_MARKER_EDGE_PADDING_RATIO = 0.15;
            const BUS_MARKER_ROUTE_SNAP_MAX_METERS = 180;
            const BUS_MARKER_ROUTE_INDEX_SLACK = 2;
            const BUS_MARKER_ROUTE_MIN_FOLLOW_METERS = 20;
            const BUS_MARKER_ROUTE_MAX_FOLLOW_METERS = 300;

            function formatEtaText(mins, isEstimated) {
                const estSuffix = isEstimated ? ' (Estimated)' : '';

                if (mins < 1) {
                    return `< 1 min${estSuffix}`;
                }

                return `${mins} ${mins === 1 ? 'min' : 'mins'}${estSuffix}`;
            }

            function formatDisplayName(value) {
                if (!value) {
                    return 'N/A';
                }

                return String(value)
                    .toLowerCase()
                    .replace(/\b\w/g, function (letter) {
                        return letter.toUpperCase();
                    });
            }

            function updateEtaStatus(elementId, usedLegData) {
                const element = document.getElementById(elementId);

                if (!element) {
                    return;
                }

                element.innerHTML = usedLegData
                    ? '<span class="badge bg-success" style="font-size: .7rem;">Using saved route timing</span>'
                    : '<span class="badge bg-secondary" style="font-size: .7rem;">Using fallback estimate</span>';
            }

            function calculateDistanceMeters(googleMaps, from, to) {
                return googleMaps.geometry.spherical.computeDistanceBetween(from, to);
            }

            function calculateRouteDistance(googleMaps, path, fromIndex, toIndex) {
                let total = 0;
                const start = Math.min(fromIndex, toIndex);
                const end = Math.max(fromIndex, toIndex);

                for (let i = start; i < end; i++) {
                    total += calculateDistanceMeters(googleMaps, path.getAt(i), path.getAt(i + 1));
                }

                return total;
            }

            function nearestPathIndex(googleMaps, path, point, endpointSnapMeters = 120) {
                if (path.getLength() > 1) {
                    const startDistance = calculateDistanceMeters(googleMaps, point, path.getAt(0));
                    const endDistance = calculateDistanceMeters(googleMaps, point, path.getAt(path.getLength() - 1));

                    if (startDistance <= endpointSnapMeters) {
                        return { index: 0, distance: startDistance };
                    }

                    if (endDistance <= endpointSnapMeters) {
                        return { index: path.getLength() - 1, distance: endDistance };
                    }
                }

                let nearestIndex = 0;
                let nearestDistance = Infinity;

                for (let i = 0; i < path.getLength(); i++) {
                    const distance = calculateDistanceMeters(googleMaps, point, path.getAt(i));

                    if (distance < nearestDistance) {
                        nearestDistance = distance;
                        nearestIndex = i;
                    }
                }

                return { index: nearestIndex, distance: nearestDistance };
            }

            function calculateAndDisplayEta(googleMaps, busData) {
                if (!routePolyline || !googleMaps.geometry || !busData.current_latitude || !busData.current_longitude) {
                    return;
                }

                const path = routePolyline.getPath();
                const busPosition = new googleMaps.LatLng(busData.current_latitude, busData.current_longitude);
                const busPath = nearestPathIndex(googleMaps, path, busPosition);
                const speedKmh = Number(busData.current_speed_kmh || 0);
                const calculationSpeed = speedKmh >= 5 ? speedKmh : 22;
                const isEstimated = speedKmh < 5;
                const direction = busData.trip_direction ?? 'outbound';
                const destinationIndex = direction === 'return' ? 0 : path.getLength() - 1;
                const destinationName = direction === 'return' ? 'Barangay Hall' : 'School';
                const destinationSubtitle = direction === 'return' ? 'Automatic to Route Start (Return)' : 'Automatic to Route End (Outbound)';

                document.getElementById('parentDestinationEtaTitle').textContent = `Destination ETA (${destinationName})`;
                document.getElementById('parentDestinationEtaSubtitle').textContent = destinationSubtitle;

                if (busPath.distance > 200) {
                    document.getElementById('parentDestinationEtaLabel').textContent = 'Bus off route';
                    document.getElementById('parentChildStopEtaLabel').textContent = 'ETA unavailable';
                    document.getElementById('parentChildStopDistanceLabel').textContent = 'More than 200 m from saved route';
                    document.getElementById('parentDestinationEtaStatus').innerHTML = '<span class="badge bg-danger">Bus off route</span>';
                    document.getElementById('parentChildStopEtaStatus').innerHTML = '<span class="badge bg-danger">Bus off route</span>';
                    return;
                }

                const destinationDistance = calculateRouteDistance(googleMaps, path, busPath.index, destinationIndex);
                const destinationSeconds = destinationDistance / (calculationSpeed / 3.6);
                document.getElementById('parentDestinationEtaLabel').textContent = formatEtaText(Math.round(destinationSeconds / 60), isEstimated);
                updateEtaStatus('parentDestinationEtaStatus', false);

                let target = null;
                let targetName = null;

                if (activeWaitingState && activeWaitingState.pickup_point) {
                    target = new googleMaps.LatLng(activeWaitingState.pickup_point.latitude, activeWaitingState.pickup_point.longitude);
                    targetName = formatDisplayName(activeWaitingState.pickup_point.pickup_point_name);
                } else if (lastBoardingStop) {
                    target = new googleMaps.LatLng(lastBoardingStop.latitude, lastBoardingStop.longitude);
                    targetName = formatDisplayName(lastBoardingStop.name);
                }

                if (!target) {
                    document.getElementById('parentChildStopEtaLabel').textContent = 'No stop context';
                    document.getElementById('parentChildStopDistanceLabel').textContent = 'N/A';
                    document.getElementById('parentChildStopEtaStatus').innerHTML = '';
                    return;
                }

                const targetPath = nearestPathIndex(googleMaps, path, target);
                const stopDistance = calculateRouteDistance(googleMaps, path, busPath.index, targetPath.index);
                const stopSeconds = stopDistance / (calculationSpeed / 3.6);
                const activeLabel = activeWaitingState && activeWaitingState.pickup_point ? ' (Active Request)' : '';

                document.getElementById('parentChildStopEtaLabel').textContent = `${targetName} - ${formatEtaText(Math.round(stopSeconds / 60), isEstimated)}${activeLabel}`;
                document.getElementById('parentChildStopDistanceLabel').textContent = `${(stopDistance / 1000).toFixed(2)} km`;
                updateEtaStatus('parentChildStopEtaStatus', false);
            }

            function buildMap(googleMaps) {
                if (!mapContainer) {
                    return;
                }

                map = new googleMaps.Map(mapContainer, {
                    center: { lat: 15.0, lng: 120.0 },
                    zoom: 14,
                    mapTypeControl: false,
                    streetViewControl: false,
                    fullscreenControl: true,
                });

                map.addListener('dragstart', function () {
                    liveMapUserMoved = true;
                });

                const bounds = new googleMaps.LatLngBounds();
                let hasBounds = false;

                if (routeStartLat !== null && routeStartLng !== null && routeEndLat !== null && routeEndLng !== null) {
                    const startPosition = { lat: Number(routeStartLat), lng: Number(routeStartLng) };
                    const endPosition = { lat: Number(routeEndLat), lng: Number(routeEndLng) };

                    new googleMaps.Marker({
                        position: startPosition,
                        map,
                        title: 'Route Start',
                        label: { text: 'S', color: 'white', fontWeight: 'bold' },
                        icon: {
                            path: googleMaps.SymbolPath.CIRCLE,
                            fillColor: '#0d6efd',
                            fillOpacity: 1,
                            strokeWeight: 1,
                            strokeColor: '#ffffff',
                            scale: 14,
                        },
                    });

                    new googleMaps.Marker({
                        position: endPosition,
                        map,
                        title: 'Route End',
                        label: { text: 'E', color: 'white', fontWeight: 'bold' },
                        icon: {
                            path: googleMaps.SymbolPath.CIRCLE,
                            fillColor: '#dc3545',
                            fillOpacity: 1,
                            strokeWeight: 1,
                            strokeColor: '#ffffff',
                            scale: 14,
                        },
                    });

                    const routePath = typeof routeEncodedPolyline === 'string'
                        && routeEncodedPolyline.trim() !== ''
                        && googleMaps.geometry
                        && googleMaps.geometry.encoding
                            ? googleMaps.geometry.encoding.decodePath(routeEncodedPolyline)
                            : [startPosition, endPosition];

                    routePolyline = new googleMaps.Polyline({
                        path: routePath,
                        geodesic: true,
                        strokeColor: '#2563eb',
                        strokeOpacity: .82,
                        strokeWeight: 4,
                        map,
                    });

                    routePath.forEach(function (point) {
                        bounds.extend(point);
                    });
                    hasBounds = true;
                }

                pickupPoints.forEach(function (pickupPoint) {
                    if (pickupPoint.latitude === null || pickupPoint.longitude === null) {
                        return;
                    }

                    const position = {
                        lat: Number(pickupPoint.latitude),
                        lng: Number(pickupPoint.longitude),
                    };

                    const marker = new googleMaps.Marker({
                        position,
                        map,
                        title: pickupPoint.name,
                    });

                    new googleMaps.Circle({
                        strokeColor: '#198754',
                        strokeOpacity: .8,
                        strokeWeight: 1,
                        fillColor: '#198754',
                        fillOpacity: .10,
                        map,
                        center: position,
                        radius: Number(pickupPoint.radius_meters ?? 0),
                    });

                    const infoWindow = new googleMaps.InfoWindow({
                        content: `
                            <div style="min-width:180px;">
                                <strong>${pickupPoint.name}</strong><br>
                                Radius: ${pickupPoint.radius_meters ?? 'N/A'} meters
                            </div>
                        `,
                    });

                    marker.addListener('click', function () {
                        infoWindow.open(map, marker);
                    });

                    bounds.extend(position);
                    hasBounds = true;
                });

                if (hasBounds) {
                    map.fitBounds(bounds);
                }
            }

            function updateBusMarker(googleMaps, latitude, longitude, speedKmh = null, tripDirection = 'outbound', locationTimestamp = null) {
                if (!map) {
                    return;
                }

                const position = {
                    lat: Number(latitude),
                    lng: Number(longitude),
                };

                if (!Number.isFinite(position.lat) || !Number.isFinite(position.lng)) {
                    return;
                }

                const locationTimestampMs = parseBusMarkerLocationTimestampMs(locationTimestamp);

                const previousAcceptedLocationTimestampMs = busMarkerLastAcceptedLocationTimestampMs;

                if (
                    locationTimestampMs !== null &&
                    previousAcceptedLocationTimestampMs !== null &&
                    locationTimestampMs < previousAcceptedLocationTimestampMs
                ) {
                    return;
                }

                if (locationTimestampMs !== null) {
                    busMarkerLastAcceptedLocationTimestampMs = locationTimestampMs;
                }

                if (!busMarker) {
                    busMarker = new googleMaps.Marker({
                        position,
                        map,
                        title: 'Live Bus',
                        icon: {
                            url: 'https://maps.google.com/mapfiles/ms/icons/bus.png',
                            scaledSize: new googleMaps.Size(40, 40),
                        },
                    });
                    busMarkerLastPosition = position;
                    busMarkerLiveSnapshotCount = 1;
                    map.panTo(position);
                    return;
                }

                busMarker.setMap(map);

                const previousPosition = busMarkerLastPosition || markerPositionLiteral(busMarker);
                const distanceMeters = previousPosition
                    ? calculateBusMarkerDistanceMeters(previousPosition, position)
                    : null;
                const normalizedSpeedKmh = speedKmh === null ? null : Number(speedKmh);
                const visualSpeedKmh = calculateBusMarkerVisualSpeedKmh(
                    distanceMeters,
                    previousAcceptedLocationTimestampMs,
                    locationTimestampMs
                );
                const shouldSnapInitialLiveSnapshot = busMarkerLiveSnapshotCount < 2;
                busMarkerLiveSnapshotCount += 1;

                if (
                    distanceMeters !== null &&
                    distanceMeters <= BUS_MARKER_TINY_MOVEMENT_METERS
                ) {
                    return;
                }

                const shouldSnapLargeMovement = distanceMeters !== null &&
                    distanceMeters >= BUS_MARKER_MAX_ANIMATION_METERS;
                const shouldSnapUnrealisticSpeed = visualSpeedKmh !== null &&
                    visualSpeedKmh > BUS_MARKER_MAX_VISUAL_SPEED_KMH;
                const shouldSnapBackwardRouteMovement = distanceMeters !== null &&
                    isBusMarkerRouteMovementBackward(previousPosition, position, tripDirection);

                if (
                    shouldSnapInitialLiveSnapshot ||
                    !previousPosition ||
                    distanceMeters === null ||
                    shouldSnapLargeMovement ||
                    shouldSnapUnrealisticSpeed ||
                    shouldSnapBackwardRouteMovement ||
                    (normalizedSpeedKmh !== null
                        && Number.isFinite(normalizedSpeedKmh)
                        && normalizedSpeedKmh >= 0
                        && normalizedSpeedKmh <= BUS_MARKER_LOW_SPEED_KMH)
                ) {
                    setBusMarkerPosition(position);
                } else {
                    const animationDurationMs = calculateBusMarkerAnimationDurationMs(distanceMeters);
                    const canRoadFollow = distanceMeters >= BUS_MARKER_ROUTE_MIN_FOLLOW_METERS
                        && distanceMeters <= BUS_MARKER_ROUTE_MAX_FOLLOW_METERS;
                    const roadFollowPositions = canRoadFollow
                        ? buildBusMarkerRoadFollowPositions(
                            previousPosition,
                            position,
                            tripDirection,
                            distanceMeters
                        )
                        : null;

                    if (roadFollowPositions && roadFollowPositions.length >= 2) {
                        animateBusMarkerPath(roadFollowPositions, position, animationDurationMs);
                    } else {
                        animateBusMarker(previousPosition, position, animationDurationMs);
                    }
                }

                if (shouldPanToBusPosition(position)) {
                    map.panTo(position);
                }
            }

            function markerPositionLiteral(marker) {
                const markerPosition = marker.getPosition();

                if (!markerPosition) {
                    return null;
                }

                return {
                    lat: markerPosition.lat(),
                    lng: markerPosition.lng(),
                };
            }

            function setBusMarkerPosition(position) {
                cancelBusMarkerAnimation();
                busMarker.setPosition(position);
                busMarkerLastPosition = position;
            }

            function animateBusMarker(fromPosition, toPosition, durationMs) {
                cancelBusMarkerAnimation();

                const startedAt = performance.now();
                const animationDurationMs = Number.isFinite(durationMs)
                    ? durationMs
                    : BUS_MARKER_ANIMATION_MS;

                function step(now) {
                    const progress = Math.min((now - startedAt) / animationDurationMs, 1);
                    const easedProgress = progress;
                    const nextPosition = {
                        lat: fromPosition.lat + ((toPosition.lat - fromPosition.lat) * easedProgress),
                        lng: fromPosition.lng + ((toPosition.lng - fromPosition.lng) * easedProgress),
                    };

                    busMarker.setPosition(nextPosition);
                    busMarkerLastPosition = nextPosition;

                    if (progress < 1) {
                        busMarkerAnimationFrameId = window.requestAnimationFrame(step);
                        return;
                    }

                    busMarkerAnimationFrameId = null;
                    busMarker.setPosition(toPosition);
                    busMarkerLastPosition = toPosition;
                }

                busMarkerAnimationFrameId = window.requestAnimationFrame(step);
            }

            function animateBusMarkerPath(pathPositions, finalPosition, durationMs) {
                cancelBusMarkerAnimation();

                const positions = normalizeBusMarkerPathPositions(pathPositions);

                if (positions.length < 2) {
                    setBusMarkerPosition(finalPosition);
                    return;
                }

                const segmentDistances = [];
                const cumulativeDistances = [0];
                let totalDistance = 0;

                for (let index = 1; index < positions.length; index += 1) {
                    const distance = calculateBusMarkerDistanceMeters(positions[index - 1], positions[index]);
                    segmentDistances.push(distance);
                    totalDistance += distance;
                    cumulativeDistances.push(totalDistance);
                }

                if (totalDistance <= 0) {
                    setBusMarkerPosition(finalPosition);
                    return;
                }

                const startedAt = performance.now();
                const animationDurationMs = Number.isFinite(durationMs)
                    ? durationMs
                    : calculateBusMarkerAnimationDurationMs(totalDistance);

                function step(now) {
                    const progress = Math.min((now - startedAt) / animationDurationMs, 1);
                    const easedProgress = progress;
                    const targetDistance = totalDistance * easedProgress;
                    let segmentIndex = 0;

                    while (
                        segmentIndex < segmentDistances.length - 1 &&
                        cumulativeDistances[segmentIndex + 1] < targetDistance
                    ) {
                        segmentIndex += 1;
                    }

                    const segmentStart = positions[segmentIndex];
                    const segmentEnd = positions[segmentIndex + 1];
                    const segmentDistance = segmentDistances[segmentIndex] || 1;
                    const segmentProgress = Math.min(
                        Math.max((targetDistance - cumulativeDistances[segmentIndex]) / segmentDistance, 0),
                        1
                    );
                    const nextPosition = {
                        lat: segmentStart.lat + ((segmentEnd.lat - segmentStart.lat) * segmentProgress),
                        lng: segmentStart.lng + ((segmentEnd.lng - segmentStart.lng) * segmentProgress),
                    };

                    busMarker.setPosition(nextPosition);
                    busMarkerLastPosition = nextPosition;

                    if (progress < 1) {
                        busMarkerAnimationFrameId = window.requestAnimationFrame(step);
                        return;
                    }

                    busMarkerAnimationFrameId = null;
                    busMarker.setPosition(finalPosition);
                    busMarkerLastPosition = finalPosition;
                }

                busMarkerAnimationFrameId = window.requestAnimationFrame(step);
            }

            function calculateBusMarkerAnimationDurationMs(distanceMeters) {
                return BUS_MARKER_ANIMATION_MS;
            }

            function cancelBusMarkerAnimation() {
                if (busMarkerAnimationFrameId !== null) {
                    window.cancelAnimationFrame(busMarkerAnimationFrameId);
                    busMarkerAnimationFrameId = null;
                }
            }

            function calculateBusMarkerDistanceMeters(first, second) {
                const earthRadiusMeters = 6371000;
                const firstLat = degreesToRadians(first.lat);
                const secondLat = degreesToRadians(second.lat);
                const latDelta = degreesToRadians(second.lat - first.lat);
                const lngDelta = degreesToRadians(second.lng - first.lng);
                const angle = (Math.sin(latDelta / 2) * Math.sin(latDelta / 2))
                    + (Math.cos(firstLat) * Math.cos(secondLat)
                        * Math.sin(lngDelta / 2) * Math.sin(lngDelta / 2));

                return earthRadiusMeters * 2 * Math.atan2(Math.sqrt(angle), Math.sqrt(1 - angle));
            }

            function degreesToRadians(value) {
                return value * Math.PI / 180;
            }

            function calculateBusMarkerVisualSpeedKmh(distanceMeters, previousTimestampMs, currentTimestampMs) {
                if (
                    !Number.isFinite(distanceMeters) ||
                    !Number.isFinite(previousTimestampMs) ||
                    !Number.isFinite(currentTimestampMs) ||
                    currentTimestampMs <= previousTimestampMs
                ) {
                    return null;
                }

                const elapsedHours = (currentTimestampMs - previousTimestampMs) / 3600000;

                if (elapsedHours <= 0) {
                    return null;
                }

                return (distanceMeters / 1000) / elapsedHours;
            }

            function parseBusMarkerLocationTimestampMs(timestampValue) {
                if (timestampValue === null || timestampValue === undefined || timestampValue === '') {
                    return null;
                }

                if (typeof timestampValue.toDate === 'function') {
                    const dateValue = timestampValue.toDate();
                    const timeValue = dateValue instanceof Date ? dateValue.getTime() : null;
                    return Number.isFinite(timeValue) ? timeValue : null;
                }

                if (timestampValue instanceof Date) {
                    const timeValue = timestampValue.getTime();
                    return Number.isFinite(timeValue) ? timeValue : null;
                }

                const secondsValue = timestampValue.seconds ?? timestampValue._seconds ?? null;

                if (secondsValue !== null && secondsValue !== undefined) {
                    const secondsNumber = Number(secondsValue);
                    const nanosNumber = Number(timestampValue.nanoseconds ?? timestampValue._nanoseconds ?? 0);

                    if (!Number.isFinite(secondsNumber)) {
                        return null;
                    }

                    return Math.floor((secondsNumber * 1000) + (Number.isFinite(nanosNumber) ? nanosNumber / 1000000 : 0));
                }

                if (typeof timestampValue === 'number') {
                    if (!Number.isFinite(timestampValue)) {
                        return null;
                    }

                    return timestampValue < 100000000000 ? timestampValue * 1000 : timestampValue;
                }

                if (typeof timestampValue === 'string') {
                    const parsedValue = Date.parse(timestampValue);
                    return Number.isFinite(parsedValue) ? parsedValue : null;
                }

                return null;
            }

            function shouldAcceptLiveLocationSnapshot(locationTimestamp, lastAcceptedTimestampMs) {
                if (lastAcceptedTimestampMs === null) {
                    return true;
                }

                const incomingTimestampMs = parseBusMarkerLocationTimestampMs(locationTimestamp);

                return incomingTimestampMs !== null && incomingTimestampMs >= lastAcceptedTimestampMs;
            }

            function isBusMarkerRouteMovementBackward(fromPosition, toPosition, tripDirection) {
                if (!routePolyline || !fromPosition || !toPosition) {
                    return false;
                }

                const path = routePolyline.getPath();

                if (!path || path.getLength() < 2) {
                    return false;
                }

                const fromRoutePoint = findNearestBusMarkerRoutePoint(path, fromPosition);
                const toRoutePoint = findNearestBusMarkerRoutePoint(path, toPosition);

                if (
                    !fromRoutePoint ||
                    !toRoutePoint ||
                    fromRoutePoint.distanceMeters > BUS_MARKER_ROUTE_SNAP_MAX_METERS ||
                    toRoutePoint.distanceMeters > BUS_MARKER_ROUTE_SNAP_MAX_METERS
                ) {
                    return false;
                }

                const indexDelta = toRoutePoint.index - fromRoutePoint.index;

                if (Math.abs(indexDelta) <= BUS_MARKER_ROUTE_INDEX_SLACK) {
                    return false;
                }

                const normalizedDirection = tripDirection === 'return' ? 'return' : 'outbound';

                return (normalizedDirection === 'return' && indexDelta > BUS_MARKER_ROUTE_INDEX_SLACK) ||
                    (normalizedDirection === 'outbound' && indexDelta < -BUS_MARKER_ROUTE_INDEX_SLACK);
            }

            function buildBusMarkerRoadFollowPositions(fromPosition, toPosition, tripDirection, movementDistanceMeters) {
                if (!routePolyline) {
                    return null;
                }

                if (
                    !Number.isFinite(movementDistanceMeters) ||
                    movementDistanceMeters < BUS_MARKER_ROUTE_MIN_FOLLOW_METERS ||
                    movementDistanceMeters > BUS_MARKER_ROUTE_MAX_FOLLOW_METERS
                ) {
                    return null;
                }

                const path = routePolyline.getPath();

                if (!path || path.getLength() < 2) {
                    return null;
                }

                const fromRoutePoint = findNearestBusMarkerRoutePoint(path, fromPosition);
                const toRoutePoint = findNearestBusMarkerRoutePoint(path, toPosition);

                if (
                    !fromRoutePoint ||
                    !toRoutePoint ||
                    fromRoutePoint.distanceMeters > BUS_MARKER_ROUTE_SNAP_MAX_METERS ||
                    toRoutePoint.distanceMeters > BUS_MARKER_ROUTE_SNAP_MAX_METERS
                ) {
                    return null;
                }

                const normalizedDirection = tripDirection === 'return' ? 'return' : 'outbound';
                const indexDelta = toRoutePoint.index - fromRoutePoint.index;
                const absoluteIndexDelta = Math.abs(indexDelta);

                if (absoluteIndexDelta <= BUS_MARKER_ROUTE_INDEX_SLACK) {
                    return null;
                }

                if (normalizedDirection === 'return' && indexDelta > BUS_MARKER_ROUTE_INDEX_SLACK) {
                    return null;
                }

                if (normalizedDirection === 'outbound' && indexDelta < -BUS_MARKER_ROUTE_INDEX_SLACK) {
                    return null;
                }

                const positions = [fromPosition];

                if (normalizedDirection === 'return') {
                    for (let index = fromRoutePoint.index; index >= toRoutePoint.index; index -= 1) {
                        positions.push(busMarkerLatLngToLiteral(path.getAt(index)));
                    }
                } else {
                    for (let index = fromRoutePoint.index; index <= toRoutePoint.index; index += 1) {
                        positions.push(busMarkerLatLngToLiteral(path.getAt(index)));
                    }
                }

                positions.push(toPosition);

                return normalizeBusMarkerPathPositions(positions);
            }

            function findNearestBusMarkerRoutePoint(path, position) {
                let nearest = null;

                for (let index = 0; index < path.getLength(); index += 1) {
                    const routePosition = busMarkerLatLngToLiteral(path.getAt(index));
                    const distanceMeters = calculateBusMarkerDistanceMeters(position, routePosition);

                    if (!nearest || distanceMeters < nearest.distanceMeters) {
                        nearest = {
                            index: index,
                            distanceMeters: distanceMeters,
                        };
                    }
                }

                return nearest;
            }

            function busMarkerLatLngToLiteral(latLng) {
                return {
                    lat: Number(typeof latLng.lat === 'function' ? latLng.lat() : latLng.lat),
                    lng: Number(typeof latLng.lng === 'function' ? latLng.lng() : latLng.lng),
                };
            }

            function normalizeBusMarkerPathPositions(pathPositions) {
                const normalizedPositions = [];

                pathPositions.forEach(function (position) {
                    const normalizedPosition = {
                        lat: Number(position.lat),
                        lng: Number(position.lng),
                    };

                    if (!Number.isFinite(normalizedPosition.lat) || !Number.isFinite(normalizedPosition.lng)) {
                        return;
                    }

                    const previousPosition = normalizedPositions[normalizedPositions.length - 1] || null;

                    if (
                        previousPosition &&
                        calculateBusMarkerDistanceMeters(previousPosition, normalizedPosition) <= 0.5
                    ) {
                        return;
                    }

                    normalizedPositions.push(normalizedPosition);
                });

                return normalizedPositions;
            }

            function shouldPanToBusPosition(position) {
                if (!map || liveMapUserMoved) {
                    return false;
                }

                const bounds = map.getBounds();

                if (!bounds) {
                    return true;
                }

                if (!bounds.contains(position)) {
                    return true;
                }

                const northEast = bounds.getNorthEast();
                const southWest = bounds.getSouthWest();
                const latSpan = northEast.lat() - southWest.lat();
                const lngSpan = northEast.lng() - southWest.lng();

                if (latSpan <= 0 || lngSpan <= 0) {
                    return false;
                }

                const latRatio = (position.lat - southWest.lat()) / latSpan;
                const lngRatio = (position.lng - southWest.lng()) / lngSpan;

                return latRatio <= BUS_MARKER_EDGE_PADDING_RATIO ||
                    latRatio >= (1 - BUS_MARKER_EDGE_PADDING_RATIO) ||
                    lngRatio <= BUS_MARKER_EDGE_PADDING_RATIO ||
                    lngRatio >= (1 - BUS_MARKER_EDGE_PADDING_RATIO);
            }

            if (!assignedBusId || !parentBarangayId || !parentLiveReadStatusMessage || !mapContainer) {
                return;
            }

            try {
                parentLiveReadStatusMessage.className = 'alert alert-info mt-3 mb-0';
                parentLiveReadStatusMessage.textContent = 'Loading map...';

                const googleMaps = await loadGoogleMapsApi(googleMapsApiKey);
                buildMap(googleMaps);

                parentLiveReadStatusMessage.className = 'alert alert-info mt-3 mb-0';
                parentLiveReadStatusMessage.textContent = 'Preparing live access...';

                const response = await fetch(@json(route('firebase.custom-token')), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': @json(csrf_token()),
                        'Accept': 'application/json',
                    },
                });

                if (!response.ok) {
                    throw new Error('Unable to fetch Firebase custom token.');
                }

                const payload = await response.json();
                const firebaseConfig = payload.firebase;
                const customToken = payload.custom_token;

                if (
                    !firebaseConfig ||
                    !firebaseConfig.apiKey ||
                    !firebaseConfig.authDomain ||
                    !firebaseConfig.projectId ||
                    !firebaseConfig.appId ||
                    !firebaseConfig.messagingSenderId ||
                    !customToken
                ) {
                    throw new Error('Firebase web config is incomplete.');
                }

                const app = initializeApp(firebaseConfig);
                const auth = getAuth(app);
                const db = getFirestore(app);

                parentLiveReadStatusMessage.className = 'alert alert-info mt-3 mb-0';
                parentLiveReadStatusMessage.textContent = 'Connecting to live tracking...';

                await signInWithCustomToken(auth, customToken);

                parentLiveReadStatusMessage.className = 'alert alert-success mt-3 mb-0 d-none';
                parentLiveReadStatusMessage.textContent = '';

                const liveBusDocRef = doc(
                    db,
                    'barangays',
                    String(parentBarangayId),
                    'live_buses',
                    String(assignedBusId)
                );

                onSnapshot(liveBusDocRef, function (snapshot) {
                    if (!snapshot.exists()) {
                        parentLiveTripStatus.textContent = 'No live trip data yet';
                        parentLiveLatitude.textContent = 'N/A';
                        parentLiveLongitude.textContent = 'N/A';
                        parentLiveSpeed.textContent = 'N/A';
                        document.getElementById('parentDestinationEtaLabel').textContent = 'Waiting for trip...';
                        document.getElementById('parentChildStopEtaLabel').textContent = 'N/A';
                        parentLiveReadStatusMessage.className = 'alert alert-warning mt-3 mb-0';
                        parentLiveReadStatusMessage.textContent = 'No live location is available for the tracked Bus yet.';
                        return;
                    }

                    const data = snapshot.data();

                    if (!data) {
                        return;
                    }

                    const locationTimestamp = data.last_location_at ?? data.last_location_updated_at ?? null;
                    const incomingTimestampMs = parseBusMarkerLocationTimestampMs(locationTimestamp);
                    const snapshotTripStatus = String(data.trip_status ?? '').trim().toLowerCase();

                    if (!shouldAcceptLiveLocationSnapshot(
                        locationTimestamp,
                        busMarkerLastAcceptedLocationTimestampMs
                    )) {
                        return;
                    }

                    if (
                        snapshotTripStatus === 'active' &&
                        requiresNewActiveLocation &&
                        busMarkerLastAcceptedLocationTimestampMs !== null &&
                        (incomingTimestampMs === null || incomingTimestampMs <= busMarkerLastAcceptedLocationTimestampMs)
                    ) {
                        return;
                    }

                    latestLocationTimestampMs = incomingTimestampMs;
                    busMarkerLastAcceptedLocationTimestampMs = latestLocationTimestampMs;

                    if (snapshotTripStatus !== 'active') {
                        if (snapshotTripStatus === 'ended' || snapshotTripStatus === 'available') {
                            setParentAuthoritativeActiveTrip(false);
                        }
                        return;
                    }

                    setParentAuthoritativeActiveTrip(true);
                    requiresNewActiveLocation = false;

                    parentLiveTripStatus.textContent = data.trip_status ?? 'N/A';
                    parentLiveLatitude.textContent = data.current_latitude ?? 'N/A';
                    parentLiveLongitude.textContent = data.current_longitude ?? 'N/A';
                    parentLiveSpeed.textContent = data.current_speed_kmh ?? 'N/A';

                    if (
                        data.current_latitude !== null &&
                        data.current_latitude !== undefined &&
                        data.current_longitude !== null &&
                        data.current_longitude !== undefined
                    ) {
                        updateBusMarker(
                            googleMaps,
                            data.current_latitude,
                            data.current_longitude,
                            data.current_speed_kmh,
                            data.trip_direction,
                            locationTimestamp
                        );
                        calculateAndDisplayEta(googleMaps, data);
                    } else {
                        document.getElementById('parentDestinationEtaLabel').textContent = 'Waiting for trip...';
                    }

                    refreshLocationFreshness();
                }, function () {
                    parentLiveReadStatusMessage.className = 'alert alert-danger mt-3 mb-0';
                    parentLiveReadStatusMessage.textContent = 'Live tracking failed to connect.';
                });
            } catch (error) {
                console.error('Parent live tracking setup error:', error);
                parentLiveReadStatusMessage.className = 'alert alert-danger mt-3 mb-0';
                parentLiveReadStatusMessage.textContent = 'Live tracking is temporarily unavailable. Please try again.';
            }
        });
    </script>
@endif
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const offcanvasElement = document.getElementById('parentDashboardMobileMenu');

            if (!offcanvasElement || typeof bootstrap === 'undefined') {
                return;
            }

            if (window.registerDashboardMobileMenuNavigation) {
                window.registerDashboardMobileMenuNavigation({
                    menuSelector: '#parentDashboardMobileMenu',
                    linkSelector: '.parent-menu-link[href^="#"]',
                    headerSelector: '.parent-mobile-header',
                    topTarget: '#parentDashboardTop',
                });
            }
        });
    </script>

    @if ($parent && $parent->status === 'approved')
        <script>
            (function () {
                'use strict';

                const waitingStateStatusUrl = @json(route('parent.waiting-state.status'));
                const statusBadgeBaseClass = 'badge rounded-pill px-3 py-2';
                const heroStatusBadge = document.getElementById('parentHeroChildStatusBadge');
                const cardStatusBadge = document.getElementById('parentCardChildStatusBadge');
                const currentStatusValue = document.getElementById('parentCurrentStatusValue');
                const waitPickupPointValue = document.getElementById('parentWaitPickupPointValue');
                const statusHelperText = document.getElementById('parentStatusHelperText');
                const renderedTrackedBusId = @json($assignedBus?->id);
                let waitingStatePollInFlight = false;
                let trackedBusReloadStarted = false;

                function updateStatusBadge(element, label, badgeClass) {
                    if (!element) {
                        return;
                    }

                    element.className = `${statusBadgeBaseClass} ${badgeClass || 'bg-secondary'}`;
                    element.textContent = label || 'No Active Trip';
                }

                async function pollParentWaitingStateStatus() {
                    if (!waitingStateStatusUrl || waitingStatePollInFlight) {
                        return;
                    }

                    waitingStatePollInFlight = true;

                    try {
                        const response = await fetch(waitingStateStatusUrl, {
                            method: 'GET',
                            headers: {
                                'Accept': 'application/json',
                            },
                            cache: 'no-store',
                        });

                        if (!response.ok) {
                            throw new Error('Unable to fetch parent waiting state status.');
                        }

                        const payload = await response.json();
                        if (typeof window.syncParentLiveTripState === 'function') {
                            window.syncParentLiveTripState(payload.has_active_trip === true);
                        }
                        const latestTrackedBusId = payload.tracked_bus_id == null
                            ? null
                            : Number(payload.tracked_bus_id);

                        if (!trackedBusReloadStarted && latestTrackedBusId !== renderedTrackedBusId) {
                            trackedBusReloadStarted = true;
                            window.location.reload();
                            return;
                        }
                        const childStatus = payload.child_status || 'No Active Trip';
                        const badgeClass = payload.child_status_class || 'bg-secondary';
                        const waitPickupPoint = payload.wait_pickup_point || 'N/A';
                        const statusHelper = payload.status_helper || 'There is no active tracked trip right now.';

                        updateStatusBadge(heroStatusBadge, childStatus, badgeClass);
                        updateStatusBadge(cardStatusBadge, childStatus, badgeClass);

                        if (currentStatusValue) {
                            currentStatusValue.textContent = childStatus;
                        }

                        if (statusHelperText) {
                            statusHelperText.textContent = statusHelper;
                        }

                        if (waitPickupPointValue) {
                            waitPickupPointValue.textContent = waitPickupPoint;
                        }
                    } catch (error) {
                    } finally {
                        waitingStatePollInFlight = false;
                    }
                }

                pollParentWaitingStateStatus();
                setInterval(pollParentWaitingStateStatus, 8000);
            })();
        </script>
    @endif
@endsection
