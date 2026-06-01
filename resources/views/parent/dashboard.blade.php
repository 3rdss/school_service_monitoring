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
        max-width: 1180px;
    }

    body > nav.parent-topbar > .container {
        max-width: 1180px;
    }

    body > main.py-4 {
        padding-top: 0 !important;
    }

    .parent-dashboard.py-5 {
        padding-top: 2rem !important;
    }

    .parent-mobile-header {
        display: none;
        position: sticky;
        top: 0;
        z-index: 1020;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: .85rem 1rem;
        color: #ffffff;
        background: linear-gradient(135deg, #14532d, #1f6b43);
        box-shadow: 0 .75rem 1.5rem rgba(20, 83, 45, .16);
    }

    .parent-mobile-menu-toggle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
        color: #ffffff;
        border: 0;
        background: transparent;
    }

    .parent-mobile-menu-toggle:hover,
    .parent-mobile-menu-toggle:focus {
        color: #ffffff;
        background: transparent;
        box-shadow: none;
    }

    .parent-mobile-title {
        font-weight: 800;
        line-height: 1.1;
    }

    .parent-mobile-subtitle {
        color: rgba(255, 255, 255, .74);
        font-size: .82rem;
        line-height: 1.1;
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
    }

    .parent-menu-offcanvas {
        width: 280px !important;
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
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        flex: 0 0 44px;
        border: 2px solid rgba(255, 255, 255, .52);
        border-radius: 50%;
        font-weight: 800;
    }

    .parent-menu-muted {
        color: rgba(255, 255, 255, .72);
    }

    .parent-menu-link,
    .parent-menu-button {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        min-height: 48px;
        padding: .8rem 1rem;
        border: 0;
        border-radius: .75rem;
        color: #ffffff;
        background: transparent;
        font-weight: 700;
        text-align: left;
        text-decoration: none;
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

    #parentDashboardTop,
    #parentChildStatusSection,
    #parentLiveTrackingSection,
    #parentAnnouncementsSection {
        scroll-margin-top: 92px;
    }

    .parent-hero,
    .parent-card {
        border: 0;
        border-radius: 1rem;
        box-shadow: 0 12px 30px rgba(20, 83, 45, .08);
    }

    .parent-hero {
        background:
            linear-gradient(135deg, rgba(236, 253, 245, .98), rgba(255, 255, 255, .96)),
            linear-gradient(90deg, var(--parent-green), var(--parent-green-mid));
        border-left: 8px solid var(--parent-green);
    }

    .parent-status-card {
        background: linear-gradient(135deg, var(--parent-green-soft), #ffffff);
    }

    .parent-mini-card {
        border: 1px solid var(--parent-line);
        border-radius: .85rem;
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

    @media (max-width: 767.98px) {
        body > nav.parent-topbar {
            display: none !important;
        }

        body > main.py-4 {
            padding-top: 0 !important;
        }

        .parent-mobile-header {
            display: flex;
        }

        #parentDashboardTop,
        #parentChildStatusSection,
        #parentLiveTrackingSection,
        #parentAnnouncementsSection {
            scroll-margin-top: 78px;
        }

        .parent-dashboard {
            min-height: calc(100vh - 56px);
        }

        .parent-dashboard.py-5 {
            padding-top: 1rem !important;
            padding-bottom: 1.5rem !important;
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
            border-radius: 14px;
        }

        .parent-hero .display-6 {
            font-size: 1.72rem;
            line-height: 1.15;
        }

        .parent-hero .gap-4 {
            gap: 1rem !important;
        }

        .parent-card {
            border-radius: 14px;
        }

        .parent-card .card-body,
        .parent-card .card-body.p-4 {
            padding: 1rem !important;
        }

        .parent-mini-card {
            border-radius: 12px;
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

        .parent-card.overflow-hidden .row.g-3 > .col-md-3 {
            flex: 0 0 auto;
            width: 38%;
        }

        .parent-card.overflow-hidden .row.g-3 > .col-md-3:first-child {
            width: 62%;
        }

        .parent-card.overflow-hidden .row.g-3.mt-3 {
            margin-top: .65rem !important;
        }

        .parent-card.overflow-hidden .row.g-3.mt-3 > .col-md-6 {
            width: 100%;
        }

        .parent-map-frame {
            min-height: 340px;
            height: 340px;
            border-radius: 0 0 14px 14px;
        }
    }
</style>

<header class="parent-mobile-header">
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
        <div class="min-w-0">
            <div class="parent-mobile-title text-truncate">School Service</div>
            <div class="parent-mobile-subtitle text-truncate">Parent Dashboard</div>
        </div>
    </div>
    <div class="parent-mobile-avatar" aria-hidden="true">
        {{ strtoupper(substr(auth()->user()->name ?? 'P', 0, 1)) }}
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
            <span class="parent-menu-mark">SS</span>
            <div>
                <h2 class="h5 fw-bold mb-1" id="parentDashboardMobileMenuLabel">School Service</h2>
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
            <a href="{{ route('notifications.index') }}" class="parent-menu-link">Notifications</a>
            <a href="{{ route('profile.edit') }}" class="parent-menu-link">Profile</a>
            @if (Route::has('privacy.agreement'))
                <a href="{{ route('privacy.agreement') }}" class="parent-menu-link">Privacy Notice & User Agreement</a>
            @endif
        </nav>

        <div class="mt-auto pt-4">
            <hr class="border-light opacity-25">
            <form method="POST" action="{{ route('logout') }}" class="mb-0">
                @csrf
                <button type="submit" class="parent-menu-button">Logout</button>
            </form>
        </div>
    </div>
</div>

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

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="parent-mini-card p-3 h-100">
                                <div class="text-muted small">Full Name</div>
                                <div class="fw-semibold">{{ ucwords(strtolower($parent->full_name)) }}</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="parent-mini-card p-3 h-100">
                                <div class="text-muted small">Email</div>
                                <div class="fw-semibold">{{ $parent->email }}</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="parent-mini-card p-3 h-100">
                                <div class="text-muted small">Student ID Number</div>
                                <div class="fw-semibold">{{ $parent->student_id_number }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-warning mb-4">
                        Your registration is currently pending approval. You cannot use parent features yet.
                    </div>

                    <a href="{{ route('parent.registration.edit') }}" class="btn btn-success rounded-pill px-4">
                        Edit Registration
                    </a>
                </div>
            </div>
        @elseif ($parent->status === 'rejected')
            <div class="card parent-card">
                <div class="card-body p-4">
                    <h1 class="h3 fw-bold mb-3">Parent Dashboard</h1>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="parent-mini-card p-3 h-100">
                                <div class="text-muted small">Full Name</div>
                                <div class="fw-semibold">{{ ucwords(strtolower($parent->full_name)) }}</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="parent-mini-card p-3 h-100">
                                <div class="text-muted small">Email</div>
                                <div class="fw-semibold">{{ $parent->email }}</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="parent-mini-card p-3 h-100">
                                <div class="text-muted small">Student ID Number</div>
                                <div class="fw-semibold">{{ $parent->student_id_number }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-danger mb-4">
                        <strong>Your registration was rejected.</strong><br>
                        Reason: {{ $parent->rejection_reason ?? 'No reason provided.' }}
                    </div>

                    <a href="{{ route('parent.registration.edit') }}" class="btn btn-success rounded-pill px-4">
                        Edit Registration
                    </a>
                </div>
            </div>
        @else
            @php
                $formatName = function (?string $name, string $fallback = 'N/A') {
                    $cleanName = trim((string) $name);

                    return $cleanName !== ''
                        ? ucwords(strtolower($cleanName))
                        : $fallback;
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

                    <div class="text-lg-end">
                        <div class="text-muted small mb-1">Linked Student</div>
                        <div class="h5 fw-bold mb-1">{{ $studentName }}</div>
                        <span id="parentHeroChildStatusBadge" class="badge {{ $childStatusClass }} rounded-pill px-3 py-2">{{ $childStatus }}</span>
                    </div>
                </div>
            </section>

            <div class="row g-4 mb-4" id="parentChildStatusSection">
                <div class="col-xl-7">
                    <div class="card parent-card parent-status-card h-100">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-start justify-content-between gap-3 mb-4">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="parent-icon">CH</div>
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
                                        <div class="text-muted small mb-1">Student Name</div>
                                        <div class="fw-semibold">{{ $studentName }}</div>
                                    </div>
                                </div>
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
                                <div class="parent-icon">BUS</div>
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
                            <div>
                                <h3 class="h5 fw-bold mb-1">Live Tracking</h3>
                                <p class="text-muted mb-0">Read-only live bus status and ETA for your child.</p>
                            </div>
                            <span class="badge rounded-pill px-3 py-2 text-bg-primary">Live Info</span>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-3">
                                <div class="parent-mini-card p-3 h-100">
                                    <div class="text-muted small">Bus Status</div>
                                    <div class="fw-semibold" id="parentLiveTripStatus">Waiting for live data...</div>
                                </div>
                            </div>
                            <div class="col-md-3">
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
                                <div>
                                    <h2 class="h5 fw-bold mb-1">Barangay Announcements</h2>
                                    <p class="text-muted small mb-0">Transport updates and reminders from your barangay.</p>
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

            function nearestPathIndex(googleMaps, path, point) {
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
                    });

                    new googleMaps.Marker({
                        position: endPosition,
                        map,
                        title: 'Route End',
                        label: { text: 'E', color: 'white', fontWeight: 'bold' },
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

            function updateBusMarker(googleMaps, latitude, longitude) {
                if (!map) {
                    return;
                }

                const position = {
                    lat: Number(latitude),
                    lng: Number(longitude),
                };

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
                } else {
                    busMarker.setPosition(position);
                }

                map.panTo(position);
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

                parentLiveReadStatusMessage.className = 'alert alert-success mt-3 mb-0';
                parentLiveReadStatusMessage.textContent = 'Live tracking connected.';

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
                        parentLiveReadStatusMessage.textContent = 'No live bus document found for the tracked bus yet.';
                        return;
                    }

                    const data = snapshot.data();

                    if (!data) {
                        return;
                    }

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
                        updateBusMarker(googleMaps, data.current_latitude, data.current_longitude);
                        calculateAndDisplayEta(googleMaps, data);
                    } else {
                        document.getElementById('parentDestinationEtaLabel').textContent = 'Waiting for trip...';
                    }

                    parentLiveReadStatusMessage.className = 'alert alert-success mt-3 mb-0';
                    parentLiveReadStatusMessage.textContent = 'Live bus tracking data is updating.';
                }, function () {
                    parentLiveReadStatusMessage.className = 'alert alert-danger mt-3 mb-0';
                    parentLiveReadStatusMessage.textContent = 'Live tracking failed to connect.';
                });
            } catch (error) {
                parentLiveReadStatusMessage.className = 'alert alert-danger mt-3 mb-0';
                parentLiveReadStatusMessage.textContent = error.message;
            }
        });
    </script>
@endif
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const offcanvasElement = document.getElementById('parentDashboardMobileMenu');
            const sectionLinks = document.querySelectorAll('#parentDashboardMobileMenu .parent-menu-link[href^="#"]');

            if (!offcanvasElement || typeof bootstrap === 'undefined') {
                return;
            }

            const offcanvas = bootstrap.Offcanvas.getOrCreateInstance(offcanvasElement);

            sectionLinks.forEach(function (link) {
                link.addEventListener('click', function (event) {
                    const targetId = this.getAttribute('href');
                    const targetElement = document.querySelector(targetId);

                    if (!targetElement) {
                        return;
                    }

                    event.preventDefault();

                    const scrollToTarget = function () {
                        targetElement.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start',
                        });
                    };

                    if (!offcanvasElement.classList.contains('show')) {
                        scrollToTarget();
                        return;
                    }

                    offcanvasElement.addEventListener('hidden.bs.offcanvas', scrollToTarget, { once: true });
                    offcanvas.hide();
                });
            });
        });
    </script>

    @if ($parent && $parent->status === 'approved')
        <audio id="parentNotificationSound" preload="auto" class="d-none">
            <source src="https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3" type="audio/mpeg">
        </audio>

        <script>
            (function () {
                'use strict';

                const originalShowAppNotification = window.showAppNotification;
                const parentNotificationSound = document.getElementById('parentNotificationSound');
                const waitingStateStatusUrl = @json(route('parent.waiting-state.status'));
                const statusBadgeBaseClass = 'badge rounded-pill px-3 py-2';
                const heroStatusBadge = document.getElementById('parentHeroChildStatusBadge');
                const cardStatusBadge = document.getElementById('parentCardChildStatusBadge');
                const currentStatusValue = document.getElementById('parentCurrentStatusValue');
                const waitPickupPointValue = document.getElementById('parentWaitPickupPointValue');
                const statusHelperText = document.getElementById('parentStatusHelperText');
                const soundCooldownMs = 4000;
                let lastSoundPlayedAt = 0;
                let waitingStatePollInFlight = false;

                const importantTitleKeywords = [
                    'bus is on the way',
                    'bus has arrived',
                    'bus arrived at school',
                    'bus delay notice',
                    'boarding confirmation'
                ];

                const importantBodyKeywords = [
                    'school service has started the trip',
                    'school service has arrived',
                    'school service may be delayed',
                    'has boarded'
                ];

                function isImportantParentNotification(title, body) {
                    const normalizedTitle = String(title || '').toLowerCase();
                    const normalizedBody = String(body || '').toLowerCase();

                    return importantTitleKeywords.some(function (keyword) {
                        return normalizedTitle.includes(keyword);
                    }) || importantBodyKeywords.some(function (keyword) {
                        return normalizedBody.includes(keyword);
                    });
                }

                function playParentNotificationSound() {
                    if (!parentNotificationSound) {
                        return;
                    }

                    const now = Date.now();

                    if (now - lastSoundPlayedAt < soundCooldownMs) {
                        return;
                    }

                    lastSoundPlayedAt = now;
                    parentNotificationSound.currentTime = 0;
                    parentNotificationSound.play().catch(function () {
                        // Browsers may block audio until the user interacts with the page.
                    });
                }

                window.showAppNotification = function (title, body, type = 'info') {
                    if (typeof originalShowAppNotification === 'function') {
                        originalShowAppNotification(title, body, type);
                    }

                    if (isImportantParentNotification(title, body)) {
                        playParentNotificationSound();
                    }
                };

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
