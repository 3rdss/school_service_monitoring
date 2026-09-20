<?php

use App\Models\Barangay;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\StudentWaitingStateMessage;
use App\Models\Trip;
use App\Models\User;
use App\Services\FcmService;
use App\Services\NotificationEventService;
use App\Services\StudentWaitingStateLifecycleService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->mock(FcmService::class, function ($mock) {
        $mock->shouldReceive('sendToUser')->zeroOrMoreTimes()->andReturn(['sent' => 1, 'failed' => 0]);
    });
});

it('preserves request history while the database enforces one active request per student', function () {
    $context = stepFourMessagingContext();
    $context['state']->update([
        'is_active' => false,
        'lifecycle_status' => StudentWaitingStateLifecycleService::STATUS_COMPLETED,
        'completed_at' => now(),
    ]);

    $second = stepFourWaitingState($context);
    expect(StudentWaitingState::where('student_id', $context['student']->id)->count())->toBe(2)
        ->and(StudentWaitingState::where('student_id', $context['student']->id)->where('is_active', true)->count())->toBe(1);

    expect(fn () => stepFourWaitingState($context))->toThrow(QueryException::class);
    expect($second->fresh()->is_active)->toBeTrue();
});

it('derives an exact server expiry from the locked driver response', function () {
    $context = stepFourMessagingContext();

    $this->actingAs($context['driverUser'])
        ->postJson(route('driver.waiting-states.respond', $context['state']), [
            'driver_response' => 'wait_5_minutes',
        ])
        ->assertOk()
        ->assertJsonPath('data.lifecycle_status', StudentWaitingStateLifecycleService::STATUS_WAITING)
        ->assertJsonStructure(['data' => ['expires_at', 'server_time', 'remaining_seconds']]);

    $state = $context['state']->fresh();
    expect($state->expires_at->equalTo($state->driver_responded_at->copy()->addMinutes(5)))->toBeTrue()
        ->and($state->is_active)->toBeTrue();
});

it('allows only the request student and assigned driver to read and send messages', function () {
    $context = stepFourMessagingContext();

    $this->actingAs($context['studentUser'])
        ->postJson(route('student.waiting-states.messages.store', $context['state']), ['message' => '<b>Please wait</b>'])
        ->assertCreated()
        ->assertJsonPath('data.message', '<b>Please wait</b>');

    $this->actingAs($context['driverUser'])
        ->getJson(route('driver.waiting-states.messages.index', $context['state']))
        ->assertOk()
        ->assertJsonPath('messages.0.message', '<b>Please wait</b>')
        ->assertJsonPath('messages.0.is_mine', false);

    expect(StudentWaitingStateMessage::first()->read_at)->not->toBeNull();

    $this->assertDatabaseHas('notification_events', [
        'user_id' => $context['driverUser']->id,
        'type' => NotificationEventService::TYPE_WAITING_STATE_MESSAGE,
    ]);

    $otherStudentUser = stepFourUser('student', $context['barangay']->id);
    $otherStudent = Student::create(['user_id' => $otherStudentUser->id, 'barangay_id' => $context['barangay']->id, 'student_id_number' => fake()->unique()->bothify('S4-#####'), 'course' => 'BSIT', 'year_level' => '1st Year', 'full_name' => 'Other Step Four Student', 'email' => fake()->unique()->safeEmail(), 'contact_number' => '09173333333', 'status' => 'approved', 'is_approved' => true]);
    expect($otherStudent)->not->toBeNull();
    $this->actingAs($otherStudentUser)
        ->getJson(route('student.waiting-states.messages.index', $context['state']))
        ->assertForbidden();

    $otherDriverUser = stepFourUser('driver', $context['barangay']->id);
    stepFourDriver($otherDriverUser, $context['barangay'], null);
    $this->actingAs($otherDriverUser)
        ->getJson(route('driver.waiting-states.messages.index', $context['state']))
        ->assertForbidden();
});

it('validates message length and rate limits repeated sends', function () {
    $context = stepFourMessagingContext();

    $this->actingAs($context['studentUser'])
        ->postJson(route('student.waiting-states.messages.store', $context['state']), ['message' => str_repeat('x', 1001)])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('message');

    foreach (range(1, 7) as $number) {
        $this->actingAs($context['studentUser'])
            ->postJson(route('student.waiting-states.messages.store', $context['state']), ['message' => "Message {$number}"])
            ->assertCreated();
    }

    $this->actingAs($context['studentUser'])
        ->postJson(route('student.waiting-states.messages.store', $context['state']), ['message' => 'Too many'])
        ->assertTooManyRequests();
});

it('expires requests from server time and keeps their conversation read only', function () {
    $context = stepFourMessagingContext([
        'driver_response' => 'wait_5_minutes',
        'driver_responded_at' => now()->subMinutes(6),
        'expires_at' => now()->subMinute(),
        'lifecycle_status' => StudentWaitingStateLifecycleService::STATUS_WAITING,
    ]);

    $this->actingAs($context['studentUser'])
        ->postJson(route('student.waiting-states.messages.store', $context['state']), ['message' => 'Are you there?'])
        ->assertStatus(409);

    $state = $context['state']->fresh();
    expect($state->is_active)->toBeFalse()
        ->and($state->lifecycle_status)->toBe(StudentWaitingStateLifecycleService::STATUS_EXPIRED)
        ->and(StudentWaitingStateMessage::count())->toBe(0);
});

it('makes messaging read only after trip end and preserves prior messages', function () {
    $context = stepFourMessagingContext();
    StudentWaitingStateMessage::create([
        'student_waiting_state_id' => $context['state']->id,
        'sender_user_id' => $context['studentUser']->id,
        'sender_role' => 'student',
        'message' => 'Existing history',
        'sent_at' => now(),
    ]);
    $context['trip']->update(['trip_status' => 'ended', 'ended_at' => now()]);

    $this->actingAs($context['driverUser'])
        ->postJson(route('driver.waiting-states.messages.store', $context['state']), ['message' => 'Late reply'])
        ->assertStatus(409);

    $this->actingAs($context['driverUser'])
        ->getJson(route('driver.waiting-states.messages.index', $context['state']))
        ->assertOk()
        ->assertJsonPath('messages.0.message', 'Existing history');
});

function stepFourMessagingContext(array $stateOverrides = []): array
{
    $barangay = Barangay::create(['name' => 'Step Four Company '.fake()->unique()->numerify('####'), 'code' => fake()->unique()->lexify('????'), 'is_active' => true]);
    $route = RouteModel::create(['barangay_id' => $barangay->id, 'route_name' => 'Step Four Route']);
    $bus = Bus::create(['barangay_id' => $barangay->id, 'route_id' => $route->id, 'bus_name' => 'Step Four Bus', 'plate_number' => fake()->unique()->bothify('S4-###'), 'status' => 'available']);
    $pickupPoint = PickupPoint::create(['barangay_id' => $barangay->id, 'route_model_id' => $route->id, 'pickup_point_name' => 'Step Four Stop', 'latitude' => 15.1, 'longitude' => 120.6, 'radius_meters' => 100]);
    $driverUser = stepFourUser('driver', $barangay->id);
    $driver = stepFourDriver($driverUser, $barangay, $bus->id);
    $studentUser = stepFourUser('student', $barangay->id);
    $student = Student::create(['user_id' => $studentUser->id, 'barangay_id' => $barangay->id, 'student_id_number' => fake()->unique()->bothify('S4-#####'), 'course' => 'BSIT', 'year_level' => '1st Year', 'full_name' => 'Step Four Student', 'email' => fake()->unique()->safeEmail(), 'contact_number' => '09171111111', 'status' => 'approved', 'is_approved' => true]);
    $trip = Trip::create(['barangay_id' => $barangay->id, 'driver_id' => $driver->id, 'bus_id' => $bus->id, 'route_model_id' => $route->id, 'trip_status' => 'active', 'trip_direction' => 'outbound', 'started_at' => now()]);
    $state = stepFourWaitingState(compact('barangay', 'route', 'bus', 'pickupPoint', 'driver', 'student', 'trip'), $stateOverrides);

    return compact('barangay', 'route', 'bus', 'pickupPoint', 'driverUser', 'driver', 'studentUser', 'student', 'trip', 'state');
}

function stepFourWaitingState(array $context, array $overrides = []): StudentWaitingState
{
    return StudentWaitingState::create(array_merge([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'trip_id' => $context['trip']->id,
        'driver_id' => $context['driver']->id,
        'action_type' => 'wait_request',
        'lifecycle_status' => StudentWaitingStateLifecycleService::STATUS_PENDING,
        'requested_at' => now(),
        'is_active' => true,
    ], $overrides));
}

function stepFourUser(string $role, int $barangayId): User
{
    return User::factory()->create(['role' => $role, 'barangay_id' => $barangayId, 'approval_status' => 'approved', 'is_approved' => true, 'is_active' => true]);
}

function stepFourDriver(User $user, Barangay $barangay, ?int $busId): Driver
{
    return Driver::create(['user_id' => $user->id, 'barangay_id' => $barangay->id, 'bus_id' => $busId, 'full_name' => 'Step Four Driver', 'email' => fake()->unique()->safeEmail(), 'contact_number' => '09172222222', 'license_number' => fake()->unique()->bothify('S4-DL-#####'), 'is_active' => true]);
}
