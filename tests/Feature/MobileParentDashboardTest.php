<?php

use App\Models\Announcement;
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

it('requires a bearer token for the parent mobile dashboard endpoint', function () {
    $this->getJson('/api/mobile/parent/dashboard')
        ->assertUnauthorized();
});

it('rejects non-parent tokens for the parent mobile dashboard endpoint', function () {
    $barangay = mobileParentDashboardBarangay();
    $studentUser = mobileParentDashboardUser('student', $barangay->id);
    $token = $studentUser->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/dashboard')
        ->assertForbidden();
});

it('returns limited dashboard data for a pending parent', function () {
    $barangay = mobileParentDashboardBarangay();
    $user = mobileParentDashboardUser('parent', $barangay->id, [
        'approval_status' => 'pending',
        'is_approved' => false,
    ]);
    $parent = mobileParentDashboardParent($barangay->id, $user->id, [
        'status' => 'pending',
        'is_approved' => false,
    ]);
    $token = $user->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/dashboard')
        ->assertOk()
        ->assertJsonPath('parent.id', $parent->id)
        ->assertJsonPath('parent.approval_status', 'pending')
        ->assertJsonPath('dashboard.can_monitor', false)
        ->assertJsonPath('dashboard.current_status', 'Registration Under Review')
        ->assertJsonPath('dashboard.registration_edit_path', '/parent/registration/edit')
        ->assertJsonPath('dashboard.rejection_reason', null)
        ->assertJsonPath('linked_student', null)
        ->assertJsonPath('announcements', [])
        ->assertJsonMissingPath('parent.proof_document');
});

it('returns registration guidance and rejection reason for a rejected parent', function () {
    $barangay = mobileParentDashboardBarangay();
    $user = mobileParentDashboardUser('parent', $barangay->id, [
        'approval_status' => 'rejected',
        'is_approved' => false,
    ]);
    mobileParentDashboardParent($barangay->id, $user->id, [
        'status' => 'rejected',
        'is_approved' => false,
        'rejection_reason' => 'Please upload a clearer proof document.',
    ]);
    $token = $user->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/dashboard')
        ->assertOk()
        ->assertJsonPath('dashboard.can_monitor', false)
        ->assertJsonPath('dashboard.current_status', 'Registration Needs Changes')
        ->assertJsonPath('dashboard.rejection_reason', 'Please upload a clearer proof document.')
        ->assertJsonPath('dashboard.registration_edit_path', '/parent/registration/edit')
        ->assertJsonPath('linked_student', null)
        ->assertJsonPath('announcements', []);
});

it('returns approved parent dashboard summary data for the linked student only', function () {
    $context = mobileParentDashboardContext();
    $adminUser = mobileParentDashboardUser('admin', $context['barangay']->id);

    Announcement::create([
        'barangay_id' => $context['barangay']->id,
        'created_by' => $adminUser->id,
        'title' => 'Parent Advisory',
        'message' => 'Regular service tomorrow.',
        'is_active' => true,
        'published_at' => now(),
    ]);

    $otherStudentUser = mobileParentDashboardUser('student', $context['barangay']->id);
    $otherStudent = mobileParentDashboardStudent($context['barangay']->id, $otherStudentUser->id, [
        'student_id_number' => 'OTHER-' . fake()->unique()->numberBetween(1000, 9999),
        'full_name' => 'Unrelated Student',
    ]);

    BoardingLog::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => null,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'boarded_at' => now(),
        'boarding_status' => 'boarded',
        'scan_source' => 'qr',
    ]);

    $token = $context['parentUser']->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/dashboard')
        ->assertOk()
        ->assertJsonPath('parent.id', $context['parent']->id)
        ->assertJsonPath('parent.relationship', 'Guardian')
        ->assertJsonPath('linked_student.id', $context['student']->id)
        ->assertJsonPath('linked_student.full_name', 'Mobile Parent Dashboard Student')
        ->assertJsonPath('dashboard.can_monitor', true)
        ->assertJsonPath('dashboard.current_status', 'No Active Trip')
        ->assertJsonPath('bus_trip_summary.bus.id', $context['bus']->id)
        ->assertJsonPath('bus_trip_summary.bus.route.route_name', 'Parent Mobile Route')
        ->assertJsonPath('latest_boarding.pickup_point_name', 'Parent Mobile Pickup')
        ->assertJsonPath('pickup_points.0.pickup_point_name', 'Parent Mobile Pickup')
        ->assertJsonPath('announcements.0.title', 'Parent Advisory')
        ->assertJsonMissing(['full_name' => $otherStudent->full_name])
        ->assertJsonMissingPath('parent.proof_document')
        ->assertJsonMissingPath('linked_student.student_id_photo');
});

it('does not link a student from another barangay with the same student number', function () {
    $barangay = mobileParentDashboardBarangay();
    $otherBarangay = mobileParentDashboardBarangay();
    $parentUser = mobileParentDashboardUser('parent', $barangay->id);
    $sharedStudentNumber = 'SHARED-' . fake()->unique()->numberBetween(1000, 9999);

    $parent = mobileParentDashboardParent($barangay->id, $parentUser->id, [
        'student_id_number' => $sharedStudentNumber,
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $otherStudentUser = mobileParentDashboardUser('student', $otherBarangay->id);
    mobileParentDashboardStudent($otherBarangay->id, $otherStudentUser->id, [
        'student_id_number' => $sharedStudentNumber,
        'full_name' => 'Wrong Barangay Student',
    ]);

    $token = $parentUser->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/dashboard')
        ->assertOk()
        ->assertJsonPath('parent.id', $parent->id)
        ->assertJsonPath('linked_student', null)
        ->assertJsonPath('dashboard.can_monitor', false)
        ->assertJsonPath('dashboard.current_status', 'No Linked Student')
        ->assertJsonMissing(['full_name' => 'Wrong Barangay Student']);
});

it('returns linked child active wait request even when there is no active trip', function () {
    $context = mobileParentDashboardContext();

    $waitingState = StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'requested_at' => now()->subMinutes(4),
        'is_active' => true,
    ]);

    $token = $context['parentUser']->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/dashboard')
        ->assertOk()
        ->assertJsonPath('dashboard.current_status', 'Waiting')
        ->assertJsonPath('active_waiting_state.id', $waitingState->id)
        ->assertJsonPath('active_waiting_state.action_type', 'wait_request')
        ->assertJsonPath('active_waiting_state.pickup_point.pickup_point_name', 'Parent Mobile Pickup')
        ->assertJsonPath('latest_closed_cannot_wait_state', null);
});

it('returns linked child active im here state even when there is no active trip', function () {
    $context = mobileParentDashboardContext();

    $waitingState = StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'im_here',
        'requested_at' => now()->subMinutes(2),
        'is_active' => true,
    ]);

    $token = $context['parentUser']->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/dashboard')
        ->assertOk()
        ->assertJsonPath('dashboard.current_status', 'At Pickup Point')
        ->assertJsonPath('active_waiting_state.id', $waitingState->id)
        ->assertJsonPath('active_waiting_state.action_type', 'im_here')
        ->assertJsonPath('active_waiting_state.action_label', "I'm at the Pick-up Point");
});

it('does not resurrect an older cannot-wait response after a newer closed request', function () {
    $context = mobileParentDashboardContext();

    StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => 'cannot_wait',
        'requested_at' => now()->subHour(),
        'driver_responded_at' => now()->subMinutes(55),
        'is_active' => false,
    ]);
    StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => 'wait_5_minutes',
        'requested_at' => now()->subMinutes(20),
        'driver_responded_at' => now()->subMinutes(18),
        'is_active' => false,
    ]);

    $token = $context['parentUser']->createToken('parent-phone', ['mobile:parent'])->plainTextToken;
    $this->withToken($token)
        ->getJson('/api/mobile/parent/dashboard')
        ->assertOk()
        ->assertJsonPath('latest_closed_cannot_wait_state', null);
});

it('returns linked child closed cannot-wait state even when there is no active trip', function () {
    $context = mobileParentDashboardContext();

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

    $token = $context['parentUser']->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/parent/dashboard')
        ->assertOk()
        ->assertJsonPath('dashboard.current_status', 'Driver cannot wait')
        ->assertJsonPath('dashboard.tracking_message', 'The latest child request was closed by the driver.')
        ->assertJsonPath('latest_closed_cannot_wait_state.id', $waitingState->id)
        ->assertJsonPath('latest_closed_cannot_wait_state.pickup_point_name', 'Parent Mobile Pickup');
});

it('returns current-trip cannot-wait state when it belongs to an active trip', function () {
    $context = mobileParentDashboardContext();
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
        ->getJson('/api/mobile/parent/dashboard')
        ->assertOk()
        ->assertJsonPath('dashboard.current_status', 'Driver cannot wait')
        ->assertJsonPath('latest_closed_cannot_wait_state.id', $waitingState->id)
        ->assertJsonPath('latest_closed_cannot_wait_state.pickup_point_name', 'Parent Mobile Pickup');
});

function mobileParentDashboardContext(): array
{
    $barangay = mobileParentDashboardBarangay();
    $route = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => 'Parent Mobile Route',
        'route_description' => 'Route for parent mobile dashboard tests.',
    ]);
    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Parent Mobile Bus',
        'plate_number' => 'PM-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
        'capacity' => 30,
    ]);
    $driverUser = mobileParentDashboardUser('driver', $barangay->id);
    $driver = Driver::create([
        'user_id' => $driverUser->id,
        'barangay_id' => $barangay->id,
        'bus_id' => $bus->id,
        'full_name' => 'Parent Mobile Driver',
        'email' => 'parent-mobile-driver-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09170000000',
        'license_number' => 'PM-DL-' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);
    $studentUser = mobileParentDashboardUser('student', $barangay->id);
    $student = mobileParentDashboardStudent($barangay->id, $studentUser->id);
    $parentUser = mobileParentDashboardUser('parent', $barangay->id);
    $parent = mobileParentDashboardParent($barangay->id, $parentUser->id, [
        'student_id_number' => $student->student_id_number,
        'status' => 'approved',
        'is_approved' => true,
    ]);
    $pickupPoint = PickupPoint::create([
        'barangay_id' => $barangay->id,
        'route_model_id' => $route->id,
        'pickup_point_name' => 'Parent Mobile Pickup',
        'pickup_point_description' => 'Pickup point for parent mobile dashboard tests.',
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

function mobileParentDashboardBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Mobile Parent Dashboard Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MPD' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function mobileParentDashboardUser(string $role, ?int $barangayId, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Mobile Parent Dashboard User',
        'email' => 'mobile-parent-dashboard-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'password' => 'password',
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09170000000',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides));
}

function mobileParentDashboardStudent(int $barangayId, int $userId, array $overrides = []): Student
{
    return Student::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'student_id_number' => 'MPD-' . fake()->unique()->numberBetween(10000, 99999),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Mobile Parent Dashboard Student',
        'email' => 'parent-dashboard-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171111111',
        'student_id_photo' => 'private/student-id.jpg',
        'status' => 'approved',
        'is_approved' => true,
    ], $overrides));
}

function mobileParentDashboardParent(int $barangayId, int $userId, array $overrides = []): ParentModel
{
    return ParentModel::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'full_name' => 'Mobile Parent Dashboard Parent',
        'email' => 'parent-dashboard-parent-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09172222222',
        'student_id_number' => 'MPD-LINK-' . fake()->unique()->numberBetween(10000, 99999),
        'relationship' => 'Guardian',
        'proof_document' => 'private/parent-proof.jpg',
        'status' => 'approved',
        'is_approved' => true,
    ], $overrides));
}
