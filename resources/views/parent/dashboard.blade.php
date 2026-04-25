@extends('layouts.app')

@section('content')
<div class="container py-5">
    @if (!$parent)
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h1 class="h3 fw-bold mb-3">Parent Dashboard</h1>
                <div class="alert alert-warning mb-0">
                    No parent registration record was found for this account.
                </div>
            </div>
        </div>
    @elseif ($parent->status === 'pending')
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h1 class="h3 fw-bold mb-3">Parent Dashboard</h1>

                <p><strong>Full Name:</strong> {{ $parent->full_name }}</p>
                <p><strong>Email:</strong> {{ $parent->email }}</p>
                <p><strong>Student ID Number:</strong> {{ $parent->student_id_number }}</p>
                <p><strong>Status:</strong> <span class="badge bg-warning text-dark">Pending</span></p>

                <div class="alert alert-warning mb-4">
                    Your registration is currently pending approval. You cannot use parent features yet.
                </div>

                <a href="{{ route('parent.registration.edit') }}" class="btn btn-primary">
                    Edit Registration
                </a>
            </div>
        </div>
    @elseif ($parent->status === 'rejected')
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h1 class="h3 fw-bold mb-3">Parent Dashboard</h1>

                <p><strong>Full Name:</strong> {{ $parent->full_name }}</p>
                <p><strong>Email:</strong> {{ $parent->email }}</p>
                <p><strong>Student ID Number:</strong> {{ $parent->student_id_number }}</p>
                <p><strong>Status:</strong> <span class="badge bg-danger">Rejected</span></p>

                <div class="alert alert-danger mb-4">
                    <strong>Your registration was rejected.</strong><br>
                    Reason: {{ $parent->rejection_reason ?? 'No reason provided.' }}
                </div>

                <a href="{{ route('parent.registration.edit') }}" class="btn btn-primary">
                    Edit Registration
                </a>
            </div>
        </div>
    @else
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <h1 class="h3 fw-bold mb-1">Welcome, {{ $parent->full_name }}</h1>
                <p class="text-muted mb-0">Read-only child bus tracking</p>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3">Linked Student</h2>

                        @if ($linkedStudent)
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <div class="border rounded p-3 h-100">
                                        <div class="text-muted small">Full Name</div>
                                        <div class="fw-semibold">{{ $linkedStudent->full_name }}</div>
                                    </div>
                                </div>

                                <div class="col-sm-6">
                                    <div class="border rounded p-3 h-100">
                                        <div class="text-muted small">Student ID Number</div>
                                        <div class="fw-semibold">{{ $linkedStudent->student_id_number }}</div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-warning mb-0">
                                No linked student record was found for this parent account yet.
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3">Tracked Bus Read-Only View</h2>

                        @if ($assignedBus)
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <div class="border rounded p-3 h-100">
                                        <div class="text-muted small">Bus Name</div>
                                        <div class="fw-semibold">{{ $assignedBus->bus_name }}</div>
                                    </div>
                                </div>

                                <div class="col-sm-6">
                                    <div class="border rounded p-3 h-100">
                                        <div class="text-muted small">Route</div>
                                        <div class="fw-semibold">{{ $assignedBus->route?->route_name ?? 'No route assigned yet' }}</div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-warning mb-0">
                                No readable bus context is available yet.
                            </div>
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
            <div class="card border-0 bg-light mb-4">
                <div class="card-body">
                    <h3 class="h6 fw-bold mb-3">Live Bus Tracking</h3>

                    <div class="row g-3">
                        <div class="col-md-3">
                            <div class="border rounded p-3 bg-white h-100">
                                <div class="text-muted small">Trip Status</div>
                                <div class="fw-semibold" id="parentLiveTripStatus">Waiting for live data...</div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="border rounded p-3 bg-white h-100">
                                <div class="text-muted small">Latitude</div>
                                <div class="fw-semibold" id="parentLiveLatitude">—</div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="border rounded p-3 bg-white h-100">
                                <div class="text-muted small">Longitude</div>
                                <div class="fw-semibold" id="parentLiveLongitude">—</div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="border rounded p-3 bg-white h-100">
                                <div class="text-muted small">Speed (km/h)</div>
                                <div class="fw-semibold" id="parentLiveSpeed">—</div>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-secondary mt-3 mb-0" id="parentLiveReadStatusMessage">
                        Preparing live tracking...
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body p-0">
                    <div id="parentLiveMap" style="height: 420px; width: 100%;"></div>
                </div>
            </div>
        @endif

        <div class="card shadow-sm border-0 mb-4">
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
    @endif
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

            const parentLiveTripStatus = document.getElementById('parentLiveTripStatus');
            const parentLiveLatitude = document.getElementById('parentLiveLatitude');
            const parentLiveLongitude = document.getElementById('parentLiveLongitude');
            const parentLiveSpeed = document.getElementById('parentLiveSpeed');
            const parentLiveReadStatusMessage = document.getElementById('parentLiveReadStatusMessage');
            const mapContainer = document.getElementById('parentLiveMap');

            let map = null;
            let busMarker = null;
            let pickupPointMarkers = [];
            let pickupPointCircles = [];
            let routeStartMarker = null;
            let routeEndMarker = null;
            let routePolyline = null;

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
                const bounds = new googleMaps.LatLngBounds();
                let hasBounds = false;

                // 1. Render Route Line and Start/End Markers
                if (
                    routeStartLat !== null &&
                    routeStartLng !== null &&
                    routeEndLat !== null &&
                    routeEndLng !== null
                ) {
                    const startPos = { lat: Number(routeStartLat), lng: Number(routeStartLng) };
                    const endPos = { lat: Number(routeEndLat), lng: Number(routeEndLng) };

                    routeStartMarker = new googleMaps.Marker({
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
                        }
                    });

                    routeEndMarker = new googleMaps.Marker({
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
                        }
                    });

                    const routePath =
                        typeof routeEncodedPolyline === 'string' &&
                        routeEncodedPolyline.trim() !== '' &&
                        googleMaps.geometry &&
                        googleMaps.geometry.encoding
                            ? googleMaps.geometry.encoding.decodePath(routeEncodedPolyline)
                            : [startPos, endPos];

                    routePolyline = new googleMaps.Polyline({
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
                    hasBounds = true;
                }

                // 2. Render Pickup Points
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

                    bounds.extend(position);
                    hasBounds = true;
                });

                // 3. Finalize Map Bounds
                if (hasBounds) {
                    map.fitBounds(bounds);

                    // If there is no route polyline and only 1 pickup point, clamp the zoom
                    if (routePolyline === null && pickupPointMarkers.length === 1) {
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
                        }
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
                        parentLiveLatitude.textContent = '—';
                        parentLiveLongitude.textContent = '—';
                        parentLiveSpeed.textContent = '—';

                        parentLiveReadStatusMessage.className = 'alert alert-warning mt-3 mb-0';
                        parentLiveReadStatusMessage.textContent = 'No live bus data yet.';
                        return;
                    }

                    const data = snapshot.data();

                    parentLiveTripStatus.textContent = data.trip_status ?? '—';
                    parentLiveLatitude.textContent = data.current_latitude ?? '—';
                    parentLiveLongitude.textContent = data.current_longitude ?? '—';
                    parentLiveSpeed.textContent = data.current_speed_kmh ?? '—';

                    if (
                        data.current_latitude !== null &&
                        data.current_latitude !== undefined &&
                        data.current_longitude !== null &&
                        data.current_longitude !== undefined
                    ) {
                        updateBusMarker(googleMaps, data.current_latitude, data.current_longitude);
                    }

                    parentLiveReadStatusMessage.className = 'alert alert-success mt-3 mb-0';
                    parentLiveReadStatusMessage.textContent = 'Live bus data is updating.';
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
