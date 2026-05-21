<?php

use App\Models\AuditLog;
use App\Models\Barangay;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\RouteModel;
use App\Models\Trip;
use App\Models\User;
use App\Services\Firestore\LiveTrackingFirestoreService;
use Illuminate\Foundation\Testing\RefreshDatabase;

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

it('rejects ending a mobile driver trip when no active trip exists', function () {
    $context = mobileDriverTripContext();
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/driver/trips/end')
        ->assertUnprocessable()
        ->assertJsonPath('message', 'No active trip was found.');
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

function mobileDriverTripActiveTrip(array $context): Trip
{
    return Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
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
