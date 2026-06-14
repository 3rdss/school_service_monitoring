<?php

use App\Models\Barangay;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\OverspeedEvent;
use App\Models\RouteModel;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows only same-barangay overspeed records and safety summaries', function () {
    $context = adminOverspeedContext('Visible');
    $otherContext = adminOverspeedContext('Hidden');

    adminOverspeedEvent($context, 60, 40);
    adminOverspeedEvent($otherContext, 90, 40);

    $this->actingAs($context['admin'])
        ->get(route('admin.overspeed.index'))
        ->assertOk()
        ->assertSee('Events Today')
        ->assertSee('Affected Drivers')
        ->assertSee('Highest Detected')
        ->assertSee($context['barangay']->name)
        ->assertSee($context['driver']->full_name)
        ->assertDontSee($otherContext['driver']->full_name)
        ->assertSee('+20.00 km/h')
        ->assertDontSee('+50.00 km/h');
});

it('filters overspeed records by driver within the admins barangay', function () {
    $context = adminOverspeedContext('Searchable');
    $secondDriverUser = adminOverspeedUser('driver', $context['barangay']->id);
    $secondDriver = Driver::create([
        'user_id' => $secondDriverUser->id,
        'barangay_id' => $context['barangay']->id,
        'bus_id' => $context['bus']->id,
        'full_name' => 'Excluded Driver',
        'email' => 'excluded-driver@example.test',
        'contact_number' => '09170000001',
        'license_number' => 'EXCLUDED-001',
        'is_active' => true,
    ]);

    adminOverspeedEvent($context, 55, 40);
    OverspeedEvent::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $secondDriver->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $context['trip']->id,
        'route_model_id' => $context['route']->id,
        'detected_speed_kmh' => 65,
        'speed_limit_kmh' => 40,
        'latitude' => 15.1000000,
        'longitude' => 120.7000000,
        'detected_at' => now(),
    ]);

    $this->actingAs($context['admin'])
        ->get(route('admin.overspeed.index', ['search' => $context['driver']->full_name]))
        ->assertOk()
        ->assertSee($context['driver']->full_name)
        ->assertDontSee('Excluded Driver');
});

it('updates only the authenticated admins barangay speed limit', function () {
    $context = adminOverspeedContext('Own Limit');
    $otherBarangay = Barangay::create([
        'name' => 'Other Limit Barangay',
        'code' => 'OLB',
        'is_active' => true,
        'overspeed_limit_kmh' => 40,
    ]);

    $this->actingAs($context['admin'])
        ->put(route('admin.overspeed.speed-limit.update'), [
            'overspeed_limit_kmh' => 45,
        ])
        ->assertRedirect(route('admin.overspeed.index'));

    expect((float) $context['barangay']->fresh()->overspeed_limit_kmh)->toBe(45.0)
        ->and((float) $otherBarangay->fresh()->overspeed_limit_kmh)->toBe(40.0);
});

it('rejects decimal barangay speed limits', function () {
    $context = adminOverspeedContext('Whole Limit');

    $this->actingAs($context['admin'])
        ->from(route('admin.overspeed.index'))
        ->put(route('admin.overspeed.speed-limit.update'), [
            'overspeed_limit_kmh' => 45.5,
        ])
        ->assertRedirect(route('admin.overspeed.index'))
        ->assertSessionHasErrors('overspeed_limit_kmh');

    expect((float) $context['barangay']->fresh()->overspeed_limit_kmh)->toBe(40.0);
});

function adminOverspeedContext(string $label): array
{
    $barangay = Barangay::create([
        'name' => $label . ' Overspeed Barangay',
        'code' => strtoupper(substr($label, 0, 2)) . fake()->unique()->numberBetween(100, 999),
        'is_active' => true,
        'overspeed_limit_kmh' => 40,
    ]);
    $admin = adminOverspeedUser('admin', $barangay->id);
    $driverUser = adminOverspeedUser('driver', $barangay->id);
    $route = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => $label . ' Overspeed Route',
    ]);
    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => $label . ' Overspeed Bus',
        'plate_number' => strtoupper(substr($label, 0, 2)) . '-' . fake()->unique()->numberBetween(1000, 9999),
        'status' => 'available',
    ]);
    $driver = Driver::create([
        'user_id' => $driverUser->id,
        'barangay_id' => $barangay->id,
        'bus_id' => $bus->id,
        'full_name' => $label . ' Overspeed Driver',
        'email' => strtolower($label) . '-overspeed-driver@example.test',
        'contact_number' => '09170000000',
        'license_number' => strtoupper($label) . '-001',
        'is_active' => true,
    ]);
    $trip = Trip::create([
        'barangay_id' => $barangay->id,
        'driver_id' => $driver->id,
        'bus_id' => $bus->id,
        'route_model_id' => $route->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
        'started_at' => now(),
    ]);

    return compact('barangay', 'admin', 'driver', 'route', 'bus', 'trip');
}

function adminOverspeedUser(string $role, ?int $barangayId): User
{
    return User::factory()->create([
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09170000000',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
}

function adminOverspeedEvent(array $context, float $detectedSpeed, float $speedLimit): OverspeedEvent
{
    return OverspeedEvent::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $context['trip']->id,
        'route_model_id' => $context['route']->id,
        'detected_speed_kmh' => $detectedSpeed,
        'speed_limit_kmh' => $speedLimit,
        'latitude' => 15.1000000,
        'longitude' => 120.7000000,
        'detected_at' => now(),
    ]);
}
