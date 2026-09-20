@extends('layouts.app')

@section('content')
@include('partials.admin-live-monitoring-styles')
<div class="container py-5 admin-live-page">
    <div class="admin-live-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div class="admin-live-heading">
            <span class="admin-live-icon">@include('partials.admin-dashboard-icon', ['name' => 'live'])</span>
            <div>
                <div class="admin-live-eyebrow mb-1">Live Operations</div>
                <h1 class="h2 fw-bold mb-1">Live Bus Monitoring</h1>
                <p class="text-muted mb-0">Select a Company bus to view its latest trip and map position.</p>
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

    @if (session('error'))
        <div class="alert alert-danger shadow-sm">
            {{ session('error') }}
        </div>
    @endif

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <div class="admin-live-eyebrow mb-1">Bus Selection</div>
            <h2 class="h5 fw-bold mb-1">Choose a bus</h2>
            <p class="text-muted small mb-3">Only buses assigned to your Company are shown.</p>

            <form method="GET" action="{{ route('admin.live-monitoring.index') }}" id="adminBusSelectionForm">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-8">
                        <label for="bus_id" class="form-label">Available Buses</label>
                        <select
                            name="bus_id"
                            id="bus_id"
                            class="form-select"
                            onchange="document.getElementById('adminBusSelectionForm').submit();"
                        >
                            <option value="">{{ $availableBuses->isEmpty() ? 'No buses are available for this Company' : 'Select Bus' }}</option>
                            @foreach ($availableBuses as $bus)
                                <option value="{{ $bus->id }}" {{ request('bus_id') == $bus->id ? 'selected' : '' }}>
                                    {{ $bus->bus_name }} ({{ $bus->plate_number }})
                                    @if ($bus->route)
                                        — Route: {{ $bus->route->route_name }}
                                    @endif
                                    — Status: {{ ucfirst(str_replace('_', ' ', $bus->status)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-4">
                        <div class="text-muted small">
                            Only buses from your Company are shown here.
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if (!$selectedBus && request('bus_id'))
        <div class="alert alert-warning shadow-sm">
            The selected bus was not found in your Company.
        </div>
    @endif

    @if ($selectedBus)
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <h2 class="h4 fw-bold mb-3">{{ $selectedBus->bus_name }}</h2>

                        <div class="mb-2">
                            <strong>Plate Number:</strong> {{ $selectedBus->plate_number }}
                        </div>

                        <div class="mb-2">
                            <strong>Status:</strong>
                            @if ($selectedBus->status === 'available')
                                <span class="badge bg-success">Available</span>
                            @elseif ($selectedBus->status === 'maintenance')
                                <span class="badge bg-warning text-dark">Maintenance</span>
                            @else
                                <span class="badge bg-secondary">Not Available</span>
                            @endif
                        </div>

                        <div class="mb-2">
                            <strong>Assigned Route:</strong>
                            {{ $selectedBus->route?->route_name ?? 'No route assigned yet' }}
                        </div>

                        <div class="mb-0">
                            <strong>Route Description:</strong>
                            {{ $selectedBus->route?->route_description ?? '—' }}
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card bg-light border-0 h-100">
                            <div class="card-body">
                                <h3 class="h6 fw-bold mb-3">Pickup Points for Selected Bus Route</h3>

                                @if ($pickupPoints->isEmpty())
                                    <div class="text-muted">
                                        No pickup points found for this bus route yet.
                                    </div>
                                @else
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered align-middle mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Pickup Point</th>
                                                    <th>Latitude</th>
                                                    <th>Longitude</th>
                                                    <th>Radius (m)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($pickupPoints as $pickupPoint)
                                                    <tr>
                                                        <td>{{ $pickupPoint->pickup_point_name }}</td>
                                                        <td>{{ $pickupPoint->latitude ?? '—' }}</td>
                                                        <td>{{ $pickupPoint->longitude ?? '—' }}</td>
                                                        <td>{{ $pickupPoint->radius_meters ?? '—' }}</td>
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
            </div>
        </div>

        @if ($selectedBus->status !== 'available')
            <div class="alert alert-warning shadow-sm mb-4">
                This bus is currently marked as <strong>{{ ucfirst(str_replace('_', ' ', $selectedBus->status)) }}</strong>.
                Live map loading should stay limited for unavailable buses in the final design.
            </div>
        @endif

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <div class="admin-live-eyebrow mb-1">Live Trip Data</div>
                <h2 class="h5 fw-bold mb-3">Current bus update</h2>

                <div class="row g-3">
                    <div class="col-md-3">
                        <div class="border rounded p-3 bg-white h-100">
                            <div class="text-muted small">Trip ID</div>
                            <div class="fw-semibold" id="adminLiveTripId">—</div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="border rounded p-3 bg-white h-100">
                            <div class="text-muted small">Route ID</div>
                            <div class="fw-semibold" id="adminLiveRouteId">—</div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="border rounded p-3 bg-white h-100">
                            <div class="text-muted small">Trip Status</div>
                            <div class="fw-semibold" id="adminLiveTripStatus">Waiting for live data...</div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="border rounded p-3 bg-white h-100">
                            <div class="text-muted small">Speed (km/h)</div>
                            <div class="fw-semibold" id="adminLiveSpeed">—</div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="border rounded p-3 bg-white h-100">
                            <div class="text-muted small">Latitude</div>
                            <div class="fw-semibold" id="adminLiveLatitude">—</div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="border rounded p-3 bg-white h-100">
                            <div class="text-muted small">Longitude</div>
                            <div class="fw-semibold" id="adminLiveLongitude">—</div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="border rounded p-3 bg-white h-100">
                            <div class="text-muted small">Last Updated</div>
                            <div class="fw-semibold" id="adminLiveLastUpdated">—</div>
                        </div>
                    </div>
                </div>

                <div class="alert alert-secondary mt-3 mb-0" id="adminLiveReadStatusMessage">
                    Loading live monitoring...
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-0">
                <div id="adminLiveMap" style="width: 100%;"></div>
            </div>
        </div>
    @endif
</div>

@if ($selectedBus)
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

            const selectedBusId = @json($selectedBus->id);
            const adminBarangayId = @json(auth()->user()->barangay_id);
            const googleMapsApiKey = @json(config('services.google_maps.api_key'));
            const pickupPoints = @json($pickupPointsForMap);
            const routeData = @json($routeData ?? null);

            const adminLiveTripId = document.getElementById('adminLiveTripId');
            const adminLiveRouteId = document.getElementById('adminLiveRouteId');
            const adminLiveTripStatus = document.getElementById('adminLiveTripStatus');
            const adminLiveLatitude = document.getElementById('adminLiveLatitude');
            const adminLiveLongitude = document.getElementById('adminLiveLongitude');
            const adminLiveSpeed = document.getElementById('adminLiveSpeed');
            const adminLiveLastUpdated = document.getElementById('adminLiveLastUpdated');
            const adminLiveReadStatusMessage = document.getElementById('adminLiveReadStatusMessage');
            const mapContainer = document.getElementById('adminLiveMap');

            let map = null;
            let busMarker = null;
            let pickupPointMarkers = [];
            let pickupPointCircles = [];
            let routeLine = null;
            let routeStartMarker = null;
            let routeEndMarker = null;
            let busMarkerAnimationFrameId = null;
            let busMarkerLastPosition = null;
            let busMarkerLiveSnapshotCount = 0;
            let busMarkerLastAcceptedLocationTimestampMs = null;
            let latestLocationTimestampMs = null;
            let liveMapUserMoved = false;

            const BUS_MARKER_ANIMATION_MS = 4500;
            const LOCATION_FRESH_MS = 20000;
            const LOCATION_DELAYED_MS = 60000;
            const LOCATION_VERY_STALE_MS = 5 * 60 * 1000;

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

                adminLiveReadStatusMessage.className = alertClass
                    ? `alert alert-${alertClass} mt-3 mb-0`
                    : 'd-none';
                adminLiveReadStatusMessage.textContent = message;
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

            function formatFirestoreTimestamp(timestampValue) {
                if (!timestampValue) {
                    return '—';
                }

                if (typeof timestampValue.toDate === 'function') {
                    return timestampValue.toDate().toLocaleString();
                }

                if (timestampValue.seconds) {
                    return new Date(timestampValue.seconds * 1000).toLocaleString();
                }

                return '—';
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

                pickupPointMarkers = [];
                pickupPointCircles = [];

                pickupPoints.forEach(function (pickupPoint) {
                    if (pickupPoint.latitude === null || pickupPoint.longitude === null) {
                        return;
                    }

                    const position = {
                        lat: Number(pickupPoint.latitude),
                        lng: Number(pickupPoint.longitude),
                    };

                    const marker = new googleMaps.Marker({
                        position: position,
                        map: map,
                        title: pickupPoint.name,
                    });

                    const circle = new googleMaps.Circle({
                        strokeColor: '#198754',
                        strokeOpacity: 0.8,
                        strokeWeight: 1,
                        fillColor: '#198754',
                        fillOpacity: 0.10,
                        map: map,
                        center: position,
                        radius: Number(pickupPoint.radius_meters ?? 0),
                    });

                    const infoWindow = new googleMaps.InfoWindow({
                        content: `
                            <div style="min-width:180px;">
                                <strong>${pickupPoint.name}</strong><br>
                                Radius: ${pickupPoint.radius_meters ?? '—'} meters
                            </div>
                        `,
                    });

                    marker.addListener('click', function () {
                        infoWindow.open(map, marker);
                    });

                    pickupPointMarkers.push(marker);
                    pickupPointCircles.push(circle);
                });

                const bounds = new googleMaps.LatLngBounds();

                pickupPointMarkers.forEach(function (marker) {
                    bounds.extend(marker.getPosition());
                });

                if (routeData) {
                    if (routeData.start_latitude && routeData.start_longitude) {
                        const startPos = { lat: Number(routeData.start_latitude), lng: Number(routeData.start_longitude) };
                        routeStartMarker = new googleMaps.Marker({
                            position: startPos,
                            map: map,
                            title: 'Route Start',
                            label: { text: 'S', color: 'white', fontWeight: 'bold' },
                            icon: {
                                path: googleMaps.SymbolPath.CIRCLE,
                                fillColor: '#0d6efd', // Blue
                                fillOpacity: 1,
                                strokeColor: '#000000',
                                strokeWeight: 2,
                                scale: 10
                            }
                        });
                        bounds.extend(startPos);
                    }

                    if (routeData.end_latitude && routeData.end_longitude) {
                        const endPos = { lat: Number(routeData.end_latitude), lng: Number(routeData.end_longitude) };
                        routeEndMarker = new googleMaps.Marker({
                            position: endPos,
                            map: map,
                            title: 'Route End',
                            label: { text: 'E', color: 'black', fontWeight: 'bold' },
                            icon: {
                                path: googleMaps.SymbolPath.CIRCLE,
                                fillColor: '#ffc107', // Yellow
                                fillOpacity: 1,
                                strokeColor: '#000000',
                                strokeWeight: 2,
                                scale: 10
                            }
                        });
                        bounds.extend(endPos);
                    }

                    if (routeData.route_polyline && googleMaps.geometry && googleMaps.geometry.encoding) {
                        const path = googleMaps.geometry.encoding.decodePath(routeData.route_polyline);
                        routeLine = new googleMaps.Polyline({
                            path: path,
                            geodesic: true,
                            strokeColor: '#0d6efd',
                            strokeOpacity: 0.8,
                            strokeWeight: 4,
                            map: map
                        });
                        path.forEach(function (latLng) {
                            bounds.extend(latLng);
                        });
                    } else if (routeData.start_latitude && routeData.start_longitude && routeData.end_latitude && routeData.end_longitude) {
                        routeLine = new googleMaps.Polyline({
                            path: [
                                { lat: Number(routeData.start_latitude), lng: Number(routeData.start_longitude) },
                                { lat: Number(routeData.end_latitude), lng: Number(routeData.end_longitude) }
                            ],
                            geodesic: true,
                            strokeColor: '#6c757d',
                            strokeOpacity: 0.8,
                            strokeWeight: 4,
                            map: map
                        });
                    }
                }

                if (!bounds.isEmpty()) {
                    map.fitBounds(bounds);
                    
                    if (pickupPointMarkers.length === 1 && !routeData) {
                        map.setZoom(16);
                    }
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
                        position: position,
                        map: map,
                        title: 'Live Bus',
                        icon: {
                            url: 'https://maps.google.com/mapfiles/ms/icons/bus.png',
                            scaledSize: new googleMaps.Size(40, 40)
                        },
                    });
                    busMarkerLastPosition = position;
                    busMarkerLiveSnapshotCount = 1;
                    map.panTo(position);
                    return;
                }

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

            function cancelBusMarkerAnimation() {
                if (busMarkerAnimationFrameId !== null) {
                    window.cancelAnimationFrame(busMarkerAnimationFrameId);
                    busMarkerAnimationFrameId = null;
                }
            }

            function calculateBusMarkerAnimationDurationMs(distanceMeters) {
                return BUS_MARKER_ANIMATION_MS;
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

            function isBusMarkerRouteMovementBackward(fromPosition, toPosition, tripDirection) {
                if (!routeLine || !fromPosition || !toPosition) {
                    return false;
                }

                const path = routeLine.getPath();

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
                if (!routeLine) {
                    return null;
                }

                if (
                    !Number.isFinite(movementDistanceMeters) ||
                    movementDistanceMeters < BUS_MARKER_ROUTE_MIN_FOLLOW_METERS ||
                    movementDistanceMeters > BUS_MARKER_ROUTE_MAX_FOLLOW_METERS
                ) {
                    return null;
                }

                const path = routeLine.getPath();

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

            if (!selectedBusId || !adminBarangayId || !adminLiveReadStatusMessage || !mapContainer) {
                return;
            }

            try {
                adminLiveReadStatusMessage.className = 'alert alert-info mt-3 mb-0';
                adminLiveReadStatusMessage.textContent = 'Loading Google Maps...';

                const googleMaps = await loadGoogleMapsApi(googleMapsApiKey);
                buildMap(googleMaps);

                adminLiveReadStatusMessage.className = 'alert alert-info mt-3 mb-0';
                adminLiveReadStatusMessage.textContent = 'Connecting to live monitoring...';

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

                adminLiveReadStatusMessage.className = 'alert alert-info mt-3 mb-0';
                adminLiveReadStatusMessage.textContent = 'Connecting to live monitoring...';

                await signInWithCustomToken(auth, customToken);

                adminLiveReadStatusMessage.className = 'alert alert-success mt-3 mb-0 d-none';
                adminLiveReadStatusMessage.textContent = '';

                const liveBusDocRef = doc(
                    db,
                    'barangays',
                    String(adminBarangayId),
                    'live_buses',
                    String(selectedBusId)
                );

                onSnapshot(liveBusDocRef, function (snapshot) {
                    if (!snapshot.exists()) {
                        adminLiveTripId.textContent = '—';
                        adminLiveRouteId.textContent = '—';
                        adminLiveTripStatus.textContent = 'No live trip data yet';
                        adminLiveLatitude.textContent = '—';
                        adminLiveLongitude.textContent = '—';
                        adminLiveSpeed.textContent = '—';
                        adminLiveLastUpdated.textContent = '—';

                        adminLiveReadStatusMessage.className = 'alert alert-warning mt-3 mb-0';
                        adminLiveReadStatusMessage.textContent = 'No live location is available for the selected Bus yet.';
                        return;
                    }

                    const data = snapshot.data();

                    const liveRouteId = data.route_model_id ?? data.route_id ?? '—';
                    const liveLastUpdated = data.last_location_at ?? data.last_location_updated_at ?? null;
                    latestLocationTimestampMs = parseBusMarkerLocationTimestampMs(liveLastUpdated);

                    adminLiveTripId.textContent = data.trip_id ?? '—';
                    adminLiveRouteId.textContent = liveRouteId;
                    adminLiveTripStatus.textContent = data.trip_status ?? '—';
                    adminLiveLatitude.textContent = data.current_latitude ?? '—';
                    adminLiveLongitude.textContent = data.current_longitude ?? '—';
                    adminLiveSpeed.textContent = data.current_speed_kmh ?? '—';
                    adminLiveLastUpdated.textContent = formatFirestoreTimestamp(liveLastUpdated);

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
                            liveLastUpdated
                        );
                    }

                    refreshLocationFreshness();
                }, function () {
                    adminLiveReadStatusMessage.className = 'alert alert-danger mt-3 mb-0';
                    adminLiveReadStatusMessage.textContent = 'Live monitoring is temporarily unavailable. Please try again.';
                });
            } catch (error) {
                console.error('Live monitoring setup error:', error);
                adminLiveReadStatusMessage.className = 'alert alert-danger mt-3 mb-0';
                adminLiveReadStatusMessage.textContent = 'Live monitoring is temporarily unavailable. Please try again.';
            }
        });
    </script>
@endif
@endsection
