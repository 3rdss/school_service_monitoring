@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div>
            <h1 class="mb-1">Driver Dashboard</h1>
            <p class="text-muted mb-0">View your assigned bus, active trip state, waiting states, boarding logs, and live tools.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success shadow-sm">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger shadow-sm">{{ session('error') }}</div>
    @endif

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white">
                    <strong>Assigned Bus</strong>
                </div>
                <div class="card-body">
                    @if ($driver && $driver->bus)
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <div class="border rounded p-3 h-100">
                                    <div class="text-muted small">Bus</div>
                                    <div class="fw-semibold">{{ $driver->bus->bus_name }}</div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="border rounded p-3 h-100">
                                    <div class="text-muted small">Plate Number</div>
                                    <div class="fw-semibold">{{ $driver->bus->plate_number }}</div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="border rounded p-3 h-100">
                                    <div class="text-muted small">Status</div>
                                    <div class="fw-semibold">{{ ucfirst(str_replace('_', ' ', $driver->bus->status)) }}</div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="border rounded p-3 h-100">
                                    <div class="text-muted small">Route</div>
                                    <div class="fw-semibold">{{ $driver->bus->route?->route_name ?? 'No route assigned yet' }}</div>
                                </div>
                            </div>
                        </div>
                    @else
                        <p class="mb-0 text-muted">No bus assigned yet.</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white">
                    <strong>Trip Controls</strong>
                </div>
                <div class="card-body">
                    @if ($driver && $driver->bus)
                        @if ($activeTrip)
                            <div class="alert alert-info">
                                <div><strong>Current Trip Status:</strong> Active</div>
                                <div><strong>Started At:</strong> {{ $activeTrip->started_at?->format('Y-m-d h:i A') }}</div>
                                <div><strong>Bus:</strong> {{ $activeTrip->bus?->bus_name ?? '—' }}</div>
                                <div class="mt-2">
                                    <span class="badge bg-success fs-6" id="activeTripBoardingCountBadge">
                                        Students onboard: {{ $activeTripBoardingCount }}
                                    </span>
                                </div>
                            </div>

                            <form action="{{ route('driver.trips.end') }}" method="POST" id="driverEndTripForm">
                                @csrf
                                <button type="submit" class="btn btn-danger">
                                    End Trip
                                </button>
                            </form>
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
                                        <option value="outbound" {{ old('trip_direction') === 'outbound' ? 'selected' : '' }}>Outbound (Barangay Hall to School)</option>
                                        <option value="return" {{ old('trip_direction') === 'return' ? 'selected' : '' }}>Return (School to Barangay Hall)</option>
                                    </select>
                                    @error('trip_direction')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary" id="driverStartTripButton" disabled>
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

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Barangay Announcements</h2>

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

        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Schedule Visibility</h2>

                    @if ($visibleSchedules->isEmpty())
                        <div class="text-muted">No schedules available right now.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0">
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
                                            <td>{{ \Carbon\Carbon::parse($schedule->departure_time)->format('h:i A') }}</td>
                                            <td>{{ \Carbon\Carbon::parse($schedule->arrival_time)->format('h:i A') }}</td>
                                            <td>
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

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3">Driver Live Location Groundwork</h2>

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
                            Leave this blank for normal automatic speed detection. Use it only when you need a manual speed value for testing.
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="form-text">
                            Final direction: tracking should follow Start Trip and End Trip. Automatic speed detection remains the normal behavior. The controls below remain temporary fallback/testing tools only.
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

            <div class="form-text mt-2">
                Current auto-send uses a controlled 30-second interval. Final tracking should start with Start Trip and stop with End Trip.
            </div>

            <div id="driverLocationPermissionStatus" class="form-text mt-1 text-muted">
                Location permission status: not checked yet.
            </div>

            <div id="driverMovementReminderStatus" class="form-text mt-1 text-muted">
                Movement reminder status: waiting for active trip tracking.
            </div>

            <div id="driverMovementReminderCardContainer" class="mt-3"></div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-0">
            <div id="driverMap" style="height: 420px; width: 100%;"></div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <strong>QR Scanner Boarding</strong>
        </div>
        <div class="card-body">
            @if ($driver && $driver->bus)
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
                            <h3 class="h6 fw-bold mb-3">Image Scan / Manual Fallback</h3>

                            <div class="mb-3">
                                <label for="qrImageFile" class="form-label">Scan QR from image file</label>
                                <input type="file" class="form-control" id="qrImageFile" accept="image/*">
                                <div class="form-text">
                                    Useful when testing on laptop. Save or screenshot the student QR, then upload it here.
                                </div>
                            </div>

                            <form action="{{ route('driver.qr.validate.store') }}" method="POST" class="row g-3 align-items-start" id="driverQrValidationForm">
                                @csrf

                                <div class="col-12">
                                    <label for="qr_token" class="form-label">QR Token</label>
                                    <input
                                        type="text"
                                        name="qr_token"
                                        id="qr_token"
                                        class="form-control @error('qr_token') is-invalid @enderror"
                                        value="{{ old('qr_token') }}"
                                        placeholder="Scanned token will appear here"
                                        maxlength="64"
                                        autocomplete="off"
                                        required
                                    >
                                    @error('qr_token')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @else
                                        <div class="form-text">Must be exactly 64 characters.</div>
                                    @enderror
                                </div>

                                <div class="col-12 d-grid">
                                    <button type="submit" class="btn btn-success">
                                        Validate QR Token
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
                <p class="mb-0 text-muted">Assign a bus first before validating QR tokens.</p>
            @endif
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <strong>Waiting Counts by Pickup Point</strong>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Pickup Point</th>
                            <th>Active Count</th>
                        </tr>
                    </thead>
                    <tbody id="waitingCountsByPickupPointTableBody">
                        @forelse ($waitingCountsByPickupPoint as $pickupPointName => $count)
                            <tr>
                                <td>{{ $pickupPointName }}</td>
                                <td>{{ $count }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="text-muted">No active waiting states found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <strong>Active Waiting States</strong>
        </div>
        <div class="card-body">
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
                                <td>{{ $waitingState->id }}</td>
                                <td>{{ $waitingState->student?->full_name ?? '—' }}</td>
                                <td>
                                    @if ($waitingState->action_type === 'wait_request')
                                        <span class="badge bg-warning">Wait Request</span>
                                    @else
                                        <span class="badge bg-success">I’m Here</span>
                                    @endif
                                </td>
                                <td>{{ $waitingState->pickupPoint?->pickup_point_name ?? '—' }}</td>
                                <td>{{ $waitingState->requested_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                                <td id="waitingStateResponseCell{{ $waitingState->id }}">
                                    @if ($waitingState->driver_response === 'wait_5_minutes')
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
                                        @if ($waitingState->action_type === 'wait_request')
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

                                        <form action="{{ route('driver.waiting-states.done', $waitingState) }}" method="POST" class="driverWaitingDoneForm" data-waiting-state-id="{{ $waitingState->id }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success">
                                                Mark as Done
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-muted">No active waiting states for your barangay right now.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <strong>Recent Boarding Logs</strong>
        </div>
        <div class="card-body">
            @if ($recentBoardingLogs->isEmpty())
                <p class="mb-0 text-muted">No boarding logs yet.</p>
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
                            @foreach ($recentBoardingLogs as $log)
                                <tr>
                                    <td>{{ $log->id }}</td>
                                    <td>{{ $log->student?->full_name ?? '—' }}</td>
                                    <td>{{ $log->pickupPoint?->pickup_point_name ?? '—' }}</td>
                                    <td>{{ $log->boarded_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                                    <td>{{ ucfirst($log->boarding_status) }}</td>
                                    <td>{{ $log->scan_source }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card shadow-sm">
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
                                    <td>{{ $trip->id }}</td>
                                    <td>{{ $trip->bus?->bus_name ?? '—' }}</td>
                                    <td>{{ ucfirst($trip->trip_status) }}</td>
                                    <td>{{ $trip->started_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                                    <td>{{ $trip->ended_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const driverLocationForm = document.getElementById('driverLocationForm');
        const driverLocationStatus = document.getElementById('driverLocationStatus');
        const driverLocationPermissionStatus = document.getElementById('driverLocationPermissionStatus');
        const driverMovementReminderStatus = document.getElementById('driverMovementReminderStatus');
        const driverMovementReminderCardContainer = document.getElementById('driverMovementReminderCardContainer');
        const driverStartTripForm = document.getElementById('driverStartTripForm');
        const driverEndTripForm = document.getElementById('driverEndTripForm');
        const driverStartTripButton = document.getElementById('driverStartTripButton');
        const driverStartTripPermissionStatus = document.getElementById('driverStartTripPermissionStatus');
        const sendCurrentLocationButton = document.getElementById('sendCurrentLocationButton');
        const startAutoSendButton = document.getElementById('startAutoSendButton');
        const stopAutoSendButton = document.getElementById('stopAutoSendButton');
        const qrTokenInput = document.getElementById('qr_token');
        const qrScanStatus = document.getElementById('qrScanStatus');
        const startQrScanner = document.getElementById('startQrScanner');
        const stopQrScanner = document.getElementById('stopQrScanner');
        const qrImageFile = document.getElementById('qrImageFile');
        const driverQrValidationForm = document.getElementById('driverQrValidationForm');
        const driverMapContainer = document.getElementById('driverMap');
        const pickupPointSummariesUrl = @json(route('driver.pickup-point-summaries'));
        const waitingStateSnapshotUrl = @json(route('driver.waiting-state-snapshot'));
        const hasActiveTrip = @json((bool) $activeTrip);

        let html5QrCode = null;
        let scannerRunning = false;
        let submittingQrValidation = false;
        let driverAutoSendIntervalId = null;
        let driverLocationPermissionGranted = false;
        let lastMovementPosition = null;
        let lastMovementDetectedAt = null;
        let noMovementWarningShown = false;
        let passiveMovementWatchId = null;
        let passiveLastPosition = null;
        let noActiveTripMovementReminderShown = false;
        let lastSentLocationSample = null;

        const DRIVER_AUTO_SEND_INTERVAL_MS = 30000;
        const MOVEMENT_DISTANCE_THRESHOLD_METERS = 50;
        const NO_MOVEMENT_WARNING_MS = 2 * 60 * 1000;

        function startDriverAutoSend() {
            if (driverAutoSendIntervalId !== null) {
                return;
            }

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

            setDriverLocationStatus('Active trip detected. Auto-send is running every 30 seconds.', 'success');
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

        function setScanStatus(message, type = 'secondary') {
            if (!qrScanStatus) {
                return;
            }

            qrScanStatus.className = `alert alert-${type} mt-3 mb-0`;
            qrScanStatus.textContent = message;
        }

        function setDriverLocationStatus(message, type = 'secondary') {
            if (!driverLocationStatus) {
                return;
            }

            driverLocationStatus.className = `alert alert-${type} mt-3 mb-0`;
            driverLocationStatus.textContent = message;
            driverLocationStatus.classList.remove('d-none');
        }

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

        function updateDriverStartTripButtonState() {
            if (!driverStartTripButton) {
                return;
            }

            if (driverLocationPermissionGranted) {
                driverStartTripButton.disabled = false;
                setDriverStartTripPermissionStatus(
                    'Location permission granted. You can start the trip.',
                    'text-success'
                );
            } else {
                driverStartTripButton.disabled = true;
                setDriverStartTripPermissionStatus(
                    'Location permission is required before starting a trip.',
                    'text-danger'
                );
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
            if (!navigator.geolocation || passiveMovementWatchId !== null || hasActiveTrip) {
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
                    title: 'No movement detected for 2 minutes',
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

        function handleScannedToken(decodedText) {
            qrTokenInput.value = decodedText;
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

        function formatDriverResponseText(driverResponse) {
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
                responseCell.textContent = formatDriverResponseText(driverResponse);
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

            if (isActive === false) {
                const doneForm = actionsContainer.querySelector('.driverWaitingDoneForm');
                if (doneForm) {
                    doneForm.remove();
                }
            }
        }

        function prependRecentBoardingLogRow(boardingLog) {
            const tableBody = document.getElementById('recentBoardingLogsTableBody');

            if (!tableBody || !boardingLog) {
                return;
            }

            const newRow = document.createElement('tr');
            newRow.innerHTML = `
                <td>${boardingLog.id ?? '—'}</td>
                <td>${boardingLog.student_name ?? '—'}</td>
                <td>${boardingLog.pickup_point_name ?? '—'}</td>
                <td>${boardingLog.boarded_at ?? '—'}</td>
                <td>${boardingLog.boarding_status ?? '—'}</td>
                <td>${boardingLog.scan_source ?? '—'}</td>
            `;

            tableBody.prepend(newRow);

            while (tableBody.rows.length > 10) {
                tableBody.deleteRow(tableBody.rows.length - 1);
            }
        }

        function buildWaitingCountsTableRows(waitingCounts) {
            const tableBody = document.getElementById('waitingCountsByPickupPointTableBody');

            if (!tableBody) {
                return;
            }

            if (!Array.isArray(waitingCounts) || waitingCounts.length === 0) {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="2" class="text-muted">No active waiting states found.</td>
                    </tr>
                `;
                return;
            }

            tableBody.innerHTML = waitingCounts.map(function (item) {
                return `
                    <tr>
                        <td>${item.pickup_point_name ?? '—'}</td>
                        <td>${item.count ?? 0}</td>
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
                    <td>${waitingState.id}</td>
                    <td>${waitingState.student_name ?? '—'}</td>
                    <td>${renderWaitingStateActionBadge(waitingState.action_type)}</td>
                    <td>${waitingState.pickup_point_name ?? '—'}</td>
                    <td>${waitingState.requested_at ?? '—'}</td>
                    <td id="waitingStateResponseCell${waitingState.id}">
                        ${formatDriverResponseText(waitingState.driver_response)}
                    </td>
                    <td>
                        <div class="d-flex flex-column gap-2" id="waitingStateActionsCell${waitingState.id}">
                            ${
                                canRespond
                                    ? `
                                        <form action="/driver/waiting-states/${waitingState.id}/respond" method="POST" class="d-flex gap-2 flex-wrap driverWaitingRespondForm" data-waiting-state-id="${waitingState.id}">
                                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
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
                                    `
                                    : ''
                            }

                            <form action="/driver/waiting-states/${waitingState.id}/done" method="POST" class="driverWaitingDoneForm" data-waiting-state-id="${waitingState.id}">
                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                <button type="submit" class="btn btn-sm btn-success">
                                    Mark as Done
                                </button>
                            </form>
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
                        <td colspan="7" class="text-muted">No active waiting states for your barangay right now.</td>
                    </tr>
                `;
                return;
            }

            tableBody.innerHTML = waitingStates.map(function (waitingState) {
                return buildActiveWaitingStateRow(waitingState, driverBusId);
            }).join('');

            bindDriverWaitingStateAjaxForms();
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

                buildWaitingCountsTableRows(snapshot.waiting_counts ?? []);
                buildActiveWaitingStatesTableRows(
                    snapshot.active_waiting_states ?? [],
                    snapshot.driver_bus_id ?? null
                );
            })
            .catch(function (error) {
                console.error('Waiting state snapshot refresh error:', error);
            });
        }

        function bindDriverWaitingStateAjaxForms() {
            document.querySelectorAll('.driverWaitingRespondForm').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();

                    const waitingStateId = form.dataset.waitingStateId;
                    const submitButton = form.querySelector('button[type="submit"]');
                    const selectInput = form.querySelector('select[name="driver_response"]');

                    if (!selectInput || !selectInput.value) {
                        setDriverLocationStatus('Please select a driver response first.', 'warning');
                        return;
                    }

                    if (submitButton) {
                        submitButton.disabled = true;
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
                        setDriverLocationStatus(payload.message || 'Driver response submitted successfully.', 'success');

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
                        setDriverLocationStatus(error.message || 'Driver response submission failed.', 'danger');
                    })
                    .finally(function () {
                        if (submitButton) {
                            submitButton.disabled = false;
                        }
                    });
                });
            });

            document.querySelectorAll('.driverWaitingDoneForm').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();

                    const submitButton = form.querySelector('button[type="submit"]');

                    if (submitButton) {
                        submitButton.disabled = true;
                    }

                    fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                            'Accept': 'application/json'
                        }
                    })
                    .then(async function (response) {
                        const payload = await response.json();

                        if (!response.ok) {
                            throw new Error(payload.message || 'Mark as done failed.');
                        }

                        return payload;
                    })
                    .then(function (payload) {
                        setDriverLocationStatus(payload.message || 'Waiting state marked as done successfully.', 'success');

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
                        console.error('Driver waiting done AJAX error:', error);
                        setDriverLocationStatus(error.message || 'Mark as done failed.', 'danger');
                    })
                    .finally(function () {
                        if (submitButton) {
                            submitButton.disabled = false;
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

                setScanStatus('Submitting QR token validation...', 'info');

                const submitButton = driverQrValidationForm.querySelector('button[type="submit"]');

                if (submitButton) {
                    submitButton.disabled = true;
                }

                fetch(driverQrValidationForm.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': driverQrValidationForm.querySelector('input[name="_token"]').value,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        qr_token: qrTokenInput.value.trim()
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
                    setScanStatus(payload.message || 'QR token validated successfully.', 'success');
                    setDriverLocationStatus(payload.message || 'QR token validated successfully.', 'success');

                    if (payload.data && payload.data.boarding_log) {
                        prependRecentBoardingLogRow(payload.data.boarding_log);
                    }

                    if (payload.data && payload.data.closed_waiting_state_id) {
                        removeWaitingStateRow(payload.data.closed_waiting_state_id);
                    }

                    qrTokenInput.value = '';
                    submittingQrValidation = false;

                    if (html5QrCode && scannerRunning) {
                        stopScannerIfRunning().catch(function () {
                        });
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
                    console.error('Driver QR validation AJAX error:', error);
                    setScanStatus(error.message || 'QR validation failed.', 'danger');
                    setDriverLocationStatus(error.message || 'QR validation failed.', 'danger');
                    submittingQrValidation = false;
                })
                .finally(function () {
                    if (submitButton) {
                        submitButton.disabled = false;
                    }
                });
            });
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
            if (!driverLocationForm) {
                return;
            }

            if (!navigator.geolocation) {
                setDriverLocationStatus('Geolocation is not supported by your browser.', 'danger');
                return;
            }

            const submitButton = sendCurrentLocationButton;
            const speedInput = document.getElementById('speed_kmh');

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    const latitude = position.coords.latitude;
                    const longitude = position.coords.longitude;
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
                            speed_kmh: speedKmh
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
                        console.log('Driver location updated:', payload);

                        lastSentLocationSample = currentSample;

                        if (window.driverBusMarker) {
                            window.driverBusMarker.setPosition({
                                lat: latitude,
                                lng: longitude
                            });
                        }

                        if (window.driverMapInstance) {
                            window.driverMapInstance.panTo({
                                lat: latitude,
                                lng: longitude
                            });
                        }

                        return refreshPickupPointSummariesFromBackend()
                            .finally(function () {
                                refreshPickupPointInfoWindowsForDriver(latitude, longitude);
                                handleDriverMovementReminder(latitude, longitude);
                                setDriverLocationStatus(payload.message || 'Driver live location updated successfully.', 'success');
                            });
                    })
                    .catch(function (error) {
                        console.error('Driver location update error:', error);
                        setDriverLocationStatus(error.message || 'Location update failed.', 'danger');
                    })
                    .finally(function () {
                        if (submitButton) {
                            submitButton.disabled = false;
                            submitButton.textContent = 'Send Current Location';
                        }
                    });
                },
                function () {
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
                if (driverLocationPermissionGranted) {
                    return;
                }

                event.preventDefault();

                if (!navigator.geolocation) {
                    setDriverStartTripPermissionStatus(
                        'Geolocation is not supported by this browser. You cannot start a trip without location access.',
                        'text-danger'
                    );
                    return;
                }

                navigator.geolocation.getCurrentPosition(
                    function () {
                        driverLocationPermissionGranted = true;
                        updateDriverStartTripButtonState();
                        setDriverLocationPermissionStatus(
                            'Location permission granted. Tracking is ready but will only send when trip flow requires it.',
                            'text-success'
                        );

                        driverStartTripForm.submit();
                    },
                    function () {
                        driverLocationPermissionGranted = false;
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
            qrImageFile &&
            driverQrValidationForm
        ) {
            startQrScanner.addEventListener('click', async function () {
                if (scannerRunning) {
                    setScanStatus('QR scanner is already running.', 'info');
                    return;
                }

                try {
                    html5QrCode = new Html5Qrcode('qr-reader');

                    await html5QrCode.start(
                        { facingMode: 'environment' },
                        {
                            fps: 10,
                            qrbox: 220
                        },
                        async function (decodedText) {
                            handleScannedToken(decodedText);
                            await stopScannerIfRunning();
                        },
                        function () {
                        }
                    );

                    scannerRunning = true;
                    setScanStatus('Camera scanner started. Point the camera at the student QR code.', 'info');
                } catch (error) {
                    setScanStatus('Unable to start camera scanner. Check camera permission or use image/manual fallback.', 'danger');
                }
            });

            stopQrScanner.addEventListener('click', async function () {
                try {
                    await stopScannerIfRunning();
                    setScanStatus('QR scanner stopped.', 'secondary');
                } catch (error) {
                    setScanStatus('Unable to stop scanner cleanly.', 'danger');
                }
            });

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
                    handleScannedToken(decodedText);
                } catch (error) {
                    setScanStatus('Unable to read QR from the selected image file.', 'danger');
                }
            });
        }

        if (navigator.geolocation) {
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
                function () {
                    driverLocationPermissionGranted = false;
                    setDriverLocationPermissionStatus(
                        'Location permission not granted yet. Tracking cannot run until location access is allowed.',
                        'text-danger'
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
        bindDriverQrValidationAjaxForm();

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

        if (driverMapContainer) {
            const googleMapsApiKey = @json(config('services.google_maps.api_key'));
            const pickupPointsForMap = @json($pickupPointsForMap);
            const routeStartLat = @json($routeStartLat);
            const routeStartLng = @json($routeStartLng);
            const routeEndLat = @json($routeEndLat);
            const routeEndLng = @json($routeEndLng);
            const routeEncodedPolyline = @json($driver?->bus?->route?->route_polyline ?? null);
            const assignedBusName = @json($driver?->bus?->bus_name ?? 'Assigned Bus');

            loadGoogleMapsApi(googleMapsApiKey)
                .then(function (googleMaps) {
                    window.driverMapInstance = new googleMaps.Map(driverMapContainer, {
                        center: { lat: 15.0, lng: 120.0 },
                        zoom: 14,
                        mapTypeControl: false,
                        streetViewControl: false,
                        fullscreenControl: true,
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
