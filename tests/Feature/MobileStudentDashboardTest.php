<?php

use App\Models\Announcement;
use App\Models\Barangay;
use App\Models\Bus;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('requires a bearer token for the student mobile dashboard endpoint', function () {
    $this->getJson('/api/mobile/student/dashboard')
        ->assertUnauthorized();
});

it('rejects non-student tokens for the student mobile dashboard endpoint', function () {
    $barangay = mobileStudentDashboardBarangay();
    $parentUser = mobileStudentDashboardUser('parent', $barangay->id);
    $token = $parentUser->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/student/dashboard')
        ->assertForbidden();
});

it('returns limited dashboard data for a pending student', function () {
    $barangay = mobileStudentDashboardBarangay();
    $user = mobileStudentDashboardUser('student', $barangay->id, [
        'approval_status' => 'pending',
        'is_approved' => false,
    ]);
    $student = mobileStudentDashboardStudent($barangay->id, $user->id, [
        'status' => 'pending',
        'is_approved' => false,
    ]);
    $token = $user->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/student/dashboard')
        ->assertOk()
        ->assertJsonPath('student.id', $student->id)
        ->assertJsonPath('student.approval_status', 'pending')
        ->assertJsonPath('dashboard.can_use_actions', false)
        ->assertJsonPath('dashboard.current_status', 'Registration Under Review')
        ->assertJsonPath('dashboard.registration_edit_path', '/student/registration/edit')
        ->assertJsonPath('dashboard.rejection_reason', null)
        ->assertJsonPath('visible_schedules', [])
        ->assertJsonPath('announcements', [])
        ->assertJsonPath('active_waiting_state', null)
        ->assertJsonMissingPath('student.student_id_photo');
});

it('returns registration guidance and rejection reason for a rejected student', function () {
    $barangay = mobileStudentDashboardBarangay();
    $user = mobileStudentDashboardUser('student', $barangay->id, [
        'approval_status' => 'rejected',
        'is_approved' => false,
    ]);
    mobileStudentDashboardStudent($barangay->id, $user->id, [
        'status' => 'rejected',
        'is_approved' => false,
        'rejection_reason' => 'Please upload a clearer student ID.',
    ]);
    $token = $user->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/student/dashboard')
        ->assertOk()
        ->assertJsonPath('dashboard.can_use_actions', false)
        ->assertJsonPath('dashboard.current_status', 'Registration Needs Changes')
        ->assertJsonPath('dashboard.rejection_reason', 'Please upload a clearer student ID.')
        ->assertJsonPath('dashboard.registration_edit_path', '/student/registration/edit')
        ->assertJsonPath('available_buses', [])
        ->assertJsonPath('announcements', []);
});

it('returns approved student dashboard summary data', function () {
    $barangay = mobileStudentDashboardBarangay();
    $adminUser = mobileStudentDashboardUser('admin', $barangay->id);
    $user = mobileStudentDashboardUser('student', $barangay->id, [
        'email' => 'student-dashboard@example.test',
    ]);
    $student = mobileStudentDashboardStudent($barangay->id, $user->id, [
        'full_name' => 'Mobile Dashboard Student',
        'status' => 'approved',
        'is_approved' => true,
    ]);
    $route = mobileStudentDashboardRoute($barangay->id);
    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Bus API 1',
        'plate_number' => 'API-1001',
        'status' => 'available',
        'capacity' => 20,
    ]);
    mobileStudentDashboardDriverId($barangay->id, $bus->id);
    $student->update(['selected_bus_id' => $bus->id]);
    $pickupPoint = PickupPoint::create([
        'barangay_id' => $barangay->id,
        'route_model_id' => $route->id,
        'pickup_point_name' => 'Main Gate',
        'latitude' => 15.1234567,
        'longitude' => 120.1234567,
        'radius_meters' => 100,
    ]);
    $schedule = Schedule::create([
        'barangay_id' => $barangay->id,
        'route_model_id' => $route->id,
        'schedule_name' => 'Morning Trip',
        'trip_direction' => 'outbound',
        'monday' => true,
        'tuesday' => true,
        'wednesday' => false,
        'thursday' => false,
        'friday' => false,
        'saturday' => false,
        'sunday' => false,
        'departure_time' => '07:00:00',
        'arrival_time' => '08:00:00',
    ]);
    $announcement = Announcement::create([
        'barangay_id' => $barangay->id,
        'created_by' => $adminUser->id,
        'title' => 'Class Advisory',
        'message' => 'Regular service tomorrow.',
        'is_active' => true,
        'published_at' => now(),
    ]);

    StudentWaitingState::create([
        'barangay_id' => $barangay->id,
        'student_id' => $student->id,
        'bus_id' => $bus->id,
        'route_model_id' => $route->id,
        'pickup_point_id' => $pickupPoint->id,
        'action_type' => 'wait_request',
        'driver_response' => 'wait_5_minutes',
        'requested_at' => now(),
        'is_active' => true,
    ]);

    $token = $user->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/student/dashboard')
        ->assertOk()
        ->assertJsonPath('student.id', $student->id)
        ->assertJsonPath('student.full_name', 'Mobile Dashboard Student')
        ->assertJsonPath('dashboard.can_use_actions', true)
        ->assertJsonPath('dashboard.can_submit_waiting_actions', false)
        ->assertJsonPath('dashboard.waiting_actions_message', "Wait Request and I'm Here are available only while the selected Bus has an active trip.")
        ->assertJsonPath('dashboard.current_status', 'Wait Request Active')
        ->assertJsonPath('available_buses.0.id', $bus->id)
        ->assertJsonPath('available_buses.0.has_active_trip', false)
        ->assertJsonPath('available_buses.0.route.route_name', 'API Route')
        ->assertJsonPath('available_buses.0.driver.full_name', 'Mobile Dashboard Driver')
        ->assertJsonPath('visible_schedules.0.id', $schedule->id)
        ->assertJsonPath('visible_schedules.0.trip_direction_label', 'Morning Pickup - Barangay to School')
        ->assertJsonPath('visible_schedules.0.days.0', 'Mon')
        ->assertJsonPath('visible_schedules.0.route.route_name', 'API Route')
        ->assertJsonPath('announcements.0.id', $announcement->id)
        ->assertJsonPath('announcements.0.title', 'Class Advisory')
        ->assertJsonPath('active_waiting_state.action_type', 'wait_request')
        ->assertJsonPath('active_waiting_state.pickup_point.pickup_point_name', 'Main Gate')
        ->assertJsonMissingPath('student.student_id_photo');
});

it('returns closed cannot-wait state even when no current active trip exists', function () {
    $barangay = mobileStudentDashboardBarangay();
    $user = mobileStudentDashboardUser('student', $barangay->id);
    $student = mobileStudentDashboardStudent($barangay->id, $user->id, [
        'status' => 'approved',
        'is_approved' => true,
    ]);
    $route = mobileStudentDashboardRoute($barangay->id);
    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Bus API 2',
        'plate_number' => 'API-1002',
        'status' => 'available',
    ]);
    $pickupPoint = PickupPoint::create([
        'barangay_id' => $barangay->id,
        'route_model_id' => $route->id,
        'pickup_point_name' => 'Old Stop',
        'latitude' => 15.2234567,
        'longitude' => 120.2234567,
        'radius_meters' => 100,
    ]);

    $waitingState = StudentWaitingState::create([
        'barangay_id' => $barangay->id,
        'student_id' => $student->id,
        'bus_id' => $bus->id,
        'route_model_id' => $route->id,
        'pickup_point_id' => $pickupPoint->id,
        'action_type' => 'wait_request',
        'driver_response' => 'cannot_wait',
        'requested_at' => now()->subHours(2),
        'driver_responded_at' => now()->subHour(),
        'is_active' => false,
    ]);

    $token = $user->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/student/dashboard')
        ->assertOk()
        ->assertJsonPath('dashboard.current_status', 'Driver Cannot Wait')
        ->assertJsonPath('active_waiting_state', null)
        ->assertJsonPath('latest_closed_cannot_wait_state.id', $waitingState->id)
        ->assertJsonPath('latest_closed_cannot_wait_state.pickup_point_name', 'Old Stop')
        ->assertJsonPath('latest_closed_cannot_wait_state.driver_responded_at_timestamp', $waitingState->driver_responded_at->timestamp);
});

it('keeps active request priority over closed cannot-wait notices', function () {
    $barangay = mobileStudentDashboardBarangay();
    $user = mobileStudentDashboardUser('student', $barangay->id);
    $student = mobileStudentDashboardStudent($barangay->id, $user->id, [
        'status' => 'approved',
        'is_approved' => true,
    ]);
    $route = mobileStudentDashboardRoute($barangay->id);
    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Bus API Active',
        'plate_number' => 'API-2001',
        'status' => 'available',
    ]);
    $pickupPoint = PickupPoint::create([
        'barangay_id' => $barangay->id,
        'route_model_id' => $route->id,
        'pickup_point_name' => 'Priority Stop',
        'latitude' => 15.4234567,
        'longitude' => 120.4234567,
        'radius_meters' => 100,
    ]);

    $activeWaitingState = StudentWaitingState::create([
        'barangay_id' => $barangay->id,
        'student_id' => $student->id,
        'bus_id' => $bus->id,
        'route_model_id' => $route->id,
        'pickup_point_id' => $pickupPoint->id,
        'action_type' => 'wait_request',
        'requested_at' => now(),
        'is_active' => true,
    ]);

    $token = $user->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/student/dashboard')
        ->assertOk()
        ->assertJsonPath('dashboard.current_status', 'Wait Request Active')
        ->assertJsonPath('active_waiting_state.id', $activeWaitingState->id)
        ->assertJsonPath('latest_closed_cannot_wait_state', null);
});

it('does not leak another students closed cannot-wait state', function () {
    $barangay = mobileStudentDashboardBarangay();
    $user = mobileStudentDashboardUser('student', $barangay->id);
    $student = mobileStudentDashboardStudent($barangay->id, $user->id, [
        'status' => 'approved',
        'is_approved' => true,
    ]);
    $otherUser = mobileStudentDashboardUser('student', $barangay->id);
    $otherStudent = mobileStudentDashboardStudent($barangay->id, $otherUser->id, [
        'student_id_number' => 'MSD-OTHER-' . fake()->unique()->numberBetween(10000, 99999),
    ]);
    $route = mobileStudentDashboardRoute($barangay->id);
    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Bus API Private',
        'plate_number' => 'API-3001',
        'status' => 'available',
    ]);
    $pickupPoint = PickupPoint::create([
        'barangay_id' => $barangay->id,
        'route_model_id' => $route->id,
        'pickup_point_name' => 'Private Stop',
        'latitude' => 15.5234567,
        'longitude' => 120.5234567,
        'radius_meters' => 100,
    ]);

    StudentWaitingState::create([
        'barangay_id' => $barangay->id,
        'student_id' => $otherStudent->id,
        'bus_id' => $bus->id,
        'route_model_id' => $route->id,
        'pickup_point_id' => $pickupPoint->id,
        'action_type' => 'wait_request',
        'driver_response' => 'cannot_wait',
        'requested_at' => now()->subMinutes(20),
        'driver_responded_at' => now()->subMinutes(10),
        'is_active' => false,
    ]);

    $token = $user->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/student/dashboard')
        ->assertOk()
        ->assertJsonPath('student.id', $student->id)
        ->assertJsonPath('dashboard.current_status', 'No Active Request')
        ->assertJsonPath('active_waiting_state', null)
        ->assertJsonPath('latest_closed_cannot_wait_state', null);
});

it('returns current-trip closed cannot-wait state when it belongs to an active trip', function () {
    $barangay = mobileStudentDashboardBarangay();
    $user = mobileStudentDashboardUser('student', $barangay->id);
    $student = mobileStudentDashboardStudent($barangay->id, $user->id, [
        'status' => 'approved',
        'is_approved' => true,
    ]);
    $route = mobileStudentDashboardRoute($barangay->id);
    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Bus API 3',
        'plate_number' => 'API-1003',
        'status' => 'available',
    ]);
    $pickupPoint = PickupPoint::create([
        'barangay_id' => $barangay->id,
        'route_model_id' => $route->id,
        'pickup_point_name' => 'Current Stop',
        'latitude' => 15.3234567,
        'longitude' => 120.3234567,
        'radius_meters' => 100,
    ]);

    Trip::create([
        'barangay_id' => $barangay->id,
        'driver_id' => mobileStudentDashboardDriverId($barangay->id, $bus->id),
        'bus_id' => $bus->id,
        'route_model_id' => $route->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
        'started_at' => now()->subMinutes(10),
        'ended_at' => null,
    ]);
    $student->update(['selected_bus_id' => $bus->id]);

    $waitingState = StudentWaitingState::create([
        'barangay_id' => $barangay->id,
        'student_id' => $student->id,
        'bus_id' => $bus->id,
        'route_model_id' => $route->id,
        'pickup_point_id' => $pickupPoint->id,
        'action_type' => 'wait_request',
        'driver_response' => 'cannot_wait',
        'requested_at' => now()->subMinutes(5),
        'driver_responded_at' => now()->subMinutes(2),
        'is_active' => false,
    ]);

    $token = $user->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/student/dashboard')
        ->assertOk()
        ->assertJsonPath('dashboard.can_submit_waiting_actions', true)
        ->assertJsonPath('available_buses.0.has_active_trip', true)
        ->assertJsonPath('dashboard.current_status', 'Driver Cannot Wait')
        ->assertJsonPath('latest_closed_cannot_wait_state.id', $waitingState->id)
        ->assertJsonPath('latest_closed_cannot_wait_state.pickup_point_name', 'Current Stop');
});

function mobileStudentDashboardBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Mobile Student Dashboard Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MSD' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function mobileStudentDashboardUser(string $role, ?int $barangayId, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Mobile Student Dashboard User',
        'email' => 'mobile-student-dashboard-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'password' => 'password',
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09170000000',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides));
}

function mobileStudentDashboardStudent(int $barangayId, int $userId, array $overrides = []): Student
{
    return Student::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'student_id_number' => 'MSD-' . fake()->unique()->numberBetween(10000, 99999),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Mobile Student Dashboard Student',
        'email' => 'student-dashboard-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171111111',
        'student_id_photo' => 'private/student-id.jpg',
        'status' => 'approved',
        'is_approved' => true,
    ], $overrides));
}

function mobileStudentDashboardRoute(int $barangayId): RouteModel
{
    return RouteModel::create([
        'barangay_id' => $barangayId,
        'route_name' => 'API Route',
        'route_description' => 'Route for mobile student dashboard tests.',
    ]);
}

function mobileStudentDashboardDriverId(int $barangayId, int $busId): int
{
    $driverUser = mobileStudentDashboardUser('driver', $barangayId);

    return \App\Models\Driver::create([
        'user_id' => $driverUser->id,
        'barangay_id' => $barangayId,
        'bus_id' => $busId,
        'full_name' => 'Mobile Dashboard Driver',
        'email' => 'mobile-dashboard-driver-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'license_number' => 'DRV-' . fake()->unique()->numberBetween(10000, 99999),
        'contact_number' => '09172222222',
        'is_active' => true,
    ])->id;
}
