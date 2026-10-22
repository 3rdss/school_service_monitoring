<?php

use App\Models\Barangay;
use App\Models\AuditLog;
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
use App\Services\FcmService;
use App\Services\NotificationEventService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('keeps detailed boarding records off the dashboard and exposes the focused history link', function () {
    $context = mobileDriverBoardingContext();

    BoardingLog::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $context['trip']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'boarded_at' => now(),
        'boarding_status' => 'boarded',
        'scan_source' => 'manual',
    ]);

    $otherDriverUser = mobileDriverBoardingUser('driver', $context['barangay']->id);
    $otherDriver = mobileDriverBoardingDriver($context['barangay']->id, $otherDriverUser->id, $context['bus']->id);
    $otherStudentUser = mobileDriverBoardingUser('student', $context['barangay']->id);
    $otherStudent = mobileDriverBoardingStudent($context['barangay']->id, $otherStudentUser->id, [
        'full_name' => 'Another Driver Boarding Student',
    ]);
    $otherTrip = Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $otherDriver->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'ended',
        'trip_direction' => 'outbound',
        'started_at' => now()->subHour(),
        'ended_at' => now()->subMinutes(30),
    ]);

    BoardingLog::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $otherStudent->id,
        'driver_id' => $otherDriver->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $otherTrip->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'boarded_at' => now()->subMinutes(30),
        'boarding_status' => 'boarded',
        'scan_source' => 'manual',
    ]);

    $this->actingAs($context['driverUser'])
        ->get(route('driver.dashboard'))
        ->assertOk()
        ->assertSee('View Boarding History')
        ->assertSee('href="'.route('driver.boarding-history.index').'"', false)
        ->assertDontSee($otherStudent->full_name);
});

it('shows only the authenticated drivers own records in boarding history with separate date and time', function () {
    $context = mobileDriverBoardingContext();
    $boardedAt = now()->setDate(2026, 9, 20)->setTime(15, 31);

    BoardingLog::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $context['trip']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'boarded_at' => $boardedAt,
        'boarding_status' => 'boarded',
        'scan_source' => 'manual',
    ]);

    $otherDriverUser = mobileDriverBoardingUser('driver', $context['barangay']->id);
    $otherDriver = mobileDriverBoardingDriver($context['barangay']->id, $otherDriverUser->id, $context['bus']->id);
    $otherStudentUser = mobileDriverBoardingUser('student', $context['barangay']->id);
    $otherStudent = mobileDriverBoardingStudent($context['barangay']->id, $otherStudentUser->id, [
        'full_name' => 'Private Other Driver Student',
    ]);
    $otherTrip = Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $otherDriver->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'ended',
        'trip_direction' => 'outbound',
        'started_at' => now()->subHour(),
        'ended_at' => now()->subMinutes(30),
    ]);
    BoardingLog::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $otherStudent->id,
        'driver_id' => $otherDriver->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $otherTrip->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'boarded_at' => now()->subMinutes(30),
        'boarding_status' => 'boarded',
        'scan_source' => 'manual',
    ]);

    $this->actingAs($context['driverUser'])
        ->get(route('driver.boarding-history.index'))
        ->assertOk()
        ->assertSee('Boarding History')
        ->assertSee('<th scope="col">Date</th>', false)
        ->assertSee('<th scope="col">Time</th>', false)
        ->assertSee($context['student']->full_name)
        ->assertSee($boardedAt->format('M d, Y'))
        ->assertSee($boardedAt->format('h:i A'))
        ->assertDontSee($otherStudent->full_name);
});

it('requires a bearer token for mobile manual boarding', function () {
    $this->postJson('/api/mobile/driver/boarding')
        ->assertUnauthorized();
});

it('rejects non-driver users for mobile manual boarding', function () {
    $context = mobileDriverBoardingContext();
    $studentToken = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($studentToken)
        ->postJson('/api/mobile/driver/boarding', [
            'student_id_number' => $context['student']->student_id_number,
        ])
        ->assertForbidden()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Only driver accounts can access this mobile endpoint.');
});

it('rejects a mobile driver with no driver profile for manual boarding', function () {
    $barangay = mobileDriverBoardingBarangay();
    $driverUser = mobileDriverBoardingUser('driver', $barangay->id);
    $token = $driverUser->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/driver/boarding', [
            'student_id_number' => fake()->numerify('#########'),
        ])
        ->assertNotFound()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'No driver profile was found for this account.');
});

it('rejects a mobile driver with no assigned bus for manual boarding', function () {
    $context = mobileDriverBoardingContext();
    $driverUser = mobileDriverBoardingUser('driver', $context['barangay']->id);
    mobileDriverBoardingDriver($context['barangay']->id, $driverUser->id, null);
    $token = $driverUser->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/driver/boarding', [
            'student_id_number' => $context['student']->student_id_number,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'No bus is assigned to your account.');
});

it('rejects missing or invalid student identifier for mobile manual boarding', function () {
    $context = mobileDriverBoardingContext();
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/driver/boarding')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['student_id_number']);

    $this->withToken($token)
        ->postJson('/api/mobile/driver/boarding', [
            'student_id_number' => 'AB!',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['student_id_number']);
});

it('accepts a ten digit student id number beginning with 20 for manual boarding preview', function () {
    $context = mobileDriverBoardingContext();
    $context['student']->update(['student_id_number' => '2012345678']);
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson(route('api.mobile.driver.boarding.preview'), [
            'student_id_number' => '2012345678',
        ])
        ->assertOk()
        ->assertJsonPath('data.boarding_preview.student_id_number', '2012345678');
});

it('rejects a student from another barangay for mobile manual boarding', function () {
    $context = mobileDriverBoardingContext();
    $otherBarangay = mobileDriverBoardingBarangay();
    $otherStudentUser = mobileDriverBoardingUser('student', $otherBarangay->id);
    $otherStudent = mobileDriverBoardingStudent($otherBarangay->id, $otherStudentUser->id);
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/driver/boarding', [
            'student_id_number' => $otherStudent->student_id_number,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'No approved student was found with that Student ID Number in your Company.');
});

it('rejects pending or rejected students for mobile manual boarding', function () {
    $context = mobileDriverBoardingContext();
    $pendingUser = mobileDriverBoardingUser('student', $context['barangay']->id);
    $pendingStudent = mobileDriverBoardingStudent($context['barangay']->id, $pendingUser->id, [
        'status' => 'pending',
        'is_approved' => false,
    ]);
    $rejectedUser = mobileDriverBoardingUser('student', $context['barangay']->id);
    $rejectedStudent = mobileDriverBoardingStudent($context['barangay']->id, $rejectedUser->id, [
        'status' => 'rejected',
        'is_approved' => false,
    ]);
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/driver/boarding', [
            'student_id_number' => $pendingStudent->student_id_number,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'No approved student was found with that Student ID Number in your Company.');

    $this->withToken($token)
        ->postJson('/api/mobile/driver/boarding', [
            'student_id_number' => $rejectedStudent->student_id_number,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'No approved student was found with that Student ID Number in your Company.');
});

it('requires an active trip for mobile manual boarding', function () {
    $context = mobileDriverBoardingContext();
    $context['trip']->update([
        'trip_status' => 'ended',
        'ended_at' => now(),
    ]);
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/driver/boarding', [
            'student_id_number' => $context['student']->student_id_number,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Start an active trip before using non-QR fallback boarding.');

    expect(BoardingLog::where('student_id', $context['student']->id)->count())->toBe(0);
});

it('previews mobile non-qr fallback boarding without writing records', function () {
    $context = mobileDriverBoardingContext();
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson(route('api.mobile.driver.boarding.preview'), [
            'student_id_number' => $context['student']->student_id_number,
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.boarding_preview.student_name', $context['student']->full_name)
        ->assertJsonPath('data.boarding_preview.student_id_number', $context['student']->student_id_number)
        ->assertJsonPath('data.boarding_preview.pickup_point_name', $context['pickupPoint']->pickup_point_name)
        ->assertJsonPath('data.boarding_preview.bus_name', $context['bus']->bus_name)
        ->assertJsonPath('data.boarding_preview.route_name', $context['route']->route_name)
        ->assertJsonPath('data.boarding_preview.trip_id', $context['trip']->id)
        ->assertJsonPath('data.boarding_preview.trip_direction', 'Outbound (Barangay to School)')
        ->assertJsonMissing(['email' => $context['student']->email])
        ->assertJsonMissing(['contact_number' => $context['student']->contact_number])
        ->assertJsonMissing(['student_id_photo' => $context['student']->student_id_photo]);

    expect(BoardingLog::where('student_id', $context['student']->id)->count())->toBe(0);
    expect(AuditLog::where('student_id', $context['student']->id)->count())->toBe(0);
});

it('creates a boarding log for an approved same-barangay student via mobile manual boarding', function () {
    $context = mobileDriverBoardingContext();
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->mock(FcmService::class, function ($mock) use ($context) {
        $mock->shouldReceive('sendToUser')
            ->twice()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                in_array($userId, [$context['studentUser']->id, $context['parentUser']->id], true)
                && in_array($title, ['Boarding Confirmed', 'Boarding Confirmation'], true)
                && in_array($data['type'], [
                    NotificationEventService::TYPE_STUDENT_BOARDING_CONFIRMATION,
                    NotificationEventService::TYPE_BOARDING_CONFIRMATION,
                ], true)
                && $data['student_id'] === (string) $context['student']->id
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->withToken($token)
        ->postJson('/api/mobile/driver/boarding', [
            'student_id_number' => $context['student']->student_id_number,
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Boarding logged successfully.')
        ->assertJsonPath('data.boarding_log.student_name', 'Mobile Manual Boarding Student')
        ->assertJsonPath('data.boarding_log.scan_source', 'manual')
        ->assertJsonPath('data.closed_waiting_state_id', $context['waitingState']->id);

    $boardingLog = BoardingLog::where('student_id', $context['student']->id)->firstOrFail();

    $this->assertDatabaseHas('boarding_logs', [
        'id' => $boardingLog->id,
        'student_id' => $context['student']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $context['trip']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'boarding_status' => 'boarded',
        'scan_source' => 'manual',
    ]);

    $this->assertDatabaseHas('audit_logs', [
        'boarding_log_id' => $boardingLog->id,
        'action_type' => 'manual_boarding_logged',
    ]);

    $this->assertDatabaseHas('notification_events', [
        'user_id' => $context['studentUser']->id,
        'type' => NotificationEventService::TYPE_STUDENT_BOARDING_CONFIRMATION,
        'student_id' => $context['student']->id,
    ]);

    $this->assertDatabaseHas('notification_events', [
        'user_id' => $context['parentUser']->id,
        'type' => NotificationEventService::TYPE_BOARDING_CONFIRMATION,
        'student_id' => $context['student']->id,
        'parent_id' => $context['parent']->id,
    ]);

    expect($context['waitingState']->fresh()->is_active)->toBeFalse();
});

it('preserves duplicate boarding protection for the active trip', function () {
    $context = mobileDriverBoardingContext();
    BoardingLog::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $context['trip']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'boarded_at' => now(),
        'boarding_status' => 'boarded',
        'scan_source' => 'manual',
    ]);
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/driver/boarding', [
            'student_id_number' => $context['student']->student_id_number,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Student already boarded for this trip.');

    expect(BoardingLog::where('student_id', $context['student']->id)->count())->toBe(1);
});

it('keeps existing web manual boarding route redirect behavior unchanged', function () {
    $context = mobileDriverBoardingContext();

    $this->actingAs($context['driverUser'])
        ->post('/driver/boarding-logs', [
            'student_id_number' => $context['student']->student_id_number,
        ])
        ->assertRedirect(route('driver.dashboard'))
        ->assertSessionHas('success', 'Boarding logged successfully.');

    $this->assertDatabaseHas('boarding_logs', [
        'student_id' => $context['student']->id,
        'driver_id' => $context['driver']->id,
        'scan_source' => 'manual',
    ]);
});

it('previews web non-qr fallback boarding without writing records', function () {
    $context = mobileDriverBoardingContext();

    $this->actingAs($context['driverUser'])
        ->postJson(route('driver.boarding.preview'), [
            'student_id_number' => $context['student']->student_id_number,
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.boarding_preview.student_name', $context['student']->full_name)
        ->assertJsonPath('data.boarding_preview.student_id_number', $context['student']->student_id_number)
        ->assertJsonPath('data.boarding_preview.pickup_point_name', $context['pickupPoint']->pickup_point_name)
        ->assertJsonPath('data.boarding_preview.bus_name', $context['bus']->bus_name)
        ->assertJsonPath('data.boarding_preview.route_name', $context['route']->route_name)
        ->assertJsonPath('data.boarding_preview.trip_id', $context['trip']->id)
        ->assertJsonPath('data.boarding_preview.trip_direction', 'Outbound (Barangay to School)')
        ->assertJsonMissing(['email' => $context['student']->email])
        ->assertJsonMissing(['contact_number' => $context['student']->contact_number])
        ->assertJsonMissing(['student_id_photo' => $context['student']->student_id_photo]);

    expect(BoardingLog::where('student_id', $context['student']->id)->count())->toBe(0);
    expect(AuditLog::where('student_id', $context['student']->id)->count())->toBe(0);
});

it('confirms web non-qr fallback boarding with a json response', function () {
    $context = mobileDriverBoardingContext();

    $this->actingAs($context['driverUser'])
        ->postJson(route('driver.boarding.store'), [
            'student_id_number' => $context['student']->student_id_number,
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Boarding logged successfully.')
        ->assertJsonPath('data.boarding_log.student_name', $context['student']->full_name)
        ->assertJsonPath('data.boarding_log.student_id_number', $context['student']->student_id_number)
        ->assertJsonPath('data.boarding_log.bus_name', $context['bus']->bus_name)
        ->assertJsonPath('data.boarding_log.trip_id', $context['trip']->id)
        ->assertJsonPath('data.boarding_log.scan_source', 'manual');

    $this->assertDatabaseHas('boarding_logs', [
        'student_id' => $context['student']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $context['trip']->id,
        'scan_source' => 'manual',
    ]);

    $this->assertDatabaseHas('audit_logs', [
        'student_id' => $context['student']->id,
        'driver_id' => $context['driver']->id,
        'action_type' => 'manual_boarding_logged',
    ]);
});

it('does not expose sensitive student fields in the mobile manual boarding response', function () {
    $context = mobileDriverBoardingContext([
        'student_overrides' => [
            'email' => 'manual-sensitive-student@example.test',
            'contact_number' => '09999999999',
            'student_id_photo' => 'private/manual-sensitive-id.jpg',
        ],
    ]);
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/driver/boarding', [
            'student_id_number' => $context['student']->student_id_number,
        ])
        ->assertOk()
        ->assertJsonPath('data.boarding_log.student_name', 'Mobile Manual Boarding Student')
        ->assertJsonMissing(['email' => 'manual-sensitive-student@example.test'])
        ->assertJsonMissing(['contact_number' => '09999999999'])
        ->assertJsonMissing(['student_id_photo' => 'private/manual-sensitive-id.jpg']);
});

function mobileDriverBoardingContext(array $options = []): array
{
    $barangay = mobileDriverBoardingBarangay();
    $route = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => 'Mobile Manual Boarding Route',
    ]);
    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Mobile Manual Boarding Bus',
        'plate_number' => 'MMB-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
    ]);
    $pickupPoint = PickupPoint::create([
        'barangay_id' => $barangay->id,
        'route_model_id' => $route->id,
        'pickup_point_name' => 'Mobile Manual Boarding Pickup',
        'latitude' => 14.6000000,
        'longitude' => 121.0000000,
        'radius_meters' => 100,
    ]);
    $driverUser = mobileDriverBoardingUser('driver', $barangay->id);
    $driver = mobileDriverBoardingDriver($barangay->id, $driverUser->id, $bus->id);
    $studentUser = mobileDriverBoardingUser('student', $barangay->id);
    $student = mobileDriverBoardingStudent($barangay->id, $studentUser->id, $options['student_overrides'] ?? []);
    $parentUser = mobileDriverBoardingUser('parent', $barangay->id);
    $parent = ParentModel::create([
        'user_id' => $parentUser->id,
        'barangay_id' => $barangay->id,
        'full_name' => 'Mobile Manual Boarding Parent',
        'email' => 'mobile-manual-parent-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09172222222',
        'student_id_number' => $student->student_id_number,
        'relationship' => 'Guardian',
        'status' => 'approved',
        'is_approved' => true,
    ]);
    $trip = Trip::create([
        'barangay_id' => $barangay->id,
        'driver_id' => $driver->id,
        'bus_id' => $bus->id,
        'route_model_id' => $route->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
        'started_at' => now()->subMinutes(10),
        'last_location_at' => now(),
        'ended_at' => null,
    ]);
    $waitingState = StudentWaitingState::create([
        'barangay_id' => $barangay->id,
        'student_id' => $student->id,
        'bus_id' => $bus->id,
        'route_model_id' => $route->id,
        'pickup_point_id' => $pickupPoint->id,
        'action_type' => 'im_here',
        'requested_at' => now()->subMinutes(2),
        'is_active' => true,
    ]);

    return compact('barangay', 'route', 'bus', 'pickupPoint', 'driverUser', 'driver', 'studentUser', 'student', 'parentUser', 'parent', 'trip', 'waitingState');
}

function mobileDriverBoardingBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Mobile Manual Boarding Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MMB' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function mobileDriverBoardingUser(string $role, ?int $barangayId): User
{
    return User::factory()->create([
        'name' => 'Mobile Manual Boarding User',
        'email' => 'mobile-manual-user-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09170000000',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
}

function mobileDriverBoardingDriver(int $barangayId, int $userId, ?int $busId): Driver
{
    return Driver::create([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'bus_id' => $busId,
        'full_name' => 'Mobile Manual Boarding Driver',
        'email' => 'mobile-manual-driver-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09173333333',
        'license_number' => 'MMB-DL-' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);
}

function mobileDriverBoardingStudent(int $barangayId, int $userId, array $overrides = []): Student
{
    return Student::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'student_id_number' => '20' . fake()->unique()->numerify('#######'),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Mobile Manual Boarding Student',
        'email' => 'mobile-manual-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171111111',
        'student_id_photo' => 'private/student-id.jpg',
        'status' => 'approved',
        'is_approved' => true,
    ], $overrides));
}

it('finds a High School style Student ID for manual boarding preview regardless of letter case', function () {
    $context = mobileDriverBoardingContext();
    $context['student']->update(['student_id_number' => 'HS-2026-001']);
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson(route('api.mobile.driver.boarding.preview'), [
            'student_id_number' => '  hs-2026-001 ',
        ])
        ->assertOk()
        ->assertJsonPath('data.boarding_preview.student_id_number', 'HS-2026-001');
});
