<?php

use App\Models\Barangay;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\NotificationEvent;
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

it('requires a bearer token for mobile student waiting state actions', function () {
    $this->postJson('/api/mobile/student/waiting-state')
        ->assertUnauthorized();

    $this->postJson('/api/mobile/student/waiting-state/clear')
        ->assertUnauthorized();
});

it('rejects non-student tokens for mobile student waiting state actions', function () {
    $context = mobileStudentWaitingStateContext();
    $parentUser = mobileStudentWaitingStateUser('parent', $context['barangay']->id);
    $token = $parentUser->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/student/waiting-state', mobileStudentWaitingStatePayload($context, 'wait_request'))
        ->assertForbidden();
});

it('blocks pending students from submitting mobile waiting state actions', function () {
    $context = mobileStudentWaitingStateContext([
        'student_user' => [
            'approval_status' => 'pending',
            'is_approved' => false,
        ],
        'student' => [
            'status' => 'pending',
            'is_approved' => false,
        ],
    ]);
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/student/waiting-state', mobileStudentWaitingStatePayload($context, 'wait_request'))
        ->assertForbidden()
        ->assertJsonPath('success', false);
});

it('requires an active trip before submitting mobile waiting state actions', function () {
    $context = mobileStudentWaitingStateContext([
        'active_trip' => false,
    ]);
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/student/waiting-state', mobileStudentWaitingStatePayload($context, 'wait_request'))
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Wait Request and I\'m Here are available only while this bus has an active trip.');

    expect(StudentWaitingState::query()->count())->toBe(0)
        ->and(NotificationEvent::query()->count())->toBe(0);
});

it('blocks waiting actions after boarding and keeps them blocked when the trip ends', function () {
    $context = mobileStudentWaitingStateContext();
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    BoardingLog::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $context['activeTrip']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'boarded_at' => now(),
        'boarding_status' => 'boarded',
        'scan_source' => 'qr',
    ]);

    $this->withToken($token)
        ->postJson('/api/mobile/student/waiting-state', mobileStudentWaitingStatePayload($context, 'wait_request'))
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('waiting_actions_blocked_by_boarding', true);

    $this->withToken($token)
        ->getJson('/api/mobile/student/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('status.can_submit_waiting_actions', false);

    $this->withToken($token)
        ->getJson('/api/mobile/student/dashboard')
        ->assertOk()
        ->assertJsonPath('dashboard.can_use_actions', true)
        ->assertJsonPath('dashboard.can_submit_waiting_actions', false);

    $this->actingAs($context['studentUser'])
        ->get(route('student.dashboard', ['bus_id' => $context['bus']->id]))
        ->assertOk()
        ->assertSee('You have already boarded the active trip.');

    expect(StudentWaitingState::query()->count())->toBe(0)
        ->and(NotificationEvent::query()->count())->toBe(0);

    $context['activeTrip']->update([
        'trip_status' => 'ended',
        'ended_at' => now(),
    ]);

    $this->withToken($token)
        ->getJson('/api/mobile/student/waiting-state/status')
        ->assertOk()
        ->assertJsonPath('status.can_submit_waiting_actions', false)
        ->assertJsonPath(
            'status.waiting_actions_message',
            "Wait Request and I'm Here are available only while the selected Bus has an active trip."
        );
});

it('lets an approved student submit a mobile wait request with automatic pickup detection', function () {
    $context = mobileStudentWaitingStateContext();
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->mock(FcmService::class, function ($mock) use ($context) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $context['driverUser']->id
                && $title === 'New Wait Request'
                && $data['type'] === NotificationEventService::TYPE_STUDENT_WAITING_STATE
                && $data['action_type'] === 'wait_request'
                && $data['click_action'] === '/driver/dashboard'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->withToken($token)
        ->postJson('/api/mobile/student/waiting-state', mobileStudentWaitingStatePayload($context, 'wait_request'))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('detection_mode', 'auto_detected')
        ->assertJsonPath('detected_pickup_point.id', $context['pickupPoint']->id)
        ->assertJsonPath('active_waiting_state.action_type', 'wait_request')
        ->assertJsonPath('active_waiting_state.pickup_point_name', 'Mobile Waiting Pickup');

    $this->assertDatabaseHas('student_waiting_states', [
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'is_active' => true,
    ]);

    $this->assertDatabaseHas('notification_events', [
        'user_id' => $context['driverUser']->id,
        'student_id' => $context['student']->id,
        'type' => NotificationEventService::TYPE_STUDENT_WAITING_STATE,
    ]);
});

it('allows automatic pickup detection within capped GPS accuracy allowance', function () {
    $context = mobileStudentWaitingStateContext();
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->mock(FcmService::class, function ($mock) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $payload = mobileStudentWaitingStatePayload($context, 'wait_request', [
        // Around 130 meters north of the pickup point. Base radius is 100m,
        // but the browser/app reports enough GPS accuracy to accept it.
        'current_latitude' => $context['pickupPoint']->latitude + 0.00117,
        'location_accuracy_meters' => 40,
    ]);

    $this->withToken($token)
        ->postJson('/api/mobile/student/waiting-state', $payload)
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('detection_mode', 'auto_detected')
        ->assertJsonPath('detected_pickup_point.id', $context['pickupPoint']->id);

    $this->assertDatabaseHas('student_waiting_states', [
        'student_id' => $context['student']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'is_active' => true,
    ]);
});

it('caps very rough GPS accuracy instead of rejecting the request validation', function () {
    $context = mobileStudentWaitingStateContext();
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->mock(FcmService::class, function ($mock) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $payload = mobileStudentWaitingStatePayload($context, 'wait_request', [
        'current_latitude' => $context['pickupPoint']->latitude + 0.00117,
        'location_accuracy_meters' => 12000,
    ]);

    $this->withToken($token)
        ->postJson('/api/mobile/student/waiting-state', $payload)
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('detected_pickup_point.id', $context['pickupPoint']->id);
});

it('allows wait request inside the wider wait-request radius', function () {
    $context = mobileStudentWaitingStateContext();
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->mock(FcmService::class, function ($mock) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $payload = mobileStudentWaitingStatePayload($context, 'wait_request', [
        // Around 190 meters north. This is outside the 100m strict pickup radius,
        // but inside the 300m minimum wait-request radius.
        'current_latitude' => $context['pickupPoint']->latitude + 0.00171,
        'location_accuracy_meters' => 0,
    ]);

    $this->withToken($token)
        ->postJson('/api/mobile/student/waiting-state', $payload)
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('detected_pickup_point.id', $context['pickupPoint']->id);

    $this->assertDatabaseHas('student_waiting_states', [
        'student_id' => $context['student']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'is_active' => true,
    ]);
});

it('still rejects im here outside the strict pickup radius', function () {
    $context = mobileStudentWaitingStateContext();
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $payload = mobileStudentWaitingStatePayload($context, 'im_here', [
        // Around 190 meters north. I’m Here remains strict and should not use
        // the wider wait-request radius.
        'current_latitude' => $context['pickupPoint']->latitude + 0.00171,
        'location_accuracy_meters' => 0,
    ]);

    $this->withToken($token)
        ->postJson('/api/mobile/student/waiting-state', $payload)
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('error_code', 'pickup_point_detection_failed')
        ->assertJsonPath('manual_fallback_available', true);

    expect(StudentWaitingState::query()->count())->toBe(0)
        ->and(NotificationEvent::query()->count())->toBe(0);
});

it('still rejects wait request outside the wider wait-request radius', function () {
    $context = mobileStudentWaitingStateContext();
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $payload = mobileStudentWaitingStatePayload($context, 'wait_request', [
        // Around 620 meters north, beyond the 300m wait-request radius plus
        // the capped 75m GPS accuracy allowance.
        'current_latitude' => $context['pickupPoint']->latitude + 0.00558,
        'location_accuracy_meters' => 12000,
    ]);

    $this->withToken($token)
        ->postJson('/api/mobile/student/waiting-state', $payload)
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('error_code', 'pickup_point_detection_failed');

    expect(StudentWaitingState::query()->count())->toBe(0)
        ->and(NotificationEvent::query()->count())->toBe(0);
});

it('keeps automatic pickup detection on the nearest valid pickup point with wider wait radius', function () {
    $context = mobileStudentWaitingStateContext();
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $fartherPickupPoint = PickupPoint::create([
        'barangay_id' => $context['barangay']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_name' => 'Farther Waiting Pickup',
        'pickup_point_description' => 'Overlapping wait-request radius pickup point.',
        'latitude' => $context['pickupPoint']->latitude + 0.00100,
        'longitude' => $context['pickupPoint']->longitude,
        'radius_meters' => 100,
    ]);

    $this->mock(FcmService::class, function ($mock) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $payload = mobileStudentWaitingStatePayload($context, 'wait_request', [
        // This point is inside both widened wait radii, but closer to the
        // original pickup point than the second pickup point.
        'current_latitude' => $context['pickupPoint']->latitude + 0.00035,
        'location_accuracy_meters' => 0,
    ]);

    $this->withToken($token)
        ->postJson('/api/mobile/student/waiting-state', $payload)
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('detected_pickup_point.id', $context['pickupPoint']->id);

    $this->assertDatabaseHas('student_waiting_states', [
        'student_id' => $context['student']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
    ]);

    $this->assertDatabaseMissing('student_waiting_states', [
        'student_id' => $context['student']->id,
        'pickup_point_id' => $fartherPickupPoint->id,
        'action_type' => 'wait_request',
    ]);
});

it('lets an approved student submit mobile im here with manual fallback pickup', function () {
    $context = mobileStudentWaitingStateContext();
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->mock(FcmService::class, function ($mock) use ($context) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $context['driverUser']->id
                && $title === 'Student at Pickup Point'
                && $data['action_type'] === 'im_here'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $payload = mobileStudentWaitingStatePayload($context, 'im_here') + [
        'pickup_point_id' => $context['pickupPoint']->id,
    ];

    $this->withToken($token)
        ->postJson('/api/mobile/student/waiting-state', $payload)
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('detection_mode', 'manual_fallback')
        ->assertJsonPath('active_waiting_state.action_type', 'im_here');

    $this->assertDatabaseHas('student_waiting_states', [
        'student_id' => $context['student']->id,
        'action_type' => 'im_here',
        'is_active' => true,
    ]);
});

it('returns manual fallback guidance when mobile pickup detection fails', function () {
    $context = mobileStudentWaitingStateContext();
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $payload = mobileStudentWaitingStatePayload($context, 'wait_request', [
        'current_latitude' => 16.0000000,
        'current_longitude' => 121.0000000,
    ]);

    $this->withToken($token)
        ->postJson('/api/mobile/student/waiting-state', $payload)
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('error_code', 'pickup_point_detection_failed')
        ->assertJsonPath('manual_fallback_available', true);

    expect(StudentWaitingState::query()->count())->toBe(0)
        ->and(NotificationEvent::query()->count())->toBe(0);
});

it('blocks pickup points from another route or barangay on mobile manual fallback', function () {
    $context = mobileStudentWaitingStateContext();
    $otherBarangay = mobileStudentWaitingStateBarangay();
    $otherRoute = RouteModel::create([
        'barangay_id' => $otherBarangay->id,
        'route_name' => 'Wrong Route',
    ]);
    $wrongPickupPoint = PickupPoint::create([
        'barangay_id' => $otherBarangay->id,
        'route_model_id' => $otherRoute->id,
        'pickup_point_name' => 'Wrong Pickup',
        'latitude' => $context['pickupPoint']->latitude,
        'longitude' => $context['pickupPoint']->longitude,
        'radius_meters' => 100,
    ]);
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $payload = mobileStudentWaitingStatePayload($context, 'wait_request') + [
        'pickup_point_id' => $wrongPickupPoint->id,
    ];

    $this->withToken($token)
        ->postJson('/api/mobile/student/waiting-state', $payload)
        ->assertUnprocessable()
        ->assertJsonPath('success', false);

    expect(StudentWaitingState::query()->count())->toBe(0);
});

it('transitions a wait request to im here without replacing its history', function () {
    $context = mobileStudentWaitingStateContext();
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->mock(FcmService::class, function ($mock) {
        $mock->shouldReceive('sendToUser')
            ->twice()
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->withToken($token)
        ->postJson('/api/mobile/student/waiting-state', mobileStudentWaitingStatePayload($context, 'wait_request'))
        ->assertOk();

    $this->travel(1)->seconds();

    $this->withToken($token)
        ->postJson('/api/mobile/student/waiting-state', mobileStudentWaitingStatePayload($context, 'im_here'))
        ->assertOk()
        ->assertJsonPath('active_waiting_state.bus_id', $context['bus']->id)
        ->assertJsonPath('active_waiting_state.action_type', 'im_here');

    expect(StudentWaitingState::where('student_id', $context['student']->id)->count())->toBe(1)
        ->and(StudentWaitingState::where('student_id', $context['student']->id)->where('is_active', true)->count())->toBe(1);

    $this->assertDatabaseHas('student_waiting_states', [
        'student_id' => $context['student']->id,
        'action_type' => 'im_here',
        'lifecycle_status' => 'arrived',
        'is_active' => true,
    ]);
});

it('rejects a duplicate active wait request', function () {
    $context = mobileStudentWaitingStateContext();
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->mock(FcmService::class, function ($mock) {
        $mock->shouldReceive('sendToUser')->once()->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $payload = mobileStudentWaitingStatePayload($context, 'wait_request');
    $this->withToken($token)->postJson('/api/mobile/student/waiting-state', $payload)->assertOk();
    $this->withToken($token)
        ->postJson('/api/mobile/student/waiting-state', $payload)
        ->assertStatus(409)
        ->assertJsonPath('success', false);

    expect(StudentWaitingState::where('student_id', $context['student']->id)->count())->toBe(1);
});

it('persists the selected bus for parent tracking', function () {
    $context = mobileStudentWaitingStateContext();
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->putJson('/api/mobile/student/selected-bus', ['bus_id' => $context['bus']->id])
        ->assertOk()
        ->assertJsonPath('selected_bus_id', $context['bus']->id);

    expect($context['student']->fresh()->selected_bus_id)->toBe($context['bus']->id);
});

it('clears the current mobile student waiting state', function () {
    $context = mobileStudentWaitingStateContext();
    $waitingState = StudentWaitingState::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'requested_at' => now(),
        'is_active' => true,
    ]);
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/student/waiting-state/clear')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('cleared_bus_id', $context['bus']->id);

    expect($waitingState->fresh()->is_active)->toBeFalse();
});

function mobileStudentWaitingStateContext(array $overrides = []): array
{
    $barangay = mobileStudentWaitingStateBarangay();
    $route = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => 'Mobile Waiting Route',
        'route_description' => 'Route for mobile waiting state tests.',
    ]);
    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Mobile Waiting Bus',
        'plate_number' => 'MW-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
        'capacity' => 30,
    ]);
    $driverUser = mobileStudentWaitingStateUser('driver', $barangay->id);
    $driver = Driver::create([
        'user_id' => $driverUser->id,
        'barangay_id' => $barangay->id,
        'bus_id' => $bus->id,
        'full_name' => 'Mobile Waiting Driver',
        'email' => 'mobile-waiting-driver-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09170000000',
        'license_number' => 'MW-DL-' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);
    $studentUser = mobileStudentWaitingStateUser('student', $barangay->id, $overrides['student_user'] ?? []);
    $student = Student::create(array_merge([
        'user_id' => $studentUser->id,
        'barangay_id' => $barangay->id,
        'student_id_number' => 'MWS-' . fake()->unique()->numberBetween(10000, 99999),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Mobile Waiting Student',
        'email' => 'mobile-waiting-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171111111',
        'student_id_photo' => 'private/student-id.jpg',
        'status' => 'approved',
        'is_approved' => true,
    ], $overrides['student'] ?? []));
    $pickupPoint = PickupPoint::create([
        'barangay_id' => $barangay->id,
        'route_model_id' => $route->id,
        'pickup_point_name' => 'Mobile Waiting Pickup',
        'pickup_point_description' => 'Pickup point for mobile waiting state tests.',
        'latitude' => 14.6000000,
        'longitude' => 121.0000000,
        'radius_meters' => 100,
    ]);

    $activeTrip = null;

    if (($overrides['active_trip'] ?? true) !== false) {
        $activeTrip = Trip::create([
            'barangay_id' => $barangay->id,
            'driver_id' => $driver->id,
            'bus_id' => $bus->id,
            'route_model_id' => $route->id,
            'trip_status' => 'active',
            'trip_direction' => 'outbound',
            'started_at' => now()->subMinutes(10),
            'ended_at' => null,
        ]);
    }

    return compact('barangay', 'route', 'bus', 'driverUser', 'driver', 'studentUser', 'student', 'pickupPoint', 'activeTrip');
}

function mobileStudentWaitingStateBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Mobile Student Waiting Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MSW' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function mobileStudentWaitingStateUser(string $role, ?int $barangayId, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Mobile Student Waiting User',
        'email' => 'mobile-student-waiting-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'password' => 'password',
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09170000000',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides));
}

function mobileStudentWaitingStatePayload(array $context, string $actionType, array $overrides = []): array
{
    return array_merge([
        'bus_id' => $context['bus']->id,
        'action_type' => $actionType,
        'current_latitude' => $context['pickupPoint']->latitude,
        'current_longitude' => $context['pickupPoint']->longitude,
    ], $overrides);
}
