<?php

use App\Models\Barangay;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\ParentModel;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows no active trip instead of stale cannot wait after the tracked trip ended', function () {
    $context = parentDashboardStatusContext();
    $startedAt = now()->subMinutes(45);
    $endedAt = now()->subMinutes(15);

    Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'ended',
        'started_at' => $startedAt,
        'ended_at' => $endedAt,
    ]);

    StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => 'cannot_wait',
        'requested_at' => $startedAt->copy()->addMinutes(5),
        'driver_responded_at' => $startedAt->copy()->addMinutes(8),
        'completed_at' => $startedAt->copy()->addMinutes(8),
        'is_active' => false,
    ]);

    $this->actingAs($context['parentUser'])
        ->getJson(route('parent.waiting-state.status'))
        ->assertOk()
        ->assertJsonPath('child_status', 'No Active Trip')
        ->assertJsonPath('child_status_class', 'bg-secondary')
        ->assertJsonPath('wait_pickup_point', 'N/A');

    $this->actingAs($context['parentUser'])
        ->get(route('parent.dashboard'))
        ->assertOk()
        ->assertSee('No Active Trip')
        ->assertDontSee('Driver cannot wait');
});

it('still shows cannot wait when the response belongs to the current active trip', function () {
    $context = parentDashboardStatusContext();
    $startedAt = now()->subMinutes(10);

    Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'started_at' => $startedAt,
        'ended_at' => null,
    ]);

    StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => 'cannot_wait',
        'requested_at' => $startedAt->copy()->addMinutes(2),
        'driver_responded_at' => $startedAt->copy()->addMinutes(4),
        'completed_at' => $startedAt->copy()->addMinutes(4),
        'is_active' => false,
    ]);

    $this->actingAs($context['parentUser'])
        ->getJson(route('parent.waiting-state.status'))
        ->assertOk()
        ->assertJsonPath('child_status', 'Driver cannot wait')
        ->assertJsonPath('child_status_class', 'bg-danger')
        ->assertJsonPath('wait_pickup_point', 'Parent Status Pickup');
});

function parentDashboardStatusContext(): array
{
    $barangay = Barangay::create([
        'name' => 'Parent Status Barangay ' . fake()->unique()->numberBetween(10000, 99999),
        'code' => 'PS' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);

    $route = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => 'Parent Status Route',
        'route_description' => 'Route for parent status tests',
    ]);

    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Parent Status Bus',
        'plate_number' => 'PS-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
        'capacity' => 30,
    ]);

    $driverUser = User::factory()->create([
        'name' => 'Parent Status Driver User',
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
        'full_name' => 'Parent Status Driver',
        'email' => 'parent-status-driver-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09170000000',
        'license_number' => 'PS-DL-' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);

    $studentUser = User::factory()->create([
        'name' => 'Parent Status Student User',
        'role' => 'student',
        'barangay_id' => $barangay->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);

    $student = Student::create([
        'user_id' => $studentUser->id,
        'barangay_id' => $barangay->id,
        'student_id_number' => '7' . fake()->unique()->numerify('########'),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Parent Status Student',
        'email' => 'parent-status-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171234567',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $parentUser = User::factory()->create([
        'name' => 'Parent Status Parent User',
        'role' => 'parent',
        'barangay_id' => $barangay->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);

    $parent = ParentModel::create([
        'user_id' => $parentUser->id,
        'barangay_id' => $barangay->id,
        'full_name' => 'Parent Status Parent',
        'email' => 'parent-status-parent-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09179876543',
        'student_id_number' => $student->student_id_number,
        'relationship' => 'Guardian',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $pickupPoint = PickupPoint::create([
        'barangay_id' => $barangay->id,
        'route_model_id' => $route->id,
        'pickup_point_name' => 'Parent Status Pickup',
        'pickup_point_description' => 'Pickup point for parent status tests',
        'latitude' => 14.6000000,
        'longitude' => 121.0000000,
        'radius_meters' => 100,
    ]);

    return compact(
        'barangay',
        'route',
        'bus',
        'driverUser',
        'driver',
        'studentUser',
        'student',
        'parentUser',
        'parent',
        'pickupPoint'
    );
}
