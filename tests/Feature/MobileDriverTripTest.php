<?php

use App\Models\AuditLog;
use App\Models\Barangay;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\NotificationEvent;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Models\User;
use App\Services\FcmService;
use App\Services\Firestore\LiveTrackingFirestoreService;
use App\Services\NotificationEventService;
use App\Services\StudentWaitingStateLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('requires a bearer token for mobile driver trip actions', function () {
    $this->postJson('/api/mobile/driver/trips/start')
        ->assertUnauthorized();

    $this->postJson('/api/mobile/driver/trips/end')
        ->assertUnauthorized();
});

it('rejects non-driver users for mobile driver trip actions', function () {
    $barangay = mobileDriverTripBarangay();
    $studentUser = mobileDriverTripUser('student', $barangay->id);
    $token = $studentUser->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/driver/trips/start', [
            'trip_direction' => 'outbound',
        ])
        ->assertForbidden()
        ->assertJsonPath('message', 'Only driver accounts can access this mobile endpoint.');

    $this->withToken($token)
        ->postJson('/api/mobile/driver/trips/end')
        ->assertForbidden()
        ->assertJsonPath('message', 'Only driver accounts can access this mobile endpoint.');
});

it('rejects a mobile driver with no driver profile', function () {
    $barangay = mobileDriverTripBarangay();
    $driverUser = mobileDriverTripUser('driver', $barangay->id);
    $token = $driverUser->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/driver/trips/start', [
            'trip_direction' => 'outbound',
        ])
        ->assertNotFound()
        ->assertJsonPath('message', 'No driver profile was found for this account.');

    $this->withToken($token)
        ->postJson('/api/mobile/driver/trips/end')
        ->assertNotFound()
        ->assertJsonPath('message', 'No driver profile was found for this account.');
});

it('rejects a mobile driver with no assigned bus', function () {
    $barangay = mobileDriverTripBarangay();
    $driverUser = mobileDriverTripUser('driver', $barangay->id);
    mobileDriverTripDriver($barangay->id, $driverUser->id, null);
    $token = $driverUser->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/driver/trips/start', [
            'trip_direction' => 'outbound',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'You do not have an assigned bus yet.');
});

it('starts a mobile driver trip successfully', function () {
    $context = mobileDriverTripContext();
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) {
        $mock->shouldReceive('syncTripStarted')->once()->andReturnNull();
    });

    $this->withToken($token)
        ->postJson('/api/mobile/driver/trips/start', [
            'trip_direction' => 'outbound',
            'notes' => 'Started from mobile.',
        ])
        ->assertOk()
        ->assertJsonPath('message', 'Trip started successfully. Firestore live tracking groundwork synced successfully.')
        ->assertJsonPath('trip.driver_id', $context['driver']->id)
        ->assertJsonPath('trip.bus_id', $context['bus']->id)
        ->assertJsonPath('trip.route_model_id', $context['route']->id)
        ->assertJsonPath('trip.trip_status', 'active')
        ->assertJsonPath('trip.trip_direction', 'outbound')
        ->assertJsonPath('trip.notes', 'Started from mobile.');

    $this->assertDatabaseHas('trips', [
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
        'notes' => 'Started from mobile.',
    ]);

    $this->assertDatabaseHas('audit_logs', [
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'action_type' => 'trip_started',
    ]);
});

it('prevents duplicate active mobile driver trips', function () {
    $context = mobileDriverTripContext();
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
        'started_at' => now()->subMinutes(5),
        'ended_at' => null,
    ]);

    $this->withToken($token)
        ->postJson('/api/mobile/driver/trips/start', [
            'trip_direction' => 'return',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'You already have an active trip.');

    expect(Trip::query()->where('driver_id', $context['driver']->id)->count())->toBe(1);
});

it('ends an active mobile driver trip successfully', function () {
    $context = mobileDriverTripContext();
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;
    $trip = mobileDriverTripActiveTrip($context);

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) use ($trip) {
        $mock->shouldReceive('syncTripEnded')
            ->once()
            ->withArgs(fn ($syncedTrip) => $syncedTrip->id === $trip->id)
            ->andReturnNull();
    });

    $this->withToken($token)
        ->postJson('/api/mobile/driver/trips/end')
        ->assertOk()
        ->assertJsonPath('message', 'Trip ended successfully. Firestore live tracking groundwork synced successfully.')
        ->assertJsonPath('trip.id', $trip->id)
        ->assertJsonPath('trip.trip_status', 'ended');

    $this->assertDatabaseHas('trips', [
        'id' => $trip->id,
        'trip_status' => 'ended',
    ]);

    expect(Trip::find($trip->id)->ended_at)->not->toBeNull()
        ->and(AuditLog::where('trip_id', $trip->id)->where('action_type', 'trip_ended')->exists())->toBeTrue();
});

it('ends a trip safely while the additive waiting lifecycle migration is pending', function () {
    $context = mobileDriverTripContext();
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;
    $trip = mobileDriverTripActiveTrip($context);

    Schema::dropIfExists('student_waiting_state_messages');
    Schema::table('student_waiting_states', function (Blueprint $table): void {
        $table->dropForeign(['trip_id']);
        $table->dropForeign(['driver_id']);
        $table->dropIndex('waiting_states_trip_active_index');
        $table->dropIndex('waiting_states_active_expiry_index');
        $table->dropIndex('waiting_states_lifecycle_status_index');
    });
    Schema::table('student_waiting_states', function (Blueprint $table): void {
        $table->dropColumn(['trip_id', 'driver_id', 'lifecycle_status', 'expires_at']);
    });

    $studentUser = mobileDriverTripUser('student', $context['barangay']->id);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'barangay_id' => $context['barangay']->id,
        'student_id_number' => 'MDT-PENDING-' . fake()->unique()->numberBetween(10000, 99999),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Pending Lifecycle Student',
        'email' => 'pending-lifecycle-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09174444444',
        'student_id_photo' => 'private/student-id.jpg',
        'status' => 'approved',
        'is_approved' => true,
    ]);
    $pickupPoint = PickupPoint::create([
        'barangay_id' => $context['barangay']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_name' => 'Pending Lifecycle Pickup',
    ]);

    $waitingState = StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $student->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $pickupPoint->id,
        'action_type' => 'wait_request',
        'requested_at' => now(),
        'is_active' => true,
    ]);

    app(StudentWaitingStateLifecycleService::class)
        ->applyTimedResponse($waitingState, 'wait_5_minutes', now());
    $waitingState->refresh();

    expect($waitingState->driver_response)->toBe('wait_5_minutes')
        ->and($waitingState->is_active)->toBeTrue();

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) use ($trip) {
        $mock->shouldReceive('syncTripEnded')
            ->once()
            ->withArgs(fn ($syncedTrip) => $syncedTrip->id === $trip->id)
            ->andReturnNull();
    });

    $this->withToken($token)
        ->postJson('/api/mobile/driver/trips/end')
        ->assertOk()
        ->assertJsonPath('trip.trip_status', 'ended');

    $waitingState->refresh();

    expect($waitingState->is_active)->toBeFalse()
        ->and($waitingState->completed_at)->not->toBeNull();
});

it('revokes mobile access after an inactive driver ends the current active trip', function () {
    $context = mobileDriverTripContext();
    $context['driverUser']->update(['is_active' => false]);
    $context['driver']->update(['is_active' => false]);
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;
    $trip = mobileDriverTripActiveTrip($context);

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) use ($trip) {
        $mock->shouldReceive('syncTripEnded')
            ->once()
            ->withArgs(fn ($syncedTrip) => $syncedTrip->id === $trip->id)
            ->andReturnNull();
    });

    $this->withToken($token)
        ->postJson('/api/mobile/driver/trips/end')
        ->assertOk()
        ->assertJsonPath('account_inactive_after_trip', true)
        ->assertJsonPath('trip.id', $trip->id)
        ->assertJsonPath('trip.trip_status', 'ended');

    expect($context['driverUser']->tokens()->count())->toBe(0);

    auth()->forgetGuards();

    $this->withToken($token)
        ->getJson('/api/mobile/driver/dashboard')
        ->assertUnauthorized();
});

it('rejects ending a mobile driver trip when no active trip exists', function () {
    $context = mobileDriverTripContext();
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/driver/trips/end')
        ->assertUnprocessable()
        ->assertJsonPath('message', 'No active trip was found.');
});

it('rejects starting a trip when the assigned bus is not available', function () {
    $context = mobileDriverTripContext();
    $context['bus']->update(['status' => 'maintenance']);
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/driver/trips/start', [
            'trip_direction' => 'outbound',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'You cannot start a trip because your assigned bus is not available.');

    expect(Trip::query()->where('driver_id', $context['driver']->id)->count())->toBe(0);
});

it('keeps existing web driver trip routes redirecting', function () {
    $context = mobileDriverTripContext();

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) {
        $mock->shouldReceive('syncTripStarted')->once()->andReturnNull();
    });

    $this->actingAs($context['driverUser'])
        ->post(route('driver.trips.start'), [
            'trip_direction' => 'outbound',
        ])
        ->assertRedirect(route('driver.dashboard'));
});

it('shows a bus unavailable message instead of the web start trip form when no active trip exists', function () {
    $context = mobileDriverTripContext();
    $context['bus']->update(['status' => 'maintenance']);

    $this->actingAs($context['driverUser'])
        ->get(route('driver.dashboard'))
        ->assertOk()
        ->assertSee('Mobile Driver Trip Bus is under maintenance.')
        ->assertSee('Start Trip is disabled until the Company Admin marks this bus as available again.')
        ->assertSee('Live tracking unavailable')
        ->assertDontSee('id="driverStartTripForm"', false)
        ->assertDontSee('id="driverMap"', false);
});

it('keeps the web end trip action visible when bus status changes during an active trip', function () {
    $context = mobileDriverTripContext();
    $trip = mobileDriverTripActiveTrip($context);
    $context['bus']->update(['status' => 'not_available']);

    $this->actingAs($context['driverUser'])
        ->get(route('driver.dashboard'))
        ->assertOk()
        ->assertSee('Mobile Driver Trip Bus is not available right now.')
        ->assertSee('Current-trip tools will stay available until you end this trip.')
        ->assertSee('End Trip')
        ->assertSee('Students onboard: 0')
        ->assertSee('id="driverMap"', false)
        ->assertDontSee('Live tracking unavailable')
        ->assertSee((string) $trip->started_at?->format('Y-m-d h:i A'));
});

it('keeps web current trip tools visible when the driver bus assignment is removed mid trip', function () {
    $context = mobileDriverTripContext();
    $trip = mobileDriverTripActiveTrip($context);
    $context['driver']->update(['bus_id' => null]);

    $this->actingAs($context['driverUser'])
        ->get(route('driver.dashboard'))
        ->assertOk()
        ->assertSee('No bus is currently assigned to your driver account.')
        ->assertSee('Current-trip tools will stay available until you end this trip.')
        ->assertSee('End Trip')
        ->assertSee('id="driverMap"', false)
        ->assertSee('id="driverQrValidationForm"', false)
        ->assertDontSee('Live tracking unavailable')
        ->assertDontSee('QR scanner unavailable')
        ->assertSee((string) $trip->started_at?->format('Y-m-d h:i A'));
});

it('blocks web start trip cleanly when the assigned bus has no route and no active trip exists', function () {
    $context = mobileDriverTripContext();
    $context['bus']->update(['route_id' => null]);

    $this->actingAs($context['driverUser'])
        ->get(route('driver.dashboard'))
        ->assertOk()
        ->assertSee('Mobile Driver Trip Bus has no route assigned yet.')
        ->assertSee('Start Trip is disabled until the Company Admin assigns a route to this bus.')
        ->assertSee('Live tracking unavailable')
        ->assertDontSee('id="driverStartTripForm"', false)
        ->assertDontSee('id="driverMap"', false);
});

it('lets a web driver mark a return trip departed for the barangay route once', function () {
    $context = mobileDriverTripContext();
    $trip = mobileDriverTripActiveTrip($context, 'return');
    $studentUser = mobileDriverTripUser('student', $context['barangay']->id);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'barangay_id' => $context['barangay']->id,
        'student_id_number' => 'MDT-STU-' . fake()->unique()->numberBetween(10000, 99999),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Mobile Driver Trip Student',
        'email' => 'mobile-driver-trip-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09173333333',
        'student_id_photo' => 'private/student-id.jpg',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) use ($trip): void {
        $mock->shouldReceive('syncTripDeparted')
            ->once()
            ->withArgs(fn ($syncedTrip) => $syncedTrip->id === $trip->id)
            ->andReturnNull();
    });

    $this->mock(FcmService::class, function ($mock) use ($studentUser, $context) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $studentUser->id
                && $title === $context['bus']->bus_name . ' has departed for the barangay route'
                && $body === 'The bus has left school and is now traveling on the barangay route.'
                && $data['type'] === NotificationEventService::TYPE_BUS_DEPARTED_ROUTE
                && $data['click_action'] === '/student/dashboard'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($context['driverUser'])
        ->post(route('driver.trips.depart-for-barangay-route'))
        ->assertRedirect(route('driver.dashboard'));

    $this->assertDatabaseHas('audit_logs', [
        'trip_id' => $trip->id,
        'action_type' => 'trip_departed_barangay_route',
    ]);

    $this->assertDatabaseHas('notification_events', [
        'trip_id' => $trip->id,
        'student_id' => $student->id,
        'user_id' => $studentUser->id,
        'type' => NotificationEventService::TYPE_BUS_DEPARTED_ROUTE,
        'dedupe_key' => "trip:{$trip->id}:user:{$studentUser->id}:type:bus_departed_route",
    ]);

    $this->actingAs($context['driverUser'])
        ->get(route('driver.dashboard'))
        ->assertOk()
        ->assertSee('Departed for barangay route has already been recorded for this return trip.')
        ->assertDontSee('Depart for Barangay Route</button>', false);
});

it('lets a mobile driver record outbound departure for school once and notifies the same company audience', function () {
    $context = mobileDriverTripContext();
    $trip = mobileDriverTripActiveTrip($context, 'outbound');
    $studentUser = mobileDriverTripUser('student', $context['barangay']->id);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'barangay_id' => $context['barangay']->id,
        'student_id_number' => 'MDT-STU-' . fake()->unique()->numberBetween(10000, 99999),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Mobile Driver Trip Student',
        'email' => 'mobile-driver-trip-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09173333333',
        'student_id_photo' => 'private/student-id.jpg',
        'status' => 'approved',
        'is_approved' => true,
    ]);
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) use ($trip): void {
        $mock->shouldReceive('syncTripDeparted')
            ->once()
            ->withArgs(fn ($syncedTrip) => $syncedTrip->id === $trip->id)
            ->andReturnNull();
    });
    $this->mock(FcmService::class, function ($mock) use ($studentUser, $context): void {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $studentUser->id
                && $title === $context['bus']->bus_name . ' has departed for school'
                && $body === 'The bus has completed its pickup stops and is now traveling to school.'
                && $data['type'] === NotificationEventService::TYPE_BUS_DEPARTED_FOR_SCHOOL
                && $data['click_action'] === '/student/dashboard'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->withToken($token)
        ->postJson('/api/mobile/driver/trips/depart-for-school')
        ->assertOk()
        ->assertJsonPath('message', 'Bus departure for school recorded and notification sent.');
    $this->assertDatabaseHas('audit_logs', [
        'trip_id' => $trip->id,
        'action_type' => 'trip_departed_for_school',
    ]);
    $departureLog = AuditLog::where('trip_id', $trip->id)
        ->where('action_type', 'trip_departed_for_school')
        ->firstOrFail();
    expect($departureLog->performed_by_label)->toBe('Driver: ' . $context['driver']->full_name)
        ->and($departureLog->action_taken_label)->toBe('Departed for School');
    $this->assertDatabaseHas('notification_events', [
        'trip_id' => $trip->id,
        'student_id' => $student->id,
        'user_id' => $studentUser->id,
        'type' => NotificationEventService::TYPE_BUS_DEPARTED_FOR_SCHOOL,
        'dedupe_key' => "trip:{$trip->id}:user:{$studentUser->id}:type:bus_departed_for_school",
    ]);

    $this->withToken($token)
        ->postJson('/api/mobile/driver/trips/depart-for-school')
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Departure for school has already been recorded for this morning trip.');
    expect(AuditLog::where('trip_id', $trip->id)->where('action_type', 'trip_departed_for_school')->count())->toBe(1);
});

it('shows the school departure control only for an active outbound web trip', function () {
    $context = mobileDriverTripContext();
    mobileDriverTripActiveTrip($context, 'outbound');

    $this->actingAs($context['driverUser'])
        ->get(route('driver.dashboard'))
        ->assertOk()
        ->assertSee('Depart for School')
        ->assertSee('after pickup stops, when the bus actually leaves for school.');
});

function mobileDriverTripContext(): array
{
    $barangay = mobileDriverTripBarangay();
    $route = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => 'Mobile Driver Trip Route',
        'route_description' => 'Route for mobile driver trip tests.',
        'start_latitude' => 14.6000000,
        'start_longitude' => 121.0000000,
        'end_latitude' => 14.7000000,
        'end_longitude' => 121.1000000,
    ]);
    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Mobile Driver Trip Bus',
        'plate_number' => 'MDT-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
        'capacity' => 30,
    ]);
    $driverUser = mobileDriverTripUser('driver', $barangay->id);
    $driver = mobileDriverTripDriver($barangay->id, $driverUser->id, $bus->id);

    return compact('barangay', 'route', 'bus', 'driverUser', 'driver');
}

function mobileDriverTripActiveTrip(array $context, string $direction = 'outbound'): Trip
{
    return Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'trip_direction' => $direction,
        'started_at' => now()->subMinutes(15),
        'ended_at' => null,
    ]);
}

function mobileDriverTripBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Mobile Driver Trip Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MDT' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function mobileDriverTripUser(string $role, ?int $barangayId, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Mobile Driver Trip User',
        'email' => 'mobile-driver-trip-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'password' => 'password',
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09170000000',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides));
}

function mobileDriverTripDriver(int $barangayId, int $userId, ?int $busId, array $overrides = []): Driver
{
    return Driver::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'bus_id' => $busId,
        'full_name' => 'Mobile Driver Trip Driver',
        'email' => 'mobile-driver-trip-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09172222222',
        'license_number' => 'MDT-DL-' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ], $overrides));
}
