<?php

use App\Models\Barangay;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\RouteModel;
use App\Models\Trip;
use App\Models\User;

function activeTripAssignmentContext(): array
{
    $barangay = Barangay::create([
        'name' => 'Active Trip Assignment Barangay',
        'code' => 'ATAB-' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);

    $admin = User::factory()->create([
        'role' => 'admin',
        'barangay_id' => $barangay->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);

    $route = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => 'Active Trip Route',
    ]);

    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Active Trip Bus',
        'plate_number' => 'ACTIVE-' . fake()->unique()->numberBetween(1000, 9999),
        'status' => 'available',
    ]);

    $driverUser = User::factory()->create([
        'role' => 'driver',
        'barangay_id' => $barangay->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);

    $driver = Driver::create([
        'user_id' => $driverUser->id,
        'barangay_id' => $barangay->id,
        'bus_id' => $bus->id,
        'full_name' => 'Active Trip Driver',
        'email' => $driverUser->email,
        'contact_number' => '09171234567',
        'license_number' => 'A01-00-123456',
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
        'ended_at' => null,
    ]);

    return compact('barangay', 'admin', 'route', 'bus', 'driverUser', 'driver', 'trip');
}

function driverUpdatePayload(Driver $driver, ?int $busId): array
{
    return [
        'first_name' => 'Active',
        'middle_name' => 'Trip',
        'last_name' => 'Driver',
        'suffix' => null,
        'email' => $driver->email,
        'contact_number' => $driver->contact_number,
        'license_number' => $driver->license_number,
        'bus_id' => $busId,
        'notes' => $driver->notes,
        'is_active' => true,
    ];
}

it('prevents unassigning the bus while the driver has an active trip', function () {
    $context = activeTripAssignmentContext();

    $this->actingAs($context['admin'])
        ->from(route('admin.drivers.edit', $context['driver']))
        ->put(route('admin.drivers.update', $context['driver']), driverUpdatePayload($context['driver'], null))
        ->assertRedirect(route('admin.drivers.edit', $context['driver']))
        ->assertSessionHasErrors('bus_id');

    expect($context['driver']->fresh()->bus_id)->toBe($context['bus']->id);
});

it('prevents assigning a bus that is still held by another active trip', function () {
    $context = activeTripAssignmentContext();
    $context['driver']->update(['bus_id' => null]);

    $secondUser = User::factory()->create([
        'role' => 'driver',
        'barangay_id' => $context['barangay']->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
    $secondDriver = Driver::create([
        'user_id' => $secondUser->id,
        'barangay_id' => $context['barangay']->id,
        'bus_id' => null,
        'full_name' => 'Second Driver',
        'email' => $secondUser->email,
        'contact_number' => '09179876543',
        'license_number' => 'B01-00-123456',
        'is_active' => true,
    ]);

    $this->actingAs($context['admin'])
        ->from(route('admin.drivers.edit', $secondDriver))
        ->put(route('admin.drivers.update', $secondDriver), driverUpdatePayload($secondDriver, $context['bus']->id))
        ->assertRedirect(route('admin.drivers.edit', $secondDriver))
        ->assertSessionHasErrors('bus_id');

    expect($secondDriver->fresh()->bus_id)->toBeNull();
});

it('allows keeping the active trip bus while editing other driver details', function () {
    $context = activeTripAssignmentContext();
    $payload = driverUpdatePayload($context['driver'], $context['bus']->id);
    $payload['contact_number'] = '09170000000';

    $this->actingAs($context['admin'])
        ->put(route('admin.drivers.update', $context['driver']), $payload)
        ->assertRedirect(route('admin.drivers.index'))
        ->assertSessionHasNoErrors();

    $context['driver']->refresh();
    expect($context['driver']->bus_id)->toBe($context['bus']->id)
        ->and($context['driver']->contact_number)->toBe('09170000000');
});

it('prevents archiving a driver who still has an active trip', function () {
    $context = activeTripAssignmentContext();

    $this->actingAs($context['admin'])
        ->from(route('admin.drivers.index'))
        ->delete(route('admin.drivers.destroy', $context['driver']))
        ->assertRedirect(route('admin.drivers.index'))
        ->assertSessionHasErrors('driver');

    expect($context['driver']->fresh()->deleted_at)->toBeNull()
        ->and($context['driverUser']->fresh()->is_active)->toBeTrue();
});

it('prevents permanently deleting a legacy archived driver who still has an active trip', function () {
    $context = activeTripAssignmentContext();
    $context['driver']->delete();

    $this->actingAs($context['admin'])
        ->from(route('admin.drivers.index'))
        ->delete(route('admin.drivers.forceDelete', $context['driver']->id))
        ->assertRedirect(route('admin.drivers.index'))
        ->assertSessionHasErrors('driver');

    expect(Driver::onlyTrashed()->find($context['driver']->id))->not->toBeNull()
        ->and(User::find($context['driverUser']->id))->not->toBeNull();
});

it('keeps the active Trip token available when the quick action deactivates its Driver', function () {
    $context = activeTripAssignmentContext();
    $context['driverUser']->createToken('active-trip-device');

    $this->actingAs($context['admin'])
        ->patch(route('admin.drivers.toggle-status', $context['driver']))
        ->assertRedirect(route('admin.drivers.index'));

    expect($context['driver']->fresh()->is_active)->toBeFalse()
        ->and($context['driverUser']->fresh()->is_active)->toBeFalse()
        ->and($context['driverUser']->tokens()->count())->toBe(1);
});
