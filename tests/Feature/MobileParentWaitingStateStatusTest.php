<?php

use App\Models\Barangay;
use App\Models\BoardingLog;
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

it('requires a bearer token for the mobile parent waiting-state status endpoint', function () {
    $this->getJson('/api/mobile/parent/waiting-state/status')
        ->assertUnauthorized();
});

it('rejects non-parent users for mobile parent waiting-state status', function () {
    $barangay = mobileParentWaitingStatusBarangay();
    $studentUser = mobileParentWaitingStatusUser('student', $barangay->id);
    $token = $studentUser->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/waiting-state/status')
        ->assertForbidden()
        ->assertJsonPath('message', 'Only parent accounts can access this mobile endpoint.');
});

it('returns not found when the mobile parent profile is missing', function () {
    $barangay = mobileParentWaitingStatusBarangay();
    $parentUser = mobileParentWaitingStatusUser('parent', $barangay->id);
    $token = $parentUser->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/waiting-state/status')
        ->assertNotFound()
        ->assertJsonPath('message', 'Parent profile not found.');
});

it('returns limited waiting-state status for a pending parent', function () {
    $barangay = mobileParentWaitingStatusBarangay();
    $parentUser = mobileParentWaitingStatusUser('parent', $barangay->id, [
        'approval_status' => 'pending',
        'is_approved' => false,
    ]);
    $parent = mobileParentWaitingStatusParent($barangay->id, $parentUser->id, [
        'status' => 'pending',
        'is_approved' => false,
    ]);
    $token = $parentUser->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('parent.id', $parent->id)
        ->assertJsonPath('parent.approval_status', 'pending')
        ->assertJsonPath('status.can_monitor', false)
        ->assertJsonPath('status.current_status', 'Approval Required')
        ->assertJsonPath('linked_student', null)
        ->assertJsonPath('active_waiting_state', null)
        ->assertJsonPath('latest_closed_cannot_wait_state', null);
});

it('does not link a student from another barangay with the same student number', function () {
    $barangay = mobileParentWaitingStatusBarangay();
    $otherBarangay = mobileParentWaitingStatusBarangay();
    $parentUser = mobileParentWaitingStatusUser('parent', $barangay->id);
    $sharedStudentNumber = 'MPWS-SHARED-' . fake()->unique()->numberBetween(1000, 9999);
    $parent = mobileParentWaitingStatusParent($barangay->id, $parentUser->id, [
        'student_id_number' => $sharedStudentNumber,
    ]);
    $otherStudentUser = mobileParentWaitingStatusUser('student', $otherBarangay->id);

    mobileParentWaitingStatusStudent($otherBarangay->id, $otherStudentUser->id, [
        'student_id_number' => $sharedStudentNumber,
        'full_name' => 'Wrong Barangay Student',
    ]);

    $token = $parentUser->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('parent.id', $parent->id)
        ->assertJsonPath('status.current_status', 'No Linked Student')
        ->assertJsonPath('linked_student', null)
        ->assertJsonMissing(['full_name' => 'Wrong Barangay Student']);
});

it('returns student approval required when the linked student is pending', function () {
    $context = mobileParentWaitingStatusContext();

    $context['student']->update([
        'status' => 'pending',
        'is_approved' => false,
    ]);

    $token = $context['parentUser']->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('linked_student.id', $context['student']->id)
        ->assertJsonPath('linked_student.approval_status', 'pending')
        ->assertJsonPath('status.can_monitor', false)
        ->assertJsonPath('status.current_status', 'Student Approval Required');
});

it('returns active child waiting state for an approved parent', function () {
    $context = mobileParentWaitingStatusContext();
    $startedAt = now()->subMinutes(10);

    Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
        'started_at' => $startedAt,
        'ended_at' => null,
    ]);

    $waitingState = StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => 'wait_5_minutes',
        'requested_at' => $startedAt->copy()->addMinutes(2),
        'driver_responded_at' => $startedAt->copy()->addMinutes(4),
        'is_active' => true,
    ]);

    $token = $context['parentUser']->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('status.can_monitor', true)
        ->assertJsonPath('status.tracked_bus_id', $context['bus']->id)
        ->assertJsonPath('status.current_status', 'Driver will wait 5 minutes')
        ->assertJsonPath('status.wait_pickup_point', 'Mobile Parent Waiting Pickup')
        ->assertJsonPath('active_waiting_state.id', $waitingState->id)
        ->assertJsonPath('active_waiting_state.driver_response_label', 'Driver will wait 5 minutes')
        ->assertJsonPath('latest_closed_cannot_wait_state', null);
});

it('returns linked child wait request even when there is no active trip', function () {
    $context = mobileParentWaitingStatusContext();

    $waitingState = StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => null,
        'requested_at' => now()->subMinutes(3),
        'is_active' => true,
    ]);

    $token = $context['parentUser']->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('status.can_monitor', true)
        ->assertJsonPath('status.current_status', 'Waiting')
        ->assertJsonPath('status.wait_pickup_point', 'Mobile Parent Waiting Pickup')
        ->assertJsonPath('active_waiting_state.id', $waitingState->id)
        ->assertJsonPath('active_waiting_state.action_type', 'wait_request')
        ->assertJsonPath('latest_closed_cannot_wait_state', null);
});

it('returns linked child im here state even when there is no active trip', function () {
    $context = mobileParentWaitingStatusContext();

    $waitingState = StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'im_here',
        'driver_response' => null,
        'requested_at' => now()->subMinutes(2),
        'is_active' => true,
    ]);

    $token = $context['parentUser']->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('status.current_status', 'At Pickup Point')
        ->assertJsonPath('active_waiting_state.id', $waitingState->id)
        ->assertJsonPath('active_waiting_state.action_type', 'im_here')
        ->assertJsonPath('active_waiting_state.action_label', "I'm at the Pick-up Point");
});

it('does not return another same-barangay child request to the parent', function () {
    $context = mobileParentWaitingStatusContext();
    $otherStudentUser = mobileParentWaitingStatusUser('student', $context['barangay']->id);
    $otherStudent = mobileParentWaitingStatusStudent($context['barangay']->id, $otherStudentUser->id, [
        'student_id_number' => 'MPWS-OTHER-' . fake()->unique()->numberBetween(1000, 9999),
        'full_name' => 'Other Same Barangay Student',
    ]);

    StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $otherStudent->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'requested_at' => now(),
        'is_active' => true,
    ]);

    $token = $context['parentUser']->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('linked_student.id', $context['student']->id)
        ->assertJsonPath('status.current_status', 'No Active Trip')
        ->assertJsonPath('active_waiting_state', null)
        ->assertJsonMissing(['full_name' => 'Other Same Barangay Student']);
});

it('returns current-trip closed cannot-wait state for an approved parent', function () {
    $context = mobileParentWaitingStatusContext();
    $startedAt = now()->subMinutes(10);

    Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
        'started_at' => $startedAt,
        'ended_at' => null,
    ]);

    $waitingState = StudentWaitingState::create([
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

    $token = $context['parentUser']->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('status.current_status', 'Driver cannot wait')
        ->assertJsonPath('status.wait_pickup_point', 'Mobile Parent Waiting Pickup')
        ->assertJsonPath('active_waiting_state', null)
        ->assertJsonPath('latest_closed_cannot_wait_state.id', $waitingState->id)
        ->assertJsonPath('latest_closed_cannot_wait_state.pickup_point_name', 'Mobile Parent Waiting Pickup');
});

it('returns linked child closed cannot-wait state when there is no active tracked trip', function () {
    $context = mobileParentWaitingStatusContext();

    $waitingState = StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => 'cannot_wait',
        'requested_at' => now()->subHours(2),
        'driver_responded_at' => now()->subHour(),
        'completed_at' => now()->subHour(),
        'is_active' => false,
    ]);

    $token = $context['parentUser']->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('status.current_status', 'Driver cannot wait')
        ->assertJsonPath('status.status_message', 'The latest child request was closed by the driver.')
        ->assertJsonPath('status.wait_pickup_point', 'Mobile Parent Waiting Pickup')
        ->assertJsonPath('active_waiting_state', null)
        ->assertJsonPath('latest_closed_cannot_wait_state.id', $waitingState->id)
        ->assertJsonPath('latest_closed_cannot_wait_state.pickup_point_name', 'Mobile Parent Waiting Pickup');
});

it('returns boarded status when the latest boarding belongs to the active tracked trip', function () {
    $context = mobileParentWaitingStatusContext();
    $startedAt = now()->subMinutes(10);

    $trip = Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
        'started_at' => $startedAt,
        'ended_at' => null,
    ]);

    $boardingLog = BoardingLog::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $trip->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'boarded_at' => now()->subMinute(),
        'boarding_status' => 'boarded',
        'scan_source' => 'qr',
    ]);

    $token = $context['parentUser']->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('status.current_status', 'Boarded')
        ->assertJsonPath('status.has_active_trip', true)
        ->assertJsonPath('latest_boarding.id', $boardingLog->id)
        ->assertJsonPath('latest_boarding.pickup_point_name', 'Mobile Parent Waiting Pickup');
});

function mobileParentWaitingStatusContext(): array
{
    $barangay = mobileParentWaitingStatusBarangay();
    $route = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => 'Mobile Parent Waiting Route',
        'route_description' => 'Route for mobile parent waiting-state status tests.',
    ]);
    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Mobile Parent Waiting Bus',
        'plate_number' => 'MPWS-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
        'capacity' => 30,
    ]);
    $driverUser = mobileParentWaitingStatusUser('driver', $barangay->id);
    $driver = Driver::create([
        'user_id' => $driverUser->id,
        'barangay_id' => $barangay->id,
        'bus_id' => $bus->id,
        'full_name' => 'Mobile Parent Waiting Driver',
        'email' => 'mobile-parent-waiting-driver-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'license_number' => 'MPWS-DL-' . fake()->unique()->numberBetween(10000, 99999),
        'contact_number' => '09172222222',
        'is_active' => true,
    ]);
    $pickupPoint = PickupPoint::create([
        'barangay_id' => $barangay->id,
        'route_model_id' => $route->id,
        'stop_order' => 1,
        'pickup_point_name' => 'Mobile Parent Waiting Pickup',
        'pickup_point_description' => 'Pickup point for parent waiting-state status tests.',
        'latitude' => 14.6200000,
        'longitude' => 121.0200000,
        'radius_meters' => 100,
    ]);
    $studentUser = mobileParentWaitingStatusUser('student', $barangay->id);
    $student = mobileParentWaitingStatusStudent($barangay->id, $studentUser->id);
    $parentUser = mobileParentWaitingStatusUser('parent', $barangay->id);
    $parent = mobileParentWaitingStatusParent($barangay->id, $parentUser->id, [
        'student_id_number' => $student->student_id_number,
    ]);

    return compact(
        'barangay',
        'route',
        'bus',
        'driverUser',
        'driver',
        'pickupPoint',
        'studentUser',
        'student',
        'parentUser',
        'parent'
    );
}

function mobileParentWaitingStatusBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Mobile Parent Waiting Status Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MPW' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function mobileParentWaitingStatusUser(string $role, ?int $barangayId, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Mobile Parent Waiting Status User',
        'email' => 'mobile-parent-waiting-status-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'password' => 'password',
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09170000000',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides));
}

function mobileParentWaitingStatusStudent(int $barangayId, int $userId, array $overrides = []): Student
{
    return Student::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'student_id_number' => 'MPWS-' . fake()->unique()->numberBetween(10000, 99999),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Mobile Parent Waiting Student',
        'email' => 'mobile-parent-waiting-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171111111',
        'student_id_photo' => 'private/student-id.jpg',
        'status' => 'approved',
        'is_approved' => true,
    ], $overrides));
}

function mobileParentWaitingStatusParent(int $barangayId, int $userId, array $overrides = []): ParentModel
{
    return ParentModel::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'full_name' => 'Mobile Parent Waiting Parent',
        'email' => 'mobile-parent-waiting-parent-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09173333333',
        'student_id_number' => 'MPWS-LINK-' . fake()->unique()->numberBetween(10000, 99999),
        'relationship' => 'Guardian',
        'proof_document' => 'private/parent-proof.jpg',
        'status' => 'approved',
        'is_approved' => true,
    ], $overrides));
}
