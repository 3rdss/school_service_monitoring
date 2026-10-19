<?php

use App\Models\Barangay;
use App\Models\AuditLog;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\OverspeedEvent;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Models\Trip;
use App\Models\User;
use App\Services\FcmService;
use App\Services\Firestore\LiveTrackingFirestoreService;
use App\Services\NotificationEventService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
});

it('requires a bearer token for the mobile driver location update endpoint', function () {
    $this->postJson('/api/mobile/driver/location/update', [
        'latitude' => 14.6000000,
        'longitude' => 121.0000000,
    ])->assertUnauthorized();
});

it('rejects non-driver users for mobile driver location updates', function () {
    $barangay = mobileDriverLocationBarangay();
    $studentUser = mobileDriverLocationUser('student', $barangay->id);
    $token = $studentUser->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/driver/location/update', [
            'latitude' => 14.6000000,
            'longitude' => 121.0000000,
        ])
        ->assertForbidden()
        ->assertJsonPath('message', 'Only driver accounts can access this mobile endpoint.');
});

it('rejects a mobile driver with no driver profile', function () {
    $barangay = mobileDriverLocationBarangay();
    $driverUser = mobileDriverLocationUser('driver', $barangay->id);
    $token = $driverUser->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/driver/location/update', [
            'latitude' => 14.6000000,
            'longitude' => 121.0000000,
        ])
        ->assertNotFound()
        ->assertJsonPath('message', 'No driver profile was found for this account.');
});

it('rejects a mobile driver location update when no active trip exists', function () {
    $context = mobileDriverLocationContext(createActiveTrip: false);
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/driver/location/update', [
            'latitude' => 14.6000000,
            'longitude' => 121.0000000,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'No active trip was found for location update.');
});

it('accepts a valid mobile driver location update and updates the active trip timestamp', function () {
    $context = mobileDriverLocationContext();
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) use ($context): void {
        $mock->shouldReceive('syncDriverLocation')
            ->once()
            ->withArgs(fn ($trip, $latitude, $longitude, $speedKmh, $operationalStatus, $statusContext) => $trip->id === $context['trip']->id
                && $latitude === 14.6100000
                && $longitude === 121.0100000
                && $speedKmh === 35.5
                && $operationalStatus === 'on_the_way'
                && $statusContext === null)
            ->andReturnNull();
    });

    $this->withToken($token)
        ->postJson('/api/mobile/driver/location/update', [
            'latitude' => 14.6100000,
            'longitude' => 121.0100000,
            'speed_kmh' => 35.5,
            'location_accuracy_meters' => 12.5,
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Driver live location updated successfully.')
        ->assertJsonPath('data.trip_id', $context['trip']->id)
        ->assertJsonPath('data.bus_id', $context['bus']->id)
        ->assertJsonPath('data.barangay_id', $context['barangay']->id)
        ->assertJsonPath('data.latitude', 14.61)
        ->assertJsonPath('data.longitude', 121.01)
        ->assertJsonPath('data.speed_kmh', 35.5)
        ->assertJsonPath('data.operational_status', 'on_the_way')
        ->assertJsonPath('data.overspeed_event_logged', false);

    expect($context['trip']->fresh()->last_location_at)->not->toBeNull();
});

it('keeps an outbound trip departed after later driver location updates', function () {
    $context = mobileDriverLocationContext();
    AuditLog::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_id' => $context['trip']->id,
        'action_type' => 'trip_departed_for_school',
        'description' => 'Driver marked the bus departed for school.',
        'logged_at' => now(),
    ]);
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) use ($context): void {
        $mock->shouldReceive('syncDriverLocation')
            ->once()
            ->withArgs(fn ($trip, $latitude, $longitude, $speedKmh, $operationalStatus, $statusContext) =>
                $trip->id === $context['trip']->id
                && $operationalStatus === 'departed'
                && $statusContext === 'School'
            )
            ->andReturnNull();
    });

    $this->withToken($token)
        ->postJson('/api/mobile/driver/location/update', [
            'latitude' => 14.6100000,
            'longitude' => 121.0100000,
            'location_accuracy_meters' => 12,
        ])
        ->assertOk()
        ->assertJsonPath('data.operational_status', 'departed')
        ->assertJsonPath('data.operational_status_context', 'School');
});

it('publishes an overall arrived status for an accurate sample inside any route pickup radius', function () {
    $context = mobileDriverLocationContext();
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;
    $pickupPoint = PickupPoint::create([
        'barangay_id' => $context['barangay']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_name' => 'Accurate Overall Stop',
        'latitude' => 14.6100000,
        'longitude' => 121.0100000,
        'radius_meters' => 100,
        'stop_order' => 1,
    ]);

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) use ($context, $pickupPoint): void {
        $mock->shouldReceive('syncDriverLocation')
            ->once()
            ->withArgs(fn ($trip, $latitude, $longitude, $speedKmh, $operationalStatus, $statusContext) =>
                $trip->id === $context['trip']->id
                && $operationalStatus === 'arrived'
                && $statusContext === $pickupPoint->pickup_point_name
            )
            ->andReturnNull();
    });

    $this->withToken($token)
        ->postJson('/api/mobile/driver/location/update', [
            'latitude' => 14.6100000,
            'longitude' => 121.0100000,
            'location_accuracy_meters' => 100,
        ])
        ->assertOk()
        ->assertJsonPath('data.arrived_pickup_point_id', $pickupPoint->id)
        ->assertJsonPath('data.operational_status', 'arrived')
        ->assertJsonPath('data.operational_status_context', $pickupPoint->pickup_point_name);
});

it('uses the same confirmed arrival decision for the badge pickup id and notification trigger', function () {
    $context = mobileDriverLocationContext();
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;
    PickupPoint::create([
        'barangay_id' => $context['barangay']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_name' => 'Accuracy Boundary Stop',
        'latitude' => 14.6100000,
        'longitude' => 121.0100000,
        'radius_meters' => 100,
        'stop_order' => 1,
    ]);

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) use ($context): void {
        $mock->shouldReceive('syncDriverLocation')
            ->once()
            ->withArgs(fn ($trip, $latitude, $longitude, $speedKmh, $operationalStatus, $statusContext) =>
                $trip->id === $context['trip']->id
                && $operationalStatus === 'on_the_way'
                && $statusContext === null
            )
            ->andReturnNull();
    });

    $this->withToken($token)
        ->postJson('/api/mobile/driver/location/update', [
            'latitude' => 14.6100000,
            'longitude' => 121.0100000,
            'location_accuracy_meters' => 100.01,
        ])
        ->assertOk()
        ->assertJsonPath('data.arrived_pickup_point_id', null)
        ->assertJsonPath('data.operational_status', 'on_the_way')
        ->assertJsonPath('data.operational_status_context', null);
});

it('preserves mobile overspeed cooldown behavior', function () {
    $context = mobileDriverLocationContext();
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->mock(LiveTrackingFirestoreService::class, function ($mock): void {
        $mock->shouldReceive('syncDriverLocation')->times(3)->andReturnNull();
    });

    $this->mock(FcmService::class, function ($mock): void {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $payload = [
        'latitude' => 14.6000000,
        'longitude' => 121.0000000,
        'speed_kmh' => 55,
        'location_accuracy_meters' => 12,
    ];

    $this->withToken($token)
        ->postJson('/api/mobile/driver/location/update', $payload)
        ->assertOk()
        ->assertJsonPath('data.overspeed_event_logged', false);

    $this->withToken($token)
        ->postJson('/api/mobile/driver/location/update', array_merge($payload, [
            'latitude' => 14.6000001,
            'longitude' => 121.0000001,
        ]))
        ->assertOk()
        ->assertJsonPath('data.overspeed_event_logged', true);

    $this->withToken($token)
        ->postJson('/api/mobile/driver/location/update', array_merge($payload, [
            'latitude' => 14.6000002,
            'longitude' => 121.0000002,
            'speed_kmh' => 58,
        ]))
        ->assertOk()
        ->assertJsonPath('data.overspeed_event_logged', false);

    expect(OverspeedEvent::query()->count())->toBe(1)
        ->and(\App\Models\NotificationEvent::where('type', NotificationEventService::TYPE_OVERSPEED_ALERT)->count())->toBe(1);
});

it('keeps map tracking but rejects weak gps and single-sample overspeed evidence', function () {
    $context = mobileDriverLocationContext();
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->mock(LiveTrackingFirestoreService::class, function ($mock): void {
        $mock->shouldReceive('syncDriverLocation')->times(3)->andReturnNull();
    });

    $this->mock(FcmService::class, function ($mock): void {
        $mock->shouldReceive('sendToUser')->never();
    });

    foreach ([
        ['speed_kmh' => 80, 'location_accuracy_meters' => 120],
        ['speed_kmh' => 39, 'location_accuracy_meters' => 10],
        ['speed_kmh' => 55, 'location_accuracy_meters' => 10],
    ] as $sample) {
        $this->withToken($token)
            ->postJson('/api/mobile/driver/location/update', array_merge([
                'latitude' => 14.6000000,
                'longitude' => 121.0000000,
            ], $sample))
            ->assertOk()
            ->assertJsonPath('data.overspeed_event_logged', false);
    }

    expect(OverspeedEvent::query()->count())->toBe(0)
        ->and($context['trip']->fresh()->last_location_at)->not->toBeNull();
});

it('confirms overspeed at the configured limit after two accurate samples', function () {
    $context = mobileDriverLocationContext();
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->mock(LiveTrackingFirestoreService::class, function ($mock): void {
        $mock->shouldReceive('syncDriverLocation')->twice()->andReturnNull();
    });

    $this->mock(FcmService::class, function ($mock): void {
        $mock->shouldReceive('sendToUser')->once()->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $payload = [
        'latitude' => 14.6000000,
        'longitude' => 121.0000000,
        'speed_kmh' => 40,
        'location_accuracy_meters' => 10,
    ];

    $this->withToken($token)
        ->postJson('/api/mobile/driver/location/update', $payload)
        ->assertOk()
        ->assertJsonPath('data.overspeed_event_logged', false);

    $this->withToken($token)
        ->postJson('/api/mobile/driver/location/update', $payload)
        ->assertOk()
        ->assertJsonPath('data.overspeed_event_logged', true);

    expect((float) OverspeedEvent::firstOrFail()->detected_speed_kmh)->toBe(40.0);
});

it('keeps the existing web driver location route redirecting', function () {
    $context = mobileDriverLocationContext();

    $this->mock(LiveTrackingFirestoreService::class, function ($mock): void {
        $mock->shouldReceive('syncDriverLocation')->once()->andReturnNull();
    });

    $this->actingAs($context['driverUser'])
        ->post(route('driver.location.update'), [
            'latitude' => 14.6100000,
            'longitude' => 121.0100000,
        ])
        ->assertRedirect(route('driver.dashboard'));
});

function mobileDriverLocationContext(bool $createActiveTrip = true): array
{
    $barangay = mobileDriverLocationBarangay();
    $route = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => 'Mobile Driver Location Route',
        'route_description' => 'Route for mobile driver location tests.',
        'start_latitude' => 14.6000000,
        'start_longitude' => 121.0000000,
        'end_latitude' => 14.7000000,
        'end_longitude' => 121.1000000,
    ]);
    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Mobile Driver Location Bus',
        'plate_number' => 'MDL-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
        'capacity' => 30,
    ]);
    $driverUser = mobileDriverLocationUser('driver', $barangay->id);
    $driver = mobileDriverLocationDriver($barangay->id, $driverUser->id, $bus->id);
    $trip = null;

    if ($createActiveTrip) {
        $trip = Trip::create([
            'barangay_id' => $barangay->id,
            'driver_id' => $driver->id,
            'bus_id' => $bus->id,
            'route_model_id' => $route->id,
            'trip_status' => 'active',
            'trip_direction' => 'outbound',
            'started_at' => now()->subMinutes(10),
            'ended_at' => null,
        ]);
    }

    return compact('barangay', 'route', 'bus', 'driverUser', 'driver', 'trip');
}

function mobileDriverLocationBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Mobile Driver Location Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MDL' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
        'overspeed_limit_kmh' => 40,
    ]);
}

function mobileDriverLocationUser(string $role, ?int $barangayId, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Mobile Driver Location User',
        'email' => 'mobile-driver-location-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'password' => 'password',
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09170000000',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides));
}

function mobileDriverLocationDriver(int $barangayId, int $userId, ?int $busId, array $overrides = []): Driver
{
    return Driver::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'bus_id' => $busId,
        'full_name' => 'Mobile Driver Location Driver',
        'email' => 'mobile-driver-location-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09173333333',
        'license_number' => 'MDL-DL-' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ], $overrides));
}
