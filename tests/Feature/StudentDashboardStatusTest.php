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

it('keeps the persisted bus authoritative over a stale web session', function () {
    $context = studentDashboardStatusContext();
    $secondBus = Bus::create([
        'barangay_id' => $context['barangay']->id,
        'route_id' => $context['route']->id,
        'bus_name' => 'Persisted Cross Device Bus',
        'plate_number' => 'SYNC-202',
        'status' => 'available',
        'capacity' => 30,
    ]);
    $context['student']->update(['selected_bus_id' => $secondBus->id]);

    $this->actingAs($context['studentUser'])
        ->withSession(['student.selected_bus_id' => $context['bus']->id])
        ->get(route('student.dashboard'))
        ->assertOk();

    expect(session('student.selected_bus_id'))->toBe($secondBus->id)
        ->and($context['student']->fresh()->selected_bus_id)->toBe($secondBus->id);
});

it('shows only available same-Company buses in the Student selector', function () {
    $context = studentDashboardStatusContext();
    $otherCompany = Barangay::create(['name' => 'Other Bus Company', 'is_active' => true]);
    $otherBus = Bus::create([
        'barangay_id' => $otherCompany->id,
        'bus_name' => 'Other Company Bus',
        'plate_number' => 'OTHER-303',
        'status' => 'available',
        'capacity' => 30,
    ]);
    Bus::create([
        'barangay_id' => $context['barangay']->id,
        'bus_name' => 'Unavailable Same Company Bus',
        'plate_number' => 'DOWN-404',
        'status' => 'maintenance',
        'capacity' => 30,
    ]);

    $this->actingAs($context['studentUser'])
        ->get(route('student.dashboard', ['bus_id' => $otherBus->id]))
        ->assertOk()
        ->assertSee('Open student menu')
        ->assertSee('Student dashboard navigation')
        ->assertSee('Select a Bus to view pickup and live tracking details.')
        ->assertSee('Student Status Bus ('.$context['bus']->plate_number.')')
        ->assertDontSee('Other Company Bus')
        ->assertDontSee('Unavailable Same Company Bus');

    expect(session('student.selected_bus_id'))->toBeNull();

    $this->actingAs($context['studentUser'])
        ->get(route('student.dashboard', ['bus_id' => $context['bus']->id]))
        ->assertOk()
        ->assertSee('Route preview &mdash; No active trip', false)
        ->assertSee('This map shows the saved route and pickup points.')
        ->assertDontSee('Select a Bus to view pickup and live tracking details.');
});

it('keeps active waiting state priority over closed cannot wait notices', function () {
    $context = studentDashboardStatusContext();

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

    $otherStudent = studentDashboardStatusOtherStudent($context);

    StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $otherStudent->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => 'cannot_wait',
        'requested_at' => now()->subMinutes(10),
        'driver_responded_at' => now()->subMinute(),
        'completed_at' => now()->subMinute(),
        'is_active' => false,
    ]);

    $this->actingAs($context['studentUser'])
        ->getJson(route('student.waiting-states.status'))
        ->assertOk()
        ->assertJsonPath('active_waiting_state.bus_id', $context['bus']->id)
        ->assertJsonPath('active_waiting_state.action_type', 'wait_request')
        ->assertJsonPath('latest_closed_cannot_wait_state', null);
});

it('returns closed cannot wait when no active trip is running', function () {
    $context = studentDashboardStatusContext();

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

    $this->actingAs($context['studentUser'])
        ->getJson(route('student.waiting-states.status'))
        ->assertOk()
        ->assertJsonPath('active_waiting_state', null)
        ->assertJsonPath('latest_closed_cannot_wait_state.id', $waitingState->id)
        ->assertJsonPath('latest_closed_cannot_wait_state.pickup_point_name', 'Student Status Pickup');
});

it('shows closed cannot wait when it belongs to the current active trip', function () {
    $context = studentDashboardStatusContext();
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

    $this->actingAs($context['studentUser'])
        ->getJson(route('student.waiting-states.status'))
        ->assertOk()
        ->assertJsonPath('active_waiting_state', null)
        ->assertJsonPath('latest_closed_cannot_wait_state.id', $waitingState->id)
        ->assertJsonPath('latest_closed_cannot_wait_state.pickup_point_name', 'Student Status Pickup');
});

it('does not leak another students closed cannot wait', function () {
    $context = studentDashboardStatusContext();
    $otherStudent = studentDashboardStatusOtherStudent($context);

    StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $otherStudent->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => 'cannot_wait',
        'requested_at' => now()->subMinutes(10),
        'driver_responded_at' => now()->subMinutes(5),
        'completed_at' => now()->subMinutes(5),
        'is_active' => false,
    ]);

    $this->actingAs($context['studentUser'])
        ->getJson(route('student.waiting-states.status'))
        ->assertOk()
        ->assertJsonPath('latest_closed_cannot_wait_state', null);
});

it('blocks Student waiting actions when the selected Bus has no active Trip', function () {
    $context = studentDashboardStatusContext();

    $this->actingAs($context['studentUser'])
        ->withSession(['student.selected_bus_id' => $context['bus']->id])
        ->getJson(route('student.waiting-states.status'))
        ->assertOk()
        ->assertJsonPath('has_active_trip', false)
        ->assertJsonPath('can_submit_waiting_actions', false)
        ->assertJsonPath('waiting_actions_message', "Wait Request and I'm Here will be available when the selected Bus starts a Trip.");
});

it('allows Student waiting actions when the selected Bus has an active Trip and the Student has not boarded', function () {
    $context = studentDashboardStatusContext();

    Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'started_at' => now(),
        'ended_at' => null,
    ]);

    $this->actingAs($context['studentUser'])
        ->withSession(['student.selected_bus_id' => $context['bus']->id])
        ->getJson(route('student.waiting-states.status'))
        ->assertOk()
        ->assertJsonPath('has_active_trip', true)
        ->assertJsonPath('can_submit_waiting_actions', true)
        ->assertJsonPath('waiting_actions_message', null);

    $this->actingAs($context['studentUser'])
        ->get(route('student.dashboard', ['bus_id' => $context['bus']->id]))
        ->assertOk()
        ->assertSee('d-none" id="studentRoutePreviewNotice"', false);
});

it('closes an expired Wait Request without boarding the Student and permits another request during the active Trip', function () {
    $context = studentDashboardStatusContext();

    $trip = Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'started_at' => now()->subMinutes(10),
        'ended_at' => null,
    ]);

    $waitingState = StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'trip_id' => $trip->id,
        'driver_id' => $context['driver']->id,
        'action_type' => 'wait_request',
        'driver_response' => 'wait_5_minutes',
        'lifecycle_status' => 'waiting',
        'requested_at' => now()->subMinutes(8),
        'driver_responded_at' => now()->subMinutes(6),
        'expires_at' => now()->subMinute(),
        'completed_at' => null,
        'is_active' => true,
    ]);

    $this->actingAs($context['studentUser'])
        ->withSession(['student.selected_bus_id' => $context['bus']->id])
        ->getJson(route('student.waiting-states.status'))
        ->assertOk()
        ->assertJsonPath('active_waiting_state', null)
        ->assertJsonPath('latest_closed_expired_state.id', $waitingState->id)
        ->assertJsonPath('has_active_trip', true)
        ->assertJsonPath('can_submit_waiting_actions', true);

    expect($waitingState->fresh()->lifecycle_status)->toBe('expired')
        ->and($waitingState->fresh()->is_active)->toBeFalse()
        ->and(\App\Models\BoardingLog::where('student_id', $context['student']->id)->count())->toBe(0);
});

it('does not revive an older expired or Cannot Wait notice after the latest request is cancelled', function () {
    $context = studentDashboardStatusContext();

    StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => 'cannot_wait',
        'lifecycle_status' => 'cannot_wait',
        'requested_at' => now()->subMinutes(20),
        'driver_responded_at' => now()->subMinutes(19),
        'completed_at' => now()->subMinutes(19),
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
        'lifecycle_status' => 'expired',
        'requested_at' => now()->subMinutes(15),
        'driver_responded_at' => now()->subMinutes(14),
        'expires_at' => now()->subMinutes(9),
        'completed_at' => now()->subMinutes(9),
        'is_active' => false,
    ]);

    StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => null,
        'lifecycle_status' => 'cancelled',
        'requested_at' => now()->subMinutes(5),
        'completed_at' => now()->subMinutes(4),
        'is_active' => false,
    ]);

    $this->actingAs($context['studentUser'])
        ->getJson(route('student.waiting-states.status'))
        ->assertOk()
        ->assertJsonPath('active_waiting_state', null)
        ->assertJsonPath('latest_closed_cannot_wait_state', null)
        ->assertJsonPath('latest_closed_expired_state', null);

    $this->actingAs($context['studentUser'])
        ->get(route('student.dashboard', ['bus_id' => $context['bus']->id]))
        ->assertOk()
        ->assertViewHas('latestClosedCannotWaitState', null);
});

function studentDashboardStatusOtherStudent(array $context): Student
{
    $studentUser = User::factory()->create([
        'name' => 'Other Student Status Student User',
        'role' => 'student',
        'barangay_id' => $context['barangay']->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);

    return Student::create([
        'user_id' => $studentUser->id,
        'barangay_id' => $context['barangay']->id,
        'student_id_number' => '9' . fake()->unique()->numerify('########'),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Other Student Status Student',
        'email' => 'other-student-status-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171234568',
        'status' => 'approved',
        'is_approved' => true,
    ]);
}

function studentDashboardStatusContext(): array
{
    $barangay = Barangay::create([
        'name' => 'Student Status Barangay ' . fake()->unique()->numberBetween(10000, 99999),
        'code' => 'SS' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);

    $route = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => 'Student Status Route',
        'route_description' => 'Route for student status tests',
    ]);

    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Student Status Bus',
        'plate_number' => 'SS-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
        'capacity' => 30,
    ]);

    $driverUser = User::factory()->create([
        'name' => 'Student Status Driver User',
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
        'full_name' => 'Student Status Driver',
        'email' => 'student-status-driver-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09170000000',
        'license_number' => 'SS-DL-' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);

    $studentUser = User::factory()->create([
        'name' => 'Student Status Student User',
        'role' => 'student',
        'barangay_id' => $barangay->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);

    $student = Student::create([
        'user_id' => $studentUser->id,
        'barangay_id' => $barangay->id,
        'student_id_number' => '8' . fake()->unique()->numerify('########'),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Student Status Student',
        'email' => 'student-status-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171234567',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $pickupPoint = PickupPoint::create([
        'barangay_id' => $barangay->id,
        'route_model_id' => $route->id,
        'pickup_point_name' => 'Student Status Pickup',
        'pickup_point_description' => 'Pickup point for student status tests',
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
        'pickupPoint'
    );
}
