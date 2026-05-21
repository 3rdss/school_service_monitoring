<?php

use App\Models\Barangay;
use App\Models\Bus;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('requires a bearer token for the mobile student selected bus route detail endpoint', function () {
    $barangay = mobileStudentRouteDetailBarangay();
    $route = mobileStudentRouteDetailRoute($barangay->id);
    $bus = mobileStudentRouteDetailBus($barangay->id, $route->id);

    $this->getJson("/api/mobile/student/buses/{$bus->id}/route-detail")
        ->assertUnauthorized();
});

it('rejects non-student users for mobile selected bus route detail', function () {
    $barangay = mobileStudentRouteDetailBarangay();
    $route = mobileStudentRouteDetailRoute($barangay->id);
    $bus = mobileStudentRouteDetailBus($barangay->id, $route->id);
    $parentUser = mobileStudentRouteDetailUser('parent', $barangay->id);
    $token = $parentUser->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson("/api/mobile/student/buses/{$bus->id}/route-detail")
        ->assertForbidden()
        ->assertJsonPath('message', 'Only student accounts can access this mobile endpoint.');
});

it('rejects a student user with no student profile', function () {
    $barangay = mobileStudentRouteDetailBarangay();
    $route = mobileStudentRouteDetailRoute($barangay->id);
    $bus = mobileStudentRouteDetailBus($barangay->id, $route->id);
    $studentUser = mobileStudentRouteDetailUser('student', $barangay->id);
    $token = $studentUser->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson("/api/mobile/student/buses/{$bus->id}/route-detail")
        ->assertNotFound()
        ->assertJsonPath('message', 'Student profile not found.');
});

it('rejects pending students from selected bus route detail', function () {
    $barangay = mobileStudentRouteDetailBarangay();
    $route = mobileStudentRouteDetailRoute($barangay->id);
    $bus = mobileStudentRouteDetailBus($barangay->id, $route->id);
    $studentUser = mobileStudentRouteDetailUser('student', $barangay->id, [
        'approval_status' => 'pending',
        'is_approved' => false,
    ]);
    mobileStudentRouteDetailStudent($barangay->id, $studentUser->id, [
        'status' => 'pending',
        'is_approved' => false,
    ]);
    $token = $studentUser->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson("/api/mobile/student/buses/{$bus->id}/route-detail")
        ->assertForbidden()
        ->assertJsonPath('message', 'Your account is not approved yet. Route details are unavailable.');
});

it('returns selected bus route and pickup point detail for an approved student', function () {
    $barangay = mobileStudentRouteDetailBarangay();
    $route = mobileStudentRouteDetailRoute($barangay->id, [
        'route_name' => 'Selected Mobile Route',
        'route_description' => 'Selected route details for Flutter.',
        'start_latitude' => 14.6000000,
        'start_longitude' => 121.0000000,
        'end_latitude' => 14.7000000,
        'end_longitude' => 121.1000000,
        'route_polyline' => 'encoded-polyline-value',
    ]);
    $bus = mobileStudentRouteDetailBus($barangay->id, $route->id, [
        'bus_name' => 'Selected Mobile Bus',
        'plate_number' => 'SMB-001',
        'capacity' => 32,
    ]);
    $laterPickupPoint = mobileStudentRouteDetailPickupPoint($barangay->id, $route->id, [
        'stop_order' => 2,
        'pickup_point_name' => 'Second Stop',
        'latitude' => 14.6200000,
        'longitude' => 121.0200000,
        'radius_meters' => 120,
        'distance_from_previous_meters' => 600,
        'duration_from_previous_seconds' => 180,
    ]);
    $firstPickupPoint = mobileStudentRouteDetailPickupPoint($barangay->id, $route->id, [
        'stop_order' => 1,
        'pickup_point_name' => 'First Stop',
        'pickup_point_description' => 'Near the covered court.',
        'latitude' => 14.6100000,
        'longitude' => 121.0100000,
        'radius_meters' => 100,
        'distance_from_previous_meters' => 500,
        'duration_from_previous_seconds' => 150,
    ]);
    $studentUser = mobileStudentRouteDetailUser('student', $barangay->id);
    mobileStudentRouteDetailStudent($barangay->id, $studentUser->id);
    $token = $studentUser->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson("/api/mobile/student/buses/{$bus->id}/route-detail")
        ->assertOk()
        ->assertJsonPath('bus.id', $bus->id)
        ->assertJsonPath('bus.bus_name', 'Selected Mobile Bus')
        ->assertJsonPath('bus.plate_number', 'SMB-001')
        ->assertJsonPath('bus.capacity', 32)
        ->assertJsonPath('route.id', $route->id)
        ->assertJsonPath('route.route_name', 'Selected Mobile Route')
        ->assertJsonPath('route.route_description', 'Selected route details for Flutter.')
        ->assertJsonPath('route.start_latitude', 14.6)
        ->assertJsonPath('route.start_longitude', 121)
        ->assertJsonPath('route.end_latitude', 14.7)
        ->assertJsonPath('route.end_longitude', 121.1)
        ->assertJsonPath('route.route_polyline', 'encoded-polyline-value')
        ->assertJsonPath('route.route_path_status', 'road_following_ready')
        ->assertJsonPath('route.has_complete_coordinates', true)
        ->assertJsonPath('route.has_saved_route_polyline', true)
        ->assertJsonPath('pickup_points.0.id', $firstPickupPoint->id)
        ->assertJsonPath('pickup_points.0.pickup_point_name', 'First Stop')
        ->assertJsonPath('pickup_points.0.pickup_point_description', 'Near the covered court.')
        ->assertJsonPath('pickup_points.0.latitude', 14.61)
        ->assertJsonPath('pickup_points.0.longitude', 121.01)
        ->assertJsonPath('pickup_points.0.radius_meters', 100)
        ->assertJsonPath('pickup_points.0.distance_from_previous_meters', 500)
        ->assertJsonPath('pickup_points.0.duration_from_previous_seconds', 150)
        ->assertJsonPath('pickup_points.1.id', $laterPickupPoint->id);
});

it('does not expose a bus from another barangay', function () {
    $studentBarangay = mobileStudentRouteDetailBarangay();
    $otherBarangay = mobileStudentRouteDetailBarangay();
    $otherRoute = mobileStudentRouteDetailRoute($otherBarangay->id);
    $otherBus = mobileStudentRouteDetailBus($otherBarangay->id, $otherRoute->id);
    $studentUser = mobileStudentRouteDetailUser('student', $studentBarangay->id);
    mobileStudentRouteDetailStudent($studentBarangay->id, $studentUser->id);
    $token = $studentUser->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson("/api/mobile/student/buses/{$otherBus->id}/route-detail")
        ->assertNotFound()
        ->assertJsonPath('message', 'Selected bus was not found.');
});

it('rejects a selected bus that has no assigned route', function () {
    $barangay = mobileStudentRouteDetailBarangay();
    $bus = mobileStudentRouteDetailBus($barangay->id, null);
    $studentUser = mobileStudentRouteDetailUser('student', $barangay->id);
    mobileStudentRouteDetailStudent($barangay->id, $studentUser->id);
    $token = $studentUser->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson("/api/mobile/student/buses/{$bus->id}/route-detail")
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Selected bus does not have an assigned route yet.');
});

function mobileStudentRouteDetailBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Mobile Student Route Detail Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MSR' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function mobileStudentRouteDetailUser(string $role, ?int $barangayId, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Mobile Student Route Detail User',
        'email' => 'mobile-student-route-detail-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'password' => 'password',
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09170000000',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides));
}

function mobileStudentRouteDetailStudent(int $barangayId, int $userId, array $overrides = []): Student
{
    return Student::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'student_id_number' => 'MSR-' . fake()->unique()->numberBetween(10000, 99999),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Mobile Student Route Detail Student',
        'email' => 'student-route-detail-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171111111',
        'student_id_photo' => 'private/student-id.jpg',
        'status' => 'approved',
        'is_approved' => true,
    ], $overrides));
}

function mobileStudentRouteDetailRoute(int $barangayId, array $overrides = []): RouteModel
{
    return RouteModel::create(array_merge([
        'barangay_id' => $barangayId,
        'route_name' => 'Mobile Student Route Detail Route',
        'route_description' => 'Route for selected bus route detail tests.',
        'start_latitude' => 14.6000000,
        'start_longitude' => 121.0000000,
        'end_latitude' => 14.7000000,
        'end_longitude' => 121.1000000,
    ], $overrides));
}

function mobileStudentRouteDetailBus(int $barangayId, ?int $routeId, array $overrides = []): Bus
{
    return Bus::create(array_merge([
        'barangay_id' => $barangayId,
        'route_id' => $routeId,
        'bus_name' => 'Mobile Student Route Detail Bus',
        'plate_number' => 'MSR-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
        'capacity' => 30,
    ], $overrides));
}

function mobileStudentRouteDetailPickupPoint(int $barangayId, int $routeId, array $overrides = []): PickupPoint
{
    return PickupPoint::create(array_merge([
        'barangay_id' => $barangayId,
        'route_model_id' => $routeId,
        'stop_order' => 1,
        'pickup_point_name' => 'Mobile Student Route Detail Pickup',
        'pickup_point_description' => 'Pickup point for selected bus route detail tests.',
        'latitude' => 14.6100000,
        'longitude' => 121.0100000,
        'radius_meters' => 100,
    ], $overrides));
}
