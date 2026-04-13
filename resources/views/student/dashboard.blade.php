<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="{{ route('student.dashboard') }}">School Service Monitoring</a>

            <div class="ms-auto d-flex gap-2">
                <a href="{{ route('profile.edit') }}" class="btn btn-outline-light btn-sm">Profile</a>

                <form method="POST" action="{{ route('logout') }}" class="mb-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm">Log Out</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">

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

                @if (!$student)
                    <div class="card shadow-sm border-0">
                        <div class="card-body p-4">
                            <h1 class="h3 fw-bold mb-3">Student Dashboard</h1>
                            <div class="alert alert-warning mb-0">
                                No student registration record was found for this account.
                            </div>
                        </div>
                    </div>
                @else

                    @if ($student->status === 'pending')
                        <div class="card shadow-sm border-0">
                            <div class="card-body p-4">
                                <h1 class="h3 fw-bold mb-3">Student Dashboard</h1>

                                <p><strong>Full Name:</strong> {{ $student->full_name }}</p>
                                <p><strong>Student ID Number:</strong> {{ $student->student_id_number }}</p>
                                <p><strong>Email:</strong> {{ $student->email }}</p>
                                <p><strong>Contact Number:</strong> {{ $student->contact_number ?? 'N/A' }}</p>
                                <p><strong>Status:</strong> <span class="badge bg-warning text-dark">Pending</span></p>

                                <p class="mb-4"><strong>Student ID File:</strong>
                                    @if ($student->student_id_photo)
                                        <a href="{{ route('files.student-id', $student->id) }}?v={{ urlencode($student->updated_at) }}" target="_blank" class="btn btn-outline-primary btn-sm ms-2">
                                            View Current File
                                        </a>
                                    @else
                                        <span class="text-muted">No file uploaded</span>
                                    @endif
                                </p>

                                <div class="alert alert-warning">
                                    Your registration is currently pending approval. You cannot use student features yet.
                                </div>

                                <a href="{{ route('student.registration.edit') }}" class="btn btn-primary">
                                    Edit Registration
                                </a>
                            </div>
                        </div>
                    @elseif ($student->status === 'rejected')
                        <div class="card shadow-sm border-0">
                            <div class="card-body p-4">
                                <h1 class="h3 fw-bold mb-3">Student Dashboard</h1>

                                <p><strong>Full Name:</strong> {{ $student->full_name }}</p>
                                <p><strong>Student ID Number:</strong> {{ $student->student_id_number }}</p>
                                <p><strong>Email:</strong> {{ $student->email }}</p>
                                <p><strong>Contact Number:</strong> {{ $student->contact_number ?? 'N/A' }}</p>
                                <p><strong>Status:</strong> <span class="badge bg-danger">Rejected</span></p>

                                <p class="mb-4"><strong>Student ID File:</strong>
                                    @if ($student->student_id_photo)
                                        <a href="{{ route('files.student-id', $student->id) }}?v={{ urlencode($student->updated_at) }}" target="_blank" class="btn btn-outline-primary btn-sm ms-2">
                                            View Current File
                                        </a>
                                    @else
                                        <span class="text-muted">No file uploaded</span>
                                    @endif
                                </p>

                                <div class="alert alert-danger">
                                    <strong>Your registration was rejected.</strong><br>
                                    Reason: {{ $student->rejection_reason ?? 'No reason provided.' }}
                                </div>

                                <a href="{{ route('student.registration.edit') }}" class="btn btn-primary">
                                    Edit Registration
                                </a>
                            </div>
                        </div>
                    @elseif ($student->status === 'approved')

                        <div class="card shadow-sm border-0 mb-4">
                            <div class="card-body p-4">
                                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                                    <div>
                                        <h1 class="h3 fw-bold mb-1">Welcome, {{ $student->full_name }}</h1>
                                        <p class="text-muted mb-0">
                                            Student ID: <strong>{{ $student->student_id_number }}</strong>
                                        </p>
                                    </div>

                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <a href="{{ route('student.qr.index') }}" class="btn btn-outline-primary btn-sm">
                                            Open QR Groundwork
                                        </a>
                                        <span class="badge bg-success fs-6 px-3 py-2">Approved</span>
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

                        @if ($activeWaitingState)
                            <div class="card shadow-sm border-0 mb-4">
                                <div class="card-body p-4">
                                    <h2 class="h5 fw-bold mb-3">Current Active Request</h2>

                                    <div class="alert alert-info mb-3">
                                        <div><strong>Action:</strong>
                                            {{ $activeWaitingState->action_type === 'wait_request' ? 'Wait Request' : 'I’m at the Pick-up Point' }}
                                        </div>
                                        <div><strong>Bus:</strong> {{ $activeWaitingState->bus?->bus_name ?? '—' }}</div>
                                        <div><strong>Pickup Point:</strong> {{ $activeWaitingState->pickupPoint?->pickup_point_name ?? '—' }}</div>
                                        <div>
                                            <strong>Driver Response:</strong>
                                            @if ($activeWaitingState->driver_response === 'wait_5_minutes')
                                                Wait 5 minutes
                                            @elseif ($activeWaitingState->driver_response === 'wait_10_minutes')
                                                Wait 10 minutes
                                            @elseif ($activeWaitingState->driver_response === 'cannot_wait')
                                                Cannot wait
                                            @else
                                                No response yet
                                            @endif
                                        </div>
                                    </div>

                                    <form action="{{ route('student.waiting-states.clear') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-danger">
                                            Clear Current Request
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @elseif ($latestClosedCannotWaitState)
                            <div class="card shadow-sm border-0 mb-4" id="cannotWaitNoticeWrapper">
                                <div class="card-body p-4">
                                    <h2 class="h5 fw-bold mb-3">Latest Driver Response</h2>

                                    <div
                                        class="alert alert-warning mb-0 position-relative pe-5"
                                        id="cannotWaitNotice"
                                        data-notice-key="cannot_wait_{{ $latestClosedCannotWaitState->id }}_{{ optional($latestClosedCannotWaitState->driver_responded_at)->timestamp }}"
                                    >
                                        <button
                                            type="button"
                                            class="btn-close position-absolute top-0 end-0 mt-3 me-3"
                                            aria-label="Close"
                                            id="dismissCannotWaitNotice"
                                        ></button>

                                        <div><strong>Response:</strong> Cannot wait</div>
                                        <div><strong>Bus:</strong> {{ $latestClosedCannotWaitState->bus?->bus_name ?? '—' }}</div>
                                        <div><strong>Pickup Point:</strong> {{ $latestClosedCannotWaitState->pickupPoint?->pickup_point_name ?? '—' }}</div>
                                        <div class="mb-0">
                                            Your wait request was closed automatically because the driver selected <strong>Cannot wait</strong>.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="card shadow-sm border-0 mb-4">
                            <div class="card-body p-4">
                                <h2 class="h5 fw-bold mb-3">Choose a Bus</h2>

                                <form method="GET" action="{{ route('student.dashboard') }}" id="busSelectionForm">
                                    <div class="mb-0">
                                        <label for="bus_id" class="form-label">Available Buses</label>
                                        <select
                                            name="bus_id"
                                            id="bus_id"
                                            class="form-select"
                                            onchange="document.getElementById('busSelectionForm').submit();"
                                        >
                                            <option value="">Select Bus</option>
                                            @foreach ($availableBuses as $bus)
                                                <option value="{{ $bus->id }}" {{ request('bus_id') == $bus->id ? 'selected' : '' }}>
                                                    {{ $bus->bus_name }}
                                                    @if($bus->route)
                                                        — Route: {{ $bus->route->route_name }}
                                                    @endif
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </form>
                            </div>
                        </div>

                        @if ($selectedBus)
                            <div class="card border-0 bg-light mb-4">
                                <div class="card-body">
                                    <h3 class="h6 fw-bold mb-3">Live Bus Read Groundwork</h3>

                                    <div class="row g-3">
                                        <div class="col-md-3">
                                            <div class="border rounded p-3 bg-white h-100">
                                                <div class="text-muted small">Trip Status</div>
                                                <div class="fw-semibold" id="liveTripStatus">Waiting for live data...</div>
                                            </div>
                                        </div>

                                        <div class="col-md-3">
                                            <div class="border rounded p-3 bg-white h-100">
                                                <div class="text-muted small">Latitude</div>
                                                <div class="fw-semibold" id="liveLatitude">—</div>
                                            </div>
                                        </div>

                                        <div class="col-md-3">
                                            <div class="border rounded p-3 bg-white h-100">
                                                <div class="text-muted small">Longitude</div>
                                                <div class="fw-semibold" id="liveLongitude">—</div>
                                            </div>
                                        </div>

                                        <div class="col-md-3">
                                            <div class="border rounded p-3 bg-white h-100">
                                                <div class="text-muted small">Speed (km/h)</div>
                                                <div class="fw-semibold" id="liveSpeed">—</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="alert alert-secondary mt-3 mb-0" id="liveReadStatusMessage">
                                        Preparing Firebase read-only live listener...
                                    </div>
                                </div>
                            </div>

                            <div class="card shadow-sm border-0 mb-4">
                                <div class="card-body p-0">
                                    <div id="studentLiveMap" style="height: 420px; width: 100%;"></div>
                                </div>
                            </div>

                            @if ($pickupPoints->isEmpty())
                                <div class="alert alert-warning mb-0">
                                    No pickup points are available yet for this bus route.
                                </div>
                            @else
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="card border-success h-100">
                                            <div class="card-body">
                                                <h3 class="h5 fw-bold mb-3">I’m at the Pick-up Point</h3>

                                                <form action="{{ route('student.waiting-states.store') }}" method="POST" class="student-action-form">
                                                    @csrf
                                                    <input type="hidden" name="bus_id" value="{{ $selectedBus->id }}">
                                                    <input type="hidden" name="action_type" value="im_here">
                                                    <input type="hidden" name="current_latitude" class="current-latitude">
                                                    <input type="hidden" name="current_longitude" class="current-longitude">

                                                    <div class="mb-3">
                                                        <label for="im_here_pickup_point_id" class="form-label">Pickup Point</label>
                                                        <select
                                                            name="pickup_point_id"
                                                            id="im_here_pickup_point_id"
                                                            class="form-select @error('pickup_point_id') is-invalid @enderror"
                                                            required
                                                        >
                                                            <option value="">Select Pickup Point</option>
                                                            @foreach ($pickupPoints as $pickupPoint)
                                                                <option value="{{ $pickupPoint->id }}">
                                                                    {{ $pickupPoint->pickup_point_name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        @error('pickup_point_id')
                                                            <div class="invalid-feedback">{{ $message }}</div>
                                                        @enderror
                                                    </div>

                                                    <button type="submit" class="btn btn-success w-100 fw-semibold">
                                                        I’m at the Pick-up Point
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="card border-warning h-100">
                                            <div class="card-body">
                                                <h3 class="h5 fw-bold mb-3">Wait for Me</h3>

                                                <form action="{{ route('student.waiting-states.store') }}" method="POST" class="student-action-form">
                                                    @csrf
                                                    <input type="hidden" name="bus_id" value="{{ $selectedBus->id }}">
                                                    <input type="hidden" name="action_type" value="wait_request">
                                                    <input type="hidden" name="current_latitude" class="current-latitude">
                                                    <input type="hidden" name="current_longitude" class="current-longitude">

                                                    <div class="mb-3">
                                                        <label for="wait_pickup_point_id" class="form-label">Pickup Point</label>
                                                        <select
                                                            name="pickup_point_id"
                                                            id="wait_pickup_point_id"
                                                            class="form-select @error('pickup_point_id') is-invalid @enderror"
                                                            required
                                                        >
                                                            <option value="">Select Pickup Point</option>
                                                            @foreach ($pickupPoints as $pickupPoint)
                                                                <option value="{{ $pickupPoint->id }}">
                                                                    {{ $pickupPoint->pickup_point_name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        @error('pickup_point_id')
                                                            <div class="invalid-feedback">{{ $message }}</div>
                                                        @enderror
                                                    </div>

                                                    <button type="submit" class="btn btn-warning w-100 text-white fw-semibold">
                                                        Wait for Me (5–10 mins)
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endif
                    @endif

                @endif
            </div>
        </div>
    </div>

    @if ($student && $student->status === 'approved')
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
                        script.src = `https://maps.googleapis.com/maps/api/js?key=${apiKey}`;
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

                const url = new URL(window.location.href);
                const hasBusId = url.searchParams.has('bus_id');

                if (hasBusId) {
                    url.searchParams.delete('bus_id');
                    window.history.replaceState({}, document.title, url.pathname);
                }

                const cannotWaitNotice = document.getElementById('cannotWaitNotice');
                const dismissCannotWaitNotice = document.getElementById('dismissCannotWaitNotice');
                const cannotWaitNoticeWrapper = document.getElementById('cannotWaitNoticeWrapper');
                const studentId = @json($student?->id);

                if (cannotWaitNotice && cannotWaitNoticeWrapper && studentId) {
                    const noticeKey = cannotWaitNotice.dataset.noticeKey;
                    const storageKey = `dismissed_student_notice_key_${studentId}`;
                    const dismissedKey = localStorage.getItem(storageKey);

                    if (dismissedKey === noticeKey) {
                        cannotWaitNoticeWrapper.style.display = 'none';
                    }

                    if (dismissCannotWaitNotice) {
                        dismissCannotWaitNotice.addEventListener('click', function () {
                            localStorage.setItem(storageKey, noticeKey);
                            cannotWaitNoticeWrapper.style.display = 'none';
                        });
                    }
                }

                const studentActionForms = document.querySelectorAll('.student-action-form');

                studentActionForms.forEach(function (form) {
                    form.addEventListener('submit', function (event) {
                        event.preventDefault();

                        if (!navigator.geolocation) {
                            alert('Geolocation is not supported by your browser.');
                            return;
                        }

                        const latitudeInput = form.querySelector('.current-latitude');
                        const longitudeInput = form.querySelector('.current-longitude');

                        navigator.geolocation.getCurrentPosition(
                            function (position) {
                                latitudeInput.value = position.coords.latitude;
                                longitudeInput.value = position.coords.longitude;
                                form.submit();
                            },
                            function () {
                                alert('Location access is required for this action.');
                            },
                            {
                                enableHighAccuracy: true,
                                timeout: 10000,
                                maximumAge: 0
                            }
                        );
                    });
                });

                const selectedBusId = @json($selectedBus?->id);
                const studentBarangayId = @json($student?->barangay_id);
                const googleMapsApiKey = @json(config('services.google_maps.api_key'));
                const pickupPoints = @json($pickupPointsForMap);
                const liveTripStatus = document.getElementById('liveTripStatus');
                const liveLatitude = document.getElementById('liveLatitude');
                const liveLongitude = document.getElementById('liveLongitude');
                const liveSpeed = document.getElementById('liveSpeed');
                const liveReadStatusMessage = document.getElementById('liveReadStatusMessage');
                const mapContainer = document.getElementById('studentLiveMap');

                let map = null;
                let busMarker = null;
                let pickupPointMarkers = [];
                let pickupPointCircles = [];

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

                    if (pickupPointMarkers.length > 0) {
                        const bounds = new googleMaps.LatLngBounds();

                        pickupPointMarkers.forEach(function (marker) {
                            bounds.extend(marker.getPosition());
                        });

                        map.fitBounds(bounds);

                        if (pickupPointMarkers.length === 1) {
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

                if (!selectedBusId || !studentBarangayId || !liveReadStatusMessage || !mapContainer) {
                    return;
                }

                try {
                    liveReadStatusMessage.className = 'alert alert-info mt-3 mb-0';
                    liveReadStatusMessage.textContent = 'Loading Google Maps...';

                    const googleMaps = await loadGoogleMapsApi(googleMapsApiKey);
                    buildMap(googleMaps);

                    liveReadStatusMessage.className = 'alert alert-info mt-3 mb-0';
                    liveReadStatusMessage.textContent = 'Requesting Firebase custom token...';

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

                    liveReadStatusMessage.className = 'alert alert-info mt-3 mb-0';
                    liveReadStatusMessage.textContent = 'Signing in to Firebase for read-only live tracking...';

                    await signInWithCustomToken(auth, customToken);

                    liveReadStatusMessage.className = 'alert alert-success mt-3 mb-0';
                    liveReadStatusMessage.textContent = 'Firebase read-only live listener connected.';

                    const liveBusDocRef = doc(
                        db,
                        'barangays',
                        String(studentBarangayId),
                        'live_buses',
                        String(selectedBusId)
                    );

                    onSnapshot(liveBusDocRef, function (snapshot) {
                        if (!snapshot.exists()) {
                            liveTripStatus.textContent = 'No live trip data yet';
                            liveLatitude.textContent = '—';
                            liveLongitude.textContent = '—';
                            liveSpeed.textContent = '—';

                            liveReadStatusMessage.className = 'alert alert-warning mt-3 mb-0';
                            liveReadStatusMessage.textContent = 'No live Firestore bus document found for the selected bus yet.';
                            return;
                        }

                        const data = snapshot.data();

                        liveTripStatus.textContent = data.trip_status ?? '—';
                        liveLatitude.textContent = data.current_latitude ?? '—';
                        liveLongitude.textContent = data.current_longitude ?? '—';
                        liveSpeed.textContent = data.current_speed_kmh ?? '—';

                        if (
                            data.current_latitude !== null &&
                            data.current_latitude !== undefined &&
                            data.current_longitude !== null &&
                            data.current_longitude !== undefined
                        ) {
                            updateBusMarker(googleMaps, data.current_latitude, data.current_longitude);
                        }

                        liveReadStatusMessage.className = 'alert alert-success mt-3 mb-0';
                        liveReadStatusMessage.textContent = 'Live bus document is updating from Firestore.';
                    }, function () {
                        liveReadStatusMessage.className = 'alert alert-danger mt-3 mb-0';
                        liveReadStatusMessage.textContent = 'Live Firestore listener failed. Check Firebase auth/rules/config.';
                    });
                } catch (error) {
                    liveReadStatusMessage.className = 'alert alert-danger mt-3 mb-0';
                    liveReadStatusMessage.textContent = error.message;
                }
            });
        </script>
    @endif
</body>
</html>