@extends('layouts.app')

@section('content')
@php
    $assignedBus = $driver?->bus;
    $assignedRoute = $assignedBus?->route;
    $operationalBus = $activeTrip?->bus ?? $assignedBus;
    $operationalRoute = $activeTrip?->route ?? $assignedRoute;
    $busStatus = $assignedBus?->status;
    $busStatusLabel = $busStatus ? ucwords(str_replace('_', ' ', $busStatus)) : 'No Bus';
    $busStatusBadgeClass = match ($busStatus) {
        'available' => 'text-bg-success',
        'maintenance' => 'text-bg-warning',
        'not_available' => 'text-bg-secondary',
        default => 'text-bg-light',
    };
    $busStartBlocked = $assignedBus && $busStatus !== 'available';
    $routeStartBlocked = $assignedBus && !$assignedRoute;
    $busStatusAlertClass = match ($busStatus) {
        'maintenance' => 'alert-warning',
        'not_available' => 'alert-secondary',
        default => 'alert-info',
    };
    $busStatusMessage = match ($busStatus) {
        'maintenance' => ($assignedBus?->bus_name ?? 'Assigned bus') . ' is under maintenance.',
        'not_available' => ($assignedBus?->bus_name ?? 'Assigned bus') . ' is not available right now.',
        default => null,
    };
    $routeStatusMessage = $routeStartBlocked
        ? (($assignedBus?->bus_name ?? 'Assigned bus') . ' has no route assigned yet.')
        : null;
    $setupStatusMessage = $busStatusMessage ?? $routeStatusMessage;
    $activeTripSetupWarning = null;
    if ($activeTrip && !$assignedBus) {
        $activeTripSetupWarning = 'No bus is currently assigned to your driver account.';
    } elseif ($activeTrip && $routeStartBlocked) {
        $activeTripSetupWarning = $routeStatusMessage;
    } elseif ($activeTrip && $busStartBlocked) {
        $activeTripSetupWarning = $busStatusMessage;
    }
    $driverMapUnavailable = !$activeTrip && (!$assignedBus || $busStartBlocked || $routeStartBlocked);
    $driverMapUnavailableMessage = !$assignedBus
        ? 'Assign a bus first. Live tracking will be available after a bus is assigned and a trip starts.'
        : (($setupStatusMessage ?? 'Live tracking is unavailable.') . ' Live tracking will be available when setup is complete and a trip starts.');
    $driverQrUnavailable = !$activeTrip && (!$assignedBus || $busStartBlocked || $routeStartBlocked);
    $driverQrUnavailableMessage = !$assignedBus
        ? 'Assign a bus first before validating QR tokens.'
        : (($setupStatusMessage ?? 'QR boarding is unavailable.') . ' QR boarding will be available when setup is complete and a trip starts.');
    $activeWaitingStates = $activeWaitingStates ?? collect();
    $activeWaitingCount = $activeWaitingStates->count();
    $waitRequestCount = $activeWaitingStates->where('action_type', 'wait_request')->count();
    $imHereCount = $activeWaitingStates->where('action_type', 'im_here')->count();
    $boardingCount = $activeTripBoardingCount ?? 0;
    $activeTripDirectionLabel = match ($activeTrip?->trip_direction) {
        'outbound' => 'Outbound (Barangay Hall to School)',
        'return' => 'Return (School to Barangay Hall)',
        default => 'Set before start',
    };
    $activeTripOppositeDirection = $activeTrip?->trip_direction === 'outbound' ? 'return' : 'outbound';
    $driverNameRaw = trim(auth()->user()->display_name ?? 'Driver');
    $driverDisplayName = auth()->user()->first_name ?: (strtok($driverNameRaw, ' ') ?: $driverNameRaw);
    $routePickupPointsForDashboard = collect($pickupPointsForMap ?? []);
    $routeNextStopLabel = $activeTrip?->trip_direction === 'return'
        ? ($routePickupPointsForDashboard->last()['name'] ?? null)
        : ($routePickupPointsForDashboard->first()['name'] ?? null);
    $nextStopLabel = $activeWaitingStates->first()?->pickupPoint?->pickup_point_name ?? $routeNextStopLabel;
    $sessionSuccessMessage = session('success');
    $sessionErrorMessage = session('error');
    $isWaitingStateSuccessMessage = $sessionSuccessMessage && str_contains(strtolower($sessionSuccessMessage), 'wait');
    $isWaitingStateErrorMessage = $sessionErrorMessage && str_contains(strtolower($sessionErrorMessage), 'wait');
    $driverStartTripDirection = old('trip_direction', $suggestedTripDirection ?? 'outbound');
@endphp

<style>
:root {
    --driver-green: #075c36;
    --driver-green-dark: #013d25;
    --driver-green-soft: #e7f6ec;
    --driver-line: #dfe7e2;
    --driver-text: #17211b;
    --driver-muted: #66756d;
}

body {
    background: #eef4ef;
}

body > nav.navbar {
    display: none !important;
}

body > main.py-4 {
    padding: 0 !important;
}

.driver-desktop-header {
    display: none;
    color: #ffffff;
    background: linear-gradient(135deg, var(--driver-green), var(--driver-green-dark));
    box-shadow: 0 .75rem 1.5rem rgba(7, 92, 54, .18);
}

.driver-desktop-header-inner {
    max-width: 1320px;
    min-height: 56px;
}

.driver-desktop-brand {
    color: #ffffff;
    font-size: 1.35rem;
    font-weight: 800;
    line-height: 1.1;
    text-decoration: none;
}

.driver-desktop-brand:hover,
.driver-desktop-brand:focus {
    color: #ffffff;
}

.driver-desktop-role-pill {
    border: 1px solid rgba(255, 255, 255, .22);
    border-radius: 999px;
    background: rgba(255, 255, 255, .12);
    color: #ffffff;
    padding: .35rem .75rem;
}

.driver-desktop-nav-btn {
    border-radius: 999px;
    padding-left: .95rem;
    padding-right: .95rem;
}

.driver-dashboard-shell {
    display: grid;
    grid-template-columns: 250px minmax(0, 1fr);
    min-height: 100vh;
    color: var(--driver-text);
    background:
        linear-gradient(135deg, rgba(7, 92, 54, 0.08), rgba(255, 255, 255, 0) 34%),
        #eef4ef;
}

    .driver-sidebar {
        position: sticky;
        top: 0;
        height: 100vh;
        padding: 20px 14px;
        color: #fff;
        background: linear-gradient(180deg, var(--driver-green), var(--driver-green-dark));
        overflow-y: auto;
    }

    .driver-brand {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 4px 6px 26px;
    }

    .driver-brand-mark {
        flex: 0 0 auto;
    }

    .driver-sidebar-title {
        font-weight: 800;
        line-height: 1.18;
    }

    .driver-sidebar-subtitle {
        color: rgba(255, 255, 255, .74);
        font-size: .78rem;
    }

    .driver-nav {
        display: grid;
        gap: 8px;
    }

    .driver-nav-link,
    .driver-nav-button {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        min-height: 50px;
        padding: .85rem 1rem;
        border: 0;
        border-radius: 8px;
        color: rgba(255, 255, 255, .88);
        background: transparent;
        text-align: left;
        text-decoration: none;
        font-weight: 700;
        font-size: 1rem;
    }

    .driver-nav-link:hover,
    .driver-nav-button:hover,
    .driver-nav-link.active {
        color: #fff;
        background: rgba(255, 255, 255, .14);
    }

    .driver-nav-link.section-active {
        color: #fff;
        background: rgba(244, 197, 66, .16);
    }

    .driver-nav-link.section-active::before {
        position: absolute;
        top: 9px;
        bottom: 9px;
        left: 4px;
        width: 3px;
        border-radius: 999px;
        background: #f4c542;
        content: "";
    }

    .driver-nav-section-label {
        margin: .85rem 0 .35rem;
        color: rgba(255, 255, 255, .58);
        font-size: .72rem;
        font-weight: 800;
        letter-spacing: .06em;
        text-transform: uppercase;
    }

    #driverMobileSidebar .driver-nav-section-label + .driver-nav-link,
    #driverMobileSidebar .driver-nav-link + .driver-nav-link {
        margin-left: .35rem;
        width: calc(100% - .35rem);
    }

    .driver-sidebar-footer {
        margin-top: 28px;
        padding: 16px 12px;
        border: 1px solid rgba(255, 255, 255, .16);
        border-radius: 8px;
        color: rgba(255, 255, 255, .82);
        background: rgba(255, 255, 255, .08);
        font-size: .86rem;
    }

    .driver-dashboard-main {
        display: flex;
        flex-direction: column;
        gap: 18px;
        min-width: 0;
        padding: 22px;
    }

    .driver-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }

    .driver-eyebrow {
        color: var(--driver-green);
        font-size: .78rem;
        font-weight: 800;
        text-transform: uppercase;
    }

    .driver-page-title {
        margin: 0;
        font-size: clamp(1.45rem, 1.8vw, 2rem);
        font-weight: 800;
    }

    .driver-topbar-meta {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        justify-content: flex-end;
    }

    .driver-date-chip,
    .driver-summary-card,
    .driver-dashboard-main .card {
        border: 1px solid var(--driver-line);
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 6px 18px rgba(14, 51, 33, .065);
    }

    .driver-date-chip {
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 52px;
        padding: 10px 14px;
        border-radius: 999px;
    }

    .driver-avatar,
    .driver-summary-mark {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        font-weight: 800;
    }

    .driver-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        color: #013d25; /* Dark green text for contrast on yellow */
        background: #ffca28; /* Vibrant Yellow Circle */
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        text-decoration: none;
        transition: transform .14s ease, box-shadow .14s ease;
    }

    .driver-avatar:focus-visible { outline: 3px solid rgba(255, 255, 255, .9); outline-offset: 3px; }
    .driver-avatar:active { transform: scale(.94); box-shadow: inset 0 .15rem .35rem rgba(1, 61, 37, .22); }

    .driver-summary-card {
        display: flex;
        align-items: center;
        gap: 14px;
        height: 100%;
        padding: 18px;
    }

    .driver-summary-mark {
        width: 54px;
        height: 54px;
        color: var(--driver-green);
        background: var(--driver-green-soft);
        font-size: .78rem;
        border-radius: 14px;
    }

    .driver-summary-mark svg,
    .driver-empty-state-icon svg {
        width: 25px;
        height: 25px;
        stroke: currentColor;
    }

    .driver-empty-state-icon {
        width: 58px;
        height: 58px;
        color: var(--driver-green);
        background: #fff;
    }

    .driver-summary-label {
        color: var(--driver-muted);
        font-size: .82rem;
        font-weight: 700;
    }

    .driver-summary-value {
        margin: 2px 0;
        font-size: 1.35rem;
        font-weight: 800;
        line-height: 1.15;
    }

    .driver-muted {
        color: var(--driver-muted);
    }

    .driver-dashboard-main .row {
        margin-left: 0;
        margin-right: 0;
    }

    .driver-dashboard-main .card {
        margin-bottom: 0 !important;
        overflow: hidden;
        border-color: rgba(7, 92, 54, .10);
    }

    .driver-dashboard-main .card-header {
        padding: 18px 20px;
        border-bottom: 1px solid var(--driver-line);
        background: linear-gradient(180deg, #ffffff, #f8fbf9) !important;
        font-size: 1rem;
    }

    .driver-dashboard-main .card-header strong {
        color: var(--driver-text);
        font-size: 1.03rem;
        letter-spacing: 0;
    }

    .driver-dashboard-main .card-body {
        padding: 20px;
    }

    .driver-dashboard-main .border.rounded {
        border-color: #e5ede8 !important;
        border-radius: 14px !important;
        background-color: #f8fbf9 !important;
    }

    .driver-dashboard-main .alert {
        border-radius: 14px;
    }

    .driver-dashboard-main .form-control,
    .driver-dashboard-main .form-select {
        border-radius: 10px;
    }

    .driver-dashboard-main .badge {
        font-weight: 700;
    }

    .driver-dashboard-main .table {
        margin-bottom: 0;
        vertical-align: middle;
    }

    .driver-dashboard-main .table-responsive {
        border: 1px solid var(--driver-line);
        border-radius: 14px;
        overflow: hidden;
    }

    .driver-dashboard-main .table thead th {
        color: #5c6b63;
        background: #f5f8f6;
        border-bottom: 1px solid var(--driver-line);
        font-size: .78rem;
        letter-spacing: .03em;
        text-transform: uppercase;
    }

    .driver-dashboard-main .table td,
    .driver-dashboard-main .table th {
        padding: .85rem .95rem;
    }

    .driver-dashboard-main .table tbody tr {
        transition: background-color .16s ease;
    }

    .driver-dashboard-main .table tbody tr:hover {
        background-color: #f8fbf9;
    }

    .driver-dashboard-main .table td[colspan] {
        padding: 1.35rem;
        text-align: center;
        color: var(--driver-muted);
        background: #fbfdfc;
    }

    .driver-dashboard-main .btn {
        border-radius: 999px;
        font-weight: 700;
        transition: transform .16s ease, box-shadow .16s ease, filter .16s ease, background-color .16s ease, border-color .16s ease;
    }

    @media (hover: hover) and (pointer: fine) {
        .driver-dashboard-main .btn:not(:disabled):hover {
            transform: translateY(-3px);
            box-shadow: 0 9px 18px rgba(14, 51, 33, .14);
            filter: brightness(.98);
        }
    }

    .driver-dashboard-main .btn:not(:disabled):active {
        transform: scale(.97);
        box-shadow: none;
        filter: brightness(.94);
    }

    .driver-dashboard-main .btn-lg {
        min-height: 52px;
    }

    .driver-dashboard-main > [id] {
        scroll-margin-top: 18px;
    }

    .driver-trip-start-button {
        min-height: 54px;
        font-size: 1.05rem;
        box-shadow: 0 10px 20px rgba(25, 135, 84, .22);
    }

    .driver-primary-panels {
        order: 2;
    }

    .driver-map-panel {
        order: 3;
    }

    .driver-waiting-panels {
        order: 4;
    }

    .driver-qr-panel {
        order: 5;
    }

    .driver-non-qr-boarding-panel {
        order: 6;
    }

    .driver-boarding-panel {
        order: 7;
    }

    .driver-updates-panels {
        order: 8;
    }

    .driver-trips-panel {
        order: 9;
    }

    .driver-fallback-panel {
        order: 10;
    }

    #driverMap {
        min-height: 560px;
        height: 560px !important;
    }

    .driver-map-panel #driverMap {
        background: var(--driver-green-soft);
    }

    #driverMovementReminderCardContainer:empty {
        display: none;
    }

    #qr-reader {
        overflow: hidden;
        border-color: rgba(7, 92, 54, .16) !important;
        border-radius: 14px !important;
        background-color: #ffffff !important;
    }

    @media (min-width: 1200px) {
        .driver-desktop-header {
            display: none;
        }

        .driver-dashboard-shell {
            display: block;
            min-height: 100vh;
            padding-top: 64px;
        }

        .driver-sidebar {
            display: none !important;
        }

        .driver-dashboard-main {
            width: 100%;
            max-width: 1320px;
            margin: 0 auto;
            padding: 2rem .75rem 2.5rem;
            gap: 1.25rem;
        }

        .driver-dashboard-main > [id] {
            scroll-margin-top: 92px;
        }
    }

    .driver-mobile-header {
        display: flex;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        z-index: 1030;
        background: #075c36; /* Direct color fallback */
        background: var(--driver-green);
        color: #fff;
        height: 73px;
        padding: 0 1rem;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        align-items: center;
        justify-content: space-between;
    }

    .driver-header-inner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        max-width: 1320px;
        margin: 0 auto;
        padding: 0;
    }

    .driver-header-avatar {
        width:40px;
        height:40px;
        flex:0 0 40px;
        font-size:1rem;
    }

    .driver-header-avatar:hover,
    .driver-header-avatar:focus-visible { color:#013d25; transform:translateY(-1px); box-shadow:0 0 0 .25rem rgba(244,197,66,.3); }

    @media (max-width: 1199.98px) {
        .driver-dashboard-shell {
            grid-template-columns: 1fr;
            padding-top: 64px;
            padding-bottom: max(4rem, 14vh);
        }

        .driver-sidebar {
            display: none !important;
        }

            .driver-dashboard-main {
                display: flex !important;
                flex-direction: column !important;
                gap: 14px !important;
                padding: 14px;
                padding-top: 10px;
            }

            #driverOverview,
            #driverTripPanels,
            #driverMapPanel,
            #driverWaitingPanel,
            #driverQrPanel,
            #driverBoardingLogsPanel,
            #driverUpdatesPanels,
            #driverSchedulesPanel,
            #driverAnnouncementsPanel {
                scroll-margin-top: 88px;
            }

            .driver-topbar {
                order: 1 !important;
                margin-bottom: 0 !important;
                padding: 10px 0 !important;
            }

            .driver-summary-row {
                order: 2 !important;
                margin-bottom: 0 !important;
                gap: 10px !important;
            }

            .driver-primary-panels {
                order: 3 !important;
                margin-bottom: 0 !important;
            }

            .driver-map-panel {
                order: 4 !important;
                margin-bottom: 0 !important;
            }

            .driver-waiting-panels {
                order: 5 !important;
                margin-bottom: 0 !important;
            }

            .driver-qr-panel {
                order: 6 !important;
                margin-bottom: 0 !important;
            }

            .driver-non-qr-boarding-panel {
                order: 7 !important;
                margin-bottom: 0 !important;
            }

            .driver-boarding-panel {
                order: 8 !important;
                margin-bottom: 0 !important;
            }

            .driver-updates-panels {
                order: 9 !important;
                margin-bottom: 0 !important;
            }

            .driver-trips-panel {
                order: 10 !important;
                margin-bottom: 0 !important;
            }

            .driver-fallback-panel {
                order: 11 !important;
                margin-bottom: 0 !important;
            }
            
            .driver-summary-card {
                padding: 12px !important;
                min-height: 0 !important;
            }

            .driver-summary-mark {
                width: 40px !important;
                height: 40px !important;
                border-radius: 11px;
            }

            .driver-summary-mark svg {
                width: 21px;
                height: 21px;
            }

            .driver-summary-value {
                font-size: 1.1rem !important;
            }

            .driver-dashboard-main .card-header {
                padding: 12px 14px !important;
            }

            .driver-dashboard-main .card-body {
                padding: 14px !important;
            }

            .driver-dashboard-main .card-body.p-0 {
                padding: 0 !important;
            }

            .driver-dashboard-main .card-body.p-4 {
                padding: 16px !important;
            }

            .driver-dashboard-main .border.rounded.p-3,
            .driver-dashboard-main .border.rounded.p-2,
            .driver-dashboard-main .border.rounded.p-sm-3 {
                padding: 12px !important;
            }

            #driverStickyWaitingBanner {
                top: 70px !important;
            }

            .driver-nav {
                grid-template-columns: 1fr;
            }

            #driverMobileSidebar .driver-mobile-sidebar-footer {
                margin-top: 1.5rem;
            }

            #driverMobileSidebar .driver-nav {
                gap: .35rem;
            }

            #driverMobileSidebar .driver-nav-link,
            #driverMobileSidebar .driver-nav-button {
                min-height: 50px;
                padding: .85rem 1rem;
                font-size: 1rem;
                font-weight: 600;
                line-height: 1.35;
            }

            .driver-topbar {
                align-items: stretch;
                flex-direction: column;
            }

            .driver-topbar-meta {
                justify-content: stretch;
            }

            .driver-date-chip {
                width: 100%;
            }

            #driverMap {
                min-height: 360px;
                height: 360px !important;
            }

            /* Mobile Card Adjustments */
            .table-responsive {
                border: 0 !important;
            }

            .table thead {
                display: none;
            }

            .table tr {
                display: block;
                margin-bottom: 1rem;
                border: 1px solid var(--driver-line) !important;
                border-radius: 1rem;
                background: #fff;
                box-shadow: 0 4px 12px rgba(0,0,0,0.03);
                overflow: hidden;
            }

            .table td {
                display: flex;
                justify-content: flex-start;
                align-items: center;
                padding: 10px 14px !important;
                border: 0 !important;
                border-bottom: 1px solid var(--driver-line) !important;
                text-align: left;
                gap: 10px;
            }

            .table td:last-child {
                border-bottom: 0 !important;
                flex-direction: column;
                align-items: stretch;
                text-align: left;
                background: var(--driver-green-soft);
            }

            .table td::before {
                content: attr(data-label);
                font-weight: 700;
                text-align: left;
                color: var(--driver-muted);
                font-size: 0.8rem;
                text-transform: uppercase;
            }

            .driver-schedule-table td:first-child::before {
                content: "Route";
            }
        }

        @media (max-width: 575.98px) {
            .driver-dashboard-main {
                padding-inline: 10px;
            }

            .driver-date-chip {
                min-height: 48px;
                padding: 8px 12px;
            }

            #driverMap {
                min-height: 320px;
                height: 320px !important;
            }

            .driver-dashboard-main .btn {
                min-height: 44px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .driver-dashboard-main .btn {
                transition: none !important;
            }

            .driver-dashboard-main .btn:not(:disabled):hover,
            .driver-dashboard-main .btn:not(:disabled):active {
                transform: none !important;
            }
        }
    }
</style>
@include('driver.partials.navigation-styles')

<!-- Mobile Header -->
<header class="driver-mobile-header">
    <div class="driver-header-inner">
    <div class="driver-role-brand">
        <button class="driver-role-menu-toggle" type="button" data-bs-toggle="offcanvas" data-bs-target="#driverMobileSidebar" aria-controls="driverMobileSidebar" aria-label="Open driver menu">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="currentColor" class="bi bi-list" viewBox="0 0 16 16" aria-hidden="true">
                <path fill-rule="evenodd" d="M2.5 12a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5"/>
            </svg>
        </button>
        @include('partials.brand-logo', ['size' => 36, 'class' => 'flex-shrink-0', 'alt' => ''])
        <div class="min-w-0"><div class="driver-role-title text-truncate">School Service Monitoring</div><div class="driver-role-subtitle text-truncate">Driver Dashboard</div></div>
    </div>
    <div class="driver-role-actions">
        <a href="{{ route('notifications.index') }}" class="driver-role-notification" aria-label="Open notifications" title="Notifications"><svg width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></a>
        <a href="{{ route('profile.edit') }}" class="driver-role-avatar" aria-label="Open profile">{{ mb_strtoupper(mb_substr(auth()->user()->display_name, 0, 1)) }}</a>
    </div>
    </div>
</header>

<!-- Desktop Header -->
<header class="driver-desktop-header">
    <div class="container driver-desktop-header-inner d-flex align-items-center justify-content-between gap-3">
        <a class="driver-desktop-brand d-inline-flex align-items-center gap-2" href="{{ route('driver.dashboard') }}">
            @include('partials.brand-logo', ['size' => 40, 'class' => 'flex-shrink-0', 'alt' => ''])
            <span>School Service Monitoring</span>
        </a>

        <div class="d-flex align-items-center justify-content-end gap-2 flex-wrap">
            <span class="driver-desktop-role-pill small d-inline-flex align-items-center gap-2">
                <span class="fw-semibold">{{ auth()->user()->display_name }}</span>
                <span class="opacity-75">Driver</span>
            </span>

            <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-outline-light driver-desktop-nav-btn">
                Notifications
            </a>

            <a href="{{ route('profile.edit') }}" class="btn btn-sm btn-light driver-desktop-nav-btn">
                Profile
            </a>

            <a href="{{ route('privacy.agreement') }}" class="btn btn-sm btn-outline-light driver-desktop-nav-btn">
                Privacy
            </a>

            <form method="POST" action="{{ route('logout') }}" class="mb-0" data-submit-guard="true">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-light driver-desktop-nav-btn" data-submitting-text="Logging out...">
                    Logout
                </button>
            </form>
        </div>
    </div>
</header>

<div class="driver-dashboard-shell">

    <!-- Desktop Sidebar -->
    <aside class="driver-sidebar d-none d-xl-block">
        <div class="driver-brand">
            @include('partials.brand-logo', ['size' => 52, 'class' => 'driver-brand-mark', 'alt' => ''])
            <div>
                <div class="driver-sidebar-title">School Service</div>
                <div class="driver-sidebar-title">Monitoring</div>
                <div class="driver-sidebar-subtitle">Driver workspace</div>
            </div>
        </div>

        <nav class="driver-nav" aria-label="Driver dashboard navigation">
            <a href="#driverOverview" class="driver-nav-link active">
                <span>Dashboard</span>
                <span>{{ $activeTrip ? 'Live' : 'Ready' }}</span>
            </a>
            <a href="#driverTripPanels" class="driver-nav-link">Trip Controls</a>
            <a href="#driverMapPanel" class="driver-nav-link">Live Tracking</a>
            <a href="#driverWaitingPanel" class="driver-nav-link">
                <span>Waiting States</span>
                <span class="badge text-bg-danger driverSidebarWaitingStatesBadge">{{ $activeWaitingCount }}</span>
            </a>
            <a href="#driverQrPanel" class="driver-nav-link">QR Scanner</a>
            <a href="#driverNonQrBoardingPanel" class="driver-nav-link">Non-QR Fallback</a>
            <a href="#driverBoardingLogsPanel" class="driver-nav-link">Boarding Logs</a>
            <a href="#driverUpdatesPanels" class="driver-nav-link">
                <span>Updates</span>
                @if ($announcements->isNotEmpty())
                    <span class="badge text-bg-info">{{ $announcements->count() }}</span>
                @endif
            </a>
            <a href="{{ route('notifications.index') }}" class="driver-nav-link">Notifications</a>
            <a href="{{ route('profile.edit') }}" class="driver-nav-link">Profile</a>
            <a href="{{ route('privacy.agreement') }}" class="driver-nav-link">Privacy Notice & User Agreement</a>
            <form method="POST" action="{{ route('logout') }}" class="m-0" data-submit-guard="true">
                @csrf
                <button type="submit" class="driver-nav-button" data-submitting-text="Logging out...">Logout</button>
            </form>
        </nav>

        <div class="driver-sidebar-footer">
            <div class="fw-bold mb-1">Drive safely.</div>
            <div>Every route update and boarding action still goes through Laravel.</div>
        </div>
    </aside>

    <!-- Mobile Offcanvas Sidebar -->
    <div class="offcanvas offcanvas-start bg-dark text-white" tabindex="-1" id="driverMobileSidebar" aria-labelledby="driverMobileSidebarLabel" style="width: 300px; background: linear-gradient(180deg, var(--driver-green), var(--driver-green-dark)) !important;">
        <div class="offcanvas-header">
            <div class="driver-brand mb-0 pb-0">
                @include('partials.brand-logo', ['size' => 52, 'class' => 'driver-brand-mark', 'alt' => ''])
                <div>
                    <div class="driver-sidebar-title">School Service Monitoring</div>
                    <div class="driver-sidebar-subtitle text-white-50">Driver workspace</div>
                </div>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column pt-3">
            <nav class="driver-nav" aria-label="Driver mobile navigation">
                <div class="driver-nav-section-label">Dashboard</div>
                <a href="#driverOverview" class="driver-nav-link">Dashboard</a>
                <a href="#driverTripPanels" class="driver-nav-link">Trip Controls</a>
                <a href="#driverMapPanel" class="driver-nav-link">Live Tracking</a>
                <a href="#driverWaitingPanel" class="driver-nav-link">
                    <span>Waiting States</span>
                    <span class="badge text-bg-danger driverSidebarWaitingStatesBadge">{{ $activeWaitingCount }}</span>
                </a>
                <a href="#driverQrPanel" class="driver-nav-link">QR Scanner</a>
                <a href="#driverNonQrBoardingPanel" class="driver-nav-link">Non-QR Fallback</a>
                <a href="{{ route('driver.boarding-history.index') }}" class="driver-nav-link">Boarding History</a>
                <a href="#driverUpdatesPanels" class="driver-nav-link d-none d-lg-flex">Schedules &amp; Announcements</a>
                <a href="#driverSchedulesPanel" class="driver-nav-link d-flex d-lg-none">Schedules</a>
                <a href="#driverAnnouncementsPanel" class="driver-nav-link d-flex d-lg-none">Announcements</a>

                <div class="driver-nav-section-label">Account</div>
                <a href="{{ route('notifications.index') }}" class="driver-nav-link">Notifications</a>
                <a href="{{ route('profile.edit') }}" class="driver-nav-link">Profile</a>
                <a href="{{ route('privacy.agreement') }}" class="driver-nav-link">Privacy Notice & User Agreement</a>
            </nav>

            <div class="driver-mobile-sidebar-footer">
                <hr class="text-white-50">
                <form method="POST" action="{{ route('logout') }}" class="m-0" data-submit-guard="true">
                    @csrf
                    <button type="submit" class="driver-nav-button" data-submitting-text="Logging out...">Logout</button>
                </form>
            </div>
        </div>
    </div>
    @include('partials.navigation-rail', ['menu' => '#driverMobileSidebar', 'label' => 'Driver quick navigation'])

    <main class="driver-dashboard-main">
    <!-- Sticky Notification Banner -->
    <div id="driverStickyWaitingBanner" class="position-sticky d-none" style="top: 10px; z-index: 1020; height: 0; overflow: visible;">
        <div class="container-fluid px-2">
            <div class="alert alert-warning shadow-lg py-2 px-3 d-inline-flex align-items-center gap-3 border-2 border-warning" style="pointer-events: auto; border-radius: 50px; background-color: #fff3cd; color: #856404;">
                <div class="spinner-grow spinner-grow-sm text-warning" role="status"></div>
                <span class="fw-bold" id="stickyWaitingCountText">1 pending waiting request</span>
                <button onclick="document.getElementById('driverWaitingPanel').scrollIntoView({behavior: 'smooth'})" class="btn btn-sm btn-dark rounded-pill px-3 py-1">View</button>
            </div>
        </div>
    </div>

    <div class="driver-topbar" id="driverOverview">
        <div>
            <div class="driver-eyebrow">Driver dashboard</div>
            <h1 class="driver-page-title">Welcome back, {{ $driverDisplayName }}.</h1>
            <p class="driver-muted mb-0">Monitor your assigned bus, live trip tools, waiting states, and boarding workflow.</p>
        </div>

        <div class="driver-topbar-meta">
            <div class="driver-date-chip">
                <div class="driver-summary-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M7 3v3M17 3v3M4.5 9.5h15M6 5h12a2 2 0 0 1 2 2v12H4V7a2 2 0 0 1 2-2Z"/>
                        <path d="M8 13h2M14 13h2M8 16.5h2M14 16.5h2"/>
                    </svg>
                </div>
                <div>
                    <div class="fw-bold">{{ now()->format('M d, Y') }}</div>
                    <div class="small driver-muted">{{ now()->format('l, h:i A') }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 driver-summary-row">
        <div class="col-sm-6 col-xl-3">
            <div class="driver-summary-card">
                <div class="driver-summary-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 17h12M7 4h10a2 2 0 0 1 2 2v11H5V6a2 2 0 0 1 2-2Z"/>
                        <path d="M7 7h10v5H7zM7 20v-3M17 20v-3M8 14.5h.01M16 14.5h.01"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="driver-summary-label">Assigned Bus</div>
                    <div class="driver-summary-value">{{ $assignedBus?->bus_name ?? 'No Bus' }}</div>
                    <div class="small driver-muted">{{ $assignedBus?->plate_number ?? 'No plate assigned' }}</div>
                    <div class="d-flex flex-wrap gap-1 mt-2">
                        <span class="badge {{ $busStatusBadgeClass }}">{{ $busStatusLabel }}</span>
                        <span class="badge text-bg-light border">
                            {{ $driver?->barangay?->name ?? auth()->user()->barangay?->name ?? 'No barangay assigned' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="driver-summary-card">
                <div class="driver-summary-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m9 18-5 2V6l5-2 6 2 5-2v14l-5 2-6-2Z"/>
                        <path d="M9 4v14M15 6v14"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="driver-summary-label">Route</div>
                    <div class="driver-summary-value">{{ $assignedRoute?->route_name ?? 'No Route' }}</div>
                    <div class="small driver-muted">{{ $activeTripDirectionLabel }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="driver-summary-card">
                <div class="driver-summary-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2M7 4.8 5 3M17 4.8 19 3"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="driver-summary-label">Trip Status</div>
                    <div class="driver-summary-value fs-5">{{ $activeTrip ? 'Active Trip' : 'Not Started' }}</div>
                    <span class="badge {{ $activeTrip ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $activeTrip ? 'Tracking Enabled' : 'Start when ready' }}</span>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="driver-summary-card">
                <div class="driver-summary-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M7 3h10a2 2 0 0 1 2 2v16l-7-3-7 3V5a2 2 0 0 1 2-2Z"/>
                        <path d="M9 8h6M9 12h6"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="driver-summary-label">Current Boarding</div>
                    <div class="driver-summary-value">Boarded: <span id="driverBoardedSummaryCount">{{ $boardingCount ?? '—' }}</span></div>
                    <div class="small driver-muted">Waiting: <span id="driverWaitingSummaryCount">{{ $waitRequestCount ?? '—' }}</span> | Here: <span id="driverHereSummaryCount">{{ $imHereCount ?? '—' }}</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4 driver-primary-panels" id="driverTripPanels">
        <div class="col-12">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white">
                    <strong>Trip Controls</strong>
                </div>
                <div class="card-body">
                    @if ($driverAccountInactiveWithActiveTrip)
                        <div class="alert alert-warning mb-3">
                            <div class="fw-semibold">Account inactive: finish current trip only.</div>
                            <div>
                                You can continue current-trip tools and end this trip. Access will be blocked after the trip ends.
                            </div>
                        </div>
                    @endif

                    <div class="border rounded p-2 p-sm-3 mb-3 bg-light">
                        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
                            <div>
                                <div class="fw-bold">Phone Setup</div>
                                <div class="small text-muted">Enable location tracking and waiting-state alerts on this phone.</div>
                            </div>
                            <div class="d-flex flex-column flex-sm-row gap-2">
                                <button type="button" class="btn btn-success btn-sm" id="driverRequestLocationPermission">
                                    Enable Location
                                </button>
                                <button type="button" class="btn btn-success btn-sm" id="driverRequestNotificationPermission">
                                    Enable Notifications
                                </button>
                            </div>
                        </div>
                        <div class="row g-2 mt-1">
                            <div class="col-md-6">
                                <div id="driverLocationSetupStatus" class="form-text text-muted">
                                    Location permission is required before starting a trip.
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div id="driverNotificationPermissionStatus" class="form-text text-muted">
                                    Notification permission lets this phone receive driver alerts.
                                </div>
                            </div>
                        </div>
                    </div>

                    @if ($driver && ($assignedBus || $activeTrip))
                        @if ($activeTrip)
                            <div class="alert alert-info">
                                <div><strong>Current Trip Status:</strong> Active</div>
                                <div><strong>Current Direction:</strong> {{ $activeTripDirectionLabel }}</div>
                                <div><strong>Started At:</strong> {{ $activeTrip->started_at?->format('Y-m-d h:i A') }}</div>
                                <div><strong>Bus:</strong> {{ $activeTrip->bus?->bus_name ?? '—' }}</div>
                                <div class="mt-2">
                                    <span class="badge bg-success fs-6" id="activeTripBoardingCountBadge">
                                        Students onboard: {{ $activeTripBoardingCount }}
                                    </span>
                                </div>
                            </div>

                            @if ($activeTripSetupWarning)
                                <div class="alert {{ $busStatusAlertClass }} mb-3">
                                    <div class="fw-semibold">{{ $activeTripSetupWarning }}</div>
                                    <div class="small mb-0">
                                        Current-trip tools will stay available until you end this trip. A new trip cannot be started until the bus setup is fixed.
                                    </div>
                                </div>
                            @endif

                            @if ($activeTripDirectionCorrectionAllowed)
                                <form action="{{ route('driver.trips.start') }}" method="POST" class="border rounded p-3 mb-3 bg-light" id="activeTripDirectionCorrectionPanel" data-submit-guard="true">
                                    @csrf
                                    <input type="hidden" name="trip_action" value="correct_direction">

                                    <label for="correct_trip_direction" class="form-label">Correct Direction</label>
                                    <select name="trip_direction" id="correct_trip_direction" class="form-select @error('trip_direction') is-invalid @enderror" required>
                                        <option value="outbound" {{ old('trip_direction', $activeTripOppositeDirection) === 'outbound' ? 'selected' : '' }}>Outbound (Barangay Hall to School)</option>
                                        <option value="return" {{ old('trip_direction', $activeTripOppositeDirection) === 'return' ? 'selected' : '' }}>Return (School to Barangay Hall)</option>
                                    </select>
                                    @error('trip_direction')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror

                                    <button type="submit" class="btn btn-outline-warning w-100 mt-3" data-submitting-text="Correcting...">
                                        Correct Direction
                                    </button>
                                </form>
                            @elseif ($activeTripDirectionCorrectionMessage)
                                <div class="alert alert-warning">
                                    {{ $activeTripDirectionCorrectionMessage }}
                                </div>
                            @endif

                            @if ($activeTrip->trip_direction === 'return')
                                @if ($activeTripDepartedForBarangay)
                                    <div class="alert alert-success mb-3">
                                        Departed for barangay route has already been recorded for this return trip.
                                    </div>
                                @else
                                    <form action="{{ route('driver.trips.depart-for-barangay-route') }}" method="POST" class="mb-3" data-submit-guard="true">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-success w-100" data-submitting-text="Departing...">
                                            Depart for Barangay Route
                                        </button>
                                        <div class="form-text text-muted">
                                            Use this when the bus actually leaves school for the barangay route.
                                        </div>
                                    </form>
                                @endif
                            @endif

                            @if ($activeTrip->trip_direction === 'outbound')
                                @if ($activeTripDepartedForSchool)
                                    <div class="alert alert-success mb-3">
                                        Departure for school has already been recorded for this morning trip.
                                    </div>
                                @else
                                    <form action="{{ route('driver.trips.depart-for-school') }}" method="POST" class="mb-3" data-submit-guard="true">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-success w-100" data-submitting-text="Recording departure...">
                                            Depart for School
                                        </button>
                                        <div class="form-text text-muted">
                                            Use this after pickup stops, when the bus actually leaves for school.
                                        </div>
                                    </form>
                                @endif
                            @endif

                            <form action="{{ route('driver.trips.end') }}" method="POST" id="driverEndTripForm" data-submit-guard="true">
                                @csrf
                                <button type="submit" class="btn btn-danger w-100" data-submitting-text="Ending...">
                                    End Trip
                                </button>
                            </form>
                        @elseif ($busStartBlocked)
                            <div class="alert {{ $busStatusAlertClass }} mb-0">
                                <div class="fw-semibold">{{ $busStatusMessage }}</div>
                                <div class="small">
                                    Start Trip is disabled until the Company Admin marks this bus as available again.
                                </div>
                            </div>
                        @elseif ($routeStartBlocked)
                            <div class="alert alert-info mb-0">
                                <div class="fw-semibold">{{ $routeStatusMessage }}</div>
                                <div class="small">
                                    Start Trip is disabled until the Company Admin assigns a route to this bus.
                                </div>
                            </div>
                        @else
                            <form action="{{ route('driver.trips.start') }}" method="POST" class="row g-3 align-items-start" id="driverStartTripForm">
                                @csrf

                                <div class="col-12">
                                    <label for="notes" class="form-label">Trip Notes (Optional)</label>
                                    <textarea
                                        name="notes"
                                        id="notes"
                                        rows="3"
                                        class="form-control"
                                        placeholder="Optional trip notes"
                                    >{{ old('notes') }}</textarea>
                                </div>

                                <div class="col-12">
                                    <label for="trip_direction" class="form-label">Trip Direction</label>
                                    <select name="trip_direction" id="trip_direction" class="form-select @error('trip_direction') is-invalid @enderror" required>
                                        <option value="outbound" {{ $driverStartTripDirection === 'outbound' ? 'selected' : '' }}>Outbound (Barangay Hall to School)</option>
                                        <option value="return" {{ $driverStartTripDirection === 'return' ? 'selected' : '' }}>Return (School to Barangay Hall)</option>
                                    </select>
                                    @error('trip_direction')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text {{ $suggestedTripDirection ? 'text-success' : 'text-muted' }}">
                                        @if ($suggestedTripDirectionHighlight)
                                            Suggested: <span class="fw-semibold">{{ $suggestedTripDirectionHighlight }}</span>.
                                        @endif
                                        {{ $tripDirectionSuggestionMessage }}
                                    </div>
                                </div>

                                <div class="col-12">
                                    <button type="submit" class="btn btn-success btn-lg w-100 driver-trip-start-button" id="driverStartTripButton" disabled>
                                        Start Trip
                                    </button>
                                </div>

                                <div class="col-12">
                                    <div id="driverStartTripPermissionStatus" class="form-text text-muted">
                                        Location permission is required before starting a trip.
                                    </div>
                                </div>
                            </form>
                        @endif
                    @else
                        <p class="mb-0 text-muted">Assign a bus first before using trip controls.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($sessionSuccessMessage && !$isWaitingStateSuccessMessage)
        <div class="alert alert-success shadow-sm mb-4">{{ $sessionSuccessMessage }}</div>
    @endif

    <!-- Live Map Section -->
    <div class="card shadow-sm border-0 mb-4 driver-map-panel" id="driverMapPanel">
        <div class="card-header bg-white d-flex justify-content-between align-items-center gap-2">
            <strong>Live Bus Tracking</strong>
            <span class="badge {{ $activeTrip ? 'text-bg-success' : ($driverMapUnavailable ? $busStatusBadgeClass : 'text-bg-light') }}">
                {{ $activeTrip ? 'Live' : ($driverMapUnavailable ? $busStatusLabel : 'Waiting for trip') }}
            </span>
        </div>
        <div class="card-body p-0">
            @if ($driverMapUnavailable)
                <div class="p-4 p-sm-5 text-center bg-light">
                    <div class="driver-empty-state-icon mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center border" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 17h12M7 4h10a2 2 0 0 1 2 2v11H5V6a2 2 0 0 1 2-2Z"/>
                            <path d="M7 7h10v5H7zM7 20v-3M17 20v-3M8 14.5h.01M16 14.5h.01"/>
                        </svg>
                    </div>
                    <h2 class="h5 fw-bold mb-2">Live tracking unavailable</h2>
                    <p class="text-muted mb-3 mx-auto" style="max-width: 520px;">
                        {{ $driverMapUnavailableMessage }}
                    </p>
                    <span class="badge {{ $busStatusBadgeClass }}">{{ $busStatusLabel }}</span>
                </div>
                <div class="row g-0 border-top">
                    <div class="col-12 p-3 text-center">
                        <div class="small driver-muted">Trip Status</div>
                        <div class="fw-bold text-secondary">Not Started</div>
                    </div>
                </div>
            @else
                <div class="p-3 border-bottom bg-light">
                <div id="driverMovementReminderStatus" class="form-text mt-0 text-muted">
                    Movement reminder status: waiting for active trip tracking.
                </div>
                <div class="small text-muted mt-1">
                    GPS accuracy: <span id="driverGpsAccuracyValue">—</span>
                    <span class="mx-1">•</span>
                    Last successful server update: <span id="driverLastSuccessfulUpdateValue">—</span>
                </div>
            </div>
            <div id="driverMovementReminderCardContainer" class="p-3 border-bottom"></div>
            <div id="driverMap" style="height: 420px; width: 100%;"></div>
            <div class="row g-0 border-top">
                <div class="col-6 col-lg-3 border-end p-3 text-center">
                    <div class="small driver-muted">Trip Status</div>
                    <div class="fw-bold {{ $activeTrip ? 'text-success' : 'text-secondary' }}">{{ $activeTrip ? 'Active' : 'Not Started' }}</div>
                </div>
                <div class="col-6 col-lg-3 border-end p-3 text-center">
                    <div class="small driver-muted">Current Speed</div>
                    <div class="fw-bold" id="driverCurrentSpeedValue">&mdash;</div>
                </div>
                <div class="col-6 col-lg-3 border-end p-3 text-center">
                    <div class="small driver-muted">Next Stop</div>
                    <div class="fw-bold" id="driverNextStopValue">{{ $nextStopLabel ?? '—' }}</div>
                </div>
                <div class="col-6 col-lg-3 p-3 text-center">
                    <div class="small driver-muted">ETA</div>
                    <div class="fw-bold" id="driverEtaValue">&mdash;</div>
                </div>
                </div>
            @endif
        </div>
    </div>

    <div id="driverWaitingPanels" class="driver-waiting-panels">
        <div class="row g-4 mb-4 align-items-stretch">
            <div class="col-lg-4 {{ $activeWaitingCount > 0 ? '' : 'd-none' }}" id="driverWaitingCountsColumn">
                <div class="card shadow-sm h-100 driver-wait-counts-panel" id="driverWaitingCountsPanel">
        <div class="card-header bg-white">
            <strong>Waiting Counts by Pickup Point</strong>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Pickup Point</th>
                            <th>Active</th>
                            <th>Waiting</th>
                            <th>Here</th>
                        </tr>
                    </thead>
                    <tbody id="waitingCountsByPickupPointTableBody">
                        @forelse ($pickupPointsForMap as $pickupPoint)
                            <tr>
                                <td data-label="Pickup Point">{{ $pickupPoint['name'] ?? '—' }}</td>
                                <td data-label="Active">{{ $pickupPoint['total_active_count'] ?? 0 }}</td>
                                <td data-label="Waiting">{{ $pickupPoint['wait_request_count'] ?? 0 }}</td>
                                <td data-label="Here">{{ $pickupPoint['im_here_count'] ?? 0 }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-muted">No pickup point waiting counts found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="modal fade" id="driverWaitMessagesModal" tabindex="-1" aria-labelledby="driverWaitMessagesTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header">
                            <div><h3 class="modal-title h5 mb-0" id="driverWaitMessagesTitle">Wait Request Messages</h3><div id="driverWaitMessagesState" class="small text-muted">Loading...</div></div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div id="driverWaitMessageHistory" class="border rounded bg-light p-3 mb-3" style="min-height: 120px;"></div>
                            <form id="driverWaitMessageForm" class="d-flex flex-column gap-2">
                                @csrf
                                <label for="driverWaitMessageInput" class="form-label">Message</label>
                                <input id="driverWaitMessageInput" name="message" type="text" maxlength="1000" class="form-control" placeholder="Type a message about this request" required>
                                <button type="submit" class="btn btn-primary">Send Message</button>
                            </form>
                            <div id="driverWaitMessageFeedback" class="small mt-2 d-none" role="status"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
                </div>
            </div>

            <div class="{{ $activeWaitingCount > 0 ? 'col-lg-8' : 'col-12' }}" id="driverWaitingStatesColumn">
                <div class="card shadow-sm h-100 driver-waiting-panel" id="driverWaitingPanel">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>Active Waiting States</strong>
            <span class="badge bg-primary rounded-pill" id="waitingStatesTableCountBadge">{{ $activeWaitingCount }}</span>
        </div>
        <div class="card-body">
            <!-- Empty State (Hidden by default if count > 0) -->
            <div id="driverWaitingEmptyState" class="text-center py-5 {{ $activeWaitingCount > 0 ? 'd-none' : '' }}">
                <div class="mb-3 text-success">
                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="currentColor" class="bi bi-check2-circle" viewBox="0 0 16 16">
                        <path d="M2.5 8a5.5 5.5 0 0 1 8.25-4.764.5.5 0 0 0 .5-.866A6.5 6.5 0 1 0 14.5 8a.5.5 0 0 0-1 0 5.5 5.5 0 1 1-11 0"/>
                        <path d="M15.354 3.354a.5.5 0 0 0-.708-.708L8 9.293 5.354 6.646a.5.5 0 1 0-.708.708l3 3a.5.5 0 0 0 .708 0z"/>
                    </svg>
                </div>
                <h5 class="fw-bold">All Clear!</h5>
                <p class="text-muted mb-0">No students are currently requesting to wait. Drive safely!</p>
            </div>

            <!-- Table (Hidden if count == 0) -->
            <div id="driverWaitingTableWrapper" class="{{ $activeWaitingCount === 0 ? 'd-none' : '' }}">
            @if ($isWaitingStateSuccessMessage)
                <div
                    class="alert alert-success alert-dismissible fade show shadow-sm mb-3"
                    role="alert"
                    data-driver-auto-hide-alert="true"
                >
                    {{ $sessionSuccessMessage }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if ($isWaitingStateErrorMessage)
                <div
                    class="alert alert-danger alert-dismissible fade show shadow-sm mb-3"
                    role="alert"
                    data-driver-auto-hide-alert="true"
                >
                    {{ $sessionErrorMessage }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div
                id="driverWaitingActionStatus"
                class="alert alert-secondary alert-dismissible fade show shadow-sm mb-3 d-none"
                role="alert"
            >
                <span id="driverWaitingActionStatusMessage"></span>
                <button type="button" class="btn-close" id="driverWaitingActionStatusClose" aria-label="Close"></button>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Student</th>
                            <th>Action Type</th>
                            <th>Pickup Point</th>
                            <th>Requested At</th>
                            <th>Driver Response</th>
                            <th style="width: 280px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="activeWaitingStatesTableBody">
                        @forelse ($activeWaitingStates as $waitingState)
                            <tr id="waitingStateRow{{ $waitingState->id }}">
                                <td data-label="ID">{{ $waitingState->id }}</td>
                                <td data-label="Student">{{ $waitingState->student?->full_name ?? '—' }}</td>
                                <td data-label="Action">
                                    @if ($waitingState->action_type === 'wait_request')
                                        <span class="badge bg-warning">Wait Request</span>
                                    @else
                                        <span class="badge bg-success">I’m Here</span>
                                    @endif
                                    @if ($waitingState->expires_at)
                                        <div class="small fw-semibold text-success driver-wait-countdown mt-1" data-expires-at="{{ $waitingState->expires_at->toIso8601String() }}" data-server-time="{{ now()->toIso8601String() }}"></div>
                                    @endif
                                </td>
                                <td data-label="Pickup Point">{{ $waitingState->pickupPoint?->pickup_point_name ?? '—' }}</td>
                                <td data-label="Requested At">{{ $waitingState->requested_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                                <td data-label="Response" id="waitingStateResponseCell{{ $waitingState->id }}">
                                    @if ($waitingState->action_type === 'im_here')
                                        At pickup point
                                    @elseif ($waitingState->driver_response === 'wait_5_minutes')
                                        Wait 5 minutes
                                    @elseif ($waitingState->driver_response === 'wait_10_minutes')
                                        Wait 10 minutes
                                    @elseif ($waitingState->driver_response === 'cannot_wait')
                                        Cannot wait
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-2" id="waitingStateActionsCell{{ $waitingState->id }}">
                                        @if ($waitingState->action_type === 'wait_request' && empty($waitingState->driver_response))
                                            <form action="{{ route('driver.waiting-states.respond', $waitingState) }}" method="POST" class="d-flex gap-2 flex-wrap driverWaitingRespondForm" data-waiting-state-id="{{ $waitingState->id }}">
                                                @csrf
                                                <select name="driver_response" class="form-select form-select-sm" style="max-width: 170px;" required>
                                                    <option value="">Select Response</option>
                                                    <option value="wait_5_minutes">Wait 5 minutes</option>
                                                    <option value="wait_10_minutes">Wait 10 minutes</option>
                                                    <option value="cannot_wait">Cannot wait</option>
                                                </select>
                                                <button type="submit" class="btn btn-sm btn-primary">
                                                    Submit Response
                                                </button>
                                            </form>
                                        @endif

                                        @if ($waitingState->action_type === 'wait_request')
                                            <button type="button" class="btn btn-sm btn-outline-primary driverWaitMessagesButton" data-waiting-state-id="{{ $waitingState->id }}" data-student-name="{{ $waitingState->student?->full_name ?? 'Student' }}">Messages{{ ($waitingState->unread_message_count ?? 0) > 0 ? ' ('.$waitingState->unread_message_count.' unread)' : '' }}</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-muted">No active waiting states for your Company right now.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
                </div>
                </div>
            </div>
        </div>
    </div>

    <!-- QR Scanner Section -->
    <div class="card shadow-sm mb-4 driver-qr-panel" id="driverQrPanel">
        <div class="card-header bg-white">
            <strong>QR Scanner Boarding</strong>
        </div>
        <div class="card-body">
            @if (!$driverQrUnavailable)
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <h3 class="h6 fw-bold mb-3">Camera Scanner</h3>

                            <div id="qr-reader" class="border rounded bg-white p-2 mb-3" style="min-height: 280px;"></div>

                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <button type="button" class="btn btn-primary btn-sm" id="startQrScanner">
                                    Start Scanner
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="stopQrScanner">
                                    Stop Scanner
                                </button>
                            </div>

                            <div class="small text-muted">
                                Allow camera permission when prompted. This works best on a phone or a laptop with webcam.
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="border rounded p-3 bg-light h-100">
                            <h3 class="h6 fw-bold mb-3">
                                @env('local')
                                    Image Scan / Manual Fallback
                                @else
                                    Manual Token Fallback
                                @endenv
                            </h3>

                            @env('local')
                                <div class="mb-3">
                                    <label for="qrImageFile" class="form-label">Scan QR from image file</label>
                                    <input type="file" class="form-control" id="qrImageFile" accept="image/*">
                                    <div class="form-text">
                                        Useful when testing on laptop. Save or screenshot the student QR, then upload it here.
                                    </div>
                                </div>
                            @endenv

                            <form action="{{ route('driver.qr.validate.store') }}" method="POST" class="row g-3 align-items-start" id="driverQrValidationForm">
                                @csrf
                                <input type="hidden" name="scan_source" id="qr_scan_source" value="manual">

                                <div class="col-12">
                                    <label for="qr_token" class="form-label">QR Token</label>
                                    <input
                                        type="text"
                                        name="qr_token"
                                        id="qr_token"
                                        class="form-control @error('qr_token') is-invalid @enderror"
                                        value="{{ old('qr_token') }}"
                                        placeholder="Enter or scan the Student's QR token"
                                        maxlength="64"
                                        autocomplete="off"
                                        required
                                    >
                                    @error('qr_token')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @else
                                        <div class="form-text">Scan the Student's current QR or enter the token manually.</div>
                                    @enderror
                                </div>

                                <div class="col-12 d-grid">
                                    <button type="submit" class="btn btn-success">
                                        Review Manual Token
                                    </button>
                                </div>
                            </form>

                            <div class="alert alert-secondary mt-3 mb-0" id="qrScanStatus">
                                QR scanner is ready.
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="p-4 p-sm-5 text-center bg-light rounded">
                    <div class="driver-empty-state-icon mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center border" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4z"/>
                            <path d="M15 14h2M20 14v3M14 18h3v2M20 20h.01"/>
                        </svg>
                    </div>
                    <h2 class="h5 fw-bold mb-2">QR scanner unavailable</h2>
                    <p class="text-muted mb-3 mx-auto" style="max-width: 520px;">
                        {{ $driverQrUnavailableMessage }}
                    </p>
                    <span class="badge {{ $busStatusBadgeClass }}">{{ $busStatusLabel }}</span>
                </div>
            @endif
        </div>
    </div>

    <div class="modal fade" id="qrBoardingConfirmationModal" tabindex="-1" aria-labelledby="qrBoardingConfirmationTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <div class="small text-success fw-semibold text-uppercase" id="qrConfirmationEyebrow">QR Review</div>
                        <h2 class="modal-title h5 fw-bold mb-0" id="qrBoardingConfirmationTitle">QR verified</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-3">
                    <div class="border rounded p-3 bg-light mb-3">
                        <div class="fw-bold fs-5" id="qrConfirmationStudentName">-</div>
                        <div class="text-muted small">Student ID: <span id="qrConfirmationStudentId">-</span></div>
                        <span class="badge text-bg-success mt-2" id="qrConfirmationStatus">Boarded</span>
                    </div>

                    <div class="vstack gap-2 small">
                        <div class="d-flex flex-column flex-sm-row gap-1">
                            <span class="text-muted fw-semibold" style="min-width: 96px;">Pickup</span>
                            <span id="qrConfirmationPickup">-</span>
                        </div>
                        <div class="d-flex flex-column flex-sm-row gap-1">
                            <span class="text-muted fw-semibold" style="min-width: 96px;">Bus</span>
                            <span id="qrConfirmationBus">-</span>
                        </div>
                        <div class="d-flex flex-column flex-sm-row gap-1">
                            <span class="text-muted fw-semibold" style="min-width: 96px;">Route</span>
                            <span id="qrConfirmationRoute">-</span>
                        </div>
                        <div class="d-flex flex-column flex-sm-row gap-1">
                            <span class="text-muted fw-semibold" style="min-width: 96px;">Trip</span>
                            <span id="qrConfirmationTrip">-</span>
                        </div>
                        <div class="d-flex flex-column flex-sm-row gap-1">
                            <span class="text-muted fw-semibold" style="min-width: 96px;">Time</span>
                            <span id="qrConfirmationBoardedAt">-</span>
                        </div>
                    </div>

                    <div class="text-muted small mt-3" id="qrConfirmationRecord">Record pending</div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" id="qrConfirmationCancelButton">Cancel</button>
                    <button type="button" class="btn btn-success flex-grow-1" id="qrConfirmBoardingButton">Confirm Boarding</button>
                    <button type="button" class="btn btn-success w-100 d-none" data-bs-dismiss="modal" id="qrConfirmationDoneButton">Scan Next</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="qrBoardingErrorModal" tabindex="-1" aria-labelledby="qrBoardingErrorTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h2 class="modal-title h5 fw-bold text-danger" id="qrBoardingErrorTitle">QR boarding failed</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0" id="qrBoardingErrorMessage">The QR could not be validated.</p>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-danger w-100" data-bs-dismiss="modal" id="qrScanAgainButton">Scan Again</button>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4 driver-non-qr-boarding-panel" id="driverNonQrBoardingPanel">
        <div class="card-header bg-white d-flex justify-content-between align-items-center gap-2">
            <strong>Non-QR Fallback Boarding</strong>
            <span class="badge {{ $activeTrip ? 'text-bg-warning' : 'text-bg-light' }}">Exception only</span>
        </div>
        <div class="card-body">
            @if ($activeTrip)
                <div class="row g-4 align-items-stretch">
                    <div class="col-lg-5">
                        <div class="border rounded p-3 bg-warning-subtle h-100">
                            <div class="fw-semibold mb-2">Use only when QR cannot be scanned.</div>
                            <p class="small mb-0 text-warning-emphasis">
                                This fallback boards an approved student from the same Company by Student ID Number.
                                It is recorded as non-QR/manual fallback in boarding logs and audit logs.
                            </p>
                        </div>
                    </div>
                    <div class="col-lg-7">
                        <form
                            action="{{ route('driver.boarding.store') }}"
                            data-preview-url="{{ route('driver.boarding.preview') }}"
                            id="driverNonQrBoardingForm"
                            method="POST"
                            class="row g-3"
                        >
                            @csrf
                            <div class="col-12">
                                <label for="non_qr_student_id_number" class="form-label">Student ID Number</label>
                                <input
                                    type="text"
                                    name="student_id_number"
                                    id="non_qr_student_id_number"
                                    class="form-control @error('student_id_number') is-invalid @enderror"
                                    value="{{ old('student_id_number') }}"
                                    placeholder="Example: 202312345 or HS-2026-001"
                                    pattern="(?=.*[0-9])[A-Za-z0-9\-]{4,30}"
                                    minlength="4"
                                    maxlength="30"
                                    autocapitalize="characters"
                                    autocomplete="off"
                                    required
                                >
                                @error('student_id_number')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @else
                                    <div class="form-text">The student must be approved and belong to your Company.</div>
                                @enderror
                            </div>

                            <div class="col-12 d-grid">
                                <button type="submit" class="btn btn-warning" id="driverNonQrBoardingPreviewButton">
                                    Review Non-QR Fallback Boarding
                                </button>
                            </div>

                            <div class="col-12">
                                <div id="driverNonQrBoardingStatus" class="alert d-none mb-0" role="alert"></div>
                            </div>
                        </form>
                    </div>
                </div>
            @else
                <div class="p-4 text-center bg-light rounded">
                    <h2 class="h6 fw-bold mb-2">Fallback boarding unavailable</h2>
                    <p class="text-muted mb-0">
                        Start an active trip before using non-QR fallback boarding.
                    </p>
                </div>
            @endif
        </div>
    </div>

    <div class="modal fade" id="nonQrBoardingReviewModal" tabindex="-1" aria-labelledby="nonQrBoardingReviewTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <div class="text-warning fw-bold text-uppercase small mb-1" id="nonQrBoardingReviewEyebrow">Non-QR Fallback</div>
                        <h2 class="modal-title h4 fw-bold" id="nonQrBoardingReviewTitle">Confirm student identity</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="border rounded-3 p-3 bg-light mb-3">
                        <div class="h5 fw-bold mb-1" id="nonQrReviewStudentName">Student name</div>
                        <div class="text-muted mb-2">Student ID: <span id="nonQrReviewStudentId">-</span></div>
                        <span class="badge text-bg-warning" id="nonQrReviewStatus">Pending confirmation</span>
                    </div>

                    <div class="vstack gap-2 small">
                        <div class="d-flex flex-column flex-sm-row gap-1">
                            <span class="text-muted fw-semibold" style="min-width: 96px;">Pickup</span>
                            <span id="nonQrReviewPickup">-</span>
                        </div>
                        <div class="d-flex flex-column flex-sm-row gap-1">
                            <span class="text-muted fw-semibold" style="min-width: 96px;">Bus</span>
                            <span id="nonQrReviewBus">-</span>
                        </div>
                        <div class="d-flex flex-column flex-sm-row gap-1">
                            <span class="text-muted fw-semibold" style="min-width: 96px;">Route</span>
                            <span id="nonQrReviewRoute">-</span>
                        </div>
                        <div class="d-flex flex-column flex-sm-row gap-1">
                            <span class="text-muted fw-semibold" style="min-width: 96px;">Trip</span>
                            <span id="nonQrReviewTrip">-</span>
                        </div>
                    </div>

                    <div class="text-muted small mt-3">Use this only when the student QR cannot be scanned.</div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" id="nonQrCancelBoardingButton">Cancel</button>
                    <button type="button" class="btn btn-warning flex-grow-1" id="nonQrConfirmBoardingButton">Confirm Boarding</button>
                    <button type="button" class="btn btn-warning w-100 d-none" data-bs-dismiss="modal" id="nonQrBoardingDoneButton">Board Next</button>
                </div>
            </div>
        </div>
    </div>

    @php($dashboardBoardingLogs = collect())
    <div class="d-none" aria-hidden="true">
    <div class="card shadow-sm mb-4" id="driverBoardingLogsPanel">
        <div class="card-header bg-white">
            <strong>Recent Boarding Logs</strong>
        </div>
        <div class="card-body">
            @if ($dashboardBoardingLogs->isEmpty())
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Student</th>
                                <th>Pickup Point</th>
                                <th>Boarded At</th>
                                <th>Status</th>
                                <th>Source</th>
                            </tr>
                        </thead>
                        <tbody id="recentBoardingLogsTableBody">
                            <tr data-empty-row="boarding-logs">
                                <td colspan="6" class="text-muted">No boarding logs yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Student</th>
                                <th>Pickup Point</th>
                                <th>Boarded At</th>
                                <th>Status</th>
                                <th>Source</th>
                            </tr>
                        </thead>
                        <tbody id="recentBoardingLogsTableBody">
                            @foreach ($dashboardBoardingLogs as $log)
                                <tr>
                                    <td data-label="ID">{{ $log->id }}</td>
                                    <td data-label="Student">{{ $log->student?->full_name ?? '—' }}</td>
                                    <td data-label="Pickup Point">{{ $log->pickupPoint?->pickup_point_name ?? '—' }}</td>
                                    <td data-label="Boarded At">{{ $log->boarded_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                                    <td data-label="Status">{{ ucfirst($log->boarding_status) }}</td>
                                    <td data-label="Source">{{ $log->scan_source_label }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    </div>

    <div class="card shadow-sm mb-4 driver-boarding-panel">
        <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <div class="text-uppercase fw-bold small text-success mb-1">Boarding records</div>
                <h2 class="h5 fw-bold mb-1">Boarding History</h2>
                <p class="text-muted mb-0">
                    {{ $recentBoardingLogs->isEmpty() ? 'No boarding records yet.' : $recentBoardingLogs->count().' recent '.\Illuminate\Support\Str::plural('record', $recentBoardingLogs->count()).' available.' }}
                </p>
            </div>
            <a href="{{ route('driver.boarding-history.index') }}" class="btn btn-outline-success flex-shrink-0">View Boarding History</a>
        </div>
    </div>

    <div class="card shadow-sm driver-trips-panel">
        <div class="card-header bg-white">
            <strong>Recent Trips</strong>
        </div>
        <div class="card-body">
            @if ($recentTrips->isEmpty())
                <p class="mb-0 text-muted">No trips yet.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Bus</th>
                                <th>Status</th>
                                <th>Started At</th>
                                <th>Ended At</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentTrips as $trip)
                                <tr>
                                    <td data-label="ID">{{ $trip->id }}</td>
                                    <td data-label="Bus">{{ $trip->bus?->bus_name ?? '—' }}</td>
                                    <td data-label="Status">{{ ucfirst($trip->trip_status) }}</td>
                                    <td data-label="Started At">{{ $trip->started_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                                    <td data-label="Ended At">{{ $trip->ended_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
    <div class="row g-4 mb-5 driver-updates-panels" id="driverUpdatesPanels">
        <div class="col-lg-6 order-2 order-lg-1">
            <div class="card shadow-sm border-0 h-100" id="driverAnnouncementsPanel">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Company Announcements</h2>

                    @if ($announcements->isEmpty())
                        <div class="text-muted">No announcements available right now.</div>
                    @else
                        <div class="d-grid gap-3">
                            @foreach ($announcements as $announcement)
                                <div class="border rounded p-3 bg-white">
                                    <h3 class="h6 fw-bold mb-1">{{ $announcement->title }}</h3>
                                    <div class="text-muted small mb-2">
                                        {{ optional($announcement->published_at)->format('M d, Y h:i A') ?? '—' }}
                                    </div>
                                    <p class="mb-0">{{ $announcement->message }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-6 order-1 order-lg-2">
            <div class="card shadow-sm border-0 h-100" id="driverSchedulesPanel">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Schedule Visibility</h2>

                    @if ($visibleSchedules->isEmpty())
                        <div class="text-muted">No schedules available right now.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0 driver-schedule-table">
                                <thead class="table-light">
                                    <tr>
                                        <th>Route</th>
                                        <th>Departure</th>
                                        <th>Arrival</th>
                                        <th>Days</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($visibleSchedules as $schedule)
                                        <tr>
                                            <td>{{ $schedule->route?->route_name ?? '—' }}</td>
                                            <td data-label="Departure">{{ \Carbon\Carbon::parse($schedule->departure_time)->format('h:i A') }}</td>
                                            <td data-label="Arrival">{{ \Carbon\Carbon::parse($schedule->arrival_time)->format('h:i A') }}</td>
                                            <td data-label="Days">
                                                {{ collect([
                                                    $schedule->monday ? 'Mon' : null,
                                                    $schedule->tuesday ? 'Tue' : null,
                                                    $schedule->wednesday ? 'Wed' : null,
                                                    $schedule->thursday ? 'Thu' : null,
                                                    $schedule->friday ? 'Fri' : null,
                                                    $schedule->saturday ? 'Sat' : null,
                                                    $schedule->sunday ? 'Sun' : null,
                                                ])->filter()->implode(', ') ?: '—' }}
                                            </td>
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

    @env('local')
    <div class="card shadow-sm border-0 mb-5 driver-fallback-panel">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3">Fallback Tracking Controls</h2>

            <form action="{{ route('driver.location.update') }}" method="POST" id="driverLocationForm">
                @csrf

                <input type="hidden" name="latitude" id="driverLatitude">
                <input type="hidden" name="longitude" id="driverLongitude">
                <div class="row g-3">
                    <div class="col-lg-6">
                        <label for="speed_kmh" class="form-label">Speed (km/h) - Testing Override Only</label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            max="300"
                            name="speed_kmh"
                            id="speed_kmh"
                            class="form-control"
                            placeholder="Leave blank to use automatic speed"
                        >
                        <div class="form-text">
                            Leave this blank for normal automatic speed detection. Use it only when you need a manual speed value for testing/fallback.
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="accordion" id="driverTrackingFallbackAccordion">
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="driverTrackingFallbackHeading">
                                    <button
                                        class="accordion-button collapsed"
                                        type="button"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#driverTrackingFallbackCollapse"
                                        aria-expanded="false"
                                        aria-controls="driverTrackingFallbackCollapse"
                                    >
                                        Temporary Fallback Tracking Controls
                                    </button>
                                </h2>
                                <div
                                    id="driverTrackingFallbackCollapse"
                                    class="accordion-collapse collapse"
                                    aria-labelledby="driverTrackingFallbackHeading"
                                    data-bs-parent="#driverTrackingFallbackAccordion"
                                >
                                    <div class="accordion-body">
                                        <div class="row g-3 align-items-end">
                                            <div class="col-md-6 col-lg-4">
                                                <button type="submit" class="btn btn-primary w-100" id="sendCurrentLocationButton">
                                                    Send Current Location
                                                </button>
                                            </div>

                                            <div class="col-md-6 col-lg-4">
                                                <button type="button" class="btn btn-outline-success w-100" id="startAutoSendButton">
                                                    Start Auto Send
                                                </button>
                                            </div>

                                            <div class="col-md-6 col-lg-4">
                                                <button type="button" class="btn btn-outline-danger w-100" id="stopAutoSendButton" disabled>
                                                    Stop Auto Send
                                                </button>
                                            </div>
                                        </div>

                                        <div class="form-text mt-3">
                                            These are temporary fallback/testing controls only. Final behavior should rely on Start Trip to begin tracking and End Trip to stop tracking.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

           <div
                id="driverLocationStatus"
                class="alert alert-secondary mt-3 mb-0 d-none"
                role="alert"
            >
                Driver live location status will appear here.
            </div>

            <div id="driverLocationPermissionStatus" class="form-text mt-1 text-muted">
                Location permission status: not checked yet.
            </div>
        </div>
    </div>
    @else
        <form action="{{ route('driver.location.update') }}" method="POST" id="driverLocationForm" hidden aria-hidden="true">
            @csrf
            <input type="hidden" name="latitude" id="driverLatitude">
            <input type="hidden" name="longitude" id="driverLongitude">
        </form>
    @endenv
    </main>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const offcanvasElement = document.getElementById('driverMobileSidebar');
        
        if (offcanvasElement && typeof bootstrap !== 'undefined') {
            window.registerDashboardMobileMenuNavigation?.({
                menuSelector: '#driverMobileSidebar',
                linkSelector: '.driver-nav-link[href^="#"]',
                headerSelector: '.driver-mobile-header',
                topTarget: '#driverOverview',
            });
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        const lockedModalSelectors = [
            '#qrBoardingConfirmationModal',
            '#qrBoardingErrorModal',
            '#nonQrBoardingReviewModal',
            '#driverWaitMessagesModal'
        ];
        const lockedModals = lockedModalSelectors
            .map(function (selector) {
                return document.querySelector(selector);
            })
            .filter(Boolean);

        if (lockedModals.length === 0) {
            return;
        }

        let modalLockOriginalHtmlOverflow = '';
        let modalLockOriginalBodyOverflow = '';
        let modalLockOriginalBodyWidth = '';
        let modalLockTouchController = null;
        let modalLockActive = false;

        const modalLockAllowsScroll = function (target) {
            return Boolean(target.closest('.modal.show .modal-dialog-scrollable .modal-body'));
        };

        const lockDriverModalBackground = function () {
            if (modalLockActive) {
                return;
            }

            modalLockActive = true;
            modalLockOriginalHtmlOverflow = document.documentElement.style.overflow;
            modalLockOriginalBodyOverflow = document.body.style.overflow;
            modalLockOriginalBodyWidth = document.body.style.width;

            document.documentElement.style.overflow = 'hidden';
            document.body.style.overflow = 'hidden';
            document.body.style.width = '100%';

            modalLockTouchController = new AbortController();

            document.addEventListener('wheel', function (event) {
                if (!modalLockActive || modalLockAllowsScroll(event.target)) {
                    return;
                }

                event.preventDefault();
            }, {
                passive: false,
                signal: modalLockTouchController.signal
            });

            document.addEventListener('touchmove', function (event) {
                if (!modalLockActive || modalLockAllowsScroll(event.target)) {
                    return;
                }

                event.preventDefault();
            }, {
                passive: false,
                signal: modalLockTouchController.signal
            });
        };

        const unlockDriverModalBackground = function () {
            const hasVisibleLockedModal = lockedModals.some(function (modalElement) {
                return modalElement.classList.contains('show');
            });

            if (hasVisibleLockedModal) {
                return;
            }

            if (modalLockTouchController) {
                modalLockTouchController.abort();
                modalLockTouchController = null;
            }

            document.documentElement.style.overflow = modalLockOriginalHtmlOverflow;
            document.body.style.overflow = modalLockOriginalBodyOverflow;
            document.body.style.width = modalLockOriginalBodyWidth;
            modalLockActive = false;
        };

        lockedModals.forEach(function (modalElement) {
            modalElement.addEventListener('show.bs.modal', lockDriverModalBackground);
            modalElement.addEventListener('hidden.bs.modal', unlockDriverModalBackground);
        });
    });

    document.addEventListener('DOMContentLoaded', function () {
        const nonQrBoardingForm = document.getElementById('driverNonQrBoardingForm');
        const nonQrBoardingStatus = document.getElementById('driverNonQrBoardingStatus');
        const nonQrBoardingPreviewButton = document.getElementById('driverNonQrBoardingPreviewButton');
        const nonQrReviewModalElement = document.getElementById('nonQrBoardingReviewModal');
        const nonQrReviewEyebrow = document.getElementById('nonQrBoardingReviewEyebrow');
        const nonQrReviewTitle = document.getElementById('nonQrBoardingReviewTitle');
        const nonQrCancelBoardingButton = document.getElementById('nonQrCancelBoardingButton');
        const nonQrConfirmBoardingButton = document.getElementById('nonQrConfirmBoardingButton');
        const nonQrBoardingDoneButton = document.getElementById('nonQrBoardingDoneButton');
        let pendingNonQrPreview = null;

        if (!nonQrBoardingForm || !nonQrReviewModalElement) {
            return;
        }

        const nonQrReviewModal = window.bootstrap && window.bootstrap.Modal
            ? window.bootstrap.Modal.getOrCreateInstance(nonQrReviewModalElement)
            : null;

        const setNonQrStatus = function (message, type = 'info') {
            if (!nonQrBoardingStatus) {
                return;
            }

            nonQrBoardingStatus.className = `alert alert-${type} mb-0`;
            nonQrBoardingStatus.textContent = message;
        };

        const setNonQrButtonPending = function (button, text) {
            if (!button) {
                return;
            }

            if (!button.dataset.originalText) {
                button.dataset.originalText = button.textContent.trim();
            }

            button.disabled = true;
            button.textContent = text;
        };

        const restoreNonQrButton = function (button) {
            if (!button) {
                return;
            }

            button.disabled = false;
            button.textContent = button.dataset.originalText || button.textContent;
        };

        const setText = function (id, value) {
            const element = document.getElementById(id);

            if (element) {
                element.textContent = value || '-';
            }
        };

        const fillNonQrReview = function (preview) {
            if (nonQrReviewEyebrow) {
                nonQrReviewEyebrow.textContent = 'Non-QR Fallback';
            }
            if (nonQrReviewTitle) {
                nonQrReviewTitle.textContent = 'Confirm student identity';
            }
            setText('nonQrReviewStudentName', preview.student_name);
            setText('nonQrReviewStudentId', preview.student_id_number);
            setText('nonQrReviewPickup', preview.pickup_point_name);
            setText('nonQrReviewBus', preview.bus_name);
            setText('nonQrReviewRoute', preview.route_name);
            setText('nonQrReviewTrip', `Trip #${preview.trip_id || '-'} - ${preview.trip_direction || 'N/A'}`);
            setText('nonQrReviewStatus', preview.boarding_status || 'Pending confirmation');

            const statusBadge = document.getElementById('nonQrReviewStatus');
            if (statusBadge) {
                statusBadge.className = 'badge text-bg-warning';
            }
            if (nonQrCancelBoardingButton) {
                nonQrCancelBoardingButton.classList.remove('d-none');
            }
            if (nonQrConfirmBoardingButton) {
                nonQrConfirmBoardingButton.classList.remove('d-none');
                nonQrConfirmBoardingButton.disabled = false;
                nonQrConfirmBoardingButton.textContent = 'Confirm Boarding';
            }
            if (nonQrBoardingDoneButton) {
                nonQrBoardingDoneButton.classList.add('d-none');
            }
        };

        const showNonQrSuccess = function (boardingLog) {
            if (nonQrReviewEyebrow) {
                nonQrReviewEyebrow.textContent = 'Boarding Confirmed';
            }
            if (nonQrReviewTitle) {
                nonQrReviewTitle.textContent = 'Non-QR fallback recorded';
            }
            setText('nonQrReviewStatus', 'Boarded');

            const statusBadge = document.getElementById('nonQrReviewStatus');
            if (statusBadge) {
                statusBadge.className = 'badge text-bg-success';
            }
            if (boardingLog) {
                setText('nonQrReviewStudentName', boardingLog.student_name);
                setText('nonQrReviewStudentId', boardingLog.student_id_number);
                setText('nonQrReviewBus', boardingLog.bus_name);
                setText('nonQrReviewTrip', `Trip #${boardingLog.trip_id || '-'} - confirmed`);
            }
            if (nonQrCancelBoardingButton) {
                nonQrCancelBoardingButton.classList.add('d-none');
            }
            if (nonQrConfirmBoardingButton) {
                nonQrConfirmBoardingButton.classList.add('d-none');
                nonQrConfirmBoardingButton.disabled = false;
                nonQrConfirmBoardingButton.textContent = 'Confirm Boarding';
            }
            if (nonQrBoardingDoneButton) {
                nonQrBoardingDoneButton.classList.remove('d-none');
            }
        };

        const prependNonQrBoardingLogRow = function (boardingLog) {
            const tableBody = document.getElementById('recentBoardingLogsTableBody');

            if (!tableBody || !boardingLog) {
                return;
            }

            const emptyRow = tableBody.querySelector('[data-empty-row="boarding-logs"]');
            if (emptyRow) {
                emptyRow.remove();
            }

            const newRow = document.createElement('tr');
            newRow.innerHTML = `
                <td data-label="ID">${boardingLog.id ?? '-'}</td>
                <td data-label="Student">${boardingLog.student_name ?? '-'}</td>
                <td data-label="Pickup Point">${boardingLog.pickup_point_name ?? '-'}</td>
                <td data-label="Boarded At">${boardingLog.boarded_at ?? '-'}</td>
                <td data-label="Status">${boardingLog.boarding_status ?? '-'}</td>
                <td data-label="Source">${boardingLog.scan_source_label ?? boardingLog.scan_source ?? '-'}</td>
            `;

            tableBody.prepend(newRow);

            while (tableBody.rows.length > 10) {
                tableBody.deleteRow(tableBody.rows.length - 1);
            }
        };

        const incrementNonQrBoardingSummary = function () {
            const boardedCountElement = document.getElementById('driverBoardedSummaryCount');

            if (!boardedCountElement) {
                return;
            }

            const currentCount = Number.parseInt(boardedCountElement.textContent, 10);
            boardedCountElement.textContent = Number.isNaN(currentCount) ? '1' : String(currentCount + 1);
        };

        window.hideDriverDirectionCorrectionPanel = function () {
            const correctionPanel = document.getElementById('activeTripDirectionCorrectionPanel');

            if (!correctionPanel) {
                return;
            }

            const warning = document.createElement('div');
            warning.className = 'alert alert-warning';
            warning.textContent = 'Direction cannot be changed because trip activity has already started. End the trip and start a new one with the correct direction.';
            correctionPanel.replaceWith(warning);
        };

        nonQrBoardingForm.addEventListener('submit', function (event) {
            event.preventDefault();
            setNonQrStatus('Checking student before fallback boarding...', 'info');

            if (nonQrBoardingPreviewButton) {
                setNonQrButtonPending(nonQrBoardingPreviewButton, 'Reviewing...');
            }

            fetch(nonQrBoardingForm.dataset.previewUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': nonQrBoardingForm.querySelector('input[name="_token"]').value,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new FormData(nonQrBoardingForm)
            })
                .then(async function (response) {
                    const payload = await response.json();

                    if (!response.ok) {
                        throw new Error(payload.message || 'Unable to preview non-QR fallback boarding.');
                    }

                    return payload;
                })
                .then(function (payload) {
                    const preview = payload.data && payload.data.boarding_preview;

                    if (!preview) {
                        throw new Error('No boarding preview was returned.');
                    }

                    pendingNonQrPreview = preview;
                    fillNonQrReview(preview);
                    setNonQrStatus(payload.message || 'Review the student details before confirming.', 'success');

                    if (nonQrReviewModal) {
                        nonQrReviewModal.show();
                    }
                })
                .catch(function (error) {
                    setNonQrStatus(error.message || 'Unable to preview non-QR fallback boarding.', 'danger');
                })
                .finally(function () {
                    if (nonQrBoardingPreviewButton) {
                        restoreNonQrButton(nonQrBoardingPreviewButton);
                    }
                });
        });

        if (nonQrConfirmBoardingButton) {
            nonQrConfirmBoardingButton.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();

                if (!pendingNonQrPreview) {
                    setNonQrStatus('No fallback preview is ready for confirmation.', 'warning');
                    return;
                }

                setNonQrButtonPending(nonQrConfirmBoardingButton, 'Confirming...');

                fetch(nonQrBoardingForm.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': nonQrBoardingForm.querySelector('input[name="_token"]').value,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new FormData(nonQrBoardingForm)
                })
                    .then(async function (response) {
                        const payload = await response.json();

                        if (!response.ok) {
                            throw new Error(payload.message || 'Unable to confirm non-QR fallback boarding.');
                        }

                        return payload;
                    })
                    .then(function (payload) {
                        const boardingLog = payload.data && payload.data.boarding_log;
                        const visibleBoardingLog = {
                            ...(boardingLog || {}),
                            pickup_point_name: pendingNonQrPreview.pickup_point_name || '-',
                            boarded_at: boardingLog && boardingLog.boarded_at
                                ? new Date(boardingLog.boarded_at).toLocaleString()
                                : '-'
                        };

                        showNonQrSuccess(visibleBoardingLog);
                        prependNonQrBoardingLogRow(visibleBoardingLog);
                        incrementNonQrBoardingSummary();
                        window.hideDriverDirectionCorrectionPanel?.();
                        setNonQrStatus(payload.message || 'Boarding logged successfully.', 'success');
                        nonQrBoardingForm.reset();
                        pendingNonQrPreview = null;
                    })
                    .catch(function (error) {
                        setNonQrStatus(error.message || 'Unable to confirm non-QR fallback boarding.', 'danger');
                        nonQrConfirmBoardingButton.disabled = false;
                        restoreNonQrButton(nonQrConfirmBoardingButton);
                    });
            });
        }

        if (nonQrBoardingDoneButton) {
            nonQrBoardingDoneButton.addEventListener('click', function () {
                pendingNonQrPreview = null;
                setNonQrStatus('Ready for the next non-QR fallback boarding when needed.', 'secondary');
            });
        }

        nonQrReviewModalElement.addEventListener('hidden.bs.modal', function () {
            if (!pendingNonQrPreview) {
                return;
            }

            pendingNonQrPreview = null;

            if (nonQrConfirmBoardingButton) {
                nonQrConfirmBoardingButton.disabled = false;
                nonQrConfirmBoardingButton.textContent = 'Confirm Boarding';
            }

            setNonQrStatus('Non-QR preview closed. Enter a student ID when ready.', 'secondary');
        });
    });

    // Current dashboard constants and state
    const DRIVER_ALERT_AUTO_HIDE_MS = 5000;
    document.addEventListener('DOMContentLoaded', function () {
        const appDebug = @json(config('app.debug'));
        const driverLocationForm = document.getElementById('driverLocationForm');
        const driverLocationStatus = document.getElementById('driverLocationStatus');
        const driverWaitingActionStatus = document.getElementById('driverWaitingActionStatus');
        const driverWaitingActionStatusMessage = document.getElementById('driverWaitingActionStatusMessage');
        const driverWaitingActionStatusClose = document.getElementById('driverWaitingActionStatusClose');
        const driverLocationPermissionStatus = document.getElementById('driverLocationPermissionStatus');
        const driverMovementReminderStatus = document.getElementById('driverMovementReminderStatus');
        const driverGpsAccuracyValue = document.getElementById('driverGpsAccuracyValue');
        const driverLastSuccessfulUpdateValue = document.getElementById('driverLastSuccessfulUpdateValue');
        const driverMovementReminderCardContainer = document.getElementById('driverMovementReminderCardContainer');
        const driverStartTripForm = document.getElementById('driverStartTripForm');
        const driverEndTripForm = document.getElementById('driverEndTripForm');
        const driverStartTripButton = document.getElementById('driverStartTripButton');
        const driverStartTripPermissionStatus = document.getElementById('driverStartTripPermissionStatus');
        const driverRequestLocationPermission = document.getElementById('driverRequestLocationPermission');
        const driverRequestNotificationPermission = document.getElementById('driverRequestNotificationPermission');
        const driverLocationSetupStatus = document.getElementById('driverLocationSetupStatus');
        const driverNotificationPermissionStatus = document.getElementById('driverNotificationPermissionStatus');
        const sendCurrentLocationButton = document.getElementById('sendCurrentLocationButton');
        const startAutoSendButton = document.getElementById('startAutoSendButton');
        const stopAutoSendButton = document.getElementById('stopAutoSendButton');
        const qrTokenInput = document.getElementById('qr_token');
        const qrScanStatus = document.getElementById('qrScanStatus');
        const startQrScanner = document.getElementById('startQrScanner');
        const stopQrScanner = document.getElementById('stopQrScanner');
        const qrImageFile = document.getElementById('qrImageFile');
        const driverQrValidationForm = document.getElementById('driverQrValidationForm');
        const qrScanSourceInput = document.getElementById('qr_scan_source');
        const qrBoardingConfirmationModal = document.getElementById('qrBoardingConfirmationModal');
        const qrBoardingErrorModal = document.getElementById('qrBoardingErrorModal');
        const qrBoardingErrorTitle = document.getElementById('qrBoardingErrorTitle');
        const qrBoardingErrorMessage = document.getElementById('qrBoardingErrorMessage');
        const qrScanAgainButton = document.getElementById('qrScanAgainButton');
        const qrConfirmationEyebrow = document.getElementById('qrConfirmationEyebrow');
        const qrConfirmationStudentName = document.getElementById('qrConfirmationStudentName');
        const qrConfirmationStudentId = document.getElementById('qrConfirmationStudentId');
        const qrConfirmationStatus = document.getElementById('qrConfirmationStatus');
        const qrConfirmationPickup = document.getElementById('qrConfirmationPickup');
        const qrConfirmationBus = document.getElementById('qrConfirmationBus');
        const qrConfirmationRoute = document.getElementById('qrConfirmationRoute');
        const qrConfirmationTrip = document.getElementById('qrConfirmationTrip');
        const qrConfirmationBoardedAt = document.getElementById('qrConfirmationBoardedAt');
        const qrConfirmationRecord = document.getElementById('qrConfirmationRecord');
        const qrConfirmBoardingButton = document.getElementById('qrConfirmBoardingButton');
        const qrConfirmationCancelButton = document.getElementById('qrConfirmationCancelButton');
        const qrConfirmationDoneButton = document.getElementById('qrConfirmationDoneButton');
        const driverMapContainer = document.getElementById('driverMap');
        const driverBoardedSummaryCount = document.getElementById('driverBoardedSummaryCount');
        const driverWaitingSummaryCount = document.getElementById('driverWaitingSummaryCount');
        const driverHereSummaryCount = document.getElementById('driverHereSummaryCount');
        const driverCurrentSpeedValue = document.getElementById('driverCurrentSpeedValue');
        const driverNextStopValue = document.getElementById('driverNextStopValue');
        const driverEtaValue = document.getElementById('driverEtaValue');
        const pickupPointSummariesUrl = @json(route('driver.pickup-point-summaries'));
        const waitingStateSnapshotUrl = @json(route('driver.waiting-state-snapshot'));
        const driverQrPreviewUrl = @json(route('driver.qr.validate.preview'));
        const hasActiveTrip = @json((bool) $activeTrip);
        const activeTripDirection = @json($activeTrip?->trip_direction);
        const driverAssignedBusCanStartTrip = @json(!$busStartBlocked && !$routeStartBlocked);
        const routeStartLat = @json($routeStartLat);
        const routeStartLng = @json($routeStartLng);
        const routeEndLat = @json($routeEndLat);
        const routeEndLng = @json($routeEndLng);

        let html5QrCode = null;
        let scannerRunning = false;
        let scannerStartPending = false;
        let restartScannerAfterError = false;
        let qrErrorAllowsScannerRestart = true;
        let submittingQrValidation = false;
        let pendingQrBoarding = null;
        let driverAutoSendIntervalId = null;
        let driverLocationUpdateInFlight = false;
        let driverLocationPermissionGranted = false;
        let driverLocationPermissionBlocked = false;
        let lastDriverNotificationReadinessCheckAt = 0;
        let driverStartTripSubmitting = false;
        let lastMovementPosition = null;
        let lastMovementDetectedAt = null;
        let noMovementWarningShown = false;
        let passiveMovementWatchId = null;
        let passiveLastPosition = null;
        let noActiveTripMovementReminderShown = false;
        let lastSentLocationSample = null;
        let lastSuccessfulLocationUpdateAt = null;
        let locationTrackingStartedAt = null;
        let returnDestinationReminderShown = false;
        let driverWaitingActionStatusHideTimer = null;
        let lastWaitingCount = {{ $activeWaitingStates->count() }};
        let activeDriverConversationRequestId = null;
        let driverConversationPollTimerId = null;

        const DRIVER_AUTO_SEND_INTERVAL_MS = 5000;
        const MOVEMENT_DISTANCE_THRESHOLD_METERS = 50;
        const NO_MOVEMENT_WARNING_MS = 5 * 60 * 1000;

        function formatDriverSuccessTime(timestampMs) {
            return new Intl.DateTimeFormat(undefined, {
                hour: 'numeric',
                minute: '2-digit',
                second: '2-digit'
            }).format(new Date(timestampMs));
        }

        function refreshDriverServerUpdateHealth() {
            if (!hasActiveTrip || locationTrackingStartedAt === null) {
                return;
            }

            const ageMs = Date.now() - (lastSuccessfulLocationUpdateAt ?? locationTrackingStartedAt);
            if (ageMs >= NO_MOVEMENT_WARNING_MS) {
                setDriverMovementReminderStatus(
                    'No successful location update has reached the server for 5 minutes. Check GPS, internet, and browser visibility.',
                    'text-danger'
                );
            } else if (ageMs >= 60000) {
                setDriverMovementReminderStatus(
                    'No successful location update has reached the server for more than 1 minute. Retrying automatically.',
                    'text-warning'
                );
            }
        }

        window.setInterval(refreshDriverServerUpdateHealth, 5000);

        function checkReturnDestinationReminder(latitude, longitude, accuracyMeters) {
            if (
                returnDestinationReminderShown ||
                activeTripDirection !== 'return' ||
                routeStartLat === null ||
                routeStartLng === null ||
                !Number.isFinite(Number(accuracyMeters)) ||
                Number(accuracyMeters) > 100
            ) {
                return;
            }

            const distanceMeters = calculateDistanceMeters(
                Number(latitude),
                Number(longitude),
                Number(routeStartLat),
                Number(routeStartLng)
            );

            if (distanceMeters > 100) {
                return;
            }

            returnDestinationReminderShown = true;
            showDriverReminderCard({
                key: 'return_destination_reached',
                alertClass: 'info',
                title: 'Return destination reached',
                message: 'The bus is near the Barangay Hall route endpoint. If service is complete and the bus is safely stopped, end the trip manually.',
                primaryButtonText: 'End Trip',
                primaryButtonId: 'driverReminderEndTripButton',
                secondaryButtonText: 'Dismiss',
            });
        }

        function setButtonPending(button, text) {
            if (!button) {
                return;
            }

            if (!button.dataset.originalText) {
                button.dataset.originalText = button.textContent.trim();
            }

            button.disabled = true;
            button.textContent = text;
        }

        function restoreButton(button) {
            if (!button) {
                return;
            }

            button.disabled = false;

            if (button.dataset.originalText) {
                button.textContent = button.dataset.originalText;
            }
        }

        function startDriverAutoSend() {
            if (driverAutoSendIntervalId !== null) {
                return;
            }

            locationTrackingStartedAt = locationTrackingStartedAt ?? Date.now();

            sendDriverLocationUpdate();

            driverAutoSendIntervalId = window.setInterval(function () {
                sendDriverLocationUpdate();
            }, DRIVER_AUTO_SEND_INTERVAL_MS);

            if (startAutoSendButton) {
                startAutoSendButton.disabled = true;
            }

            if (stopAutoSendButton) {
                stopAutoSendButton.disabled = false;
            }

            stopPassiveMovementWatcher();
            clearDriverReminderCard();
            driverReminderCardDismissedKey = null;

            setDriverLocationStatus('Active trip detected. Auto-send is running every 5 seconds.', 'success');
        }

        function stopDriverAutoSend() {
            if (driverAutoSendIntervalId !== null) {
                window.clearInterval(driverAutoSendIntervalId);
                driverAutoSendIntervalId = null;
            }

            if (startAutoSendButton) {
                startAutoSendButton.disabled = false;
            }

            if (stopAutoSendButton) {
                stopAutoSendButton.disabled = true;
            }

            lastMovementPosition = null;
            lastMovementDetectedAt = null;
            noMovementWarningShown = false;
            driverReminderCardDismissedKey = null;
            clearDriverReminderCard();

            setDriverMovementReminderStatus(
                'Movement reminder status: waiting for active trip tracking.',
                'text-muted'
            );

            setDriverLocationStatus('Auto-send is stopped.', 'secondary');
        }
        
        window.driverMapInstance = null;
        window.driverBusMarker = null;
        window.driverPickupPointEntries = [];
        window.driverActivePickupPointId = null;
        window.driverSuppressedPickupPointId = null;
        window.driverRouteStartMarker = null;
        window.driverRouteEndMarker = null;
        window.driverRoutePolyline = null;
        window.driverGoogleMaps = null;
        window.driverBusMarkerAnimationFrameId = null;
        window.driverBusMarkerLastPosition = null;
        window.driverBusMarkerLiveSnapshotCount = 0;
        window.driverBusMarkerLastAcceptedLocationTimestampMs = null;
        window.driverMapUserMoved = false;

        const DRIVER_BUS_MARKER_ANIMATION_MS = 4500;
        const DRIVER_BUS_MARKER_TINY_MOVEMENT_METERS = 8;
        const DRIVER_BUS_MARKER_MAX_ANIMATION_METERS = 350;
        const DRIVER_BUS_MARKER_MAX_VISUAL_SPEED_KMH = 70;
        const DRIVER_BUS_MARKER_LOW_SPEED_KMH = 3;
        const DRIVER_BUS_MARKER_EDGE_PADDING_RATIO = 0.15;
        const DRIVER_BUS_MARKER_ROUTE_SNAP_MAX_METERS = 180;
        const DRIVER_BUS_MARKER_ROUTE_INDEX_SLACK = 2;
        const DRIVER_BUS_MARKER_ROUTE_MIN_FOLLOW_METERS = 20;
        const DRIVER_BUS_MARKER_ROUTE_MAX_FOLLOW_METERS = 300;

        function setScanStatus(message, type = 'secondary') {
            if (!qrScanStatus) {
                return;
            }

            qrScanStatus.className = `alert alert-${type} mt-3 mb-0`;
            qrScanStatus.textContent = message;
        }

        function cameraStartFailureMessage(error) {
            const errorName = String(error?.name || '');
            const errorText = String(error?.message || error || '').toLowerCase();

            if (errorName === 'NotAllowedError' || errorName === 'PermissionDeniedError') {
                return 'Camera access is blocked. Open this site\'s settings from the browser address bar, set Camera to Allow, reload the page, then select Start Scanner again. You may also use Manual Token Fallback.';
            }

            if (errorName === 'NotFoundError' || errorName === 'DevicesNotFoundError') {
                return 'No usable camera was found on this device. Connect or enable a camera, then try again. You may also use Manual Token Fallback.';
            }

            if (
                errorName === 'NotReadableError' ||
                errorName === 'TrackStartError' ||
                errorText.includes('could not start video source')
            ) {
                return 'The camera is unavailable or being used by another app or browser tab. Close the other camera use, then try again. You may also use Manual Token Fallback.';
            }

            if (errorName === 'SecurityError' || errorName === 'UnsupportedError') {
                return 'Camera scanning is unavailable in this browser. Use this HTTPS site in a supported browser, or use Manual Token Fallback.';
            }

            return 'Unable to start the camera scanner. Check camera access and try again, or use Manual Token Fallback.';
        }

        function setDriverLocationStatus(message, type = 'secondary') {
            if (!driverLocationStatus) {
                return;
            }

            driverLocationStatus.className = `alert alert-${type} mt-3 mb-0`;
            driverLocationStatus.textContent = message;
            driverLocationStatus.classList.remove('d-none');
        }

        function setDriverWaitingActionStatus(message, type = 'secondary') {
            if (!driverWaitingActionStatus) {
                return;
            }

            if (driverWaitingActionStatusHideTimer) {
                clearTimeout(driverWaitingActionStatusHideTimer);
            }

            driverWaitingActionStatus.className = `alert alert-${type} alert-dismissible fade show shadow-sm mb-3`;

            if (driverWaitingActionStatusMessage) {
                driverWaitingActionStatusMessage.textContent = message;
            }

            driverWaitingActionStatus.classList.remove('d-none');

            driverWaitingActionStatusHideTimer = setTimeout(function () {
                driverWaitingActionStatus.classList.add('d-none');
            }, DRIVER_ALERT_AUTO_HIDE_MS);
        }

        if (driverWaitingActionStatusClose && driverWaitingActionStatus) {
            driverWaitingActionStatusClose.addEventListener('click', function () {
                if (driverWaitingActionStatusHideTimer) {
                    clearTimeout(driverWaitingActionStatusHideTimer);
                }

                driverWaitingActionStatus.classList.add('d-none');
            });
        }

        document.querySelectorAll('[data-driver-auto-hide-alert="true"]').forEach(function (alertElement) {
            setTimeout(function () {
                if (alertElement.isConnected) {
                    alertElement.classList.add('d-none');
                }
            }, DRIVER_ALERT_AUTO_HIDE_MS);
        });

        function setDriverLocationPermissionStatus(message, typeClass = 'text-muted') {
            if (!driverLocationPermissionStatus) {
                return;
            }

            driverLocationPermissionStatus.className = `form-text mt-1 ${typeClass}`;
            driverLocationPermissionStatus.textContent = message;
        }

        function setDriverStartTripPermissionStatus(message, typeClass = 'text-muted') {
            if (!driverStartTripPermissionStatus) {
                return;
            }

            driverStartTripPermissionStatus.className = `form-text ${typeClass}`;
            driverStartTripPermissionStatus.textContent = message;
        }

        function setDriverLocationSetupStatus(message, typeClass = 'text-muted') {
            if (!driverLocationSetupStatus) {
                return;
            }

            driverLocationSetupStatus.className = `form-text ${typeClass}`;
            driverLocationSetupStatus.textContent = message;
        }

        function updateDriverBusMarkerPosition(latitude, longitude, speedKmh = null, locationTimestamp = null) {
            if (!window.driverBusMarker) {
                return;
            }

            const position = {
                lat: Number(latitude),
                lng: Number(longitude)
            };

            if (!Number.isFinite(position.lat) || !Number.isFinite(position.lng)) {
                return;
            }

            const locationTimestampMs = parseDriverBusMarkerLocationTimestampMs(locationTimestamp);

            const previousAcceptedLocationTimestampMs = window.driverBusMarkerLastAcceptedLocationTimestampMs;

            if (
                locationTimestampMs !== null &&
                previousAcceptedLocationTimestampMs !== null &&
                locationTimestampMs < previousAcceptedLocationTimestampMs
            ) {
                return;
            }

            if (locationTimestampMs !== null) {
                window.driverBusMarkerLastAcceptedLocationTimestampMs = locationTimestampMs;
            }

            const previousPosition = window.driverBusMarkerLastPosition || getDriverBusMarkerPositionLiteral();
            const distanceMeters = previousPosition
                ? calculateDriverMapDistanceMeters(previousPosition, position)
                : null;
            const normalizedSpeedKmh = speedKmh === null ? null : Number(speedKmh);
            const visualSpeedKmh = calculateDriverBusMarkerVisualSpeedKmh(
                distanceMeters,
                previousAcceptedLocationTimestampMs,
                locationTimestampMs
            );
            const shouldSnapInitialLiveSnapshot = window.driverBusMarkerLiveSnapshotCount < 2;
            window.driverBusMarkerLiveSnapshotCount += 1;

            if (
                distanceMeters !== null &&
                distanceMeters <= DRIVER_BUS_MARKER_TINY_MOVEMENT_METERS
            ) {
                return;
            }

            const shouldSnapLargeMovement = distanceMeters !== null &&
                distanceMeters >= DRIVER_BUS_MARKER_MAX_ANIMATION_METERS;
            const shouldSnapUnrealisticSpeed = visualSpeedKmh !== null &&
                visualSpeedKmh > DRIVER_BUS_MARKER_MAX_VISUAL_SPEED_KMH;
            const shouldSnapBackwardRouteMovement = distanceMeters !== null &&
                isDriverBusMarkerRouteMovementBackward(previousPosition, position, activeTripDirection);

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
                    && normalizedSpeedKmh <= DRIVER_BUS_MARKER_LOW_SPEED_KMH)
            ) {
                setDriverBusMarkerPosition(position);
            } else {
                const animationDurationMs = calculateDriverBusMarkerAnimationDurationMs(distanceMeters);
                const canRoadFollow = distanceMeters >= DRIVER_BUS_MARKER_ROUTE_MIN_FOLLOW_METERS
                    && distanceMeters <= DRIVER_BUS_MARKER_ROUTE_MAX_FOLLOW_METERS;
                const roadFollowPositions = canRoadFollow
                    ? buildDriverBusMarkerRoadFollowPositions(
                        previousPosition,
                        position,
                        activeTripDirection,
                        distanceMeters
                    )
                    : null;

                if (roadFollowPositions && roadFollowPositions.length >= 2) {
                    animateDriverBusMarkerPath(roadFollowPositions, position, animationDurationMs);
                } else {
                    animateDriverBusMarker(previousPosition, position, animationDurationMs);
                }
            }
        }

        function getDriverBusMarkerPositionLiteral() {
            if (!window.driverBusMarker) {
                return null;
            }

            const markerPosition = window.driverBusMarker.getPosition();

            if (!markerPosition) {
                return null;
            }

            return {
                lat: markerPosition.lat(),
                lng: markerPosition.lng()
            };
        }

        function setDriverBusMarkerPosition(position) {
            cancelDriverBusMarkerAnimation();
            window.driverBusMarker.setPosition(position);
            window.driverBusMarkerLastPosition = position;
        }

        function animateDriverBusMarker(fromPosition, toPosition, durationMs) {
            cancelDriverBusMarkerAnimation();

            const startedAt = performance.now();
            const animationDurationMs = Number.isFinite(durationMs)
                ? durationMs
                : DRIVER_BUS_MARKER_ANIMATION_MS;

            function step(now) {
                const progress = Math.min((now - startedAt) / animationDurationMs, 1);
                const easedProgress = progress;
                const nextPosition = {
                    lat: fromPosition.lat + ((toPosition.lat - fromPosition.lat) * easedProgress),
                    lng: fromPosition.lng + ((toPosition.lng - fromPosition.lng) * easedProgress)
                };

                window.driverBusMarker.setPosition(nextPosition);
                window.driverBusMarkerLastPosition = nextPosition;

                if (progress < 1) {
                    window.driverBusMarkerAnimationFrameId = window.requestAnimationFrame(step);
                    return;
                }

                window.driverBusMarkerAnimationFrameId = null;
                window.driverBusMarker.setPosition(toPosition);
                window.driverBusMarkerLastPosition = toPosition;
            }

            window.driverBusMarkerAnimationFrameId = window.requestAnimationFrame(step);
        }

        function animateDriverBusMarkerPath(pathPositions, finalPosition, durationMs) {
            cancelDriverBusMarkerAnimation();

            const positions = normalizeDriverBusMarkerPathPositions(pathPositions);

            if (positions.length < 2) {
                setDriverBusMarkerPosition(finalPosition);
                return;
            }

            const segmentDistances = [];
            const cumulativeDistances = [0];
            let totalDistance = 0;

            for (let index = 1; index < positions.length; index += 1) {
                const distance = calculateDriverMapDistanceMeters(positions[index - 1], positions[index]);
                segmentDistances.push(distance);
                totalDistance += distance;
                cumulativeDistances.push(totalDistance);
            }

            if (totalDistance <= 0) {
                setDriverBusMarkerPosition(finalPosition);
                return;
            }

            const startedAt = performance.now();
            const animationDurationMs = Number.isFinite(durationMs)
                ? durationMs
                : calculateDriverBusMarkerAnimationDurationMs(totalDistance);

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
                    lng: segmentStart.lng + ((segmentEnd.lng - segmentStart.lng) * segmentProgress)
                };

                window.driverBusMarker.setPosition(nextPosition);
                window.driverBusMarkerLastPosition = nextPosition;

                if (progress < 1) {
                    window.driverBusMarkerAnimationFrameId = window.requestAnimationFrame(step);
                    return;
                }

                window.driverBusMarkerAnimationFrameId = null;
                window.driverBusMarker.setPosition(finalPosition);
                window.driverBusMarkerLastPosition = finalPosition;
            }

            window.driverBusMarkerAnimationFrameId = window.requestAnimationFrame(step);
        }

        function calculateDriverBusMarkerAnimationDurationMs(distanceMeters) {
            return DRIVER_BUS_MARKER_ANIMATION_MS;
        }

        function cancelDriverBusMarkerAnimation() {
            if (window.driverBusMarkerAnimationFrameId !== null) {
                window.cancelAnimationFrame(window.driverBusMarkerAnimationFrameId);
                window.driverBusMarkerAnimationFrameId = null;
            }
        }

        function calculateDriverMapDistanceMeters(first, second) {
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

        function calculateDriverBusMarkerVisualSpeedKmh(distanceMeters, previousTimestampMs, currentTimestampMs) {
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

        function parseDriverBusMarkerLocationTimestampMs(timestampValue) {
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

        function isDriverBusMarkerRouteMovementBackward(fromPosition, toPosition, tripDirection) {
            if (!window.driverRoutePolyline || !fromPosition || !toPosition) {
                return false;
            }

            const path = window.driverRoutePolyline.getPath();

            if (!path || path.getLength() < 2) {
                return false;
            }

            const fromRoutePoint = findNearestDriverBusMarkerRoutePoint(path, fromPosition);
            const toRoutePoint = findNearestDriverBusMarkerRoutePoint(path, toPosition);

            if (
                !fromRoutePoint ||
                !toRoutePoint ||
                fromRoutePoint.distanceMeters > DRIVER_BUS_MARKER_ROUTE_SNAP_MAX_METERS ||
                toRoutePoint.distanceMeters > DRIVER_BUS_MARKER_ROUTE_SNAP_MAX_METERS
            ) {
                return false;
            }

            const indexDelta = toRoutePoint.index - fromRoutePoint.index;

            if (Math.abs(indexDelta) <= DRIVER_BUS_MARKER_ROUTE_INDEX_SLACK) {
                return false;
            }

            const normalizedDirection = tripDirection === 'return' ? 'return' : 'outbound';

            return (normalizedDirection === 'return' && indexDelta > DRIVER_BUS_MARKER_ROUTE_INDEX_SLACK) ||
                (normalizedDirection === 'outbound' && indexDelta < -DRIVER_BUS_MARKER_ROUTE_INDEX_SLACK);
        }

        function buildDriverBusMarkerRoadFollowPositions(fromPosition, toPosition, tripDirection, movementDistanceMeters) {
            if (!window.driverRoutePolyline) {
                return null;
            }

            if (
                !Number.isFinite(movementDistanceMeters) ||
                movementDistanceMeters < DRIVER_BUS_MARKER_ROUTE_MIN_FOLLOW_METERS ||
                movementDistanceMeters > DRIVER_BUS_MARKER_ROUTE_MAX_FOLLOW_METERS
            ) {
                return null;
            }

            const path = window.driverRoutePolyline.getPath();

            if (!path || path.getLength() < 2) {
                return null;
            }

            const fromRoutePoint = findNearestDriverBusMarkerRoutePoint(path, fromPosition);
            const toRoutePoint = findNearestDriverBusMarkerRoutePoint(path, toPosition);

            if (
                !fromRoutePoint ||
                !toRoutePoint ||
                fromRoutePoint.distanceMeters > DRIVER_BUS_MARKER_ROUTE_SNAP_MAX_METERS ||
                toRoutePoint.distanceMeters > DRIVER_BUS_MARKER_ROUTE_SNAP_MAX_METERS
            ) {
                return null;
            }

            const normalizedDirection = tripDirection === 'return' ? 'return' : 'outbound';
            const indexDelta = toRoutePoint.index - fromRoutePoint.index;
            const absoluteIndexDelta = Math.abs(indexDelta);

            if (absoluteIndexDelta <= DRIVER_BUS_MARKER_ROUTE_INDEX_SLACK) {
                return null;
            }

            if (normalizedDirection === 'return' && indexDelta > DRIVER_BUS_MARKER_ROUTE_INDEX_SLACK) {
                return null;
            }

            if (normalizedDirection === 'outbound' && indexDelta < -DRIVER_BUS_MARKER_ROUTE_INDEX_SLACK) {
                return null;
            }

            const positions = [fromPosition];

            if (normalizedDirection === 'return') {
                for (let index = fromRoutePoint.index; index >= toRoutePoint.index; index -= 1) {
                    positions.push(driverBusMarkerLatLngToLiteral(path.getAt(index)));
                }
            } else {
                for (let index = fromRoutePoint.index; index <= toRoutePoint.index; index += 1) {
                    positions.push(driverBusMarkerLatLngToLiteral(path.getAt(index)));
                }
            }

            positions.push(toPosition);

            return normalizeDriverBusMarkerPathPositions(positions);
        }

        function findNearestDriverBusMarkerRoutePoint(path, position) {
            let nearest = null;

            for (let index = 0; index < path.getLength(); index += 1) {
                const routePosition = driverBusMarkerLatLngToLiteral(path.getAt(index));
                const distanceMeters = calculateDriverMapDistanceMeters(position, routePosition);

                if (!nearest || distanceMeters < nearest.distanceMeters) {
                    nearest = {
                        index: index,
                        distanceMeters: distanceMeters
                    };
                }
            }

            return nearest;
        }

        function driverBusMarkerLatLngToLiteral(latLng) {
            return {
                lat: Number(typeof latLng.lat === 'function' ? latLng.lat() : latLng.lat),
                lng: Number(typeof latLng.lng === 'function' ? latLng.lng() : latLng.lng)
            };
        }

        function normalizeDriverBusMarkerPathPositions(pathPositions) {
            const normalizedPositions = [];

            pathPositions.forEach(function (position) {
                const normalizedPosition = {
                    lat: Number(position.lat),
                    lng: Number(position.lng)
                };

                if (!Number.isFinite(normalizedPosition.lat) || !Number.isFinite(normalizedPosition.lng)) {
                    return;
                }

                const previousPosition = normalizedPositions[normalizedPositions.length - 1] || null;

                if (
                    previousPosition &&
                    calculateDriverMapDistanceMeters(previousPosition, normalizedPosition) <= 0.5
                ) {
                    return;
                }

                normalizedPositions.push(normalizedPosition);
            });

            return normalizedPositions;
        }

        function shouldPanDriverMapToBusPosition(position) {
            const map = window.driverMapInstance;

            if (!map || window.driverMapUserMoved) {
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

            return latRatio <= DRIVER_BUS_MARKER_EDGE_PADDING_RATIO ||
                latRatio >= (1 - DRIVER_BUS_MARKER_EDGE_PADDING_RATIO) ||
                lngRatio <= DRIVER_BUS_MARKER_EDGE_PADDING_RATIO ||
                lngRatio >= (1 - DRIVER_BUS_MARKER_EDGE_PADDING_RATIO);
        }

        function setDriverNotificationPermissionStatus(message, typeClass = 'text-muted') {
            if (!driverNotificationPermissionStatus) {
                return;
            }

            driverNotificationPermissionStatus.className = `form-text ${typeClass}`;
            driverNotificationPermissionStatus.textContent = message;
        }

        function setDriverSetupButtonState(button, state, readyLabel, actionLabel) {
            if (!button) {
                return;
            }

            button.classList.remove('btn-success', 'btn-warning', 'btn-danger', 'btn-outline-success', 'btn-outline-primary');
            button.disabled = state === 'ready';

            if (state === 'ready') {
                button.classList.add('btn-success');
                button.textContent = `✓ ${readyLabel}`;
                return;
            }

            if (state === 'pending') {
                button.classList.add('btn-warning');
                button.textContent = 'Finishing Setup...';
                return;
            }

            if (state === 'retry') {
                button.classList.add('btn-warning');
                button.textContent = 'Retry Notifications';
                return;
            }

            if (state === 'blocked') {
                button.classList.add('btn-danger');
                button.textContent = 'Blocked — Check Settings';
                return;
            }

            button.classList.add('btn-success');
            button.textContent = actionLabel;
        }

        function refreshDriverNotificationPermissionStatus() {
            const readiness = window.appNotificationReadiness;

            if (readiness?.deviceRegistration === 'registered') {
                setDriverSetupButtonState(driverRequestNotificationPermission, 'ready', 'Notifications Ready', 'Enable Notifications');
                setDriverNotificationPermissionStatus(readiness.message, 'text-success');
                return;
            }

            if (readiness?.deviceRegistration === 'error') {
                setDriverSetupButtonState(driverRequestNotificationPermission, 'retry', 'Notifications Ready', 'Enable Notifications');
                setDriverNotificationPermissionStatus(readiness.message, 'text-warning');
                return;
            }

            if (readiness && ['blocked', 'unsupported'].includes(readiness.deviceRegistration)) {
                setDriverSetupButtonState(driverRequestNotificationPermission, 'blocked', 'Notifications Ready', 'Enable Notifications');
                setDriverNotificationPermissionStatus(readiness.message, 'text-danger');
                return;
            }

            if (!('Notification' in window)) {
                setDriverSetupButtonState(driverRequestNotificationPermission, 'blocked', 'Notifications Ready', 'Enable Notifications');
                setDriverNotificationPermissionStatus(
                    'Notifications are not supported by this browser.',
                    'text-danger'
                );
                return;
            }

            if (Notification.permission === 'granted') {
                setDriverSetupButtonState(driverRequestNotificationPermission, 'pending', 'Notifications Ready', 'Enable Notifications');
                setDriverNotificationPermissionStatus(
                    readiness?.message || 'Permission allowed. Registering this browser for alerts...',
                    'text-muted'
                );
                return;
            }

            if (Notification.permission === 'denied') {
                setDriverSetupButtonState(driverRequestNotificationPermission, 'blocked', 'Notifications Ready', 'Enable Notifications');
                setDriverNotificationPermissionStatus(
                    'Notifications are blocked. Enable them in browser site settings.',
                    'text-danger'
                );
                return;
            }

            setDriverSetupButtonState(driverRequestNotificationPermission, 'action', 'Notifications Ready', 'Enable Notifications');
            setDriverNotificationPermissionStatus(
                'Tap Enable Notifications to receive alerts on this phone.',
                'text-muted'
            );
        }

        function recheckDriverNotificationReadiness() {
            const now = Date.now();
            if (now - lastDriverNotificationReadinessCheckAt < 3000) {
                return;
            }
            lastDriverNotificationReadinessCheckAt = now;

            refreshDriverNotificationPermissionStatus();

            if (
                'Notification' in window &&
                Notification.permission === 'granted' &&
                window.appNotificationReadiness?.deviceRegistration !== 'registered' &&
                typeof window.retryAppNotificationRegistration === 'function'
            ) {
                window.retryAppNotificationRegistration()
                    .then(refreshDriverNotificationPermissionStatus)
                    .catch(refreshDriverNotificationPermissionStatus);
            }
        }

        function updateDriverStartTripButtonState() {
            if (driverStartTripButton && driverStartTripSubmitting) {
                driverStartTripButton.disabled = true;
                return;
            }

            if (driverLocationPermissionGranted) {
                setDriverSetupButtonState(driverRequestLocationPermission, 'ready', 'Location Ready', 'Enable Location');
                if (driverStartTripButton) {
                    driverStartTripButton.disabled = false;
                    setDriverStartTripPermissionStatus(
                        'Location permission granted. You can start the trip.',
                        'text-success'
                    );
                }
                setDriverLocationSetupStatus(
                    'Location permission granted. Trip tracking is ready.',
                    'text-success'
                );
            } else {
                setDriverSetupButtonState(
                    driverRequestLocationPermission,
                    driverLocationPermissionBlocked ? 'blocked' : 'action',
                    'Location Ready',
                    'Enable Location'
                );
                if (driverStartTripButton) {
                    driverStartTripButton.disabled = true;
                    setDriverStartTripPermissionStatus(
                        'Location permission is required before starting a trip.',
                        'text-danger'
                    );
                }
                if (driverLocationPermissionBlocked) {
                    setDriverLocationSetupStatus(
                        'Location is blocked in this browser site settings.',
                        'text-danger'
                    );
                } else if (hasActiveTrip) {
                    setDriverLocationSetupStatus(
                        'Location could not be confirmed. Turn on phone Location/GPS, then tap Enable Location to resume tracking.',
                        'text-warning'
                    );
                } else {
                    setDriverLocationSetupStatus(
                        'Tap Enable Location before starting the trip.',
                        'text-danger'
                    );
                }
            }
        }

        function setDriverMovementReminderStatus(message, typeClass = 'text-muted') {
            if (!driverMovementReminderStatus) {
                return;
            }

            driverMovementReminderStatus.className = `form-text mt-1 ${typeClass}`;
            driverMovementReminderStatus.textContent = message;
        }

        let driverReminderCardDismissedKey = null;

        function clearDriverReminderCard() {
            if (!driverMovementReminderCardContainer) {
                return;
            }

            driverMovementReminderCardContainer.innerHTML = '';
        }

        function showDriverReminderCard(config) {
            if (!driverMovementReminderCardContainer || !config || !config.key) {
                return;
            }

            if (driverReminderCardDismissedKey === config.key) {
                return;
            }

            const alertClass = config.alertClass ?? 'warning';
            const title = config.title ?? 'Reminder';
            const message = config.message ?? '';
            const primaryButtonText = config.primaryButtonText ?? '';
            const primaryButtonId = config.primaryButtonId ?? '';
            const secondaryButtonText = config.secondaryButtonText ?? 'Dismiss';

            driverMovementReminderCardContainer.innerHTML = `
                <div class="alert alert-${alertClass} alert-dismissible fade show mb-0" role="alert" data-reminder-key="${config.key}">
                    <div class="fw-semibold mb-1">${title}</div>
                    <div class="mb-3">${message}</div>
                    <div class="d-flex flex-wrap gap-2">
                        ${
                            primaryButtonText && primaryButtonId
                                ? `<button type="button" class="btn btn-sm btn-outline-dark" id="${primaryButtonId}">${primaryButtonText}</button>`
                                : ''
                        }
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="dismissDriverReminderCardButton">${secondaryButtonText}</button>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" id="closeDriverReminderCardButton"></button>
                </div>
            `;

            const dismissButton = document.getElementById('dismissDriverReminderCardButton');
            const closeButton = document.getElementById('closeDriverReminderCardButton');

            if (dismissButton) {
                dismissButton.addEventListener('click', function () {
                    driverReminderCardDismissedKey = config.key;
                    clearDriverReminderCard();
                });
            }

            if (closeButton) {
                closeButton.addEventListener('click', function () {
                    driverReminderCardDismissedKey = config.key;
                });
            }

            if (primaryButtonId === 'driverReminderStartTripButton') {
                const startTripButton = document.getElementById(primaryButtonId);

                if (startTripButton && driverStartTripForm) {
                    startTripButton.addEventListener('click', function () {
                        if (driverLocationPermissionGranted) {
                            driverStartTripForm.requestSubmit();
                        } else {
                            setDriverStartTripPermissionStatus(
                                'Location permission is required before starting a trip.',
                                'text-danger'
                            );
                        }
                    });
                }
            }

            if (primaryButtonId === 'driverReminderEndTripButton') {
                const endTripButton = document.getElementById(primaryButtonId);

                if (endTripButton && driverEndTripForm) {
                    endTripButton.addEventListener('click', function () {
                        driverEndTripForm.requestSubmit();
                    });
                }
            }
        }

        function startPassiveMovementWatcher() {
            if (!navigator.geolocation || passiveMovementWatchId !== null || hasActiveTrip || !driverAssignedBusCanStartTrip) {
                return;
            }

            passiveMovementWatchId = navigator.geolocation.watchPosition(
                function (position) {
                    const currentPosition = {
                        lat: Number(position.coords.latitude),
                        lng: Number(position.coords.longitude)
                    };

                    if (!passiveLastPosition) {
                        passiveLastPosition = currentPosition;
                        return;
                    }

                    const distanceMoved = calculateDistanceMeters(
                        passiveLastPosition.lat,
                        passiveLastPosition.lng,
                        currentPosition.lat,
                        currentPosition.lng
                    );

                    if (distanceMoved >= MOVEMENT_DISTANCE_THRESHOLD_METERS) {
                        passiveLastPosition = currentPosition;

                        if (!noActiveTripMovementReminderShown) {
                            showDriverReminderCard({
                                key: 'movement_no_active_trip',
                                alertClass: 'info',
                                title: 'Movement detected while no active trip is running',
                                message: 'Tracking has permission and movement was detected, but no active trip is currently started.',
                                primaryButtonText: 'Start Trip',
                                primaryButtonId: 'driverReminderStartTripButton',
                                secondaryButtonText: 'Dismiss',
                            });

                            noActiveTripMovementReminderShown = true;
                        }
                    }
                },
                function () {
                },
                {
                    enableHighAccuracy: true,
                    maximumAge: 0,
                    timeout: 10000
                }
            );
        }

        function stopPassiveMovementWatcher() {
            if (passiveMovementWatchId !== null) {
                navigator.geolocation.clearWatch(passiveMovementWatchId);
                passiveMovementWatchId = null;
            }

            passiveLastPosition = null;
            noActiveTripMovementReminderShown = false;
        }

        function handleDriverMovementReminder(latitude, longitude) {
            if (!hasActiveTrip) {
                clearDriverReminderCard();
                driverReminderCardDismissedKey = null;

                setDriverMovementReminderStatus(
                    'Movement reminder status: waiting for active trip tracking.',
                    'text-muted'
                );
                return;
            }

            const currentPosition = {
                lat: Number(latitude),
                lng: Number(longitude)
            };

            const now = Date.now();

            if (!lastMovementPosition) {
                lastMovementPosition = currentPosition;
                lastMovementDetectedAt = now;
                noMovementWarningShown = false;

                setDriverMovementReminderStatus(
                    'Movement reminder status: active trip tracking has started.',
                    'text-success'
                );
                return;
            }

            const distanceMoved = calculateDistanceMeters(
                lastMovementPosition.lat,
                lastMovementPosition.lng,
                currentPosition.lat,
                currentPosition.lng
            );

            if (distanceMoved >= MOVEMENT_DISTANCE_THRESHOLD_METERS) {
                lastMovementPosition = currentPosition;
                lastMovementDetectedAt = now;

                if (noMovementWarningShown) {
                    setDriverMovementReminderStatus(
                        'Movement detected again. Active trip tracking continues.',
                        'text-success'
                    );
                    clearDriverReminderCard();
                    driverReminderCardDismissedKey = null;
                    noMovementWarningShown = false;
                } else {
                    setDriverMovementReminderStatus(
                        'Movement reminder status: vehicle movement detected normally.',
                        'text-muted'
                    );
                }

                return;
            }

            if (
                lastMovementDetectedAt !== null &&
                now - lastMovementDetectedAt >= NO_MOVEMENT_WARNING_MS
            ) {
                setDriverMovementReminderStatus(
                    'No movement detected for 5 minutes. Reminder only: check whether the trip should still remain active.',
                    'text-warning'
                );

                showDriverReminderCard({
                    key: 'no_movement_active_trip',
                    alertClass: 'warning',
                    title: 'No movement detected for 5 minutes',
                    message: 'Reminder only: check whether the trip should still remain active.',
                    primaryButtonText: 'End Trip',
                    primaryButtonId: 'driverReminderEndTripButton',
                    secondaryButtonText: 'Dismiss',
                });

                noMovementWarningShown = true;
            } else {
                setDriverMovementReminderStatus(
                    'Movement reminder status: monitoring active trip movement.',
                    'text-muted'
                );
            }
        }

        async function stopScannerIfRunning() {
            if (html5QrCode && scannerRunning) {
                await html5QrCode.stop();
                await html5QrCode.clear();
                scannerRunning = false;
            }
        }

        function submitQrValidationForm() {
            if (submittingQrValidation) {
                return;
            }

            if (!driverQrValidationForm) {
                return;
            }

            submittingQrValidation = true;
            setScanStatus('QR token scanned. Validating now...', 'info');

            if (typeof driverQrValidationForm.requestSubmit === 'function') {
                driverQrValidationForm.requestSubmit();
            } else {
                driverQrValidationForm.dispatchEvent(
                    new Event('submit', { bubbles: true, cancelable: true })
                );
            }
        }

        function handleScannedToken(decodedText, scanSource = 'manual') {
            qrTokenInput.value = decodedText;
            if (qrScanSourceInput) {
                qrScanSourceInput.value = scanSource;
            }
            setScanStatus('QR token scanned successfully. Validating automatically...', 'success');
            submitQrValidationForm();
        }

        function buildPickupPointInfoWindowContent(pickupPoint) {
            return `
                <div style="min-width:220px;">
                    <strong>${pickupPoint.name}</strong><br>
                    Radius: ${pickupPoint.radius_meters ?? '—'} meters<br>
                    Total Active Waiting Count: ${pickupPoint.total_active_count ?? 0}<br>
                    Wait Request Count: ${pickupPoint.wait_request_count ?? 0}<br>
                    I’m Here Count: ${pickupPoint.im_here_count ?? 0}
                </div>
            `;
        }

        function setDriverDashboardText(element, value) {
            if (!element) {
                return;
            }

            element.textContent = value ?? '—';
        }

        function updateDriverSummaryCounts(boardedCount, waitingStates) {
            if (boardedCount !== undefined) {
                setDriverDashboardText(driverBoardedSummaryCount, boardedCount);
            }

            if (!Array.isArray(waitingStates)) {
                return;
            }

            const waitCount = waitingStates.filter(function (waitingState) {
                return waitingState.action_type === 'wait_request';
            }).length;

            const hereCount = waitingStates.filter(function (waitingState) {
                return waitingState.action_type === 'im_here';
            }).length;

            setDriverDashboardText(driverWaitingSummaryCount, waitCount);
            setDriverDashboardText(driverHereSummaryCount, hereCount);
            
            const totalWait = waitCount + hereCount;
            document.querySelectorAll('.driverSidebarWaitingStatesBadge').forEach(el => {
                el.textContent = totalWait;
            });
        }

        function calculateDistanceMeters(lat1, lon1, lat2, lon2) {
            const earthRadius = 6371000;

            const toRadians = function (value) {
                return value * (Math.PI / 180);
            };

            const dLat = toRadians(lat2 - lat1);
            const dLon = toRadians(lon2 - lon1);

            const a =
                Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                Math.cos(toRadians(lat1)) *
                Math.cos(toRadians(lat2)) *
                Math.sin(dLon / 2) *
                Math.sin(dLon / 2);

            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));

            return earthRadius * c;
        }

        function formatDriverEtaText(minutes, isEstimated) {
            if (!Number.isFinite(minutes)) {
                return '—';
            }

            const estimateLabel = isEstimated ? ' (Estimated)' : '';

            if (minutes < 1) {
                return `< 1 min${estimateLabel}`;
            }

            return `${minutes} ${minutes === 1 ? 'min' : 'mins'}${estimateLabel}`;
        }

        function findDriverClosestRouteIndex(googleMaps, target, path) {
            let closestIndex = 0;
            let closestDistance = Infinity;

            for (let index = 0; index < path.getLength(); index++) {
                const distance = googleMaps.geometry.spherical.computeDistanceBetween(target, path.getAt(index));

                if (distance < closestDistance) {
                    closestDistance = distance;
                    closestIndex = index;
                }
            }

            return closestIndex;
        }

        function projectDriverPointOnSegment(googleMaps, point, start, end) {
            const segmentLength = googleMaps.geometry.spherical.computeDistanceBetween(start, end);

            if (segmentLength === 0) {
                return start;
            }

            const headingSegment = googleMaps.geometry.spherical.computeHeading(start, end);
            const headingPoint = googleMaps.geometry.spherical.computeHeading(start, point);
            const distancePoint = googleMaps.geometry.spherical.computeDistanceBetween(start, point);
            const angle = (headingPoint - headingSegment) * (Math.PI / 180);
            const fraction = Math.max(0, Math.min(1, (distancePoint * Math.cos(angle)) / segmentLength));

            return googleMaps.geometry.spherical.interpolate(start, end, fraction);
        }

        function distanceToDriverRouteSegment(googleMaps, point, start, end) {
            return googleMaps.geometry.spherical.computeDistanceBetween(
                point,
                projectDriverPointOnSegment(googleMaps, point, start, end)
            );
        }

        function calculateDriverRemainingRouteDistance(googleMaps, currentPosition, currentIndex, targetIndex, path) {
            let totalDistance = 0;

            if (currentIndex === targetIndex) {
                return 0;
            }

            if (currentIndex < targetIndex) {
                totalDistance += googleMaps.geometry.spherical.computeDistanceBetween(currentPosition, path.getAt(currentIndex + 1));

                for (let index = currentIndex + 1; index < targetIndex; index++) {
                    totalDistance += googleMaps.geometry.spherical.computeDistanceBetween(path.getAt(index), path.getAt(index + 1));
                }
            } else {
                totalDistance += googleMaps.geometry.spherical.computeDistanceBetween(currentPosition, path.getAt(currentIndex));

                for (let index = currentIndex; index > targetIndex; index--) {
                    totalDistance += googleMaps.geometry.spherical.computeDistanceBetween(path.getAt(index), path.getAt(index - 1));
                }
            }

            return totalDistance;
        }

        function getDriverRouteTimingSeconds(distanceMeters, speedKmh) {
            const pickupPoints = Array.isArray(window.driverPickupPointEntries)
                ? window.driverPickupPointEntries.map(function (entry) {
                    return entry.data;
                })
                : [];

            let officialMeters = 0;
            let officialSeconds = 0;

            pickupPoints.forEach(function (pickupPoint) {
                const meters = Number(pickupPoint.distance_from_previous_meters ?? 0);
                const seconds = Number(pickupPoint.duration_from_previous_seconds ?? 0);

                if (meters > 0 && seconds > 0) {
                    officialMeters += meters;
                    officialSeconds += seconds;
                }
            });

            if (officialMeters > 0 && officialSeconds > 0) {
                return {
                    seconds: distanceMeters / (officialMeters / officialSeconds),
                    usedLegData: true,
                };
            }

            const calculationSpeed = speedKmh >= 5 ? speedKmh : 22;

            return {
                seconds: distanceMeters / (calculationSpeed / 3.6),
                usedLegData: false,
            };
        }

        function getDriverNextStopResult(googleMaps, currentPosition, currentIndex, path, speedKmh) {
            const pickupEntries = Array.isArray(window.driverPickupPointEntries)
                ? window.driverPickupPointEntries.filter(function (entry) {
                    return entry.position && entry.position.lat !== null && entry.position.lng !== null;
                })
                : [];

            if (pickupEntries.length === 0) {
                return null;
            }

            const direction = activeTripDirection ?? 'outbound';

            const stops = pickupEntries.map(function (entry) {
                const targetPosition = new googleMaps.LatLng(entry.position.lat, entry.position.lng);
                const targetIndex = findDriverClosestRouteIndex(googleMaps, targetPosition, path);

                return {
                    entry: entry,
                    targetIndex: targetIndex,
                };
            });

            let candidates = stops.filter(function (stop) {
                return direction === 'return'
                    ? stop.targetIndex <= currentIndex
                    : stop.targetIndex >= currentIndex;
            });

            if (candidates.length === 0) {
                candidates = stops;
            }

            candidates.sort(function (first, second) {
                return direction === 'return'
                    ? second.targetIndex - first.targetIndex
                    : first.targetIndex - second.targetIndex;
            });

            const nextStop = candidates[0];
            const distanceMeters = calculateDriverRemainingRouteDistance(
                googleMaps,
                currentPosition,
                currentIndex,
                nextStop.targetIndex,
                path
            );
            const timing = getDriverRouteTimingSeconds(distanceMeters, speedKmh);

            return {
                name: nextStop.entry.data.name ?? '—',
                etaMinutes: Math.round(timing.seconds / 60),
                isEstimated: speedKmh < 5 || !timing.usedLegData,
            };
        }

        function updateDriverMapStats(googleMaps, latitude, longitude, speedKmh) {
            const currentSpeed = speedKmh === null || speedKmh === undefined
                ? null
                : Number(speedKmh);

            setDriverDashboardText(
                driverCurrentSpeedValue,
                Number.isFinite(currentSpeed) ? `${currentSpeed.toFixed(2)} km/h` : '—'
            );

            if (!hasActiveTrip) {
                setDriverDashboardText(driverEtaValue, '—');
                return;
            }

            if (!googleMaps || !googleMaps.geometry || !window.driverRoutePolyline) {
                setDriverDashboardText(driverEtaValue, '—');
                return;
            }

            const path = window.driverRoutePolyline.getPath();

            if (!path || path.getLength() < 2) {
                setDriverDashboardText(driverEtaValue, '—');
                return;
            }

            const currentPosition = new googleMaps.LatLng(latitude, longitude);
            let closestSegmentDistance = Infinity;
            let currentIndex = 0;

            for (let index = 0; index < path.getLength() - 1; index++) {
                const segmentDistance = distanceToDriverRouteSegment(
                    googleMaps,
                    currentPosition,
                    path.getAt(index),
                    path.getAt(index + 1)
                );

                if (segmentDistance < closestSegmentDistance) {
                    closestSegmentDistance = segmentDistance;
                    currentIndex = index;
                }
            }

            if (closestSegmentDistance > 200) {
                setDriverDashboardText(driverEtaValue, 'Bus off route');
                return;
            }

            const nextStopResult = getDriverNextStopResult(
                googleMaps,
                currentPosition,
                currentIndex,
                path,
                Number.isFinite(currentSpeed) ? currentSpeed : 0
            );

            if (!nextStopResult) {
                setDriverDashboardText(driverNextStopValue, '—');
                setDriverDashboardText(driverEtaValue, '—');
                return;
            }

            setDriverDashboardText(driverNextStopValue, nextStopResult.name);
            setDriverDashboardText(
                driverEtaValue,
                formatDriverEtaText(nextStopResult.etaMinutes, nextStopResult.isEstimated)
            );
        }

        function closeAllPickupPointInfoWindows() {
            if (!Array.isArray(window.driverPickupPointEntries)) {
                return;
            }

            window.driverPickupPointEntries.forEach(function (entry) {
                if (entry.infoWindow) {
                    entry.infoWindow.close();
                }
            });
        }

        function refreshPickupPointInfoWindowsForDriver(busLatitude, busLongitude) {
            if (!Array.isArray(window.driverPickupPointEntries) || window.driverPickupPointEntries.length === 0) {
                return;
            }

            let nearestMatchedEntry = null;
            let nearestDistance = null;

            window.driverPickupPointEntries.forEach(function (entry) {
                const radiusMeters = Number(entry.data.radius_meters ?? 0);

                if (radiusMeters <= 0) {
                    return;
                }

                const distanceMeters = calculateDistanceMeters(
                    busLatitude,
                    busLongitude,
                    entry.position.lat,
                    entry.position.lng
                );

                entry.currentDistanceMeters = distanceMeters;

                if (distanceMeters <= radiusMeters) {
                    if (nearestMatchedEntry === null || distanceMeters < nearestDistance) {
                        nearestMatchedEntry = entry;
                        nearestDistance = distanceMeters;
                    }
                }
            });

            if (!nearestMatchedEntry) {
                closeAllPickupPointInfoWindows();
                window.driverActivePickupPointId = null;
                window.driverSuppressedPickupPointId = null;
                return;
            }

            const matchedPickupPointId = nearestMatchedEntry.data.id;

            if (
                window.driverActivePickupPointId !== null &&
                window.driverActivePickupPointId !== matchedPickupPointId
            ) {
                window.driverSuppressedPickupPointId = null;
            }

            closeAllPickupPointInfoWindows();
            window.driverActivePickupPointId = matchedPickupPointId;

            if (window.driverSuppressedPickupPointId === matchedPickupPointId) {
                return;
            }

            nearestMatchedEntry.infoWindow.open(window.driverMapInstance, nearestMatchedEntry.marker);
        }

        function refreshPickupPointSummariesFromBackend() {
            if (!pickupPointSummariesUrl || !Array.isArray(window.driverPickupPointEntries)) {
                return Promise.resolve();
            }

            return fetch(pickupPointSummariesUrl, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(async function (response) {
                const payload = await response.json();

                if (!response.ok) {
                    throw new Error(payload.message || 'Failed to refresh pickup point summaries.');
                }

                return payload;
            })
            .then(function (payload) {
                const refreshedPickupPoints = Array.isArray(payload.pickup_points)
                    ? payload.pickup_points
                    : [];

                const refreshedById = new Map(
                    refreshedPickupPoints.map(function (pickupPoint) {
                        return [Number(pickupPoint.id), pickupPoint];
                    })
                );

                window.driverPickupPointEntries.forEach(function (entry) {
                    const refreshed = refreshedById.get(Number(entry.data.id));

                    if (!refreshed) {
                        return;
                    }

                    entry.data = refreshed;

                    if (entry.circle) {
                        entry.circle.setRadius(Number(refreshed.radius_meters ?? 0));
                    }

                    if (entry.infoWindow) {
                        entry.infoWindow.setContent(
                            buildPickupPointInfoWindowContent(refreshed)
                        );
                    }
                });

                buildWaitingCountsTableRows(refreshedPickupPoints);
            })
            .catch(function (error) {
                console.error('Pickup point summary refresh error:', error);
            });
        }

        function removeWaitingStateRow(waitingStateId) {
            const row = document.getElementById(`waitingStateRow${waitingStateId}`);

            if (row) {
                row.remove();
            }
        }

        function formatDriverResponseText(driverResponse, actionType = null) {
            if (actionType === 'im_here') {
                return 'At pickup point';
            }

            switch (driverResponse) {
                case 'wait_5_minutes':
                    return 'Wait 5 minutes';
                case 'wait_10_minutes':
                    return 'Wait 10 minutes';
                case 'cannot_wait':
                    return 'Cannot wait';
                default:
                    return '—';
            }
        }

        function updateWaitingStateResponseUI(waitingStateId, driverResponse, isActive, actionType) {
            const responseCell = document.getElementById(`waitingStateResponseCell${waitingStateId}`);
            const actionsContainer = document.getElementById(`waitingStateActionsCell${waitingStateId}`);

            if (responseCell) {
                responseCell.textContent = formatDriverResponseText(driverResponse, actionType);
            }

            if (!actionsContainer) {
                return;
            }

            if (actionType === 'wait_request' && driverResponse) {
                const respondForm = actionsContainer.querySelector('.driverWaitingRespondForm');
                if (respondForm) {
                    respondForm.remove();
                }
                
            }
        }

        function setQrConfirmationText(element, value, fallback = '-') {
            if (!element) {
                return;
            }

            const normalizedValue = value === null || value === undefined || value === '' ? fallback : value;
            element.textContent = normalizedValue;
        }

        function showQrBoardingError(message, title = 'QR boarding failed', allowScannerRestart = true) {
            if (qrBoardingErrorTitle) {
                qrBoardingErrorTitle.textContent = title;
            }

            if (qrBoardingErrorMessage) {
                qrBoardingErrorMessage.textContent = message || 'The QR could not be validated.';
            }

            restartScannerAfterError = false;
            qrErrorAllowsScannerRestart = allowScannerRestart;
            if (qrScanAgainButton) {
                qrScanAgainButton.textContent = allowScannerRestart ? 'Scan Again' : 'Close';
            }

            if (qrBoardingErrorModal && window.bootstrap) {
                window.bootstrap.Modal.getOrCreateInstance(qrBoardingErrorModal).show();
            }
        }

        if (qrScanAgainButton && qrBoardingErrorModal) {
            qrScanAgainButton.addEventListener('click', function () {
                restartScannerAfterError = qrErrorAllowsScannerRestart;
            });

            qrBoardingErrorModal.addEventListener('hidden.bs.modal', function () {
                if (!restartScannerAfterError) {
                    return;
                }

                restartScannerAfterError = false;
                if (startQrScanner && !scannerRunning) {
                    startQrScanner.click();
                }
            });
        }

        function showQrBoardingConfirmation(confirmation, mode = 'confirmed') {
            if (!confirmation || !qrBoardingConfirmationModal) {
                return;
            }

            const tripLabel = confirmation.trip_id
                ? `#${confirmation.trip_id} - ${confirmation.trip_direction_label || 'Trip'}`
                : (confirmation.trip_direction_label || 'No active trip');
            const isReviewMode = mode === 'review';

            setQrConfirmationText(qrConfirmationEyebrow, isReviewMode ? 'QR Review' : 'Boarding Confirmed');
            setQrConfirmationText(
                document.getElementById('qrBoardingConfirmationTitle'),
                isReviewMode ? 'Confirm student identity' : 'QR verified'
            );
            setQrConfirmationText(qrConfirmationStudentName, confirmation.student_name);
            setQrConfirmationText(qrConfirmationStudentId, confirmation.student_id_number);
            setQrConfirmationText(qrConfirmationStatus, confirmation.boarding_status, isReviewMode ? 'Ready to board' : 'Boarded');
            setQrConfirmationText(qrConfirmationPickup, confirmation.pickup_point_name, 'Not linked');
            setQrConfirmationText(qrConfirmationBus, confirmation.bus_name);
            setQrConfirmationText(qrConfirmationRoute, confirmation.route_name);
            setQrConfirmationText(qrConfirmationTrip, tripLabel);
            setQrConfirmationText(qrConfirmationBoardedAt, confirmation.boarded_at);
            setQrConfirmationText(
                qrConfirmationRecord,
                isReviewMode
                    ? `${confirmation.scan_source || 'QR'} scan - not boarded yet`
                    : `Record #${confirmation.boarding_log_id || '-'} - ${confirmation.scan_source || 'QR'} scan`
            );

            if (qrConfirmBoardingButton) {
                qrConfirmBoardingButton.classList.toggle('d-none', !isReviewMode);
                qrConfirmBoardingButton.disabled = false;
                qrConfirmBoardingButton.textContent = 'Confirm Boarding';
            }
            if (qrConfirmationCancelButton) {
                qrConfirmationCancelButton.classList.toggle('d-none', !isReviewMode);
            }
            if (qrConfirmationDoneButton) {
                qrConfirmationDoneButton.classList.toggle('d-none', isReviewMode);
            }

            if (window.bootstrap && window.bootstrap.Modal) {
                window.bootstrap.Modal.getOrCreateInstance(qrBoardingConfirmationModal).show();
            }
        }

        function prependRecentBoardingLogRow(boardingLog) {
            const tableBody = document.getElementById('recentBoardingLogsTableBody');

            if (!tableBody || !boardingLog) {
                return;
            }

            const emptyRow = tableBody.querySelector('[data-empty-row="boarding-logs"]');
            if (emptyRow) {
                emptyRow.remove();
            }

            const newRow = document.createElement('tr');
            newRow.innerHTML = `
                <td data-label="ID">${boardingLog.id ?? '—'}</td>
                <td data-label="Student">${boardingLog.student_name ?? '—'}</td>
                <td data-label="Pickup Point">${boardingLog.pickup_point_name ?? '—'}</td>
                <td data-label="Boarded At">${boardingLog.boarded_at ?? '—'}</td>
                <td data-label="Status">${boardingLog.boarding_status ?? '—'}</td>
                <td data-label="Source">${boardingLog.scan_source_label ?? boardingLog.scan_source ?? '—'}</td>
            `;

            tableBody.prepend(newRow);

            while (tableBody.rows.length > 10) {
                tableBody.deleteRow(tableBody.rows.length - 1);
            }
        }

        function refreshDriverQrRelatedPanels() {
            return Promise.all([
                refreshPickupPointSummariesFromBackend(),
                refreshWaitingStateSnapshotFromBackend()
            ]).finally(function () {
                if (window.driverBusMarker) {
                    const currentPosition = window.driverBusMarker.getPosition();

                    if (currentPosition) {
                        refreshPickupPointInfoWindowsForDriver(
                            currentPosition.lat(),
                            currentPosition.lng()
                        );
                    }
                }
            });
        }

        function finalizeQrBoarding(token, scanSource) {
            if (!driverQrValidationForm || !token) {
                setScanStatus('No QR token is ready for confirmation.', 'warning');
                return Promise.resolve();
            }

            setScanStatus('Confirming QR boarding...', 'info');

            if (qrConfirmBoardingButton) {
                setButtonPending(qrConfirmBoardingButton, 'Confirming...');
            }

            return fetch(driverQrValidationForm.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': driverQrValidationForm.querySelector('input[name="_token"]').value,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    qr_token: token,
                    scan_source: scanSource || 'manual'
                })
            })
            .then(async function (response) {
                const payload = await response.json();

                if (!response.ok) {
                    throw new Error(payload.message || 'QR boarding confirmation failed.');
                }

                return payload;
            })
            .then(function (payload) {
                setScanStatus(payload.message || 'QR boarding confirmed successfully.', 'success');

                if (payload.data && payload.data.boarding_log) {
                    prependRecentBoardingLogRow(payload.data.boarding_log);
                    window.hideDriverDirectionCorrectionPanel?.();
                }

                if (payload.data && payload.data.boarding_confirmation) {
                    showQrBoardingConfirmation(payload.data.boarding_confirmation, 'confirmed');
                }

                if (payload.data && payload.data.closed_waiting_state_id) {
                    removeWaitingStateRow(payload.data.closed_waiting_state_id);
                }

                pendingQrBoarding = null;
                qrTokenInput.value = '';
                if (qrScanSourceInput) {
                    qrScanSourceInput.value = 'manual';
                }
                submittingQrValidation = false;

                if (html5QrCode && scannerRunning) {
                    stopScannerIfRunning().catch(function () {
                    });
                }

                return refreshDriverQrRelatedPanels();
            })
            .catch(function (error) {
                console.error('Driver QR confirmation AJAX error:', error);
                const message = error.message || 'QR boarding confirmation failed.';
                setScanStatus(message, 'danger');
                showQrBoardingError(message);
                submittingQrValidation = false;
                if (qrConfirmBoardingButton) {
                    restoreButton(qrConfirmBoardingButton);
                }
            });
        }

        function buildWaitingCountsTableRows(waitingCounts) {
            const tableBody = document.getElementById('waitingCountsByPickupPointTableBody');

            if (!tableBody) {
                return;
            }

            if (!Array.isArray(waitingCounts) || waitingCounts.length === 0) {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="4" class="text-muted">No pickup point waiting counts found.</td>
                    </tr>
                `;
                return;
            }

            tableBody.innerHTML = waitingCounts.map(function (item) {
                return `
                    <tr>
                        <td data-label="Pickup Point">${item.name ?? item.pickup_point_name ?? '—'}</td>
                        <td data-label="Active">${item.total_active_count ?? item.count ?? 0}</td>
                        <td data-label="Waiting">${item.wait_request_count ?? '—'}</td>
                        <td data-label="Here">${item.im_here_count ?? '—'}</td>
                    </tr>
                `;
            }).join('');
        }

        function renderWaitingStateActionBadge(actionType) {
            if (actionType === 'wait_request') {
                return '<span class="badge bg-warning">Wait Request</span>';
            }

            return '<span class="badge bg-success">I’m Here</span>';
        }

        function buildActiveWaitingStateRow(waitingState, driverBusId) {
            const hasExistingDriverResponse =
                waitingState.driver_response !== null &&
                waitingState.driver_response !== undefined &&
                waitingState.driver_response !== '';

            const canRespond =
                waitingState.action_type === 'wait_request' &&
                Number(waitingState.bus_id) === Number(driverBusId) &&
                !hasExistingDriverResponse;

            return `
                <tr id="waitingStateRow${waitingState.id}">
                    <td data-label="ID">${waitingState.id}</td>
                    <td data-label="Student">${waitingState.student_name ?? '—'}</td>
                    <td data-label="Action">${renderWaitingStateActionBadge(waitingState.action_type)}</td>
                    <td data-label="Pickup Point">${waitingState.pickup_point_name ?? '—'}</td>
                    <td data-label="Requested At">${waitingState.requested_at ?? '—'}</td>
                    <td data-label="Response" id="waitingStateResponseCell${waitingState.id}">
                        ${formatDriverResponseText(waitingState.driver_response, waitingState.action_type)}
                        ${waitingState.expires_at ? `<div class="small fw-semibold text-success driver-wait-countdown mt-1" data-expires-at="${waitingState.expires_at}" data-server-time="${waitingState.server_time}"></div>` : ''}
                    </td>
                    <td>
                        <div class="d-flex flex-column gap-2" id="waitingStateActionsCell${waitingState.id}">
                            ${
                                canRespond
                                    ? `
                                        <form action="/driver/waiting-states/${waitingState.id}/respond" method="POST" class="d-flex flex-column gap-2 driverWaitingRespondForm" data-waiting-state-id="${waitingState.id}">
                                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                            <select name="driver_response" class="form-select" required>
                                                <option value="">Select Response</option>
                                                <option value="wait_5_minutes">Wait 5 minutes</option>
                                                <option value="wait_10_minutes">Wait 10 minutes</option>
                                                <option value="cannot_wait">Cannot wait</option>
                                            </select>
                                            <button type="submit" class="btn btn-primary w-100">
                                                Submit Response
                                            </button>
                                        </form>
                                    `
                                    : ''
                            }
                            ${waitingState.action_type === 'wait_request' ? `<button type="button" class="btn btn-outline-primary w-100 driverWaitMessagesButton" data-waiting-state-id="${waitingState.id}">Messages${Number(waitingState.unread_message_count || 0) > 0 ? ` (${waitingState.unread_message_count} unread)` : ''}</button>` : ''}
                            </div>
                        </td>
                    </tr>
                `;
            }

        function buildActiveWaitingStatesTableRows(waitingStates, driverBusId) {
            const tableBody = document.getElementById('activeWaitingStatesTableBody');

            if (!tableBody) {
                return;
            }

            if (!Array.isArray(waitingStates) || waitingStates.length === 0) {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="7" class="text-muted">No active waiting states for your Company right now.</td>
                    </tr>
                `;
                return;
            }

            tableBody.innerHTML = waitingStates.map(function (waitingState) {
                return buildActiveWaitingStateRow(waitingState, driverBusId);
            }).join('');

            bindDriverWaitingStateAjaxForms();
            bindDriverWaitMessageButtons();
            refreshDriverWaitCountdowns();
        }

        function refreshWaitingStateSnapshotFromBackend() {
            if (!waitingStateSnapshotUrl) {
                return Promise.resolve();
            }

            return fetch(waitingStateSnapshotUrl, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(async function (response) {
                const payload = await response.json();

                if (!response.ok) {
                    throw new Error(payload.message || 'Failed to refresh waiting state snapshot.');
                }

                return payload;
            })
            .then(function (payload) {
                const snapshot = payload.data ?? {};
                
                const boardingCountBadge = document.getElementById('activeTripBoardingCountBadge');
                if (boardingCountBadge && snapshot.active_trip_boarding_count !== undefined) {
                    boardingCountBadge.textContent = `Students onboard: ${snapshot.active_trip_boarding_count}`;
                }

                const waitingStates = snapshot.active_waiting_states ?? [];
                if ((snapshot.active_trip_boarding_count ?? 0) > 0 || waitingStates.length > 0) {
                    window.hideDriverDirectionCorrectionPanel?.();
                }
                const newCount = waitingStates.length;
                const stickyBanner = document.getElementById('driverStickyWaitingBanner');
                const stickyText = document.getElementById('stickyWaitingCountText');
                const waitingPanels = document.getElementById('driverWaitingPanels');
                const waitingPanel = document.getElementById('driverWaitingPanel');
                const waitingCountsColumn = document.getElementById('driverWaitingCountsColumn');
                const waitingStatesColumn = document.getElementById('driverWaitingStatesColumn');
                const countBadge = document.getElementById('waitingStatesTableCountBadge');

                // Driver Safety Logic: Transition from 0 to > 0
                if (lastWaitingCount === 0 && newCount > 0) {
                    if (window.showAppNotification) {
                        window.showAppNotification('New Wait Request', 'A student is requesting to wait.', 'warning');
                    }
                }

                // Update Sticky Banner
                if (stickyBanner) {
                    if (newCount > 0) {
                        stickyBanner.classList.remove('d-none');
                        if (stickyText) {
                            stickyText.textContent = `${newCount} pending waiting request${newCount > 1 ? 's' : ''}`;
                        }
                    } else {
                        stickyBanner.classList.add('d-none');
                    }
                }

                // Update UI state
                const emptyState = document.getElementById('driverWaitingEmptyState');
                const tableWrapper = document.getElementById('driverWaitingTableWrapper');

                if (newCount > 0) {
                    if (waitingPanels) waitingPanels.classList.remove('d-none');
                    if (waitingCountsColumn) waitingCountsColumn.classList.remove('d-none');
                    if (waitingStatesColumn) {
                        waitingStatesColumn.classList.remove('col-12');
                        waitingStatesColumn.classList.add('col-lg-8');
                    }
                    if (emptyState) emptyState.classList.add('d-none');
                    if (tableWrapper) tableWrapper.classList.remove('d-none');
                    if (countBadge) countBadge.classList.replace('bg-success', 'bg-primary');
                } else {
                    if (waitingPanels) waitingPanels.classList.remove('d-none');
                    if (waitingCountsColumn) waitingCountsColumn.classList.add('d-none');
                    if (waitingStatesColumn) {
                        waitingStatesColumn.classList.remove('col-lg-8');
                        waitingStatesColumn.classList.add('col-12');
                    }
                    if (emptyState) emptyState.classList.remove('d-none');
                    if (tableWrapper) tableWrapper.classList.add('d-none');
                    if (countBadge) countBadge.classList.replace('bg-primary', 'bg-success');
                }

                if (countBadge) {
                    countBadge.textContent = newCount;
                }

                lastWaitingCount = newCount;

                updateDriverSummaryCounts(
                    snapshot.active_trip_boarding_count,
                    waitingStates
                );
                buildActiveWaitingStatesTableRows(
                    waitingStates,
                    snapshot.driver_bus_id ?? null
                );
            })
            .catch(function (error) {
                console.error('Waiting state snapshot refresh error:', error);
            });
        }

        function refreshDriverWaitCountdowns() {
            document.querySelectorAll('.driver-wait-countdown').forEach(function (element) {
                const expiresAt = Date.parse(element.dataset.expiresAt || '');
                const serverTime = Date.parse(element.dataset.serverTime || '');
                if (!Number.isFinite(expiresAt) || !Number.isFinite(serverTime)) return;
                if (!element.dataset.clientDeadlineMs) {
                    element.dataset.clientDeadlineMs = String(Date.now() + Math.max(0, expiresAt - serverTime));
                }
                const remaining = Math.max(0, Math.ceil((Number(element.dataset.clientDeadlineMs) - Date.now()) / 1000));
                element.textContent = remaining > 0
                    ? `Time remaining: ${Math.floor(remaining / 60)}:${String(remaining % 60).padStart(2, '0')}`
                    : 'Wait time ended';
            });
        }

        const driverWaitMessagesModalElement = document.getElementById('driverWaitMessagesModal');
        const driverWaitMessagesState = document.getElementById('driverWaitMessagesState');
        const driverWaitMessageHistory = document.getElementById('driverWaitMessageHistory');
        const driverWaitMessageForm = document.getElementById('driverWaitMessageForm');
        const driverWaitMessageInput = document.getElementById('driverWaitMessageInput');
        const driverWaitMessageFeedback = document.getElementById('driverWaitMessageFeedback');

        async function loadDriverWaitMessages() {
            if (!activeDriverConversationRequestId) return;
            try {
                const response = await fetch(`/driver/waiting-states/${activeDriverConversationRequestId}/messages`, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.message || 'Unable to load messages.');
                driverWaitMessageHistory.innerHTML = '';
                if (!payload.messages.length) {
                    const empty = document.createElement('p');
                    empty.className = 'text-muted mb-0';
                    empty.textContent = 'No messages yet.';
                    driverWaitMessageHistory.appendChild(empty);
                } else {
                    payload.messages.forEach(function (item) {
                        const row = document.createElement('div');
                        row.className = `mb-2 ${item.is_mine ? 'text-end' : ''}`;
                        const bubble = document.createElement('span');
                        bubble.className = `d-inline-block rounded px-3 py-2 ${item.is_mine ? 'bg-primary text-white' : 'bg-white border'}`;
                        bubble.textContent = item.message;
                        row.appendChild(bubble);
                        driverWaitMessageHistory.appendChild(row);
                    });
                }
                const writable = payload.request?.is_writable === true;
                driverWaitMessagesState.textContent = writable ? 'Open' : 'Read-only history';
                driverWaitMessageInput.disabled = !writable;
                driverWaitMessageForm.querySelector('button').disabled = !writable;
            } catch (error) {
                driverWaitMessagesState.textContent = 'Unable to load. Retrying...';
            }
        }

        function bindDriverWaitMessageButtons() {
            document.querySelectorAll('.driverWaitMessagesButton').forEach(function (button) {
                if (button.dataset.bound === 'true') return;
                button.dataset.bound = 'true';
                button.addEventListener('click', function () {
                    activeDriverConversationRequestId = button.dataset.waitingStateId;
                    bootstrap.Modal.getOrCreateInstance(driverWaitMessagesModalElement).show();
                    loadDriverWaitMessages();
                    if (driverConversationPollTimerId) clearInterval(driverConversationPollTimerId);
                    driverConversationPollTimerId = setInterval(loadDriverWaitMessages, 8000);
                });
            });
        }

        driverWaitMessagesModalElement?.addEventListener('hidden.bs.modal', function () {
            activeDriverConversationRequestId = null;
            if (driverConversationPollTimerId) clearInterval(driverConversationPollTimerId);
            driverConversationPollTimerId = null;
        });

        driverWaitMessageForm?.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (!activeDriverConversationRequestId || !driverWaitMessageInput.value.trim()) return;
            const button = driverWaitMessageForm.querySelector('button');
            button.disabled = true;
            try {
                const response = await fetch(`/driver/waiting-states/${activeDriverConversationRequestId}/messages`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': driverWaitMessageForm.querySelector('[name="_token"]').value },
                    body: JSON.stringify({ message: driverWaitMessageInput.value.trim() }),
                });
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.message || 'Unable to send message.');
                driverWaitMessageInput.value = '';
                driverWaitMessageFeedback.textContent = 'Message sent.';
                driverWaitMessageFeedback.className = 'small mt-2 text-success';
                await loadDriverWaitMessages();
            } catch (error) {
                driverWaitMessageFeedback.textContent = error.message || 'Unable to send message. Please retry.';
                driverWaitMessageFeedback.className = 'small mt-2 text-danger';
            } finally {
                button.disabled = false;
            }
        });


        function bindDriverWaitingStateAjaxForms() {
            document.querySelectorAll('.driverWaitingRespondForm').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();

                    const waitingStateId = form.dataset.waitingStateId;
                    const submitButton = form.querySelector('button[type="submit"]');
                    const selectInput = form.querySelector('select[name="driver_response"]');

                    if (!selectInput || !selectInput.value) {
                        setDriverWaitingActionStatus('Please select a driver response first.', 'warning');
                        return;
                    }

                    if (submitButton) {
                        setButtonPending(submitButton, 'Submitting...');
                    }

                    fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            driver_response: selectInput.value
                        })
                    })
                    .then(async function (response) {
                        const payload = await response.json();

                        if (!response.ok) {
                            throw new Error(payload.message || 'Driver response submission failed.');
                        }

                        return payload;
                    })
                    .then(function (payload) {
                        setDriverWaitingActionStatus(payload.message || 'Driver response submitted successfully.', 'success');

                        if (payload.data && payload.data.waiting_state_id) {
                            if (payload.data.is_active === false) {
                                removeWaitingStateRow(payload.data.waiting_state_id);
                            } else {
                                updateWaitingStateResponseUI(
                                    payload.data.waiting_state_id,
                                    payload.data.driver_response,
                                    payload.data.is_active,
                                    payload.data.action_type
                                );
                            }
                        }

                        return Promise.all([
                            refreshPickupPointSummariesFromBackend(),
                            refreshWaitingStateSnapshotFromBackend()
                        ]).finally(function () {
                            if (window.driverBusMarker) {
                                const currentPosition = window.driverBusMarker.getPosition();

                                if (currentPosition) {
                                    refreshPickupPointInfoWindowsForDriver(
                                        currentPosition.lat(),
                                        currentPosition.lng()
                                    );
                                }
                            }
                        });
                    })
                    .catch(function (error) {
                        console.error('Driver waiting response AJAX error:', error);
                        setDriverWaitingActionStatus(error.message || 'Driver response submission failed.', 'danger');
                    })
                    .finally(function () {
                        if (submitButton) {
                            restoreButton(submitButton);
                        }
                    });
                });
            });

        }

        function bindDriverQrValidationAjaxForm() {
            if (!driverQrValidationForm) {
                return;
            }

            driverQrValidationForm.addEventListener('submit', function (event) {
                event.preventDefault();

                if (!qrTokenInput.value.trim()) {
                    setScanStatus('QR token is empty. Scan or paste a token first.', 'warning');
                    submittingQrValidation = false;
                    return false;
                }

                const scannedToken = qrTokenInput.value.trim();
                const scanSource = qrScanSourceInput ? qrScanSourceInput.value : 'manual';

                if (scanSource === 'qr') {
                    setScanStatus('QR scanned. Boarding student securely...', 'info');
                    finalizeQrBoarding(scannedToken, scanSource);
                    return false;
                }

                setScanStatus('Checking manual QR token before boarding...', 'info');

                const submitButton = driverQrValidationForm.querySelector('button[type="submit"]');

                if (submitButton) {
                    setButtonPending(submitButton, 'Checking...');
                }

                const previewRequestController = new AbortController();
                const previewRequestTimeout = window.setTimeout(function () {
                    previewRequestController.abort();
                }, 15000);

                fetch(driverQrPreviewUrl, {
                    method: 'POST',
                    signal: previewRequestController.signal,
                    headers: {
                        'X-CSRF-TOKEN': driverQrValidationForm.querySelector('input[name="_token"]').value,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        qr_token: scannedToken,
                        scan_source: scanSource
                    })
                })
                .then(async function (response) {
                    const payload = await response.json();

                    if (!response.ok) {
                        throw new Error(payload.message || 'QR validation failed.');
                    }

                    return payload;
                })
                .then(function (payload) {
                    setScanStatus(payload.message || 'QR token verified. Confirm boarding to continue.', 'success');

                    pendingQrBoarding = {
                        token: scannedToken,
                        scanSource: scanSource
                    };

                    if (payload.data && payload.data.boarding_preview) {
                        showQrBoardingConfirmation(payload.data.boarding_preview, 'review');
                    }

                    return null;
                })
                .catch(function (error) {
                    console.error('Driver QR preview AJAX error:', error);
                    const message = error.name === 'AbortError'
                        ? 'QR validation took too long. Check your connection, then try again.'
                        : (error.message || 'QR validation failed.');

                    setScanStatus(message, 'danger');
                    showQrBoardingError(message);
                    submittingQrValidation = false;
                })
                .finally(function () {
                    window.clearTimeout(previewRequestTimeout);

                    if (submitButton) {
                        restoreButton(submitButton);
                    }
                });
            });
        }

        function bindQrBoardingConfirmationActions() {
            if (qrConfirmBoardingButton) {
                qrConfirmBoardingButton.addEventListener('click', function () {
                    if (!pendingQrBoarding) {
                        setScanStatus('No QR preview is ready for confirmation.', 'warning');
                        return;
                    }

                    finalizeQrBoarding(pendingQrBoarding.token, pendingQrBoarding.scanSource);
                });
            }

            if (qrBoardingConfirmationModal) {
                qrBoardingConfirmationModal.addEventListener('hidden.bs.modal', function () {
                    if (pendingQrBoarding) {
                        pendingQrBoarding = null;
                        submittingQrValidation = false;
                        setScanStatus('QR preview closed. Scan again or paste a token when ready.', 'secondary');
                    }
                });
            }

            if (qrConfirmationDoneButton) {
                qrConfirmationDoneButton.addEventListener('click', function () {
                    pendingQrBoarding = null;
                    submittingQrValidation = false;

                    if (qrTokenInput) {
                        qrTokenInput.value = '';
                    }

                    if (qrScanSourceInput) {
                        qrScanSourceInput.value = 'manual';
                    }

                    setScanStatus('Ready for the next QR scan.', 'info');

                    if (startQrScanner && !scannerRunning) {
                        startQrScanner.click();
                    }
                });
            }
        }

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
                        reject(new Error('Google Maps failed to initialize.'));
                    }
                };

                script.onerror = function () {
                    reject(new Error('Failed to load Google Maps.'));
                };

                document.head.appendChild(script);
            });
        }

        function sendDriverLocationUpdate() {
            if (!driverLocationForm || driverLocationUpdateInFlight) {
                return;
            }

            if (!navigator.geolocation) {
                setDriverLocationStatus('Geolocation is not supported by your browser.', 'danger');
                return;
            }

            driverLocationUpdateInFlight = true;

            const submitButton = sendCurrentLocationButton;
            const speedInput = document.getElementById('speed_kmh');

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    const latitude = position.coords.latitude;
                    const longitude = position.coords.longitude;
                    const locationAccuracyMeters = Number.isFinite(Number(position.coords.accuracy))
                        ? Number(Number(position.coords.accuracy).toFixed(2))
                        : null;
                    const currentSample = {
                        latitude: latitude,
                        longitude: longitude,
                        timestamp: position.timestamp ?? Date.now(),
                    };

                    const manualSpeedValue = speedInput ? speedInput.value.trim() : '';
                    const automaticSpeedKmh = getAutomaticSpeedKmh(position, currentSample);
                    const speedKmh = manualSpeedValue !== '' ? Number(manualSpeedValue) : automaticSpeedKmh;

                    document.getElementById('driverLatitude').value = latitude;
                    document.getElementById('driverLongitude').value = longitude;

                    if (submitButton) {
                        submitButton.disabled = true;
                        submitButton.textContent = 'Sending...';
                    }

                    setDriverLocationStatus('Sending driver live location update...', 'info');

                    fetch(driverLocationForm.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': driverLocationForm.querySelector('input[name="_token"]').value,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            latitude: latitude,
                            longitude: longitude,
                            speed_kmh: speedKmh,
                            location_accuracy_meters: locationAccuracyMeters
                        })
                    })
                    .then(async function (response) {
                        const payload = await response.json();

                        if (!response.ok) {
                            throw new Error(payload.message || 'Location update failed.');
                        }

                        return payload;
                    })
                    .then(function (payload) {
                        if (appDebug) {
                            console.log('Driver location updated:', payload);
                        }

                        lastSentLocationSample = currentSample;
                        lastSuccessfulLocationUpdateAt = Date.now();

                        if (driverGpsAccuracyValue) {
                            driverGpsAccuracyValue.textContent = locationAccuracyMeters === null
                                ? 'Unavailable'
                                : `${locationAccuracyMeters.toFixed(2)} m`;
                        }
                        if (driverLastSuccessfulUpdateValue) {
                            driverLastSuccessfulUpdateValue.textContent = formatDriverSuccessTime(lastSuccessfulLocationUpdateAt);
                        }

                        updateDriverBusMarkerPosition(latitude, longitude, speedKmh, currentSample.timestamp);

                        const nextMapPosition = {
                            lat: latitude,
                            lng: longitude
                        };

                        if (shouldPanDriverMapToBusPosition(nextMapPosition)) {
                            window.driverMapInstance.panTo(nextMapPosition);
                        }

                        updateDriverMapStats(window.driverGoogleMaps, latitude, longitude, speedKmh);

                        return refreshPickupPointSummariesFromBackend()
                            .finally(function () {
                                refreshPickupPointInfoWindowsForDriver(latitude, longitude);
                                updateDriverMapStats(window.driverGoogleMaps, latitude, longitude, speedKmh);
                                handleDriverMovementReminder(latitude, longitude);
                                checkReturnDestinationReminder(latitude, longitude, locationAccuracyMeters);
                                setDriverLocationStatus(payload.message || 'Driver live location updated successfully.', 'success');
                            });
                    })
                    .catch(function (error) {
                        console.error('Driver location update error:', error);
                        setDriverLocationStatus(error.message || 'Location update failed.', 'danger');
                    })
                    .finally(function () {
                        driverLocationUpdateInFlight = false;

                        if (submitButton) {
                            submitButton.disabled = false;
                            submitButton.textContent = 'Send Current Location';
                        }
                    });
                },
                function () {
                    driverLocationUpdateInFlight = false;
                    setDriverLocationStatus('Location access is required for this action.', 'danger');
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
        }

        function getAutomaticSpeedKmh(position, currentSample) {
            if (position.coords && position.coords.speed !== null && position.coords.speed !== undefined) {
                const convertedSpeed = Number((position.coords.speed * 3.6).toFixed(2));

                return Number.isFinite(convertedSpeed) && convertedSpeed >= 0
                    ? convertedSpeed
                    : null;
            }

            if (!lastSentLocationSample) {
                return null;
            }

            const elapsedMs = currentSample.timestamp - lastSentLocationSample.timestamp;

            if (elapsedMs <= 0) {
                return null;
            }

            const distanceMeters = calculateDistanceMeters(
                lastSentLocationSample.latitude,
                lastSentLocationSample.longitude,
                currentSample.latitude,
                currentSample.longitude
            );

            const speedKmh = (distanceMeters / elapsedMs) * 3600;

            if (!Number.isFinite(speedKmh) || speedKmh < 0) {
                return null;
            }

            return Number(speedKmh.toFixed(2));
        }

        function calculateDistanceMeters(lat1, lon1, lat2, lon2) {
            const earthRadius = 6371000;
            const latFrom = toRadians(lat1);
            const lonFrom = toRadians(lon1);
            const latTo = toRadians(lat2);
            const lonTo = toRadians(lon2);
            const latDelta = latTo - latFrom;
            const lonDelta = lonTo - lonFrom;

            const angle = 2 * Math.asin(Math.sqrt(
                Math.pow(Math.sin(latDelta / 2), 2) +
                Math.cos(latFrom) * Math.cos(latTo) * Math.pow(Math.sin(lonDelta / 2), 2)
            ));

            return earthRadius * angle;
        }

        function toRadians(value) {
            return value * (Math.PI / 180);
        }

        if (driverLocationForm) {
            driverLocationForm.addEventListener('submit', function (event) {
                event.preventDefault();
                sendDriverLocationUpdate();
            });
        }

        if (driverStartTripForm) {
            updateDriverStartTripButtonState();

            driverStartTripForm.addEventListener('submit', function (event) {
                if (driverStartTripSubmitting) {
                    event.preventDefault();
                    return;
                }

                if (driverLocationPermissionGranted) {
                    driverStartTripSubmitting = true;
                    setButtonPending(driverStartTripButton, 'Starting...');
                    return;
                }

                event.preventDefault();
                driverStartTripSubmitting = true;
                setButtonPending(driverStartTripButton, 'Checking location...');

                if (!navigator.geolocation) {
                    driverStartTripSubmitting = false;
                    restoreButton(driverStartTripButton);
                    updateDriverStartTripButtonState();
                    setDriverStartTripPermissionStatus(
                        'Geolocation is not supported by this browser. You cannot start a trip without location access.',
                        'text-danger'
                    );
                    return;
                }

                navigator.geolocation.getCurrentPosition(
                    function () {
                        driverLocationPermissionGranted = true;
                        driverLocationPermissionBlocked = false;
                        updateDriverStartTripButtonState();
                        setButtonPending(driverStartTripButton, 'Starting...');
                        setDriverLocationPermissionStatus(
                            'Location permission granted. Tracking is ready but will only send when trip flow requires it.',
                            'text-success'
                        );

                        driverStartTripForm.submit();
                    },
                    function () {
                        driverLocationPermissionGranted = false;
                        driverStartTripSubmitting = false;
                        restoreButton(driverStartTripButton);
                        updateDriverStartTripButtonState();
                        setDriverStartTripPermissionStatus(
                            'Location permission is still blocked. Please allow location access before starting a trip.',
                            'text-danger'
                        );
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 0
                    }
                );
            });
        }

        if (startAutoSendButton && stopAutoSendButton) {
            startAutoSendButton.addEventListener('click', function () {
                if (driverAutoSendIntervalId !== null) {
                    setDriverLocationStatus('Auto-send is already running.', 'info');
                    return;
                }

                startDriverAutoSend();
            });

            stopAutoSendButton.addEventListener('click', function () {
                stopDriverAutoSend();
            });
        }

        if (
            qrTokenInput &&
            qrScanStatus &&
            startQrScanner &&
            stopQrScanner &&
            driverQrValidationForm
        ) {
            startQrScanner.addEventListener('click', async function () {
                if (scannerRunning) {
                    setScanStatus('QR scanner is already running.', 'info');
                    return;
                }

                if (scannerStartPending) {
                    return;
                }

                try {
                    scannerStartPending = true;
                    startQrScanner.disabled = true;
                    startQrScanner.textContent = 'Requesting Camera...';
                    setScanStatus('Waiting for camera permission...', 'info');

                    if (!window.isSecureContext) {
                        const error = new Error('Camera access requires a secure browser context.');
                        error.name = 'SecurityError';
                        throw error;
                    }

                    if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
                        const error = new Error('Camera access is not supported by this browser.');
                        error.name = 'UnsupportedError';
                        throw error;
                    }

                    html5QrCode = new Html5Qrcode('qr-reader');

                    await html5QrCode.start(
                        { facingMode: 'environment' },
                        {
                            fps: 10,
                            qrbox: function (viewfinderWidth, viewfinderHeight) {
                                const shortestSide = Math.min(viewfinderWidth, viewfinderHeight);
                                const scanSize = Math.max(180, Math.min(260, Math.floor(shortestSide * 0.72)));
                                return { width: scanSize, height: scanSize };
                            },
                            aspectRatio: 1
                        },
                        async function (decodedText) {
                            handleScannedToken(decodedText, 'qr');
                            await stopScannerIfRunning();
                        },
                        function () {
                        }
                    );

                    scannerRunning = true;
                    setScanStatus('Camera scanner started. Point the camera at the student QR code.', 'info');
                } catch (error) {
                    console.error('[QR] Camera start failed:', error);
                    const message = cameraStartFailureMessage(error);
                    setScanStatus(message, 'danger');
                    showQrBoardingError(message, 'Camera unavailable', false);
                } finally {
                    scannerStartPending = false;
                    startQrScanner.disabled = false;
                    startQrScanner.textContent = 'Start Scanner';
                }
            });

            stopQrScanner.addEventListener('click', async function () {
                try {
                    await stopScannerIfRunning();
                    setScanStatus('QR scanner stopped.', 'secondary');
                } catch (error) {
                    console.error('[QR] Camera stop failed:', error);
                    setScanStatus('Unable to stop scanner cleanly.', 'danger');
                }
            });

            qrTokenInput.addEventListener('input', function () {
                if (qrScanSourceInput) {
                    qrScanSourceInput.value = 'manual';
                }
            });

            if (qrImageFile) {
                qrImageFile.addEventListener('change', async function (event) {
                    const file = event.target.files[0];

                    if (!file) {
                        return;
                    }

                    try {
                        if (!html5QrCode) {
                            html5QrCode = new Html5Qrcode('qr-reader');
                        }

                        const decodedText = await html5QrCode.scanFile(file, true);
                        handleScannedToken(decodedText, 'manual');
                    } catch (error) {
                        setScanStatus('Unable to read QR from the selected image file.', 'danger');
                    }
                });
            }
        }

        if (driverRequestNotificationPermission) {
            refreshDriverNotificationPermissionStatus();
            window.addEventListener('app-notification-readiness-changed', refreshDriverNotificationPermissionStatus);

            driverRequestNotificationPermission.addEventListener('click', function () {
                setDriverNotificationPermissionStatus('Requesting notification permission...', 'text-muted');

                if (typeof window.requestAppNotificationPermission === 'function') {
                    window.requestAppNotificationPermission()
                        .then(function () {
                            refreshDriverNotificationPermissionStatus();
                        })
                        .catch(function () {
                            setDriverNotificationPermissionStatus(
                                'Unable to request notifications. Close phone overlays, then try again.',
                                'text-danger'
                            );
                        });

                    return;
                }

                if ('Notification' in window) {
                    Notification.requestPermission()
                        .then(function () {
                            refreshDriverNotificationPermissionStatus();
                        })
                        .catch(function () {
                            setDriverNotificationPermissionStatus(
                                'Unable to request notifications. Close phone overlays, then try again.',
                                'text-danger'
                            );
                        });
                } else {
                    refreshDriverNotificationPermissionStatus();
                }
            });
        }

        window.addEventListener('app-notification-permission-ready', refreshDriverNotificationPermissionStatus);
        window.addEventListener('focus', recheckDriverNotificationReadiness);
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') {
                recheckDriverNotificationReadiness();
            }
        });

        if (driverRequestLocationPermission) {
            driverRequestLocationPermission.addEventListener('click', function () {
                if (!navigator.geolocation) {
                    driverLocationPermissionGranted = false;
                    setDriverLocationPermissionStatus('Geolocation is not supported by this browser.', 'text-danger');
                    updateDriverStartTripButtonState();
                    return;
                }

                setDriverLocationSetupStatus('Requesting location permission...', 'text-muted');

                navigator.geolocation.getCurrentPosition(
                    function () {
                        driverLocationPermissionGranted = true;
                        setDriverLocationPermissionStatus(
                            'Location permission granted. Tracking is ready but will only send when trip flow requires it.',
                            'text-success'
                        );
                        updateDriverStartTripButtonState();

                        if (!hasActiveTrip) {
                            startPassiveMovementWatcher();
                        }
                    },
                    function (error) {
                        driverLocationPermissionGranted = false;
                        driverLocationPermissionBlocked = error?.code === 1;
                        setDriverLocationPermissionStatus(
                            driverLocationPermissionBlocked
                                ? 'Location is blocked. Enable it in browser site settings, then try again.'
                                : 'Location could not be confirmed. Check that phone location is on, close overlays, then try again.',
                            driverLocationPermissionBlocked ? 'text-danger' : 'text-warning'
                        );
                        setDriverLocationSetupStatus(
                            driverLocationPermissionBlocked
                                ? 'Location is blocked in this browser site settings.'
                                : 'Location readiness could not be confirmed yet.',
                            driverLocationPermissionBlocked ? 'text-danger' : 'text-warning'
                        );
                        updateDriverStartTripButtonState();
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 0
                    }
                );
            });
        }

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function () {
                    driverLocationPermissionGranted = true;
                    driverLocationPermissionBlocked = false;
                    setDriverLocationPermissionStatus(
                        'Location permission granted. Tracking is ready but will only send when trip flow requires it.',
                        'text-success'
                    );
                    updateDriverStartTripButtonState();

                    if (!hasActiveTrip) {
                        startPassiveMovementWatcher();
                    }
                },
                function (error) {
                    driverLocationPermissionGranted = false;
                    driverLocationPermissionBlocked = error?.code === 1;
                    setDriverLocationPermissionStatus(
                        driverLocationPermissionBlocked
                            ? 'Location is blocked in browser site settings. Tracking cannot run until it is allowed.'
                            : 'Location readiness could not be confirmed yet. Check that phone location is on, then try again.',
                        driverLocationPermissionBlocked ? 'text-danger' : 'text-warning'
                    );
                    updateDriverStartTripButtonState();
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
        } else {
            driverLocationPermissionGranted = false;
            setDriverLocationPermissionStatus(
                'Geolocation is not supported by this browser.',
                'text-danger'
            );
            updateDriverStartTripButtonState();
        }

        bindDriverWaitingStateAjaxForms();
        bindDriverWaitMessageButtons();
        refreshDriverWaitCountdowns();
        setInterval(refreshDriverWaitCountdowns, 1000);
        bindDriverQrValidationAjaxForm();
        bindQrBoardingConfirmationActions();

        refreshWaitingStateSnapshotFromBackend();

        window.setInterval(function () {
            refreshWaitingStateSnapshotFromBackend();
            refreshPickupPointSummariesFromBackend().finally(function () {
                if (window.driverBusMarker) {
                    const currentPos = window.driverBusMarker.getPosition();
                    if (currentPos) {
                        refreshPickupPointInfoWindowsForDriver(currentPos.lat(), currentPos.lng());
                    }
                }
            });
        }, 10000);

        if (hasActiveTrip) {
            stopPassiveMovementWatcher();

            window.setTimeout(function () {
                startDriverAutoSend();
            }, 1000);
        }

        document.addEventListener('visibilitychange', function () {
            if (!hasActiveTrip) {
                return;
            }

            if (document.hidden) {
                setDriverLocationStatus(
                    'This browser may pause location updates while the tab is hidden or the phone is locked. Use the Android app for continuous trip tracking.',
                    'warning'
                );
                return;
            }

            startDriverAutoSend();
            sendDriverLocationUpdate();
            setDriverLocationStatus('Driver dashboard is active again. Live location tracking resumed.', 'success');
        });

        if (driverMapContainer) {
            const googleMapsApiKey = @json(config('services.google_maps.api_key'));
            const pickupPointsForMap = @json($pickupPointsForMap);
            const routeEncodedPolyline = @json($operationalRoute?->route_polyline ?? null);
            const assignedBusName = @json($operationalBus?->bus_name ?? 'Assigned Bus');

            loadGoogleMapsApi(googleMapsApiKey)
                .then(function (googleMaps) {
                    window.driverGoogleMaps = googleMaps;

                    window.driverMapInstance = new googleMaps.Map(driverMapContainer, {
                        center: { lat: 15.0, lng: 120.0 },
                        zoom: 14,
                        mapTypeControl: false,
                        streetViewControl: false,
                        fullscreenControl: true,
                    });

                    window.driverMapUserMoved = false;
                    window.driverMapInstance.addListener('dragstart', function () {
                        window.driverMapUserMoved = true;
                    });

                    const map = window.driverMapInstance;
                    const bounds = new googleMaps.LatLngBounds();
                    let hasAnyMapPoint = false;

                    window.driverPickupPointEntries = [];
                    window.driverActivePickupPointId = null;
                    window.driverSuppressedPickupPointId = null;

                    if (
                        routeStartLat !== null &&
                        routeStartLng !== null &&
                        routeEndLat !== null &&
                        routeEndLng !== null
                    ) {
                        const startPos = { lat: Number(routeStartLat), lng: Number(routeStartLng) };
                        const endPos = { lat: Number(routeEndLat), lng: Number(routeEndLng) };

                        window.driverRouteStartMarker = new googleMaps.Marker({
                            position: startPos,
                            map: map,
                            title: 'Route Start',
                            label: { text: 'S', color: 'white', fontWeight: 'bold' },
                            icon: {
                                path: googleMaps.SymbolPath.CIRCLE,
                                fillColor: '#0d6efd',
                                fillOpacity: 1,
                                strokeWeight: 1,
                                strokeColor: '#ffffff',
                                scale: 14
                            },
                            zIndex: 1
                        });

                        window.driverRouteEndMarker = new googleMaps.Marker({
                            position: endPos,
                            map: map,
                            title: 'Route End',
                            label: { text: 'E', color: 'white', fontWeight: 'bold' },
                            icon: {
                                path: googleMaps.SymbolPath.CIRCLE,
                                fillColor: '#dc3545',
                                fillOpacity: 1,
                                strokeWeight: 1,
                                strokeColor: '#ffffff',
                                scale: 14
                            },
                            zIndex: 1
                        });

                        const routePath =
                            typeof routeEncodedPolyline === 'string' &&
                            routeEncodedPolyline.trim() !== '' &&
                            googleMaps.geometry &&
                            googleMaps.geometry.encoding
                                ? googleMaps.geometry.encoding.decodePath(routeEncodedPolyline)
                                : [startPos, endPos];

                        window.driverRoutePolyline = new googleMaps.Polyline({
                            path: routePath,
                            geodesic: true,
                            strokeColor: '#0d6efd',
                            strokeOpacity: 0.8,
                            strokeWeight: 4,
                            map: map
                        });

                        routePath.forEach(function (point) {
                            bounds.extend(point);
                        });
                        hasAnyMapPoint = true;
                    }

                    pickupPointsForMap.forEach(function (pickupPoint) {
                        if (pickupPoint.latitude === null || pickupPoint.longitude === null) {
                            return;
                        }

                        const position = {
                            lat: Number(pickupPoint.latitude),
                            lng: Number(pickupPoint.longitude)
                        };

                        const pickupPointMarker = new googleMaps.Marker({
                            position: position,
                            map: map,
                            title: pickupPoint.name,
                            zIndex: 1
                        });

                        const pickupPointCircle = new googleMaps.Circle({
                            strokeColor: '#198754',
                            strokeOpacity: 0.8,
                            strokeWeight: 1,
                            fillColor: '#198754',
                            fillOpacity: 0.10,
                            map: map,
                            center: position,
                            radius: Number(pickupPoint.radius_meters ?? 0),
                        });

                        const pickupPointInfoWindow = new googleMaps.InfoWindow({
                            content: buildPickupPointInfoWindowContent(pickupPoint)
                        });

                        pickupPointMarker.addListener('click', function () {
                            window.driverSuppressedPickupPointId = null;
                            window.driverActivePickupPointId = pickupPoint.id;
                            pickupPointInfoWindow.open(map, pickupPointMarker);
                        });

                        pickupPointInfoWindow.addListener('closeclick', function () {
                            if (window.driverActivePickupPointId === pickupPoint.id) {
                                window.driverSuppressedPickupPointId = pickupPoint.id;
                            }
                        });

                        window.driverPickupPointEntries.push({
                            data: pickupPoint,
                            marker: pickupPointMarker,
                            circle: pickupPointCircle,
                            infoWindow: pickupPointInfoWindow,
                            position: position
                        });

                        bounds.extend(position);
                        hasAnyMapPoint = true;
                    });

                    buildWaitingCountsTableRows(pickupPointsForMap);

                    if (navigator.geolocation) {
                        navigator.geolocation.getCurrentPosition(
                            function (position) {
                                const busPosition = {
                                    lat: position.coords.latitude,
                                    lng: position.coords.longitude
                                };

                                window.driverBusMarker = new googleMaps.Marker({
                                    position: busPosition,
                                    map: map,
                                    title: assignedBusName,
                                    zIndex: 2,
                                    icon: {
                                        url: 'https://maps.google.com/mapfiles/kml/shapes/bus.png',
                                        scaledSize: new googleMaps.Size(40, 40)
                                    }
                                });
                                window.driverBusMarkerLastPosition = busPosition;

                                const busInfoWindow = new googleMaps.InfoWindow({
                                    content: `
                                        <div style="min-width:180px;">
                                            <strong>${assignedBusName}</strong><br>
                                            Driver current location
                                        </div>
                                    `
                                });

                                window.driverBusMarker.addListener('click', function () {
                                    busInfoWindow.open(map, window.driverBusMarker);
                                });

                                bounds.extend(busPosition);
                                hasAnyMapPoint = true;

                                if (hasAnyMapPoint) {
                                    map.fitBounds(bounds);

                                    if (pickupPointsForMap.length === 0) {
                                        map.setZoom(16);
                                    }
                                }

                                refreshPickupPointInfoWindowsForDriver(
                                    busPosition.lat,
                                    busPosition.lng
                                );

                                updateDriverMapStats(googleMaps, busPosition.lat, busPosition.lng, null);
                            },
                            function () {
                                if (hasAnyMapPoint) {
                                    map.fitBounds(bounds);

                                    if (pickupPointsForMap.length === 1) {
                                        map.setZoom(16);
                                    }
                                } else {
                                    console.error('Location access denied for driver map.');
                                }
                            },
                            {
                                enableHighAccuracy: true,
                                timeout: 10000,
                                maximumAge: 0
                            }
                        );
                    } else if (hasAnyMapPoint) {
                        map.fitBounds(bounds);

                        if (pickupPointsForMap.length === 1) {
                            map.setZoom(16);
                        }
                    }
                })
                .catch(function (error) {
                    console.error('Driver map error:', error);
                    driverMapContainer.innerHTML = `
                        <div class="d-flex align-items-center justify-content-center h-100 text-center text-muted px-3">
                            <div>
                                <div class="fw-semibold mb-2">Driver map failed to load.</div>
                                <div>${error.message}</div>
                            </div>
                        </div>
                    `;
                });
        }
    });
</script>
@endsection
