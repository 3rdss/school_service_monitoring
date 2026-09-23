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

it('reports the linked students latest selected bus for parent auto refresh', function () {
    $context = parentDashboardStatusContext();
    $secondBus = Bus::create([
        'barangay_id' => $context['barangay']->id,
        'route_id' => $context['route']->id,
        'bus_name' => 'Parent Status Bus 2',
        'plate_number' => 'PS2-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
        'capacity' => 30,
    ]);
    $context['student']->update(['selected_bus_id' => $secondBus->id]);

    $this->actingAs($context['parentUser'])
        ->getJson(route('parent.waiting-state.status'))
        ->assertOk()
        ->assertJsonPath('tracked_bus_id', $secondBus->id)
        ->assertJsonPath('has_active_trip', false)
        ->assertJsonPath('child_status', 'No Active Trip');
});

it('shows linked child wait request before an active trip starts', function () {
    $context = parentDashboardStatusContext();

    StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => null,
        'requested_at' => now(),
        'driver_responded_at' => null,
        'completed_at' => null,
        'is_active' => true,
    ]);

    $this->actingAs($context['parentUser'])
        ->getJson(route('parent.waiting-state.status'))
        ->assertOk()
        ->assertJsonPath('tracked_bus_id', $context['bus']->id)
        ->assertJsonPath('child_status', 'Waiting')
        ->assertJsonPath('child_status_class', 'bg-warning text-dark')
        ->assertJsonPath('wait_pickup_point', 'Parent Status Pickup');

    $this->actingAs($context['parentUser'])
        ->get(route('parent.dashboard'))
        ->assertOk()
        ->assertSee('Waiting')
        ->assertSee('Parent Status Pickup');
});

it('shows linked child im here before an active trip starts', function () {
    $context = parentDashboardStatusContext();

    StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'im_here',
        'driver_response' => null,
        'requested_at' => now(),
        'driver_responded_at' => null,
        'completed_at' => null,
        'is_active' => true,
    ]);

    $this->actingAs($context['parentUser'])
        ->getJson(route('parent.waiting-state.status'))
        ->assertOk()
        ->assertJsonPath('tracked_bus_id', $context['bus']->id)
        ->assertJsonPath('child_status', 'At Pickup Point')
        ->assertJsonPath('child_status_class', 'bg-success')
        ->assertJsonPath('wait_pickup_point', 'Parent Status Pickup');
});

it('does not show same barangay non linked child request', function () {
    $context = parentDashboardStatusContext();
    $otherStudent = parentDashboardStatusOtherStudent($context);

    StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $otherStudent->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => null,
        'requested_at' => now(),
        'driver_responded_at' => null,
        'completed_at' => null,
        'is_active' => true,
    ]);

    $this->actingAs($context['parentUser'])
        ->getJson(route('parent.waiting-state.status'))
        ->assertOk()
        ->assertJsonPath('child_status', 'No Active Trip')
        ->assertJsonPath('child_status_class', 'bg-secondary')
        ->assertJsonPath('wait_pickup_point', 'N/A');
});

it('shows linked child closed cannot wait with no active trip', function () {
    $context = parentDashboardStatusContext();

    $waitingState = StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => 'cannot_wait',
        'requested_at' => now()->subMinutes(30),
        'driver_responded_at' => now()->subMinutes(25),
        'completed_at' => now()->subMinutes(25),
        'is_active' => false,
    ]);

    $this->actingAs($context['parentUser'])
        ->getJson(route('parent.waiting-state.status'))
        ->assertOk()
        ->assertJsonPath('child_status', 'Driver cannot wait')
        ->assertJsonPath('child_status_class', 'bg-danger')
        ->assertJsonPath('wait_pickup_point', 'Parent Status Pickup')
        ->assertJsonPath('status_helper', 'The latest child request was closed by the driver.');

    $this->actingAs($context['parentUser'])
        ->get(route('parent.dashboard'))
        ->assertOk()
        ->assertSee('Driver cannot wait')
        ->assertSee('The latest child request was closed by the driver.')
        ->assertSee('Parent Status Pickup');

    expect($waitingState->id)->toBeInt();
});

it('new active request replaces old cannot wait display', function () {
    $context = parentDashboardStatusContext();

    $waitingState = StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => 'cannot_wait',
        'requested_at' => now()->subMinutes(30),
        'driver_responded_at' => now()->subMinutes(25),
        'completed_at' => now()->subMinutes(25),
        'is_active' => false,
    ]);

    $waitingState->update([
        'action_type' => 'im_here',
        'driver_response' => null,
        'requested_at' => now(),
        'driver_responded_at' => null,
        'completed_at' => null,
        'is_active' => true,
    ]);

    $this->actingAs($context['parentUser'])
        ->getJson(route('parent.waiting-state.status'))
        ->assertOk()
        ->assertJsonPath('child_status', 'At Pickup Point')
        ->assertJsonPath('child_status_class', 'bg-success')
        ->assertJsonPath('wait_pickup_point', 'Parent Status Pickup')
        ->assertJsonPath('status_helper', 'Your child is at the pickup point.');
});

it('wait 5 and wait 10 active responses still work', function (string $driverResponse, string $expectedLabel) {
    $context = parentDashboardStatusContext();

    StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => $driverResponse,
        'requested_at' => now()->subMinutes(5),
        'driver_responded_at' => now()->subMinutes(2),
        'completed_at' => null,
        'is_active' => true,
    ]);

    $this->actingAs($context['parentUser'])
        ->getJson(route('parent.waiting-state.status'))
        ->assertOk()
        ->assertJsonPath('child_status', $expectedLabel)
        ->assertJsonPath('child_status_class', 'bg-success')
        ->assertJsonPath('driver_response_label', $expectedLabel)
        ->assertJsonPath('wait_pickup_point', 'Parent Status Pickup');
})->with([
    ['wait_5_minutes', 'Driver will wait 5 minutes'],
    ['wait_10_minutes', 'Driver will wait 10 minutes'],
]);

it('does not show same barangay non linked child cannot wait', function () {
    $context = parentDashboardStatusContext();
    $otherStudent = parentDashboardStatusOtherStudent($context);

    StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $otherStudent->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => 'cannot_wait',
        'requested_at' => now()->subMinutes(30),
        'driver_responded_at' => now()->subMinutes(25),
        'completed_at' => now()->subMinutes(25),
        'is_active' => false,
    ]);

    $this->actingAs($context['parentUser'])
        ->getJson(route('parent.waiting-state.status'))
        ->assertOk()
        ->assertJsonPath('child_status', 'No Active Trip')
        ->assertJsonPath('child_status_class', 'bg-secondary')
        ->assertJsonPath('wait_pickup_point', 'N/A');
});

it('does not show another barangay cannot wait', function () {
    $context = parentDashboardStatusContext();
    $otherBarangay = Barangay::create([
        'name' => 'Other Parent Status Barangay ' . fake()->unique()->numberBetween(10000, 99999),
        'code' => 'OP' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);
    $otherStudentUser = User::factory()->create([
        'name' => 'Other Barangay Parent Status Student User',
        'role' => 'student',
        'barangay_id' => $otherBarangay->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
    $otherStudent = Student::create([
        'user_id' => $otherStudentUser->id,
        'barangay_id' => $otherBarangay->id,
        'student_id_number' => '5' . fake()->unique()->numerify('########'),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Other Barangay Parent Status Student',
        'email' => 'other-barangay-parent-status-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171234560',
        'status' => 'approved',
        'is_approved' => true,
    ]);
    $otherRoute = RouteModel::create([
        'barangay_id' => $otherBarangay->id,
        'route_name' => 'Other Parent Status Route',
        'route_description' => 'Other route for parent status tests',
    ]);
    $otherBus = Bus::create([
        'barangay_id' => $otherBarangay->id,
        'route_id' => $otherRoute->id,
        'bus_name' => 'Other Parent Status Bus',
        'plate_number' => 'OP-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
        'capacity' => 30,
    ]);
    $otherPickupPoint = PickupPoint::create([
        'barangay_id' => $otherBarangay->id,
        'route_model_id' => $otherRoute->id,
        'pickup_point_name' => 'Other Parent Status Pickup',
        'pickup_point_description' => 'Other pickup point for parent status tests',
        'latitude' => 14.7000000,
        'longitude' => 121.1000000,
        'radius_meters' => 100,
    ]);

    StudentWaitingState::create([
        'barangay_id' => $otherBarangay->id,
        'student_id' => $otherStudent->id,
        'bus_id' => $otherBus->id,
        'route_model_id' => $otherRoute->id,
        'pickup_point_id' => $otherPickupPoint->id,
        'action_type' => 'wait_request',
        'driver_response' => 'cannot_wait',
        'requested_at' => now()->subMinutes(30),
        'driver_responded_at' => now()->subMinutes(25),
        'completed_at' => now()->subMinutes(25),
        'is_active' => false,
    ]);

    $this->actingAs($context['parentUser'])
        ->getJson(route('parent.waiting-state.status'))
        ->assertOk()
        ->assertJsonPath('child_status', 'No Active Trip')
        ->assertJsonPath('wait_pickup_point', 'N/A');
});

it('current active trip cannot wait still works', function () {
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

function parentDashboardStatusOtherStudent(array $context): Student
{
    $studentUser = User::factory()->create([
        'name' => 'Other Parent Status Student User',
        'role' => 'student',
        'barangay_id' => $context['barangay']->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);

    return Student::create([
        'user_id' => $studentUser->id,
        'barangay_id' => $context['barangay']->id,
        'student_id_number' => '6' . fake()->unique()->numerify('########'),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Other Parent Status Student',
        'email' => 'other-parent-status-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171234569',
        'status' => 'approved',
        'is_approved' => true,
    ]);
}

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
