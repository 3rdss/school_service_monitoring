<?php

use App\Models\Barangay;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\RouteModel;
use App\Models\Schedule;
use App\Models\Trip;
use App\Models\User;

test('web driver sees schedules only for the assigned bus route', function () {
    [$user, $driver, $assignedRoute, $otherRoute] = driverScheduleVisibilityContext();

    driverVisibilitySchedule($assignedRoute, 'Assigned Route Schedule', '07:11', '08:11');
    driverVisibilitySchedule($otherRoute, 'Other Route Schedule', '09:22', '10:22');

    $this->actingAs($user)
        ->get(route('driver.dashboard'))
        ->assertOk()
        ->assertSee('07:11 AM')
        ->assertDontSee('09:22 AM');
});

test('web driver keeps seeing the active trip route schedule if the bus assignment changes', function () {
    [$user, $driver, $activeRoute, $otherRoute] = driverScheduleVisibilityContext();

    driverVisibilitySchedule($activeRoute, 'Active Trip Route Schedule', '07:11', '08:11');
    driverVisibilitySchedule($otherRoute, 'New Bus Route Schedule', '09:22', '10:22');

    Trip::create([
        'barangay_id' => $driver->barangay_id,
        'driver_id' => $driver->id,
        'bus_id' => $driver->bus_id,
        'route_model_id' => $activeRoute->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
        'started_at' => now(),
    ]);

    $driver->bus->update(['route_id' => $otherRoute->id]);

    $this->actingAs($user)
        ->get(route('driver.dashboard'))
        ->assertOk()
        ->assertSee('07:11 AM')
        ->assertDontSee('09:22 AM');
});

function driverScheduleVisibilityContext(): array
{
    $barangay = Barangay::create([
        'name' => 'Driver Schedule Barangay',
        'code' => 'DRIVER-SCHEDULE-BARANGAY',
        'is_active' => true,
    ]);
    $assignedRoute = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => 'Assigned Driver Route',
    ]);
    $otherRoute = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => 'Other Driver Route',
    ]);
    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $assignedRoute->id,
        'bus_name' => 'Driver Schedule Bus',
        'plate_number' => 'DSB-101',
        'status' => 'available',
    ]);
    $user = User::factory()->create([
        'role' => 'driver',
        'barangay_id' => $barangay->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
        'privacy_terms_accepted_at' => now(),
        'privacy_terms_version' => config('privacy.terms_version'),
    ]);
    $driver = Driver::create([
        'user_id' => $user->id,
        'barangay_id' => $barangay->id,
        'bus_id' => $bus->id,
        'full_name' => 'Schedule Visibility Driver',
        'email' => $user->email,
        'contact_number' => '09170000000',
        'license_number' => 'A01-00-123456',
        'is_active' => true,
    ]);

    return [$user, $driver, $assignedRoute, $otherRoute];
}

function driverVisibilitySchedule(
    RouteModel $route,
    string $name,
    string $departureTime,
    string $arrivalTime
): Schedule
{
    return Schedule::create([
        'barangay_id' => $route->barangay_id,
        'route_model_id' => $route->id,
        'schedule_name' => $name,
        'trip_direction' => 'outbound',
        'monday' => true,
        'departure_time' => $departureTime,
        'arrival_time' => $arrivalTime,
    ]);
}
