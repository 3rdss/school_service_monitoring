<?php

use App\Models\Barangay;
use App\Models\AuditLog;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\User;
use App\Services\FcmService;
use App\Services\NotificationEventService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('requires a bearer token for mobile driver waiting state responses', function () {
    $waitingState = mobileDriverWaitingStateContext()['waitingState'];

    $this->postJson(route('api.mobile.driver.waiting-states.respond', $waitingState), [
        'driver_response' => 'wait_5_minutes',
    ])->assertUnauthorized();
});

it('rejects non-driver tokens for mobile driver waiting state responses', function () {
    $context = mobileDriverWaitingStateContext();
    $studentToken = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($studentToken)
        ->postJson(route('api.mobile.driver.waiting-states.respond', $context['waitingState']), [
            'driver_response' => 'wait_5_minutes',
        ])
        ->assertForbidden();
});

it('returns a clear error when the mobile driver has no assigned bus', function () {
    $context = mobileDriverWaitingStateContext();
    $driverUser = mobileDriverWaitingStateUser('driver', $context['barangay']->id);
    mobileDriverWaitingStateDriver($context['barangay']->id, $driverUser->id, null);
    $token = $driverUser->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson(route('api.mobile.driver.waiting-states.respond', $context['waitingState']), [
            'driver_response' => 'wait_5_minutes',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'No bus is assigned to your account.');
});

it('lets the assigned mobile driver respond to an active wait request', function () {
    $context = mobileDriverWaitingStateContext();
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->mock(FcmService::class, function ($mock) use ($context) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $context['studentUser']->id
                && $title === 'Driver will wait 5 minutes'
                && $data['type'] === NotificationEventService::TYPE_DRIVER_RESPONSE
                && $data['waiting_state_id'] === (string) $context['waitingState']->id
                && $data['driver_response'] === 'wait_5_minutes'
                && $data['click_action'] === '/student/dashboard'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->withToken($token)
        ->postJson(route('api.mobile.driver.waiting-states.respond', $context['waitingState']), [
            'driver_response' => 'wait_5_minutes',
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.waiting_state_id', $context['waitingState']->id)
        ->assertJsonPath('data.driver_response', 'wait_5_minutes')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.action_type', 'wait_request');

    $this->assertDatabaseHas('student_waiting_states', [
        'id' => $context['waitingState']->id,
        'driver_response' => 'wait_5_minutes',
        'is_active' => true,
    ]);

    $this->assertDatabaseHas('audit_logs', [
        'driver_id' => $context['driver']->id,
        'student_id' => $context['student']->id,
        'action_type' => 'driver_wait_response',
    ]);

    $this->assertDatabaseHas('notification_events', [
        'user_id' => $context['studentUser']->id,
        'student_id' => $context['student']->id,
        'type' => NotificationEventService::TYPE_DRIVER_RESPONSE,
    ]);
});

it('closes the mobile wait request when the driver cannot wait', function () {
    $context = mobileDriverWaitingStateContext();
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->mock(FcmService::class, function ($mock) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->withToken($token)
        ->postJson(route('api.mobile.driver.waiting-states.respond', $context['waitingState']), [
            'driver_response' => 'cannot_wait',
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.driver_response', 'cannot_wait')
        ->assertJsonPath('data.is_active', false);

    $this->assertDatabaseHas('student_waiting_states', [
        'id' => $context['waitingState']->id,
        'driver_response' => 'cannot_wait',
        'is_active' => false,
    ]);

    expect($context['waitingState']->fresh()->completed_at)->not->toBeNull();

    $this->assertDatabaseHas('audit_logs', [
        'driver_id' => $context['driver']->id,
        'student_id' => $context['student']->id,
        'action_type' => 'waiting_state_auto_closed_cannot_wait',
    ]);
});

it('blocks mobile driver responses for another assigned bus', function () {
    $context = mobileDriverWaitingStateContext();
    $otherRoute = RouteModel::create([
        'barangay_id' => $context['barangay']->id,
        'route_name' => 'Other Mobile Driver Route',
    ]);
    $otherBus = Bus::create([
        'barangay_id' => $context['barangay']->id,
        'route_id' => $otherRoute->id,
        'bus_name' => 'Other Mobile Driver Bus',
        'plate_number' => 'MDW-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
    ]);
    $otherDriverUser = mobileDriverWaitingStateUser('driver', $context['barangay']->id);
    mobileDriverWaitingStateDriver($context['barangay']->id, $otherDriverUser->id, $otherBus->id);
    $token = $otherDriverUser->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson(route('api.mobile.driver.waiting-states.respond', $context['waitingState']), [
            'driver_response' => 'wait_10_minutes',
        ])
        ->assertForbidden();

    $this->assertDatabaseHas('student_waiting_states', [
        'id' => $context['waitingState']->id,
        'driver_response' => null,
        'is_active' => true,
    ]);
});

it('rejects mobile driver responses for im here states', function () {
    $context = mobileDriverWaitingStateContext([
        'action_type' => 'im_here',
    ]);
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson(route('api.mobile.driver.waiting-states.respond', $context['waitingState']), [
            'driver_response' => 'wait_5_minutes',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Driver responses are only allowed for wait requests.');
});

it('lets the assigned mobile driver mark an active waiting state as done', function () {
    $context = mobileDriverWaitingStateContext([
        'action_type' => 'im_here',
    ]);
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($token)
        ->postJson(route('api.mobile.driver.waiting-states.done', $context['waitingState']))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.waiting_state_id', $context['waitingState']->id)
        ->assertJsonPath('data.is_active', false);

    $this->assertDatabaseHas('student_waiting_states', [
        'id' => $context['waitingState']->id,
        'is_active' => false,
    ]);

    expect($context['waitingState']->fresh()->completed_at)->not->toBeNull();

    $this->assertDatabaseHas('audit_logs', [
        'driver_id' => $context['driver']->id,
        'student_id' => $context['student']->id,
        'action_type' => 'waiting_state_done',
    ]);
});

it('treats a repeated cannot wait response as the same completed action', function () {
    $context = mobileDriverWaitingStateContext();
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->mock(FcmService::class, function ($mock) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $route = route('api.mobile.driver.waiting-states.respond', $context['waitingState']);
    $payload = ['driver_response' => 'cannot_wait'];

    $this->withToken($token)->postJson($route, $payload)->assertOk();
    $this->withToken($token)->postJson($route, $payload)
        ->assertOk()
        ->assertJsonPath('data.driver_response', 'cannot_wait')
        ->assertJsonPath('data.is_active', false);

    expect(AuditLog::where('action_type', 'driver_wait_response')->count())->toBe(1)
        ->and(AuditLog::where('action_type', 'waiting_state_auto_closed_cannot_wait')->count())->toBe(1);
});

it('treats repeated mark done requests as the same completed action', function () {
    $context = mobileDriverWaitingStateContext(['action_type' => 'im_here']);
    $token = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;
    $route = route('api.mobile.driver.waiting-states.done', $context['waitingState']);

    $this->withToken($token)->postJson($route)->assertOk();
    $this->withToken($token)->postJson($route)
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    expect(AuditLog::where('action_type', 'waiting_state_done')->count())->toBe(1);
});

function mobileDriverWaitingStateContext(array $waitingStateOverrides = []): array
{
    $barangay = Barangay::create([
        'name' => 'Mobile Driver Waiting Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MDW' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);

    $route = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => 'Mobile Driver Waiting Route',
    ]);

    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Mobile Driver Waiting Bus',
        'plate_number' => 'MDB-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
    ]);

    $pickupPoint = PickupPoint::create([
        'barangay_id' => $barangay->id,
        'route_model_id' => $route->id,
        'pickup_point_name' => 'Mobile Driver Waiting Pickup',
        'latitude' => 14.6000000,
        'longitude' => 121.0000000,
        'radius_meters' => 100,
    ]);

    $driverUser = mobileDriverWaitingStateUser('driver', $barangay->id);
    $driver = mobileDriverWaitingStateDriver($barangay->id, $driverUser->id, $bus->id);
    $studentUser = mobileDriverWaitingStateUser('student', $barangay->id);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'barangay_id' => $barangay->id,
        'student_id_number' => 'MDW-' . fake()->unique()->numberBetween(10000, 99999),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Mobile Driver Waiting Student',
        'email' => 'mobile-driver-waiting-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171111111',
        'student_id_photo' => null,
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $waitingState = StudentWaitingState::create(array_merge([
        'barangay_id' => $barangay->id,
        'student_id' => $student->id,
        'bus_id' => $bus->id,
        'route_model_id' => $route->id,
        'pickup_point_id' => $pickupPoint->id,
        'action_type' => 'wait_request',
        'driver_response' => null,
        'requested_at' => now(),
        'driver_responded_at' => null,
        'completed_at' => null,
        'is_active' => true,
    ], $waitingStateOverrides));

    return compact('barangay', 'route', 'bus', 'pickupPoint', 'driverUser', 'driver', 'studentUser', 'student', 'waitingState');
}

function mobileDriverWaitingStateUser(string $role, ?int $barangayId): User
{
    return User::factory()->create([
        'name' => 'Mobile Driver Waiting User',
        'email' => 'mobile-driver-waiting-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09170000000',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
}

function mobileDriverWaitingStateDriver(int $barangayId, int $userId, ?int $busId): Driver
{
    return Driver::create([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'bus_id' => $busId,
        'full_name' => 'Mobile Driver Waiting Driver',
        'email' => 'mobile-driver-waiting-driver-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09172222222',
        'license_number' => 'MDW-DL-' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);
}
