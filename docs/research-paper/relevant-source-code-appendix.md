System Architecture Note

The School Service Monitoring System uses Laravel 12, Blade, Bootstrap, and MySQL. MySQL is the permanent source of truth. Laravel performs authentication, validation, authorization, database writes, audit logging, and notification processing. Firestore is used only for read-only live bus tracking by authorized clients. The code below contains selected representative excerpts from the actual project source. Ellipses are not presented as executable code; each excerpt identifies the complete source file where the full implementation can be inspected.

A.1 User Login and Authentication

Purpose. Validates credentials, applies login rate limiting, creates the authenticated session, and blocks unauthorized role access through middleware.

Primary files:

- app/Http/Requests/Auth/LoginRequest.php
- app/Http/Controllers/Auth/AuthenticatedSessionController.php
- app/Http/Middleware/RoleMiddleware.php
- routes/auth.php
- resources/views/auth/login.blade.php

// app/Http/Requests/Auth/LoginRequest.php
public function rules(): array
{
    return [
        'email' => ['required', 'string', 'email'],
        'password' => ['required', 'string'],
    ];
}

public function authenticate(): void
{
    $this->ensureIsNotRateLimited();

    if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
        RateLimiter::hit($this->throttleKey(), self::DECAY_SECONDS);

        throw ValidationException::withMessages([
            'email' => trans('auth.failed'),
        ]);
    }

    RateLimiter::clear($this->throttleKey());
}

// app/Http/Controllers/Auth/AuthenticatedSessionController.php
public function store(LoginRequest $request): RedirectResponse
{
    $request->authenticate();
    $request->session()->regenerate();

    $user = Auth::user();

    if (! $user->is_active && ! $this->inactiveDriverCanFinishActiveTrip($user)) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return back()->withErrors([
            'email' => 'Your account is inactive.',
        ])->onlyInput('email');
    }

    return redirect()->intended(route('dashboard', absolute: false));
}

A.2 Driver Trip Start and End

Purpose. Allows only a Driver with an assigned available bus and route to start a trip. Transactions and row locks prevent duplicate active trips. Ending a trip updates its status, closes related waiting states, records an audit log, and synchronizes the final state to Firestore.

Primary files:

- app/Http/Controllers/Driver/DriverTripController.php
- app/Models/Trip.php
- database/migrations/2026_04_01_151047_create_trips_table.php
- routes/web.php
- routes/api.php

// Selected logic from DriverTripController::start()
$validated = $request->validate([
    'trip_direction' => 'required|in:outbound,return',
    'notes' => 'nullable|string|max:500',
]);

$startResult = DB::transaction(function () use ($user, $driver, $bus, $validated): array {
    $lockedDriver = Driver::whereKey($driver->id)->lockForUpdate()->firstOrFail();
    $lockedBus = Bus::whereKey($bus->id)->lockForUpdate()->firstOrFail();

    $existingDriverTrip = Trip::where('driver_id', $driver->id)
        ->where('trip_status', 'active')->whereNull('ended_at')->exists();
    $existingBusTrip = Trip::where('bus_id', $lockedBus->id)
        ->where('trip_status', 'active')->whereNull('ended_at')->exists();

    if ($existingDriverTrip || $existingBusTrip) {
        return ['error' => 'A driver or bus active trip already exists.'];
    }

    return ['trip' => Trip::create([
        'barangay_id' => $user->barangay_id,
        'driver_id' => $driver->id,
        'bus_id' => $lockedBus->id,
        'route_model_id' => $lockedBus->route_id,
        'trip_status' => 'active',
        'trip_direction' => $validated['trip_direction'],
        'started_at' => now(),
        'ended_at' => null,
        'notes' => $validated['notes'] ?? null,
    ])];
}, 3);

// Selected logic from DriverTripController::end()
$ended = DB::transaction(function () use ($trip, $driver): bool {
    $lockedTrip = Trip::whereKey($trip->id)
        ->where('driver_id', $driver->id)
        ->where('trip_status', 'active')
        ->whereNull('ended_at')
        ->lockForUpdate()->first();

    if (! $lockedTrip) {
        return false;
    }

    $endedAt = now();
    $lockedTrip->update(['trip_status' => 'ended', 'ended_at' => $endedAt]);

    StudentWaitingState::where('bus_id', $lockedTrip->bus_id)
        ->whereIn('action_type', ['wait_request', 'im_here'])
        ->where('is_active', true)
        ->update(['is_active' => false, 'completed_at' => $endedAt]);

    return true;
}, 3);

$this->liveTrackingFirestoreService->syncTripEnded($trip->fresh());

A.3 Driver GPS Location Update

Purpose. The Driver browser or mobile application obtains GPS coordinates. Laravel accepts updates only from a Driver with an active trip, validates coordinate ranges, checks speed safety, synchronizes live data to Firestore, and stores the last-update timestamp in MySQL.

Primary files:

- resources/views/driver/dashboard.blade.php
- app/Http/Controllers/Driver/DriverLocationController.php
- app/Services/Firestore/LiveTrackingFirestoreService.php
- routes/web.php
- routes/api.php

// Selected client logic from resources/views/driver/dashboard.blade.php
navigator.geolocation.getCurrentPosition(async function (position) {
    const latitude = position.coords.latitude;
    const longitude = position.coords.longitude;
    const automaticSpeedKmh = position.coords.speed === null
        ? null
        : Number((position.coords.speed * 3.6).toFixed(2));

    await fetch(driverLocationForm.action, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': driverLocationForm.querySelector('input[name="_token"]').value,
        },
        body: JSON.stringify({
            latitude,
            longitude,
            speed_kmh: automaticSpeedKmh,
            location_accuracy_meters: position.coords.accuracy,
        }),
    });
});

// Selected server logic from DriverLocationController::update()
$validated = $request->validate([
    'latitude' => 'required|numeric|between:-90,90',
    'longitude' => 'required|numeric|between:-180,180',
    'speed_kmh' => 'nullable|numeric|min:0|max:300',
    'location_accuracy_meters' => 'nullable|numeric|min:0|max:10000',
]);

$activeTrip = Trip::where('driver_id', $driver->id)
    ->where('trip_status', 'active')->whereNull('ended_at')->latest('id')->first();

if (! $activeTrip) {
    return response()->json(['success' => false,
        'message' => 'No active trip was found for location update.'], 422);
}

$this->liveTrackingFirestoreService->syncDriverLocation(
    $activeTrip,
    (float) $validated['latitude'],
    (float) $validated['longitude'],
    $speedKmh,
    $operationalStatus,
    $operationalStatusContext
);

$activeTrip->update(['last_location_at' => now()]);

A.4 Student and Parent Bus Location Retrieval

Purpose. An authenticated Student or Parent requests a Firebase custom token from Laravel and then attaches a read-only Firestore snapshot listener to the authorized bus document. The map updates when the Driver sends a new location.

Primary files:

- app/Http/Controllers/Firebase/FirebaseTokenController.php
- app/Services/Firebase/FirebaseCustomTokenService.php
- resources/views/student/dashboard.blade.php
- resources/views/parent/dashboard.blade.php
- firestore.rules

// Selected logic from resources/views/student/dashboard.blade.php
const response = await fetch(firebaseCustomTokenUrl, {
    method: 'POST',
    headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
    },
});
const payload = await response.json();

const app = initializeApp(payload.firebase);
const auth = getAuth(app);
await signInWithCustomToken(auth, payload.token);

const db = getFirestore(app);
const liveBusDocRef = doc(
    db,
    'barangays', String(studentBarangayId),
    'live_buses', String(selectedBusId)
);

onSnapshot(liveBusDocRef, function (snapshot) {
    if (! snapshot.exists()) return;

    const data = snapshot.data();
    liveTripStatus.textContent = data.trip_status ?? 'N/A';
    liveSpeed.textContent = data.current_speed_kmh ?? 'N/A';
    updateBusMarker(data.current_latitude, data.current_longitude);
});

The Parent dashboard uses the same authenticated, read-only listener pattern but is restricted to the bus associated with the linked approved Student.

A.5 Student Wait / I'm Here Request

Purpose. An approved Student submits either wait_request or im_here. The controller validates the selected bus and pickup point, applies same-barangay and route restrictions, updates the waiting state, logs the action, and notifies the appropriate Driver.

Primary files:

- app/Http/Controllers/StudentWaitingStateController.php
- app/Models/StudentWaitingState.php
- database/migrations/2026_03_31_140847_create_student_waiting_states_table.php
- resources/views/student/dashboard.blade.php

// Selected logic from StudentWaitingStateController::store()
$validated = $request->validate([
    'action_type' => 'required|in:wait_request,im_here',
    'bus_id' => 'required|integer|exists:buses,id',
    'pickup_point_id' => 'required|integer|exists:pickup_points,id',
    'latitude' => 'nullable|required_if:action_type,im_here|numeric|between:-90,90',
    'longitude' => 'nullable|required_if:action_type,im_here|numeric|between:-180,180',
]);

$bus = Bus::whereKey($validated['bus_id'])
    ->where('barangay_id', $user->barangay_id)
    ->where('status', 'available')->firstOrFail();

$waitingState = StudentWaitingState::updateOrCreate(
    ['student_id' => $student->id],
    [
        'barangay_id' => $user->barangay_id,
        'bus_id' => $bus->id,
        'route_model_id' => $bus->route_id,
        'pickup_point_id' => $validated['pickup_point_id'],
        'action_type' => $validated['action_type'],
        'is_active' => true,
        'requested_at' => now(),
        'completed_at' => null,
    ]
);

Note: the complete controller also verifies Student approval, schedule/trip availability, pickup-point ownership, and proximity for the im_here action before saving.

A.6 Driver Wait Request Response

Purpose. The Driver may answer only a waiting request assigned to the Driver's operational bus. Allowed responses are five minutes, ten minutes, or cannot wait. Transaction locking prevents duplicate responses, and the Student/Parent receives a notification.

Primary files:

- app/Http/Controllers/Driver/DriverWaitingStateController.php
- resources/views/driver/dashboard.blade.php
- app/Services/NotificationEventService.php

// Selected logic from DriverWaitingStateController::respond()
if ($studentWaitingState->bus_id !== $operationalBusId) {
    abort(403, 'Unauthorized action.');
}

$validated = $request->validate([
    'driver_response' => 'required|in:wait_5_minutes,wait_10_minutes,cannot_wait',
]);

$responseResult = DB::transaction(function () use (
    $studentWaitingState, $operationalBusId, $validated, $driver
): string {
    $lockedState = StudentWaitingState::whereKey($studentWaitingState->id)
        ->lockForUpdate()->firstOrFail();

    if ($lockedState->bus_id !== $operationalBusId || ! $lockedState->is_active) {
        return 'unauthorized';
    }

    $updateData = [
        'driver_response' => $validated['driver_response'],
        'driver_responded_at' => now(),
    ];

    if ($validated['driver_response'] === 'cannot_wait') {
        $updateData['is_active'] = false;
        $updateData['completed_at'] = now();
    }

    $lockedState->update($updateData);
    return 'updated';
}, 3);

A.7 Student QR Code Generation and Display

Purpose. Only an approved Student can generate a single active, one-time QR token. The token is SHA-256 encoded and expires after two minutes. The Blade view renders the token as a QR image.

Primary files:

- app/Http/Controllers/StudentQrController.php
- app/Models/StudentQrToken.php
- resources/views/student/qr/index.blade.php
- database/migrations/2026_04_01_142149_create_student_qr_tokens_table.php

// StudentQrController::refresh()
StudentQrToken::where('student_id', $student->id)
    ->where('is_active', true)
    ->update(['is_active' => false]);

StudentQrToken::create([
    'barangay_id' => $student->barangay_id,
    'student_id' => $student->id,
    'token' => hash('sha256', $student->id . '|' . Str::uuid() . '|' . now()->timestamp),
    'expires_at' => now()->addMinutes(2),
    'used_at' => null,
    'is_active' => true,
]);

// resources/views/student/qr/index.blade.php
const qrToken = @json($activeQrToken->token);
new QRCode(document.getElementById('studentQrCode'), {
    text: qrToken,
    width: 220,
    height: 220,
});

A.8 Driver QR Scanning and Boarding Verification

Purpose. The dashboard reads the QR through the camera or an uploaded image. Laravel then validates the token, Student status, barangay, bus/route, active trip, expiry, and previous use before creating a Boarding Log and consuming the token.

Primary files:

- resources/views/driver/dashboard.blade.php
- app/Http/Controllers/Driver/DriverQrValidationController.php
- app/Models/BoardingLog.php
- app/Models/StudentQrToken.php
- database/migrations/2026_04_01_125204_create_boarding_logs_table.php

// Selected scanner logic from resources/views/driver/dashboard.blade.php
html5QrCode = new Html5Qrcode('qr-reader');
await html5QrCode.start(
    { facingMode: 'environment' },
    { fps: 10, qrbox: 220 },
    function (decodedText) {
        handleScannedToken(decodedText, 'qr');
    }
);

// Selected validation from DriverQrValidationController::store()
$validated = $request->validate([
    'qr_token' => 'required|string|size:64',
    'scan_source' => 'nullable|in:qr,manual',
]);

$qrToken = StudentQrToken::with('student')
    ->where('token', $validated['qr_token'])->first();

if (! $qrToken || $qrToken->used_at !== null || ! $qrToken->is_active
    || $qrToken->expires_at <= now()) {
    return response()->json([
        'success' => false,
        'message' => 'QR token is invalid, inactive, expired, or already used.',
    ], 422);
}

// The full method locks the Trip, Student, and QR token rows, creates the
// BoardingLog, marks the QR token used, closes the waiting state, writes an
// AuditLog, and sends Student/Parent boarding notifications.

A.9 Overspeed and Safety Monitoring

Purpose. Driver speed is evaluated against the barangay-configured limit. The system requires reliable GPS accuracy and consecutive samples, applies a cooldown to avoid duplicate alerts, saves the event, creates an audit record, and notifies administrators.

Primary files:

- app/Http/Controllers/Driver/DriverLocationController.php
- app/Models/OverspeedEvent.php
- app/Http/Controllers/Admin/AdminOverspeedController.php
- resources/views/admin/overspeed/index.blade.php
- database/migrations/2026_04_22_000001_create_overspeed_events_table.php

// Selected logic from DriverLocationController::logOverspeedEventIfNeeded()
if (! $this->isReliableSpeedSample(
    $speedKmh, $speedLimitKmh, $locationAccuracyMeters
)) {
    Cache::forget($candidateKey);
    return false;
}

$hasRecentOverspeedEvent = OverspeedEvent::where('trip_id', $activeTrip->id)
    ->where('driver_id', $driver->id)
    ->where('detected_at', '>=', now()->subSeconds(OverspeedEvent::COOLDOWN_SECONDS))
    ->exists();

if ($hasRecentOverspeedEvent) {
    return false;
}

$overspeedEvent = OverspeedEvent::create([
    'barangay_id' => $activeTrip->barangay_id,
    'trip_id' => $activeTrip->id,
    'driver_id' => $driver->id,
    'bus_id' => $activeTrip->bus_id,
    'speed_kmh' => $speedKmh,
    'speed_limit_kmh' => $speedLimitKmh,
    'latitude' => $latitude,
    'longitude' => $longitude,
    'detected_at' => now(),
]);

$this->notifyOverspeedAlert($overspeedEvent, $driver, $activeTrip);

A.10 Notifications

Purpose. Notification events are first stored in MySQL for an in-application inbox and auditability, deduplicated by a unique key, and then delivered through Firebase Cloud Messaging (FCM). Failed delivery is recorded instead of silently discarded.

Primary files:

- app/Services/NotificationEventService.php
- app/Services/FcmService.php
- app/Models/NotificationEvent.php
- app/Http/Controllers/NotificationInboxController.php
- resources/views/notifications/index.blade.php
- resources/views/partials/fcm-init.blade.php

// Selected logic from NotificationEventService::sendOnce()
$dedupeKey = $this->buildDedupeKey(
    $type, $userId, $tripId, $pickupPointId, $data
);

$event = NotificationEvent::create([
    'barangay_id' => $barangayId,
    'trip_id' => $tripId,
    'user_id' => $userId,
    'type' => $type,
    'dedupe_key' => $dedupeKey,
    'title' => $title,
    'body' => $body,
    'data' => $data ?: null,
]);

try {
    $result = $this->fcmService->sendToUser($userId, $title, $body, $data);
    $event->update(['sent_at' => now()]);
} catch (Throwable $exception) {
    $event->update([
        'failed_at' => now(),
        'failure_reason' => $exception->getMessage(),
    ]);
}

A.11 Admin User and Transportation Management

Purpose. Role-protected Admin routes provide management of Students, Parents, Drivers, Buses, Routes, Schedules, Pickup Points, announcements, trip history, and safety records. Controllers enforce same-barangay scope and explicit validation.

Primary files:

- routes/web.php
- app/Http/Controllers/Admin/StudentManagementController.php
- app/Http/Controllers/Admin/ParentManagementController.php
- app/Http/Controllers/Admin/DriverManagementController.php
- app/Http/Controllers/Admin/BusManagementController.php
- app/Http/Controllers/Admin/RouteManagementController.php
- app/Http/Controllers/Admin/ScheduleManagementController.php
- app/Http/Controllers/Admin/PickupPointManagementController.php
- resources/views/admin/

// Selected route definitions from routes/web.php
Route::middleware(['auth', 'auth.nocache', 'privacy.terms'])->group(function () {
    Route::middleware(['role:admin'])->prefix('admin')->group(function () {
        Route::get('/students', [StudentManagementController::class, 'index']);
        Route::post('/students/{student}/approve', [StudentManagementController::class, 'approve']);
        Route::post('/students/{student}/deactivate', [StudentManagementController::class, 'deactivate']);

        Route::get('/drivers', [DriverManagementController::class, 'index']);
        Route::post('/drivers', [DriverManagementController::class, 'store']);
        Route::put('/drivers/{driver}', [DriverManagementController::class, 'update']);

        Route::get('/buses', [BusManagementController::class, 'index']);
        Route::post('/buses', [BusManagementController::class, 'store']);
        Route::put('/buses/{bus}', [BusManagementController::class, 'update']);

        Route::get('/routes', [RouteManagementController::class, 'index']);
        Route::get('/schedules', [ScheduleManagementController::class, 'index']);
        Route::get('/pickup-points', [PickupPointManagementController::class, 'index']);
    });
});

A.12 Google Maps Integration

Purpose. Google Maps JavaScript API displays live bus and route markers. The server-side Google Routes API computes road-following route polylines and legs without exposing the backend API key to the browser.

Primary files:

- app/Services/Maps/GoogleRoutesService.php
- resources/views/student/dashboard.blade.php
- resources/views/parent/dashboard.blade.php
- resources/views/driver/dashboard.blade.php
- resources/views/admin/live-monitoring/index.blade.php
- config/services.php

// GoogleRoutesService::computeRouteData()
$response = Http::timeout(15)
    ->acceptJson()
    ->withHeaders([
        'Content-Type' => 'application/json',
        'X-Goog-Api-Key' => config('services.google_routes.api_key'),
        'X-Goog-FieldMask' => 'routes.polyline.encodedPolyline,routes.legs',
    ])
    ->post('https://routes.googleapis.com/directions/v2:computeRoutes', $payload);

if (! $response->successful()) {
    throw new RuntimeException('Google Routes API request failed.');
}

return [
    'polyline' => data_get($response->json(), 'routes.0.polyline.encodedPolyline'),
    'legs' => data_get($response->json(), 'routes.0.legs', []),
];

// Representative Google Maps display logic used by dashboard views
const map = new google.maps.Map(document.getElementById('liveMap'), {
    center: { lat: Number(latitude), lng: Number(longitude) },
    zoom: 16,
    mapTypeControl: false,
});

const busMarker = new google.maps.Marker({
    map,
    position: { lat: Number(latitude), lng: Number(longitude) },
    title: 'Live Bus Location',
});

