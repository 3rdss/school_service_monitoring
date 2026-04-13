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
                            </div>

                            <form action="{{ route('driver.trips.end') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-danger">
                                    End Trip
                                </button>
                            </form>
                        @else
                            <form action="{{ route('driver.trips.start') }}" method="POST" class="row g-3 align-items-start">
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
                                    <button type="submit" class="btn btn-primary">
                                        Start Trip
                                    </button>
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

                <div class="row g-3 align-items-end">
                    <div class="col-md-6 col-lg-4">
                        <label for="speed_kmh" class="form-label">Speed (km/h) - Optional</label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            max="300"
                            name="speed_kmh"
                            id="speed_kmh"
                            class="form-control"
                            placeholder="Example: 25.50"
                        >
                        <div class="form-text">
                            Temporary groundwork only. Real automatic driver GPS updates will come later.
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <button type="submit" class="btn btn-primary w-100">
                            Send Current Location
                        </button>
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
            @if ($waitingCountsByPickupPoint->isEmpty())
                <p class="mb-0 text-muted">No active waiting states found.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Pickup Point</th>
                                <th>Active Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($waitingCountsByPickupPoint as $pickupPointName => $count)
                                <tr>
                                    <td>{{ $pickupPointName }}</td>
                                    <td>{{ $count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <strong>Active Waiting States</strong>
        </div>
        <div class="card-body">
            @if ($activeWaitingStates->isEmpty())
                <p class="mb-0 text-muted">No active waiting states for your barangay right now.</p>
            @else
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
                        <tbody>
                            @foreach ($activeWaitingStates as $waitingState)
                                <tr>
                                    <td>{{ $waitingState->id }}</td>
                                    <td>{{ $waitingState->student?->full_name ?? '—' }}</td>
                                    <td>
                                        @if ($waitingState->action_type === 'wait_request')
                                            <span class="badge bg-warning" >Wait Request</span>
                                        @else
                                            <span class="badge bg-success">I’m Here</span>
                                        @endif
                                    </td>
                                    <td>{{ $waitingState->pickupPoint?->pickup_point_name ?? '—' }}</td>
                                    <td>{{ $waitingState->requested_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                                    <td>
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
                                        <div class="d-flex flex-column gap-2">
                                            @if ($waitingState->action_type === 'wait_request')
                                                <form action="{{ route('driver.waiting-states.respond', $waitingState) }}" method="POST" class="d-flex gap-2 flex-wrap">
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

                                            <form action="{{ route('driver.waiting-states.done', $waitingState) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    Mark as Done
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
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
                        <tbody>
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
        const qrTokenInput = document.getElementById('qr_token');
        const qrScanStatus = document.getElementById('qrScanStatus');
        const startQrScanner = document.getElementById('startQrScanner');
        const stopQrScanner = document.getElementById('stopQrScanner');
        const qrImageFile = document.getElementById('qrImageFile');
        const driverQrValidationForm = document.getElementById('driverQrValidationForm');
        const driverMapContainer = document.getElementById('driverMap');
        const pickupPointSummariesUrl = @json(route('driver.pickup-point-summaries'));

        let html5QrCode = null;
        let scannerRunning = false;
        let submittingQrValidation = false;

        window.driverMapInstance = null;
        window.driverBusMarker = null;
        window.driverPickupPointEntries = [];
        window.driverActivePickupPointId = null;
        window.driverSuppressedPickupPointId = null;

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

            submittingQrValidation = true;
            setScanStatus('QR token scanned. Validating now...', 'info');
            driverQrValidationForm.submit();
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
                script.src = `https://maps.googleapis.com/maps/api/js?key=${apiKey}`;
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

        if (driverLocationForm) {
            driverLocationForm.addEventListener('submit', function (event) {
                event.preventDefault();

                if (!navigator.geolocation) {
                    setDriverLocationStatus('Geolocation is not supported by your browser.', 'danger');
                    return;
                }

                const submitButton = driverLocationForm.querySelector('button[type="submit"]');
                const speedInput = document.getElementById('speed_kmh');

                navigator.geolocation.getCurrentPosition(
                    function (position) {
                        const latitude = position.coords.latitude;
                        const longitude = position.coords.longitude;
                        const speedKmh = speedInput ? speedInput.value : '';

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
                                speed_kmh: speedKmh !== '' ? speedKmh : null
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

            driverQrValidationForm.addEventListener('submit', function () {
                if (!qrTokenInput.value.trim()) {
                    setScanStatus('QR token is empty. Scan or paste a token first.', 'warning');
                    submittingQrValidation = false;
                    return false;
                }

                setScanStatus('Submitting QR token validation...', 'info');
            });
        }

        if (driverMapContainer) {
            const googleMapsApiKey = @json(config('services.google_maps.api_key'));
            const pickupPointsForMap = @json($pickupPointsForMap);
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
