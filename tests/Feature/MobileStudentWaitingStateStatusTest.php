<?php

use App\Models\Barangay;
use App\Models\Bus;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('requires a bearer token for the mobile student waiting-state status endpoint', function () {
    $this->getJson('/api/mobile/student/waiting-state/status')
        ->assertUnauthorized();
});

it('rejects non-student users for mobile student waiting-state status', function () {
    $barangay = mobileStudentWaitingStatusBarangay();
    $parentUser = mobileStudentWaitingStatusUser('parent', $barangay->id);
    $token = $parentUser->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/student/waiting-state/status')
        ->assertForbidden()
        ->assertJsonPath('message', 'Only student accounts can access this mobile endpoint.');
});

it('returns not found when the mobile student profile is missing', function () {
    $barangay = mobileStudentWaitingStatusBarangay();
    $studentUser = mobileStudentWaitingStatusUser('student', $barangay->id);
    $token = $studentUser->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/student/waiting-state/status')
        ->assertNotFound()
        ->assertJsonPath('message', 'Student profile not found.');
});

it('returns limited waiting-state status for a pending student', function () {
    $barangay = mobileStudentWaitingStatusBarangay();
    $studentUser = mobileStudentWaitingStatusUser('student', $barangay->id, [
        'approval_status' => 'pending',
        'is_approved' => false,
    ]);
    $student = mobileStudentWaitingStatusStudent($barangay->id, $studentUser->id, [
        'status' => 'pending',
        'is_approved' => false,
    ]);
    $token = $studentUser->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/student/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('student.id', $student->id)
        ->assertJsonPath('student.approval_status', 'pending')
        ->assertJsonPath('status.can_use_actions', false)
        ->assertJsonPath('status.current_status', 'Approval Required')
        ->assertJsonPath('active_waiting_state', null)
        ->assertJsonPath('latest_closed_cannot_wait_state', null);
});

it('returns no active request for an approved student with no waiting state', function () {
    $context = mobileStudentWaitingStatusContext();
    $context['student']->update(['selected_bus_id' => $context['bus']->id]);
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/student/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('student.id', $context['student']->id)
        ->assertJsonPath('status.can_use_actions', true)
        ->assertJsonPath('status.can_submit_waiting_actions', false)
        ->assertJsonPath('status.selected_bus_has_active_trip', false)
        ->assertJsonPath('status.waiting_actions_message', "Wait Request and I'm Here are available only while the selected Bus has an active trip.")
        ->assertJsonPath('status.current_status', 'No Active Request')
        ->assertJsonPath('active_waiting_state', null)
        ->assertJsonPath('latest_closed_cannot_wait_state', null);
});

it('enables actions when the selected bus has an active trip', function () {
    $context = mobileStudentWaitingStatusContext();
    $context['student']->update(['selected_bus_id' => $context['bus']->id]);
    Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => mobileStudentWaitingStatusDriverId($context['barangay']->id, $context['bus']->id),
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
        'started_at' => now(),
        'ended_at' => null,
    ]);
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/student/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('status.can_submit_waiting_actions', true)
        ->assertJsonPath('status.selected_bus_has_active_trip', true)
        ->assertJsonPath('status.waiting_actions_message', null);
});

it('returns the active waiting state for an approved student', function () {
    $context = mobileStudentWaitingStatusContext();
    $waitingState = StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => 'wait_5_minutes',
        'requested_at' => now(),
        'driver_responded_at' => now(),
        'is_active' => true,
    ]);
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/student/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('status.current_status', 'Wait Request Active')
        ->assertJsonPath('active_waiting_state.id', $waitingState->id)
        ->assertJsonPath('active_waiting_state.action_type', 'wait_request')
        ->assertJsonPath('active_waiting_state.action_label', 'Wait Request')
        ->assertJsonPath('active_waiting_state.bus.id', $context['bus']->id)
        ->assertJsonPath('active_waiting_state.pickup_point.id', $context['pickupPoint']->id)
        ->assertJsonPath('active_waiting_state.driver_response', 'wait_5_minutes')
        ->assertJsonPath('active_waiting_state.driver_response_label', 'Wait 5 minutes')
        ->assertJsonPath('latest_closed_cannot_wait_state', null);
});

it('returns current-trip closed cannot-wait state for an approved student', function () {
    $context = mobileStudentWaitingStatusContext();
    Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => mobileStudentWaitingStatusDriverId($context['barangay']->id, $context['bus']->id),
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
        'started_at' => now()->subMinutes(10),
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
        'requested_at' => now()->subMinutes(5),
        'driver_responded_at' => now()->subMinutes(2),
        'is_active' => false,
    ]);
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/student/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('status.current_status', 'Driver Cannot Wait')
        ->assertJsonPath('active_waiting_state', null)
        ->assertJsonPath('latest_closed_cannot_wait_state.id', $waitingState->id)
        ->assertJsonPath('latest_closed_cannot_wait_state.bus_name', $context['bus']->bus_name)
        ->assertJsonPath('latest_closed_cannot_wait_state.pickup_point_name', $context['pickupPoint']->pickup_point_name);
});

it('returns closed cannot-wait state even when no current active trip exists', function () {
    $context = mobileStudentWaitingStatusContext();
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
        'is_active' => false,
    ]);
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/student/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('status.current_status', 'Driver Cannot Wait')
        ->assertJsonPath('active_waiting_state', null)
        ->assertJsonPath('latest_closed_cannot_wait_state.id', $waitingState->id)
        ->assertJsonPath('latest_closed_cannot_wait_state.bus_name', $context['bus']->bus_name)
        ->assertJsonPath('latest_closed_cannot_wait_state.pickup_point_name', $context['pickupPoint']->pickup_point_name);
});

it('keeps active waiting state priority over closed cannot-wait notices', function () {
    $context = mobileStudentWaitingStatusContext();
    $activeWaitingState = StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'im_here',
        'requested_at' => now(),
        'is_active' => true,
    ]);
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/student/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('status.current_status', "I'm Here Active")
        ->assertJsonPath('active_waiting_state.id', $activeWaitingState->id)
        ->assertJsonPath('latest_closed_cannot_wait_state', null);
});

it('does not leak another students closed cannot-wait state', function () {
    $context = mobileStudentWaitingStatusContext();
    $otherUser = mobileStudentWaitingStatusUser('student', $context['barangay']->id);
    $otherStudent = mobileStudentWaitingStatusStudent($context['barangay']->id, $otherUser->id);
    StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $otherStudent->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => 'cannot_wait',
        'requested_at' => now()->subMinutes(15),
        'driver_responded_at' => now()->subMinutes(10),
        'is_active' => false,
    ]);
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/student/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('status.current_status', 'No Active Request')
        ->assertJsonPath('active_waiting_state', null)
        ->assertJsonPath('latest_closed_cannot_wait_state', null);
});

function mobileStudentWaitingStatusContext(): array
{
    $barangay = mobileStudentWaitingStatusBarangay();
    $route = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => 'Mobile Student Waiting Status Route',
        'route_description' => 'Route for mobile student waiting-state status tests.',
    ]);
    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Mobile Student Waiting Status Bus',
        'plate_number' => 'MSW-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
        'capacity' => 30,
    ]);
    $pickupPoint = PickupPoint::create([
        'barangay_id' => $barangay->id,
        'route_model_id' => $route->id,
        'stop_order' => 1,
        'pickup_point_name' => 'Mobile Student Waiting Status Pickup',
        'pickup_point_description' => 'Pickup point for waiting-state status tests.',
        'latitude' => 14.6100000,
        'longitude' => 121.0100000,
        'radius_meters' => 100,
    ]);
    $studentUser = mobileStudentWaitingStatusUser('student', $barangay->id);
    $student = mobileStudentWaitingStatusStudent($barangay->id, $studentUser->id);

    return compact('barangay', 'route', 'bus', 'pickupPoint', 'studentUser', 'student');
}

function mobileStudentWaitingStatusBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Mobile Student Waiting Status Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MSW' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function mobileStudentWaitingStatusUser(string $role, ?int $barangayId, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Mobile Student Waiting Status User',
        'email' => 'mobile-student-waiting-status-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'password' => 'password',
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09170000000',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides));
}

function mobileStudentWaitingStatusStudent(int $barangayId, int $userId, array $overrides = []): Student
{
    return Student::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'student_id_number' => 'MSW-' . fake()->unique()->numberBetween(10000, 99999),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Mobile Student Waiting Status Student',
        'email' => 'student-waiting-status-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171111111',
        'student_id_photo' => 'private/student-id.jpg',
        'status' => 'approved',
        'is_approved' => true,
    ], $overrides));
}

function mobileStudentWaitingStatusDriverId(int $barangayId, int $busId): int
{
    $driverUser = mobileStudentWaitingStatusUser('driver', $barangayId);

    return \App\Models\Driver::create([
        'user_id' => $driverUser->id,
        'barangay_id' => $barangayId,
        'bus_id' => $busId,
        'full_name' => 'Mobile Student Waiting Status Driver',
        'email' => 'mobile-student-waiting-status-driver-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'license_number' => 'MSW-DL-' . fake()->unique()->numberBetween(10000, 99999),
        'contact_number' => '09172222222',
        'is_active' => true,
    ])->id;
}
