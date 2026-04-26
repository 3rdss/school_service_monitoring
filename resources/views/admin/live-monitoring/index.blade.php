@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="mb-1">Live Bus Monitoring</h1>
            <p class="text-muted mb-0">Read-only live bus monitoring for your barangay.</p>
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
            <h2 class="h5 fw-bold mb-3">Choose a Bus</h2>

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
                            <option value="">Select Bus</option>
                            @foreach ($availableBuses as $bus)
                                <option value="{{ $bus->id }}" {{ request('bus_id') == $bus->id ? 'selected' : '' }}>
                                    {{ $bus->bus_name }}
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
                            Only buses from your barangay are shown here.
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if (!$selectedBus && request('bus_id'))
        <div class="alert alert-warning shadow-sm">
            The selected bus was not found in your barangay.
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
                <h2 class="h5 fw-bold mb-3">Live Firestore Read Groundwork</h2>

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
                    Preparing Firebase read-only admin listener...
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-0">
                <div id="adminLiveMap" style="height: 460px; width: 100%;"></div>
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
                        position: position,
                        map: map,
                        title: 'Live Bus',
                        icon: {
                            url: 'https://maps.google.com/mapfiles/ms/icons/bus.png',
                            scaledSize: new googleMaps.Size(40, 40)
                        },
                    });
                } else {
                    busMarker.setPosition(position);
                }

                map.panTo(position);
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
                adminLiveReadStatusMessage.textContent = 'Requesting Firebase custom token...';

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
                adminLiveReadStatusMessage.textContent = 'Signing in to Firebase for admin read-only monitoring...';

                await signInWithCustomToken(auth, customToken);

                adminLiveReadStatusMessage.className = 'alert alert-success mt-3 mb-0';
                adminLiveReadStatusMessage.textContent = 'Firebase read-only admin monitoring connected.';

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
                        adminLiveReadStatusMessage.textContent = 'No live Firestore bus document found for the selected bus yet.';
                        return;
                    }

                    const data = snapshot.data();

                    const liveRouteId = data.route_model_id ?? data.route_id ?? '—';
                    const liveLastUpdated = data.last_location_at ?? data.last_location_updated_at ?? null;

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
                        updateBusMarker(googleMaps, data.current_latitude, data.current_longitude);
                    }

                    adminLiveReadStatusMessage.className = 'alert alert-success mt-3 mb-0';
                    adminLiveReadStatusMessage.textContent = 'Selected bus live document is updating from Firestore.';
                }, function () {
                    adminLiveReadStatusMessage.className = 'alert alert-danger mt-3 mb-0';
                    adminLiveReadStatusMessage.textContent = 'Live Firestore listener failed. Check Firebase auth/rules/config.';
                });
            } catch (error) {
                adminLiveReadStatusMessage.className = 'alert alert-danger mt-3 mb-0';
                adminLiveReadStatusMessage.textContent = error.message;
            }
        });
    </script>
@endif
@endsection