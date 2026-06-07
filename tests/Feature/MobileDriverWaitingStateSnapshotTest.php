<?php

use App\Models\Barangay;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('requires a bearer token for the mobile driver waiting-state snapshot endpoint', function () {
    $this->getJson('/api/mobile/driver/waiting-states/snapshot')
        ->assertUnauthorized();
});

it('rejects non-driver users for mobile driver waiting-state snapshot', function () {
    $barangay = mobileDriverWaitingSnapshotBarangay();
    $studentUser = mobileDriverWaitingSnapshotUser('student', $barangay->id);
    $token = $studentUser->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/waiting-states/snapshot')
        ->assertForbidden()
        ->assertJsonPath('message', 'Only driver accounts can access this mobile endpoint.');
});

it('returns not found when the mobile driver profile is missing', function () {
    $barangay = mobileDriverWaitingSnapshotBarangay();
    $driverUser = mobileDriverWaitingSnapshotUser('driver', $barangay->id);
    $token = $driverUser->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/waiting-states/snapshot')
        ->assertNotFound()
        ->assertJsonPath('message', 'No driver profile was found for this account.')
        ->assertJsonPath('snapshot.can_view_requests', false)
        ->assertJsonPath('snapshot.active_waiting_states', []);
});

it('returns a clear empty snapshot when the mobile driver has no assigned bus', function () {
    $barangay = mobileDriverWaitingSnapshotBarangay();
    $driverUser = mobileDriverWaitingSnapshotUser('driver', $barangay->id);
    $driver = mobileDriverWaitingSnapshotDriver($barangay->id, $driverUser->id, null);
    $token = $driverUser->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/waiting-states/snapshot')
        ->assertOk()
        ->assertJsonPath('driver.id', $driver->id)
        ->assertJsonPath('assigned_bus', null)
        ->assertJsonPath('snapshot.can_view_requests', false)
        ->assertJsonPath('snapshot.status_message', 'No assigned bus is available for this driver.')
        ->assertJsonPath('snapshot.total_active_count', 0)
        ->assertJsonPath('snapshot.waiting_counts', [])
        ->assertJsonPath('snapshot.pickup_points', [])
        ->assertJsonPath('snapshot.active_waiting_states', []);
});

it('returns active wait request and im here rows for the assigned bus', function () {
    $context = mobileDriverWaitingSnapshotContext();
    Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
        'started_at' => now()->subMinutes(10),
        'ended_at' => null,
    ]);

    $waitStudent = mobileDriverWaitingSnapshotStudent($context['barangay']->id, mobileDriverWaitingSnapshotUser('student', $context['barangay']->id)->id, [
        'full_name' => 'Snapshot Wait Student',
    ]);
    $imHereStudent = mobileDriverWaitingSnapshotStudent($context['barangay']->id, mobileDriverWaitingSnapshotUser('student', $context['barangay']->id)->id, [
        'full_name' => 'Snapshot Im Here Student',
    ]);

    $waitState = StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $waitStudent->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'requested_at' => now()->subMinutes(4),
        'is_active' => true,
    ]);
    $imHereState = StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $imHereStudent->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'im_here',
        'requested_at' => now()->subMinutes(2),
        'is_active' => true,
    ]);

    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/waiting-states/snapshot')
        ->assertOk()
        ->assertJsonPath('driver.id', $context['driver']->id)
        ->assertJsonPath('assigned_bus.id', $context['bus']->id)
        ->assertJsonPath('assigned_bus.route.start_latitude', 14.62)
        ->assertJsonPath('assigned_bus.route.start_longitude', 121.02)
        ->assertJsonPath('assigned_bus.route.end_latitude', 14.64)
        ->assertJsonPath('assigned_bus.route.end_longitude', 121.04)
        ->assertJsonPath('assigned_bus.route.route_polyline', 'encoded-mobile-driver-waiting-route')
        ->assertJsonPath('assigned_bus.route.has_complete_coordinates', true)
        ->assertJsonPath('assigned_bus.route.has_saved_route_polyline', true)
        ->assertJsonPath('snapshot.can_view_requests', true)
        ->assertJsonPath('snapshot.total_active_count', 2)
        ->assertJsonPath('snapshot.wait_request_count', 1)
        ->assertJsonPath('snapshot.im_here_count', 1)
        ->assertJsonPath('snapshot.waiting_counts.0.pickup_point_name', 'Mobile Driver Waiting Pickup')
        ->assertJsonPath('snapshot.waiting_counts.0.count', 2)
        ->assertJsonPath('snapshot.pickup_points.0.total_active_count', 2)
        ->assertJsonPath('snapshot.pickup_points.0.wait_request_count', 1)
        ->assertJsonPath('snapshot.pickup_points.0.im_here_count', 1)
        ->assertJsonFragment(['id' => $waitState->id])
        ->assertJsonFragment(['id' => $imHereState->id])
        ->assertJsonFragment(['full_name' => 'Snapshot Wait Student'])
        ->assertJsonFragment(['full_name' => 'Snapshot Im Here Student']);
});

it('excludes inactive waiting states from the mobile driver snapshot', function () {
    $context = mobileDriverWaitingSnapshotContext();
    $student = mobileDriverWaitingSnapshotStudent($context['barangay']->id, mobileDriverWaitingSnapshotUser('student', $context['barangay']->id)->id, [
        'full_name' => 'Inactive Snapshot Student',
    ]);

    StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $student->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'requested_at' => now(),
        'is_active' => false,
    ]);

    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/waiting-states/snapshot')
        ->assertOk()
        ->assertJsonPath('snapshot.total_active_count', 0)
        ->assertJsonPath('snapshot.active_waiting_states', [])
        ->assertJsonMissing(['full_name' => 'Inactive Snapshot Student']);
});

it('excludes waiting states from another bus', function () {
    $context = mobileDriverWaitingSnapshotContext();
    $otherBus = Bus::create([
        'barangay_id' => $context['barangay']->id,
        'route_id' => $context['route']->id,
        'bus_name' => 'Other Snapshot Bus',
        'plate_number' => 'OSB-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
    ]);
    $student = mobileDriverWaitingSnapshotStudent($context['barangay']->id, mobileDriverWaitingSnapshotUser('student', $context['barangay']->id)->id, [
        'full_name' => 'Other Bus Snapshot Student',
    ]);

    StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $student->id,
        'bus_id' => $otherBus->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'im_here',
        'requested_at' => now(),
        'is_active' => true,
    ]);

    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/waiting-states/snapshot')
        ->assertOk()
        ->assertJsonPath('snapshot.total_active_count', 0)
        ->assertJsonPath('snapshot.active_waiting_states', [])
        ->assertJsonMissing(['full_name' => 'Other Bus Snapshot Student']);
});

it('excludes waiting states from another barangay', function () {
    $context = mobileDriverWaitingSnapshotContext();
    $otherContext = mobileDriverWaitingSnapshotContext();
    $student = mobileDriverWaitingSnapshotStudent($otherContext['barangay']->id, mobileDriverWaitingSnapshotUser('student', $otherContext['barangay']->id)->id, [
        'full_name' => 'Other Barangay Snapshot Student',
    ]);

    StudentWaitingState::create([
        'barangay_id' => $otherContext['barangay']->id,
        'student_id' => $student->id,
        'bus_id' => $otherContext['bus']->id,
        'route_model_id' => $otherContext['route']->id,
        'pickup_point_id' => $otherContext['pickupPoint']->id,
        'action_type' => 'wait_request',
        'requested_at' => now(),
        'is_active' => true,
    ]);

    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/waiting-states/snapshot')
        ->assertOk()
        ->assertJsonPath('snapshot.total_active_count', 0)
        ->assertJsonPath('snapshot.active_waiting_states', [])
        ->assertJsonMissing(['full_name' => 'Other Barangay Snapshot Student']);
});

it('does not expose unrelated student sensitive fields', function () {
    $context = mobileDriverWaitingSnapshotContext();
    $student = mobileDriverWaitingSnapshotStudent($context['barangay']->id, mobileDriverWaitingSnapshotUser('student', $context['barangay']->id)->id, [
        'full_name' => 'Sensitive Snapshot Student',
        'email' => 'sensitive-snapshot@example.test',
        'contact_number' => '09999999999',
        'student_id_photo' => 'private/sensitive-student-id.jpg',
    ]);

    StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $student->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'requested_at' => now(),
        'is_active' => true,
    ]);

    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/waiting-states/snapshot')
        ->assertOk()
        ->assertJsonPath('snapshot.active_waiting_states.0.student.full_name', 'Sensitive Snapshot Student')
        ->assertJsonMissing(['email' => 'sensitive-snapshot@example.test'])
        ->assertJsonMissing(['contact_number' => '09999999999'])
        ->assertJsonMissing(['student_id_photo' => 'private/sensitive-student-id.jpg']);
});

function mobileDriverWaitingSnapshotContext(): array
{
    $barangay = mobileDriverWaitingSnapshotBarangay();
    $route = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => 'Mobile Driver Waiting Route',
        'route_description' => 'Route for driver waiting-state snapshot tests.',
        'start_latitude' => 14.6200000,
        'start_longitude' => 121.0200000,
        'end_latitude' => 14.6400000,
        'end_longitude' => 121.0400000,
        'route_polyline' => 'encoded-mobile-driver-waiting-route',
    ]);
    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Mobile Driver Waiting Bus',
        'plate_number' => 'MDW-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
        'capacity' => 30,
    ]);
    $pickupPoint = PickupPoint::create([
        'barangay_id' => $barangay->id,
        'route_model_id' => $route->id,
        'stop_order' => 1,
        'pickup_point_name' => 'Mobile Driver Waiting Pickup',
        'pickup_point_description' => 'Pickup point for driver waiting-state snapshot tests.',
        'latitude' => 14.6300000,
        'longitude' => 121.0300000,
        'radius_meters' => 100,
    ]);
    $driverUser = mobileDriverWaitingSnapshotUser('driver', $barangay->id);
    $driver = mobileDriverWaitingSnapshotDriver($barangay->id, $driverUser->id, $bus->id);

    return compact('barangay', 'route', 'bus', 'pickupPoint', 'driverUser', 'driver');
}

function mobileDriverWaitingSnapshotBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Mobile Driver Waiting Snapshot Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MDW' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function mobileDriverWaitingSnapshotUser(string $role, ?int $barangayId, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Mobile Driver Waiting Snapshot User',
        'email' => 'mobile-driver-waiting-snapshot-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'password' => 'password',
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09170000000',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides));
}

function mobileDriverWaitingSnapshotDriver(int $barangayId, int $userId, ?int $busId, array $overrides = []): Driver
{
    return Driver::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'bus_id' => $busId,
        'full_name' => 'Mobile Driver Waiting Snapshot Driver',
        'email' => 'mobile-driver-waiting-driver-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09172222222',
        'license_number' => 'MDW-DL-' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ], $overrides));
}

function mobileDriverWaitingSnapshotStudent(int $barangayId, int $userId, array $overrides = []): Student
{
    return Student::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'student_id_number' => 'MDW-' . fake()->unique()->numberBetween(10000, 99999),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Mobile Driver Waiting Snapshot Student',
        'email' => 'mobile-driver-waiting-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171111111',
        'student_id_photo' => 'private/student-id.jpg',
        'status' => 'approved',
        'is_approved' => true,
    ], $overrides));
}
