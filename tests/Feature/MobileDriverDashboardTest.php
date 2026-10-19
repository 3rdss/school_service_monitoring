<?php

use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Barangay;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('requires a bearer token for the driver mobile dashboard endpoint', function () {
    $this->getJson('/api/mobile/driver/dashboard')
        ->assertUnauthorized();
});

it('rejects non-driver tokens for the driver mobile dashboard endpoint', function () {
    $barangay = mobileDriverDashboardBarangay();
    $studentUser = mobileDriverDashboardUser('student', $barangay->id);
    $token = $studentUser->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/dashboard')
        ->assertForbidden();
});

it('returns a clear not found response when the driver profile is missing', function () {
    $barangay = mobileDriverDashboardBarangay();
    $driverUser = mobileDriverDashboardUser('driver', $barangay->id);
    $token = $driverUser->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/dashboard')
        ->assertNotFound()
        ->assertJsonPath('message', 'No driver profile was found for this account.')
        ->assertJsonPath('dashboard.can_operate', false)
        ->assertJsonPath('dashboard.current_status', 'No Driver Profile');
});

it('returns limited driver dashboard data when no bus is assigned', function () {
    $barangay = mobileDriverDashboardBarangay();
    $driverUser = mobileDriverDashboardUser('driver', $barangay->id);
    $driver = mobileDriverDashboardDriver($barangay->id, $driverUser->id, null);
    $token = $driverUser->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/dashboard')
        ->assertOk()
        ->assertJsonPath('driver.id', $driver->id)
        ->assertJsonPath('dashboard.can_operate', false)
        ->assertJsonPath('dashboard.current_status', 'No Active Trip')
        ->assertJsonPath('assigned_bus', null)
        ->assertJsonPath('active_trip', null)
        ->assertJsonPath('pickup_points', []);
});

it('returns driver dashboard summary data for the assigned bus and active trip', function () {
    $context = mobileDriverDashboardContext();
    $adminUser = mobileDriverDashboardUser('admin', $context['barangay']->id);
    $studentUser = mobileDriverDashboardUser('student', $context['barangay']->id);
    $student = mobileDriverDashboardStudent($context['barangay']->id, $studentUser->id);

    $activeTrip = Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
        'started_at' => now()->subMinutes(10),
        'last_location_at' => now()->subMinute(),
        'ended_at' => null,
    ]);

    $waitingState = StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $student->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'requested_at' => now()->subMinutes(5),
        'is_active' => true,
    ]);

    BoardingLog::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $student->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $activeTrip->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'boarded_at' => now(),
        'boarding_status' => 'boarded',
        'scan_source' => 'qr',
    ]);

    $visibleSchedule = Schedule::create([
        'barangay_id' => $context['barangay']->id,
        'route_model_id' => $context['route']->id,
        'schedule_name' => 'Driver Morning Trip',
        'trip_direction' => 'outbound',
        strtolower(now()->englishDayOfWeek) => true,
        'departure_time' => now()->copy()->addHour()->format('H:i:s'),
        'arrival_time' => now()->copy()->addHours(2)->format('H:i:s'),
    ]);

    $otherRoute = RouteModel::create([
        'barangay_id' => $context['barangay']->id,
        'route_name' => 'Unassigned Driver Route',
    ]);

    Schedule::create([
        'barangay_id' => $context['barangay']->id,
        'route_model_id' => $otherRoute->id,
        'schedule_name' => 'Unassigned Route Schedule',
        'trip_direction' => 'return',
        strtolower(now()->englishDayOfWeek) => true,
        'departure_time' => now()->copy()->addHours(3)->format('H:i:s'),
        'arrival_time' => now()->copy()->addHours(4)->format('H:i:s'),
    ]);

    Announcement::create([
        'barangay_id' => $context['barangay']->id,
        'created_by' => $adminUser->id,
        'title' => 'Driver Advisory',
        'message' => 'Please check the bus before departure.',
        'is_active' => true,
        'published_at' => now(),
    ]);

    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/dashboard')
        ->assertOk()
        ->assertJsonPath('driver.id', $context['driver']->id)
        ->assertJsonPath('dashboard.can_operate', true)
        ->assertJsonPath('dashboard.current_status', 'Trip Active')
        ->assertJsonPath('assigned_bus.id', $context['bus']->id)
        ->assertJsonPath('assigned_bus.route.route_name', 'Driver Mobile Route')
        ->assertJsonPath('active_trip.id', $activeTrip->id)
        ->assertJsonPath('active_trip.departed_for_barangay_route', false)
        ->assertJsonPath('active_trip_boarding_count', 1)
        ->assertJsonPath('active_waiting_states.0.id', $waitingState->id)
        ->assertJsonPath('active_waiting_states.0.student.full_name', 'Mobile Driver Dashboard Student')
        ->assertJsonPath('waiting_counts.0.pickup_point_name', 'Driver Mobile Pickup')
        ->assertJsonPath('waiting_counts.0.count', 1)
        ->assertJsonPath('pickup_points.0.total_active_count', 1)
        ->assertJsonPath('recent_boarding_logs.0.student.full_name', 'Mobile Driver Dashboard Student')
        ->assertJsonPath('visible_schedules.0.schedule_name', 'Driver Morning Trip')
        ->assertJsonCount(1, 'visible_schedules')
        ->assertJsonMissing(['schedule_name' => 'Unassigned Route Schedule'])
        ->assertJsonPath('announcements.0.title', 'Driver Advisory')
        ->assertJsonPath('trip_direction_suggestion.direction', 'return')
        ->assertJsonPath('trip_direction_suggestion.label', 'Afternoon Return / School to Barangay')
        ->assertJsonPath('trip_direction_suggestion.message', 'Suggested based on your most recently started Trip. Please confirm before starting.');
});

it('suggests the opposite of the latest started trip for the assigned bus and falls back to schedule when there is no trip history', function () {
    $context = mobileDriverDashboardContext();
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;
    $today = strtolower(now()->englishDayOfWeek);

    Schedule::create([
        'barangay_id' => $context['barangay']->id,
        'route_model_id' => $context['route']->id,
        'schedule_name' => 'Fallback Afternoon Schedule',
        'trip_direction' => 'return',
        $today => true,
        'departure_time' => now()->copy()->addHour()->format('H:i:s'),
        'arrival_time' => now()->copy()->addHours(2)->format('H:i:s'),
    ]);

    $this->withToken($token)
        ->getJson('/api/mobile/driver/dashboard')
        ->assertOk()
        ->assertJsonPath('trip_direction_suggestion.direction', 'return')
        ->assertJsonPath('trip_direction_suggestion.message', 'Please confirm before starting.');

    Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'completed',
        'trip_direction' => 'return',
        'started_at' => now()->subMinutes(10),
        'ended_at' => now()->subMinutes(5),
    ]);

    // Inserted later, but started earlier: latest start time must win over the larger ID.
    Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'completed',
        'trip_direction' => 'outbound',
        'started_at' => now()->subHour(),
        'ended_at' => now()->subMinutes(50),
    ]);

    $otherBus = Bus::create([
        'barangay_id' => $context['barangay']->id,
        'route_id' => $context['route']->id,
        'bus_name' => 'Other Driver Dashboard Bus',
        'plate_number' => 'ODD-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
        'capacity' => 30,
    ]);
    Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $otherBus->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'completed',
        'trip_direction' => 'outbound',
        'started_at' => now(),
        'ended_at' => now(),
    ]);

    $this->withToken($token)
        ->getJson('/api/mobile/driver/dashboard')
        ->assertOk()
        ->assertJsonPath('trip_direction_suggestion.direction', 'outbound')
        ->assertJsonPath('trip_direction_suggestion.label', 'Morning Pickup / Barangay to School')
        ->assertJsonPath('trip_direction_suggestion.message', 'Suggested based on your most recently started Trip. Please confirm before starting.');
});

it('returns false for active return trips that have not departed for the barangay route', function () {
    $context = mobileDriverDashboardContext();

    $activeTrip = Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'trip_direction' => 'return',
        'started_at' => now()->subMinutes(10),
        'ended_at' => null,
    ]);

    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/dashboard')
        ->assertOk()
        ->assertJsonPath('active_trip.id', $activeTrip->id)
        ->assertJsonPath('active_trip.trip_direction', 'return')
        ->assertJsonPath('active_trip.departed_for_barangay_route', false);
});

it('returns true for active return trips already departed for the barangay route', function () {
    $context = mobileDriverDashboardContext();

    $activeTrip = Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'trip_direction' => 'return',
        'started_at' => now()->subMinutes(10),
        'ended_at' => null,
    ]);

    AuditLog::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_id' => $activeTrip->id,
        'action_type' => 'trip_departed_barangay_route',
        'description' => 'Driver marked the bus departed for the barangay route.',
        'logged_at' => now(),
    ]);

    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/dashboard')
        ->assertOk()
        ->assertJsonPath('active_trip.id', $activeTrip->id)
        ->assertJsonPath('active_trip.trip_direction', 'return')
        ->assertJsonPath('active_trip.departed_for_barangay_route', true);
});

it('exposes outbound school departure state in the mobile dashboard payload', function () {
    $context = mobileDriverDashboardContext();
    $activeTrip = Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
        'started_at' => now()->subMinutes(10),
        'ended_at' => null,
    ]);
    AuditLog::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_id' => $activeTrip->id,
        'action_type' => 'trip_departed_for_school',
        'description' => 'Driver marked the bus departed for school.',
        'logged_at' => now(),
    ]);
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/dashboard')
        ->assertOk()
        ->assertJsonPath('active_trip.id', $activeTrip->id)
        ->assertJsonPath('active_trip.trip_direction', 'outbound')
        ->assertJsonPath('active_trip.departed_for_school', true)
        ->assertJsonPath('active_trip.departed_for_barangay_route', false);
});

it('marks the mobile driver dashboard unavailable when the assigned bus cannot start trips', function () {
    $context = mobileDriverDashboardContext();
    $context['bus']->update(['status' => 'maintenance']);
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/dashboard')
        ->assertOk()
        ->assertJsonPath('dashboard.can_operate', false)
        ->assertJsonPath('dashboard.current_status', 'Bus Unavailable')
        ->assertJsonPath('dashboard.status_message', 'Driver Mobile Bus is under maintenance. Start Trip is disabled until this bus is available again.')
        ->assertJsonPath('assigned_bus.status', 'maintenance')
        ->assertJsonPath('active_trip', null);
});

it('keeps the mobile driver dashboard operable for ending an active trip when bus status changes mid trip', function () {
    $context = mobileDriverDashboardContext();
    $context['bus']->update(['status' => 'not_available']);

    $activeTrip = Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
        'started_at' => now()->subMinutes(10),
        'ended_at' => null,
    ]);

    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/dashboard')
        ->assertOk()
        ->assertJsonPath('dashboard.can_operate', true)
        ->assertJsonPath('dashboard.current_status', 'Trip Active')
        ->assertJsonPath('dashboard.status_message', 'Driver Mobile Bus is not available right now. Finish and end the current trip when safe. A new trip cannot be started until this bus is available again.')
        ->assertJsonPath('assigned_bus.status', 'not_available')
        ->assertJsonPath('active_trip.id', $activeTrip->id);
});

it('keeps the mobile driver dashboard operable with active trip context when bus assignment is removed mid trip', function () {
    $context = mobileDriverDashboardContext();

    $activeTrip = Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
        'started_at' => now()->subMinutes(10),
        'ended_at' => null,
    ]);

    $context['driver']->update(['bus_id' => null]);
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/dashboard')
        ->assertOk()
        ->assertJsonPath('driver.bus_id', null)
        ->assertJsonPath('dashboard.can_operate', true)
        ->assertJsonPath('dashboard.current_status', 'Trip Active')
        ->assertJsonPath('dashboard.status_message', 'No bus is currently assigned to your driver account. Current-trip tools remain available until you end this trip.')
        ->assertJsonPath('assigned_bus.id', $context['bus']->id)
        ->assertJsonPath('assigned_bus.route.id', $context['route']->id)
        ->assertJsonPath('active_trip.id', $activeTrip->id);
});

it('keeps the mobile driver dashboard operable only for the current trip when the driver is inactive mid trip', function () {
    $context = mobileDriverDashboardContext();
    $context['driverUser']->update(['is_active' => false]);
    $context['driver']->update(['is_active' => false]);

    $activeTrip = Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
        'started_at' => now()->subMinutes(10),
        'ended_at' => null,
    ]);

    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/dashboard')
        ->assertOk()
        ->assertJsonPath('driver.is_active', false)
        ->assertJsonPath('dashboard.can_operate', true)
        ->assertJsonPath('dashboard.current_status', 'Trip Active')
        ->assertJsonPath('dashboard.status_message', 'Your account is inactive. You can continue current-trip tools and end this trip. Access will be blocked after the trip ends.')
        ->assertJsonPath('active_trip.id', $activeTrip->id);
});

it('does not include active waiting states from another bus or barangay', function () {
    $context = mobileDriverDashboardContext();
    $otherBarangay = mobileDriverDashboardBarangay();
    $otherRoute = RouteModel::create([
        'barangay_id' => $otherBarangay->id,
        'route_name' => 'Other Driver Route',
    ]);
    $otherBus = Bus::create([
        'barangay_id' => $otherBarangay->id,
        'route_id' => $otherRoute->id,
        'bus_name' => 'Other Driver Bus',
        'plate_number' => 'OD-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
    ]);
    $otherStudentUser = mobileDriverDashboardUser('student', $otherBarangay->id);
    $otherStudent = mobileDriverDashboardStudent($otherBarangay->id, $otherStudentUser->id, [
        'full_name' => 'Other Barangay Student',
    ]);
    $otherPickupPoint = PickupPoint::create([
        'barangay_id' => $otherBarangay->id,
        'route_model_id' => $otherRoute->id,
        'pickup_point_name' => 'Other Pickup',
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
        'requested_at' => now(),
        'is_active' => true,
    ]);

    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/driver/dashboard')
        ->assertOk()
        ->assertJsonPath('active_waiting_states', [])
        ->assertJsonPath('waiting_counts', [])
        ->assertJsonMissing(['full_name' => 'Other Barangay Student']);
});

function mobileDriverDashboardContext(): array
{
    $barangay = mobileDriverDashboardBarangay();
    $route = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => 'Driver Mobile Route',
        'route_description' => 'Route for driver mobile dashboard tests.',
        'start_latitude' => 14.6000000,
        'start_longitude' => 121.0000000,
        'end_latitude' => 14.7000000,
        'end_longitude' => 121.1000000,
    ]);
    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Driver Mobile Bus',
        'plate_number' => 'DM-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
        'capacity' => 30,
    ]);
    $driverUser = mobileDriverDashboardUser('driver', $barangay->id);
    $driver = mobileDriverDashboardDriver($barangay->id, $driverUser->id, $bus->id);
    $pickupPoint = PickupPoint::create([
        'barangay_id' => $barangay->id,
        'route_model_id' => $route->id,
        'stop_order' => 1,
        'pickup_point_name' => 'Driver Mobile Pickup',
        'pickup_point_description' => 'Pickup point for driver mobile dashboard tests.',
        'latitude' => 14.6000000,
        'longitude' => 121.0000000,
        'radius_meters' => 100,
    ]);

    return compact('barangay', 'route', 'bus', 'driverUser', 'driver', 'pickupPoint');
}

function mobileDriverDashboardBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Mobile Driver Dashboard Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MDD' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function mobileDriverDashboardUser(string $role, ?int $barangayId, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Mobile Driver Dashboard User',
        'email' => 'mobile-driver-dashboard-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'password' => 'password',
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09170000000',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides));
}

function mobileDriverDashboardDriver(int $barangayId, int $userId, ?int $busId, array $overrides = []): Driver
{
    return Driver::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'bus_id' => $busId,
        'full_name' => 'Mobile Driver Dashboard Driver',
        'email' => 'mobile-driver-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09172222222',
        'license_number' => 'MDD-DL-' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ], $overrides));
}

function mobileDriverDashboardStudent(int $barangayId, int $userId, array $overrides = []): Student
{
    return Student::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'student_id_number' => 'MDD-' . fake()->unique()->numberBetween(10000, 99999),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Mobile Driver Dashboard Student',
        'email' => 'driver-dashboard-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171111111',
        'student_id_photo' => 'private/student-id.jpg',
        'status' => 'approved',
        'is_approved' => true,
    ], $overrides));
}
