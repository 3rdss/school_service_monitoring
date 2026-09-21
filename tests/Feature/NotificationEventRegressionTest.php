<?php

use App\Models\Barangay;
use App\Models\Announcement;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\NotificationEvent;
use App\Models\OverspeedEvent;
use App\Models\ParentModel;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Models\Schedule;
use App\Models\Trip;
use App\Models\Student;
use App\Models\StudentFeedback;
use App\Models\StudentQrToken;
use App\Models\StudentWaitingState;
use App\Models\User;
use App\Services\Firestore\LiveTrackingFirestoreService;
use App\Services\FcmService;
use App\Services\NotificationEventService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

it('sends the same dedupe key only once', function () {
    $context = notificationEventTripContext();
    $user = notificationEventUser('student', $context['barangay']->id, 'dedupe-student@example.test');

    $this->mock(FcmService::class, function ($mock) use ($user) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->with($user->id, 'Bus is on the way', 'Your school service has started the trip.', [
                'type' => NotificationEventService::TYPE_BUS_ON_THE_WAY,
            ])
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $service = app(NotificationEventService::class);

    $first = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $user->id,
        type: NotificationEventService::TYPE_BUS_ON_THE_WAY,
        title: 'Bus is on the way',
        body: 'Your school service has started the trip.',
        data: ['type' => NotificationEventService::TYPE_BUS_ON_THE_WAY],
        tripId: $context['trip']->id,
    );

    $second = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $user->id,
        type: NotificationEventService::TYPE_BUS_ON_THE_WAY,
        title: 'Bus is on the way',
        body: 'Your school service has started the trip.',
        data: ['type' => NotificationEventService::TYPE_BUS_ON_THE_WAY],
        tripId: $context['trip']->id,
    );

    expect($first['status'])->toBe(NotificationEventService::STATUS_SENT)
        ->and($first['event']->sent_at)->not->toBeNull()
        ->and($second['status'])->toBe(NotificationEventService::STATUS_SKIPPED)
        ->and($second['reason'])->toBe('duplicate')
        ->and(NotificationEvent::query()->count())->toBe(1);
});

it('allows different users to receive the same event separately', function () {
    $context = notificationEventTripContext();
    $firstUser = notificationEventUser('student', $context['barangay']->id, 'first-user@example.test');
    $secondUser = notificationEventUser('parent', $context['barangay']->id, 'second-user@example.test');

    $this->mock(FcmService::class, function ($mock) {
        $mock->shouldReceive('sendToUser')
            ->twice()
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $service = app(NotificationEventService::class);

    $first = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $firstUser->id,
        type: NotificationEventService::TYPE_BUS_ON_THE_WAY,
        title: 'Bus is on the way',
        body: 'Your school service has started the trip.',
        data: [],
        tripId: $context['trip']->id,
    );

    $second = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $secondUser->id,
        type: NotificationEventService::TYPE_BUS_ON_THE_WAY,
        title: 'Bus is on the way',
        body: 'Your school service has started the trip.',
        data: [],
        tripId: $context['trip']->id,
    );

    expect($first['status'])->toBe(NotificationEventService::STATUS_SENT)
        ->and($second['status'])->toBe(NotificationEventService::STATUS_SENT)
        ->and(NotificationEvent::query()->count())->toBe(2);
});

it('dedupes bus arrived pickup per trip pickup point and user', function () {
    $context = notificationEventTripContext();
    $user = notificationEventUser('student', $context['barangay']->id, 'arrived-user@example.test');

    $this->mock(FcmService::class, function ($mock) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $service = app(NotificationEventService::class);

    $first = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $user->id,
        type: NotificationEventService::TYPE_BUS_ARRIVED_PICKUP,
        title: 'Bus has arrived',
        body: 'Your school service has arrived at your pickup point.',
        data: ['type' => NotificationEventService::TYPE_BUS_ARRIVED_PICKUP],
        tripId: $context['trip']->id,
        pickupPointId: $context['pickupPoint']->id,
    );

    $second = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $user->id,
        type: NotificationEventService::TYPE_BUS_ARRIVED_PICKUP,
        title: 'Bus has arrived',
        body: 'Your school service has arrived at your pickup point.',
        data: ['type' => NotificationEventService::TYPE_BUS_ARRIVED_PICKUP],
        tripId: $context['trip']->id,
        pickupPointId: $context['pickupPoint']->id,
    );

    expect($first['status'])->toBe(NotificationEventService::STATUS_SENT)
        ->and($second['status'])->toBe(NotificationEventService::STATUS_SKIPPED)
        ->and($first['event']->dedupe_key)->toBe(
            "trip:{$context['trip']->id}:pickup:{$context['pickupPoint']->id}:user:{$user->id}:type:bus_arrived_pickup"
        )
        ->and(NotificationEvent::query()->count())->toBe(1);
});

it('dedupes bus arrived destination per trip and user', function () {
    $context = notificationEventTripContext();
    $user = notificationEventUser('parent', $context['barangay']->id, 'destination-user@example.test');

    $this->mock(FcmService::class, function ($mock) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $service = app(NotificationEventService::class);

    $first = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $user->id,
        type: NotificationEventService::TYPE_BUS_ARRIVED_DESTINATION,
        title: 'Bus arrived at school',
        body: 'Your school service has arrived at the destination.',
        data: ['type' => NotificationEventService::TYPE_BUS_ARRIVED_DESTINATION],
        tripId: $context['trip']->id,
    );

    $second = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $user->id,
        type: NotificationEventService::TYPE_BUS_ARRIVED_DESTINATION,
        title: 'Bus arrived at school',
        body: 'Your school service has arrived at the destination.',
        data: ['type' => NotificationEventService::TYPE_BUS_ARRIVED_DESTINATION],
        tripId: $context['trip']->id,
    );

    expect($first['status'])->toBe(NotificationEventService::STATUS_SENT)
        ->and($second['status'])->toBe(NotificationEventService::STATUS_SKIPPED)
        ->and($first['event']->dedupe_key)->toBe(
            "trip:{$context['trip']->id}:user:{$user->id}:type:bus_arrived_destination"
        )
        ->and(NotificationEvent::query()->count())->toBe(1);
});

it('dedupes bus delayed per trip and user', function () {
    $context = notificationEventTripContext();
    $user = notificationEventUser('parent', $context['barangay']->id, 'delayed-user@example.test');

    $this->mock(FcmService::class, function ($mock) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $service = app(NotificationEventService::class);

    $first = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $user->id,
        type: NotificationEventService::TYPE_BUS_DELAYED,
        title: 'Bus delay notice',
        body: 'Your school service may be delayed.',
        data: ['type' => NotificationEventService::TYPE_BUS_DELAYED],
        tripId: $context['trip']->id,
    );

    $second = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $user->id,
        type: NotificationEventService::TYPE_BUS_DELAYED,
        title: 'Bus delay notice',
        body: 'Your school service may be delayed.',
        data: ['type' => NotificationEventService::TYPE_BUS_DELAYED],
        tripId: $context['trip']->id,
    );

    expect($first['status'])->toBe(NotificationEventService::STATUS_SENT)
        ->and($second['status'])->toBe(NotificationEventService::STATUS_SKIPPED)
        ->and($first['event']->dedupe_key)->toBe(
            "trip:{$context['trip']->id}:user:{$user->id}:type:bus_delayed"
        )
        ->and(NotificationEvent::query()->count())->toBe(1);
});

it('records failed at and failure reason when fcm send fails', function () {
    $context = notificationEventTripContext();
    $user = notificationEventUser('student', $context['barangay']->id, 'failed-user@example.test');

    $this->mock(FcmService::class, function ($mock) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->andReturn(['sent' => 0, 'failed' => 1]);
    });

    $result = app(NotificationEventService::class)->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $user->id,
        type: NotificationEventService::TYPE_BUS_ON_THE_WAY,
        title: 'Bus is on the way',
        body: 'Your school service has started the trip.',
        data: [],
        tripId: $context['trip']->id,
    );

    $event = $result['event'];

    expect($result['status'])->toBe(NotificationEventService::STATUS_FAILED)
        ->and($event->sent_at)->toBeNull()
        ->and($event->failed_at)->not->toBeNull()
        ->and($event->failure_reason)->toBe('FCM failed. Sent 0, failed 1.');
});

it('keeps notification event groundwork out of firestore and client logic', function () {
    $serviceSource = file_get_contents(app_path('Services/NotificationEventService.php'));

    expect($serviceSource)->not->toContain('Firestore')
        ->and($serviceSource)->not->toContain('firebase')
        ->and($serviceSource)->toContain('FcmService')
        ->and($serviceSource)->toContain('NotificationEvent');
});

it('sends bus on the way notifications to approved same barangay students and linked approved parents when a trip starts', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'eligible-student@example.test');
    $parentUser = notificationEventUser('parent', $context['barangay']->id, 'eligible-parent@example.test');

    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000001',
        'full_name' => 'Eligible Student',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $parent = notificationEventParent($context['barangay']->id, $parentUser->id, [
        'student_id_number' => $student->student_id_number,
        'full_name' => 'Eligible Parent',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $context['trip']->delete();

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) {
        $mock->shouldReceive('syncTripStarted')->once()->andReturnNull();
    });

    $this->mock(FcmService::class, function ($mock) use ($context, $studentUser, $parentUser) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $studentUser->id
                && $title === $context['bus']->bus_name . ' is on the way to school'
                && $body === 'Track the bus as it travels to school.'
                && $data['type'] === NotificationEventService::TYPE_BUS_ON_THE_WAY
                && $data['click_action'] === '/student/dashboard'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);

        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $parentUser->id
                && $title === $context['bus']->bus_name . ' is on the way to school'
                && $body === 'Track the bus as it travels to school.'
                && $data['type'] === NotificationEventService::TYPE_BUS_ON_THE_WAY
                && $data['click_action'] === '/parent/dashboard'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($context['driverUser'])
        ->post(route('driver.trips.start'), [
            'trip_direction' => 'outbound',
        ])
        ->assertRedirect(route('driver.dashboard'));

    $trip = Trip::where('driver_id', $context['driver']->id)->latest('id')->firstOrFail();

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $context['barangay']->id,
        'trip_id' => $trip->id,
        'student_id' => $student->id,
        'parent_id' => null,
        'user_id' => $studentUser->id,
        'type' => NotificationEventService::TYPE_BUS_ON_THE_WAY,
        'dedupe_key' => "trip:{$trip->id}:user:{$studentUser->id}:type:bus_on_the_way",
    ]);

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $context['barangay']->id,
        'trip_id' => $trip->id,
        'student_id' => $student->id,
        'parent_id' => $parent->id,
        'user_id' => $parentUser->id,
        'type' => NotificationEventService::TYPE_BUS_ON_THE_WAY,
        'dedupe_key' => "trip:{$trip->id}:user:{$parentUser->id}:type:bus_on_the_way",
    ]);

    expect(NotificationEvent::query()->count())->toBe(2);
});

it('does not require an active waiting state before sending bus on the way notifications', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'regular-rider@example.test');

    notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000010',
        'full_name' => 'Regular Rider Without Waiting State',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    expect(StudentWaitingState::query()->count())->toBe(0);

    $context['trip']->delete();

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) {
        $mock->shouldReceive('syncTripStarted')->once()->andReturnNull();
    });

    $this->mock(FcmService::class, function ($mock) use ($context, $studentUser) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $studentUser->id
                && $title === $context['bus']->bus_name . ' is now boarding at school'
                && $body === 'Boarding is open at school for the return trip.'
                && $data['type'] === NotificationEventService::TYPE_BUS_ON_THE_WAY
                && $data['click_action'] === '/student/dashboard'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($context['driverUser'])
        ->post(route('driver.trips.start'), [
            'trip_direction' => 'return',
        ])
        ->assertRedirect(route('driver.dashboard'));

    $this->assertDatabaseHas('notification_events', [
        'user_id' => $studentUser->id,
        'type' => NotificationEventService::TYPE_BUS_ON_THE_WAY,
    ]);
});

it('does not send bus on the way notifications to pending or rejected users', function () {
    $context = notificationEventTripContext();
    $pendingStudentUser = notificationEventUser('student', $context['barangay']->id, 'pending-student@example.test');
    $approvedStudentUser = notificationEventUser('student', $context['barangay']->id, 'approved-student-parent-pending@example.test');
    $pendingParentUser = notificationEventUser('parent', $context['barangay']->id, 'pending-parent@example.test');

    $pendingStudent = notificationEventStudent($context['barangay']->id, $pendingStudentUser->id, [
        'student_id_number' => '900000002',
        'status' => 'pending',
        'is_approved' => false,
    ]);

    $approvedStudent = notificationEventStudent($context['barangay']->id, $approvedStudentUser->id, [
        'student_id_number' => '900000003',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    notificationEventParent($context['barangay']->id, $pendingParentUser->id, [
        'student_id_number' => $approvedStudent->student_id_number,
        'status' => 'pending',
        'is_approved' => false,
    ]);

    $context['trip']->delete();

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) {
        $mock->shouldReceive('syncTripStarted')->once()->andReturnNull();
    });

    $this->mock(FcmService::class, function ($mock) use ($approvedStudentUser) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId) => $userId === $approvedStudentUser->id)
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($context['driverUser'])
        ->post(route('driver.trips.start'), [
            'trip_direction' => 'outbound',
        ])
        ->assertRedirect(route('driver.dashboard'));

    $this->assertDatabaseHas('notification_events', [
        'user_id' => $approvedStudentUser->id,
        'type' => NotificationEventService::TYPE_BUS_ON_THE_WAY,
    ]);

    $this->assertDatabaseMissing('notification_events', [
        'user_id' => $pendingStudentUser->id,
        'type' => NotificationEventService::TYPE_BUS_ON_THE_WAY,
    ]);

    $this->assertDatabaseMissing('notification_events', [
        'user_id' => $pendingParentUser->id,
        'type' => NotificationEventService::TYPE_BUS_ON_THE_WAY,
    ]);
});

it('does not send bus on the way notifications to wrong barangay users', function () {
    $context = notificationEventTripContext();
    $otherContext = notificationEventTripContext();

    $eligibleUser = notificationEventUser('student', $context['barangay']->id, 'eligible-same-barangay-user@example.test');
    $wrongBarangayUser = notificationEventUser('student', $otherContext['barangay']->id, 'wrong-barangay-user@example.test');

    notificationEventStudent($context['barangay']->id, $eligibleUser->id, [
        'student_id_number' => '900000004',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    notificationEventStudent($otherContext['barangay']->id, $wrongBarangayUser->id, [
        'student_id_number' => '900000006',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $context['trip']->delete();

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) {
        $mock->shouldReceive('syncTripStarted')->once()->andReturnNull();
    });

    $this->mock(FcmService::class, function ($mock) use ($eligibleUser) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId) => $userId === $eligibleUser->id)
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($context['driverUser'])
        ->post(route('driver.trips.start'), [
            'trip_direction' => 'outbound',
        ])
        ->assertRedirect(route('driver.dashboard'));

    $this->assertDatabaseHas('notification_events', [
        'user_id' => $eligibleUser->id,
        'type' => NotificationEventService::TYPE_BUS_ON_THE_WAY,
    ]);

    $this->assertDatabaseMissing('notification_events', [
        'user_id' => $wrongBarangayUser->id,
        'type' => NotificationEventService::TYPE_BUS_ON_THE_WAY,
    ]);
});

it('sends bus arrived pickup only to active waiting students at that pickup point and linked approved parents', function () {
    $context = notificationEventTripContext();
    $otherPickupPoint = notificationEventPickupPoint($context, [
        'pickup_point_name' => 'Other Pickup Point',
        'latitude' => 14.6100000,
        'longitude' => 121.0100000,
        'radius_meters' => 100,
    ]);

    $studentUser = notificationEventUser('student', $context['barangay']->id, 'pickup-student@example.test');
    $parentUser = notificationEventUser('parent', $context['barangay']->id, 'pickup-parent@example.test');
    $otherPickupUser = notificationEventUser('student', $context['barangay']->id, 'other-pickup-student@example.test');

    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000020',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $otherPickupStudent = notificationEventStudent($context['barangay']->id, $otherPickupUser->id, [
        'student_id_number' => '900000021',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $parent = notificationEventParent($context['barangay']->id, $parentUser->id, [
        'student_id_number' => $student->student_id_number,
        'status' => 'approved',
        'is_approved' => true,
    ]);

    notificationEventWaitingState($context, $student, [
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
    ]);

    notificationEventWaitingState($context, $otherPickupStudent, [
        'pickup_point_id' => $otherPickupPoint->id,
        'action_type' => 'im_here',
    ]);

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) {
        $mock->shouldReceive('syncDriverLocation')->once()->andReturnNull();
    });

    $this->mock(FcmService::class, function ($mock) use ($context, $studentUser, $parentUser) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $studentUser->id
                && $title === 'Bus has arrived'
                && $body === 'Your school service has arrived at your pickup point.'
                && $data['type'] === NotificationEventService::TYPE_BUS_ARRIVED_PICKUP
                && $data['click_action'] === '/student/dashboard'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);

        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $parentUser->id
                && $title === 'Bus has arrived'
                && $body === 'Your school service has arrived at your pickup point.'
                && $data['type'] === NotificationEventService::TYPE_BUS_ARRIVED_PICKUP
                && $data['click_action'] === '/parent/dashboard'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($context['driverUser'])
        ->postJson(route('driver.location.update'), [
            'latitude' => 14.6000000,
            'longitude' => 121.0000000,
            'speed_kmh' => 20,
            'location_accuracy_meters' => 20,
        ])
        ->assertOk()
        ->assertJsonPath('data.arrived_pickup_point_id', $context['pickupPoint']->id);

    $this->assertDatabaseHas('notification_events', [
        'trip_id' => $context['trip']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'student_id' => $student->id,
        'parent_id' => null,
        'user_id' => $studentUser->id,
        'type' => NotificationEventService::TYPE_BUS_ARRIVED_PICKUP,
        'dedupe_key' => "trip:{$context['trip']->id}:pickup:{$context['pickupPoint']->id}:user:{$studentUser->id}:type:bus_arrived_pickup",
    ]);

    $this->assertDatabaseHas('notification_events', [
        'trip_id' => $context['trip']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'student_id' => $student->id,
        'parent_id' => $parent->id,
        'user_id' => $parentUser->id,
        'type' => NotificationEventService::TYPE_BUS_ARRIVED_PICKUP,
        'dedupe_key' => "trip:{$context['trip']->id}:pickup:{$context['pickupPoint']->id}:user:{$parentUser->id}:type:bus_arrived_pickup",
    ]);

    $this->assertDatabaseMissing('notification_events', [
        'pickup_point_id' => $otherPickupPoint->id,
        'user_id' => $otherPickupUser->id,
        'type' => NotificationEventService::TYPE_BUS_ARRIVED_PICKUP,
    ]);
});

it('does not send bus arrived pickup notifications to wrong barangay waiting states', function () {
    $context = notificationEventTripContext();
    $otherContext = notificationEventTripContext();
    $eligibleUser = notificationEventUser('student', $context['barangay']->id, 'same-barangay-pickup@example.test');
    $wrongBarangayUser = notificationEventUser('student', $otherContext['barangay']->id, 'wrong-barangay-pickup@example.test');

    $eligibleStudent = notificationEventStudent($context['barangay']->id, $eligibleUser->id, [
        'student_id_number' => '900000022',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $wrongBarangayStudent = notificationEventStudent($otherContext['barangay']->id, $wrongBarangayUser->id, [
        'student_id_number' => '900000023',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    notificationEventWaitingState($context, $eligibleStudent);
    notificationEventWaitingState($otherContext, $wrongBarangayStudent);

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) {
        $mock->shouldReceive('syncDriverLocation')->once()->andReturnNull();
    });

    $this->mock(FcmService::class, function ($mock) use ($eligibleUser) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId) => $userId === $eligibleUser->id)
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($context['driverUser'])
        ->postJson(route('driver.location.update'), [
            'latitude' => 14.6000000,
            'longitude' => 121.0000000,
            'location_accuracy_meters' => 20,
        ])
        ->assertOk();

    $this->assertDatabaseHas('notification_events', [
        'user_id' => $eligibleUser->id,
        'type' => NotificationEventService::TYPE_BUS_ARRIVED_PICKUP,
    ]);

    $this->assertDatabaseMissing('notification_events', [
        'user_id' => $wrongBarangayUser->id,
        'type' => NotificationEventService::TYPE_BUS_ARRIVED_PICKUP,
    ]);
});

it('does not resend bus arrived pickup notifications on duplicate location updates', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'duplicate-pickup@example.test');
    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000024',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    notificationEventWaitingState($context, $student);

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) {
        $mock->shouldReceive('syncDriverLocation')->twice()->andReturnNull();
    });

    $this->mock(FcmService::class, function ($mock) use ($studentUser) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId) => $userId === $studentUser->id)
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $payload = [
        'latitude' => 14.6000000,
        'longitude' => 121.0000000,
        'location_accuracy_meters' => 20,
    ];

    $this->actingAs($context['driverUser'])
        ->postJson(route('driver.location.update'), $payload)
        ->assertOk();

    $this->actingAs($context['driverUser'])
        ->postJson(route('driver.location.update'), $payload)
        ->assertOk();

    expect(NotificationEvent::where('type', NotificationEventService::TYPE_BUS_ARRIVED_PICKUP)->count())->toBe(1);
});

it('sends bus arrived destination notifications to approved same barangay students and linked parents when trip ends', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'destination-student@example.test');
    $parentUser = notificationEventUser('parent', $context['barangay']->id, 'destination-parent@example.test');

    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000030',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $parent = notificationEventParent($context['barangay']->id, $parentUser->id, [
        'student_id_number' => $student->student_id_number,
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) {
        $mock->shouldReceive('syncTripEnded')->once()->andReturnNull();
    });

    $this->mock(FcmService::class, function ($mock) use ($context, $studentUser, $parentUser) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $studentUser->id
                && $title === $context['bus']->bus_name . ' has arrived at school'
                && $body === 'The bus has arrived at school.'
                && $data['type'] === NotificationEventService::TYPE_BUS_ARRIVED_DESTINATION
                && $data['click_action'] === '/student/dashboard'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);

        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $parentUser->id
                && $title === $context['bus']->bus_name . ' has arrived at school'
                && $body === 'The bus has arrived at school.'
                && $data['type'] === NotificationEventService::TYPE_BUS_ARRIVED_DESTINATION
                && $data['click_action'] === '/parent/dashboard'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($context['driverUser'])
        ->post(route('driver.trips.end'))
        ->assertRedirect(route('driver.dashboard'));

    $this->assertDatabaseHas('trips', [
        'id' => $context['trip']->id,
        'trip_status' => 'ended',
    ]);

    $this->assertDatabaseHas('notification_events', [
        'trip_id' => $context['trip']->id,
        'student_id' => $student->id,
        'parent_id' => null,
        'user_id' => $studentUser->id,
        'type' => NotificationEventService::TYPE_BUS_ARRIVED_DESTINATION,
        'dedupe_key' => "trip:{$context['trip']->id}:user:{$studentUser->id}:type:bus_arrived_destination",
    ]);

    $this->assertDatabaseHas('notification_events', [
        'trip_id' => $context['trip']->id,
        'student_id' => $student->id,
        'parent_id' => $parent->id,
        'user_id' => $parentUser->id,
        'type' => NotificationEventService::TYPE_BUS_ARRIVED_DESTINATION,
        'dedupe_key' => "trip:{$context['trip']->id}:user:{$parentUser->id}:type:bus_arrived_destination",
    ]);
});

it('does not send bus arrived destination notifications to pending or wrong barangay users', function () {
    $context = notificationEventTripContext();
    $otherContext = notificationEventTripContext();
    $approvedUser = notificationEventUser('student', $context['barangay']->id, 'destination-approved@example.test');
    $pendingUser = notificationEventUser('student', $context['barangay']->id, 'destination-pending@example.test');
    $wrongBarangayUser = notificationEventUser('student', $otherContext['barangay']->id, 'destination-wrong@example.test');

    notificationEventStudent($context['barangay']->id, $approvedUser->id, [
        'student_id_number' => '900000031',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    notificationEventStudent($context['barangay']->id, $pendingUser->id, [
        'student_id_number' => '900000032',
        'status' => 'pending',
        'is_approved' => false,
    ]);

    notificationEventStudent($otherContext['barangay']->id, $wrongBarangayUser->id, [
        'student_id_number' => '900000033',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) {
        $mock->shouldReceive('syncTripEnded')->once()->andReturnNull();
    });

    $this->mock(FcmService::class, function ($mock) use ($approvedUser) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId) => $userId === $approvedUser->id)
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($context['driverUser'])
        ->post(route('driver.trips.end'))
        ->assertRedirect(route('driver.dashboard'));

    $this->assertDatabaseHas('notification_events', [
        'user_id' => $approvedUser->id,
        'type' => NotificationEventService::TYPE_BUS_ARRIVED_DESTINATION,
    ]);

    $this->assertDatabaseMissing('notification_events', [
        'user_id' => $pendingUser->id,
        'type' => NotificationEventService::TYPE_BUS_ARRIVED_DESTINATION,
    ]);

    $this->assertDatabaseMissing('notification_events', [
        'user_id' => $wrongBarangayUser->id,
        'type' => NotificationEventService::TYPE_BUS_ARRIVED_DESTINATION,
    ]);
});

it('sends one bus arrived destination notification per parent user even when multiple linked parent records exist', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'destination-child@example.test');
    $parentUser = notificationEventUser('parent', $context['barangay']->id, 'destination-duplicate-parent@example.test');

    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000034',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    notificationEventParent($context['barangay']->id, $parentUser->id, [
        'student_id_number' => $student->student_id_number,
        'status' => 'approved',
        'is_approved' => true,
    ]);

    notificationEventParent($context['barangay']->id, $parentUser->id, [
        'student_id_number' => $student->student_id_number,
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) {
        $mock->shouldReceive('syncTripEnded')->once()->andReturnNull();
    });

    $this->mock(FcmService::class, function ($mock) use ($studentUser, $parentUser) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId) => $userId === $studentUser->id)
            ->andReturn(['sent' => 1, 'failed' => 0]);

        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId) => $userId === $parentUser->id)
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($context['driverUser'])
        ->post(route('driver.trips.end'))
        ->assertRedirect(route('driver.dashboard'));

    expect(NotificationEvent::where('type', NotificationEventService::TYPE_BUS_ARRIVED_DESTINATION)
        ->where('user_id', $parentUser->id)
        ->count())->toBe(1);
});

it('uses barangay arrival wording when a return trip ends', function () {
    $context = notificationEventTripContext();
    $context['trip']->update(['trip_direction' => 'return']);
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'return-destination-student@example.test');

    notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000035',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) {
        $mock->shouldReceive('syncTripEnded')->once()->andReturnNull();
    });

    $this->mock(FcmService::class, function ($mock) use ($context, $studentUser) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $studentUser->id
                && $title === $context['bus']->bus_name . ' has arrived at the barangay'
                && $body === 'The bus has arrived at the barangay.'
                && $data['type'] === NotificationEventService::TYPE_BUS_ARRIVED_DESTINATION
                && $data['click_action'] === '/student/dashboard'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($context['driverUser'])
        ->post(route('driver.trips.end'))
        ->assertRedirect(route('driver.dashboard'));

    $this->assertDatabaseHas('notification_events', [
        'trip_id' => $context['trip']->id,
        'user_id' => $studentUser->id,
        'type' => NotificationEventService::TYPE_BUS_ARRIVED_DESTINATION,
    ]);
});

it('updates the trip last location timestamp after a successful driver location update', function () {
    $context = notificationEventTripContext();

    $this->mock(LiveTrackingFirestoreService::class, function ($mock) use ($context) {
        $mock->shouldReceive('syncDriverLocation')
            ->once()
            ->withArgs(fn ($trip, $latitude, $longitude) => $trip->id === $context['trip']->id
                && $latitude === 14.6100000
                && $longitude === 121.0100000)
            ->andReturnNull();
    });

    $this->actingAs($context['driverUser'])
        ->postJson(route('driver.location.update'), [
            'latitude' => 14.6100000,
            'longitude' => 121.0100000,
        ])
        ->assertOk();

    expect($context['trip']->fresh()->last_location_at)->not->toBeNull();
});

it('does not send bus delayed notifications while the last location update is fresh', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'fresh-delay-student@example.test');

    notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000051',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $context['trip']->update([
        'started_at' => now()->subMinutes(30),
        'last_location_at' => now()->subMinutes(5),
    ]);

    $this->mock(FcmService::class, function ($mock) {
        $mock->shouldReceive('sendToUser')->never();
    });

    $this->artisan('notifications:send-bus-delayed')
        ->assertExitCode(0);

    $this->assertDatabaseMissing('notification_events', [
        'trip_id' => $context['trip']->id,
        'type' => NotificationEventService::TYPE_BUS_DELAYED,
    ]);
});

it('sends bus delayed notifications once to approved same barangay students and linked parents for stale trips', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'stale-delay-student@example.test');
    $parentUser = notificationEventUser('parent', $context['barangay']->id, 'stale-delay-parent@example.test');

    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000052',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $parent = notificationEventParent($context['barangay']->id, $parentUser->id, [
        'student_id_number' => $student->student_id_number,
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $context['trip']->update([
        'started_at' => now()->subMinutes(30),
        'last_location_at' => now()->subMinutes(11),
    ]);

    $this->mock(FcmService::class, function ($mock) use ($studentUser, $parentUser) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) => $userId === $studentUser->id
                && $title === 'Bus delay notice'
                && $body === 'Your school service may be delayed. The bus has not updated recently.'
                && $data['type'] === NotificationEventService::TYPE_BUS_DELAYED
                && $data['click_action'] === '/student/dashboard')
            ->andReturn(['sent' => 1, 'failed' => 0]);

        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) => $userId === $parentUser->id
                && $title === 'Bus delay notice'
                && $body === 'The school service for your linked student may be delayed.'
                && $data['type'] === NotificationEventService::TYPE_BUS_DELAYED
                && $data['click_action'] === '/parent/dashboard')
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->artisan('notifications:send-bus-delayed')
        ->assertExitCode(0);

    $this->artisan('notifications:send-bus-delayed')
        ->assertExitCode(0);

    $this->assertDatabaseHas('notification_events', [
        'trip_id' => $context['trip']->id,
        'student_id' => $student->id,
        'parent_id' => null,
        'user_id' => $studentUser->id,
        'type' => NotificationEventService::TYPE_BUS_DELAYED,
        'dedupe_key' => "trip:{$context['trip']->id}:user:{$studentUser->id}:type:bus_delayed",
    ]);

    $this->assertDatabaseHas('notification_events', [
        'trip_id' => $context['trip']->id,
        'student_id' => $student->id,
        'parent_id' => $parent->id,
        'user_id' => $parentUser->id,
        'type' => NotificationEventService::TYPE_BUS_DELAYED,
        'dedupe_key' => "trip:{$context['trip']->id}:user:{$parentUser->id}:type:bus_delayed",
    ]);

    expect(NotificationEvent::where('type', NotificationEventService::TYPE_BUS_DELAYED)->count())->toBe(2);
});

it('uses started at as the bus delayed fallback when no location update exists', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'fallback-delay-student@example.test');

    notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000053',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $context['trip']->update([
        'started_at' => now()->subMinutes(11),
        'last_location_at' => null,
    ]);

    $this->mock(FcmService::class, function ($mock) use ($studentUser) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId) => $userId === $studentUser->id)
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->artisan('notifications:send-bus-delayed')
        ->assertExitCode(0);

    $this->assertDatabaseHas('notification_events', [
        'trip_id' => $context['trip']->id,
        'user_id' => $studentUser->id,
        'type' => NotificationEventService::TYPE_BUS_DELAYED,
    ]);
});

it('does not send bus delayed notifications for ended trips', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'ended-delay-student@example.test');

    notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000054',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $context['trip']->update([
        'trip_status' => 'ended',
        'started_at' => now()->subMinutes(30),
        'last_location_at' => now()->subMinutes(20),
        'ended_at' => now(),
    ]);

    $this->mock(FcmService::class, function ($mock) {
        $mock->shouldReceive('sendToUser')->never();
    });

    $this->artisan('notifications:send-bus-delayed')
        ->assertExitCode(0);

    $this->assertDatabaseMissing('notification_events', [
        'trip_id' => $context['trip']->id,
        'type' => NotificationEventService::TYPE_BUS_DELAYED,
    ]);
});

it('notifies only the student when a driver responds to a wait request', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'wait-response-student@example.test');
    $parentUser = notificationEventUser('parent', $context['barangay']->id, 'wait-response-parent@example.test');

    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000041',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    notificationEventParent($context['barangay']->id, $parentUser->id, [
        'student_id_number' => $student->student_id_number,
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $waitingState = notificationEventWaitingState($context, $student);

    $this->mock(FcmService::class, function ($mock) use ($studentUser, $waitingState) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $studentUser->id
                && $title === 'Driver will wait 5 minutes'
                && $body === 'Driver Notification Driver responded: wait 5 minutes.'
                && $data['type'] === NotificationEventService::TYPE_DRIVER_RESPONSE
                && $data['waiting_state_id'] === (string) $waitingState->id
                && $data['student_id'] === (string) $waitingState->student_id
                && $data['driver_response'] === 'wait_5_minutes'
                && !empty($data['responded_at'])
                && $data['click_action'] === '/student/dashboard'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($context['driverUser'])
        ->post(route('driver.waiting-states.respond', $waitingState), [
            'driver_response' => 'wait_5_minutes',
        ])
        ->assertRedirect(route('driver.dashboard'));

    $this->assertDatabaseHas('student_waiting_states', [
        'id' => $waitingState->id,
        'driver_response' => 'wait_5_minutes',
        'is_active' => true,
    ]);
});

it('does not notify linked parents about driver wait responses', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'wait-response-isolated-student@example.test');
    $parentUser = notificationEventUser('parent', $context['barangay']->id, 'wait-response-no-parent-push@example.test');

    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000042',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    notificationEventParent($context['barangay']->id, $parentUser->id, [
        'student_id_number' => $student->student_id_number,
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $waitingState = notificationEventWaitingState($context, $student);

    $this->mock(FcmService::class, function ($mock) use ($studentUser) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId) => $userId === $studentUser->id)
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($context['driverUser'])
        ->post(route('driver.waiting-states.respond', $waitingState), [
            'driver_response' => 'wait_10_minutes',
        ])
        ->assertRedirect(route('driver.dashboard'));
});

it('stores student waiting state notifications as durable events and allows later reused-state submissions', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'waiting-state-student@example.test');

    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000061',
        'full_name' => 'Waiting State Student',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $this->mock(FcmService::class, function ($mock) use ($context) {
        $mock->shouldReceive('sendToUser')
            ->twice()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $context['driverUser']->id
                && in_array($title, ['New Wait Request', 'Student at Pickup Point'], true)
                && $data['type'] === NotificationEventService::TYPE_STUDENT_WAITING_STATE
                && $data['state_id'] !== ''
                && in_array($data['action_type'], ['wait_request', 'im_here'], true)
                && $data['click_action'] === '/driver/dashboard'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $payload = [
        'bus_id' => $context['bus']->id,
        'current_latitude' => $context['pickupPoint']->latitude,
        'current_longitude' => $context['pickupPoint']->longitude,
    ];

    $this->actingAs($studentUser)
        ->postJson(route('student.waiting-states.store'), $payload + [
            'action_type' => 'wait_request',
        ])
        ->assertOk();

    $waitingState = StudentWaitingState::where('student_id', $student->id)->firstOrFail();

    $this->travel(1)->seconds();

    $this->actingAs($studentUser)
        ->postJson(route('student.waiting-states.store'), $payload + [
            'action_type' => 'im_here',
        ])
        ->assertOk();

    $events = NotificationEvent::where('type', NotificationEventService::TYPE_STUDENT_WAITING_STATE)
        ->where('user_id', $context['driverUser']->id)
        ->orderBy('id')
        ->get();

    expect($events)->toHaveCount(2)
        ->and($events->pluck('dedupe_key')->unique())->toHaveCount(2);

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $context['barangay']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'student_id' => $student->id,
        'user_id' => $context['driverUser']->id,
        'type' => NotificationEventService::TYPE_STUDENT_WAITING_STATE,
        'dedupe_key' => "state:{$waitingState->id}:action:wait_request:submitted:{$events[0]->data['submitted_at']}:user:{$context['driverUser']->id}:type:student_waiting_state",
    ]);
});

it('stores driver response notifications as durable events for students only', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'durable-response-student@example.test');
    $parentUser = notificationEventUser('parent', $context['barangay']->id, 'durable-response-parent@example.test');

    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000062',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    notificationEventParent($context['barangay']->id, $parentUser->id, [
        'student_id_number' => $student->student_id_number,
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $waitingState = notificationEventWaitingState($context, $student);

    $this->mock(FcmService::class, function ($mock) use ($studentUser) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $studentUser->id
                && $title === 'Driver will wait 10 minutes'
                && $data['type'] === NotificationEventService::TYPE_DRIVER_RESPONSE
                && $data['driver_response'] === 'wait_10_minutes'
                && $data['click_action'] === '/student/dashboard'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($context['driverUser'])
        ->post(route('driver.waiting-states.respond', $waitingState), [
            'driver_response' => 'wait_10_minutes',
        ])
        ->assertRedirect(route('driver.dashboard'));

    $event = NotificationEvent::where('type', NotificationEventService::TYPE_DRIVER_RESPONSE)
        ->where('user_id', $studentUser->id)
        ->firstOrFail();

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $context['barangay']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'student_id' => $student->id,
        'parent_id' => null,
        'user_id' => $studentUser->id,
        'type' => NotificationEventService::TYPE_DRIVER_RESPONSE,
        'dedupe_key' => "state:{$waitingState->id}:response:wait_10_minutes:responded:{$event->data['responded_at']}:user:{$studentUser->id}:type:driver_response",
    ]);

    $this->assertDatabaseMissing('notification_events', [
        'user_id' => $parentUser->id,
        'type' => NotificationEventService::TYPE_DRIVER_RESPONSE,
    ]);
});

it('allows repeated driver responses on later reused waiting state submissions', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'reused-response-student@example.test');

    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000065',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $waitingState = notificationEventWaitingState($context, $student);

    $this->mock(FcmService::class, function ($mock) use ($studentUser) {
        $mock->shouldReceive('sendToUser')
            ->twice()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $studentUser->id
                && $title === 'Driver will wait 5 minutes'
                && $data['type'] === NotificationEventService::TYPE_DRIVER_RESPONSE
                && $data['driver_response'] === 'wait_5_minutes'
                && !empty($data['responded_at'])
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($context['driverUser'])
        ->post(route('driver.waiting-states.respond', $waitingState), [
            'driver_response' => 'wait_5_minutes',
        ])
        ->assertRedirect(route('driver.dashboard'));

    $this->travel(1)->seconds();

    $waitingState->update([
        'driver_response' => null,
        'requested_at' => now(),
        'driver_responded_at' => null,
        'is_active' => true,
    ]);

    $this->actingAs($context['driverUser'])
        ->post(route('driver.waiting-states.respond', $waitingState->fresh()), [
            'driver_response' => 'wait_5_minutes',
        ])
        ->assertRedirect(route('driver.dashboard'));

    $events = NotificationEvent::where('type', NotificationEventService::TYPE_DRIVER_RESPONSE)
        ->where('user_id', $studentUser->id)
        ->orderBy('id')
        ->get();

    expect($events)->toHaveCount(2)
        ->and($events->pluck('dedupe_key')->unique())->toHaveCount(2);
});

it('stores manual boarding confirmations as durable parent notification events', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'manual-boarding-student@example.test');
    $parentUser = notificationEventUser('parent', $context['barangay']->id, 'manual-boarding-parent@example.test');

    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '200000063',
        'full_name' => 'Manual Boarding Student',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $parent = notificationEventParent($context['barangay']->id, $parentUser->id, [
        'student_id_number' => $student->student_id_number,
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $expectedRecipients = collect([$studentUser->id, $parentUser->id]);

    $this->mock(FcmService::class, function ($mock) use ($expectedRecipients) {
        $mock->shouldReceive('sendToUser')
            ->twice()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $expectedRecipients->contains($userId)
                && in_array($title, ['Boarding Confirmed', 'Boarding Confirmation'], true)
                && in_array($data['type'], [
                    NotificationEventService::TYPE_STUDENT_BOARDING_CONFIRMATION,
                    NotificationEventService::TYPE_BOARDING_CONFIRMATION,
                ], true)
                && $data['boarding_log_id'] !== ''
                && in_array($data['click_action'], ['/student/dashboard', '/parent/dashboard'], true)
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($context['driverUser'])
        ->post(route('driver.boarding.store'), [
            'student_id_number' => $student->student_id_number,
        ])
        ->assertRedirect(route('driver.dashboard'));

    $boardingLog = BoardingLog::where('student_id', $student->id)->firstOrFail();

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $context['barangay']->id,
        'trip_id' => $context['trip']->id,
        'student_id' => $student->id,
        'parent_id' => null,
        'user_id' => $studentUser->id,
        'type' => NotificationEventService::TYPE_STUDENT_BOARDING_CONFIRMATION,
        'dedupe_key' => "boarding:{$boardingLog->id}:user:{$studentUser->id}:type:student_boarding_confirmation",
    ]);

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $context['barangay']->id,
        'trip_id' => $context['trip']->id,
        'student_id' => $student->id,
        'parent_id' => $parent->id,
        'user_id' => $parentUser->id,
        'type' => NotificationEventService::TYPE_BOARDING_CONFIRMATION,
        'dedupe_key' => "boarding:{$boardingLog->id}:user:{$parentUser->id}:type:boarding_confirmation",
    ]);
});

it('stores qr boarding confirmations as durable parent notification events', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'qr-boarding-student@example.test');
    $parentUser = notificationEventUser('parent', $context['barangay']->id, 'qr-boarding-parent@example.test');

    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000064',
        'full_name' => 'QR Boarding Student',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $parent = notificationEventParent($context['barangay']->id, $parentUser->id, [
        'student_id_number' => $student->student_id_number,
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $token = StudentQrToken::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $student->id,
        'token' => str_repeat('a', 64),
        'expires_at' => now()->addMinutes(2),
        'is_active' => true,
    ]);

    $expectedRecipients = collect([$studentUser->id, $parentUser->id]);

    $this->mock(FcmService::class, function ($mock) use ($expectedRecipients) {
        $mock->shouldReceive('sendToUser')
            ->twice()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $expectedRecipients->contains($userId)
                && in_array($title, ['Boarding Confirmed', 'Boarding Confirmation'], true)
                && in_array($data['type'], [
                    NotificationEventService::TYPE_STUDENT_BOARDING_CONFIRMATION,
                    NotificationEventService::TYPE_BOARDING_CONFIRMATION,
                ], true)
                && $data['boarding_log_id'] !== ''
                && in_array($data['click_action'], ['/student/dashboard', '/parent/dashboard'], true)
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($context['driverUser'])
        ->postJson(route('driver.qr.validate.store'), [
            'qr_token' => $token->token,
            'scan_source' => 'qr',
        ])
        ->assertOk();

    $boardingLog = BoardingLog::where('student_id', $student->id)->firstOrFail();

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $context['barangay']->id,
        'trip_id' => $context['trip']->id,
        'student_id' => $student->id,
        'parent_id' => null,
        'user_id' => $studentUser->id,
        'type' => NotificationEventService::TYPE_STUDENT_BOARDING_CONFIRMATION,
        'dedupe_key' => "boarding:{$boardingLog->id}:user:{$studentUser->id}:type:student_boarding_confirmation",
    ]);

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $context['barangay']->id,
        'trip_id' => $context['trip']->id,
        'student_id' => $student->id,
        'parent_id' => $parent->id,
        'user_id' => $parentUser->id,
        'type' => NotificationEventService::TYPE_BOARDING_CONFIRMATION,
        'dedupe_key' => "boarding:{$boardingLog->id}:user:{$parentUser->id}:type:boarding_confirmation",
    ]);
});

it('does not send overspeed notifications from only one at-limit sample', function () {
    $context = notificationEventTripContext();

    $this->mock(LiveTrackingFirestoreService::class, function ($mock): void {
        $mock->shouldReceive('syncDriverLocation')->once();
    });

    $this->mock(FcmService::class, function ($mock): void {
        $mock->shouldReceive('sendToUser')->never();
    });

    $this->actingAs($context['driverUser'])
        ->postJson(route('driver.location.update'), [
            'latitude' => 14.6000000,
            'longitude' => 121.0000000,
            'speed_kmh' => 40,
        ])
        ->assertOk()
        ->assertJsonPath('data.overspeed_event_logged', false);

    expect(OverspeedEvent::query()->count())->toBe(0)
        ->and(NotificationEvent::where('type', NotificationEventService::TYPE_OVERSPEED_ALERT)->count())->toBe(0);
});

it('sends overspeed alerts only to the involved driver and same barangay admins', function () {
    Cache::flush();
    $context = notificationEventTripContext();
    $sameBarangayAdmin = notificationEventUser('admin', $context['barangay']->id, 'overspeed-admin@example.test');
    $otherBarangay = Barangay::create([
        'name' => 'Other Overspeed Barangay',
        'code' => 'OOB',
        'is_active' => true,
    ]);
    $otherBarangayAdmin = notificationEventUser('admin', $otherBarangay->id, 'other-overspeed-admin@example.test');
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'overspeed-student@example.test');
    $parentUser = notificationEventUser('parent', $context['barangay']->id, 'overspeed-parent@example.test');

    $expectedRecipients = collect([$context['driverUser']->id, $sameBarangayAdmin->id]);

    $this->mock(LiveTrackingFirestoreService::class, function ($mock): void {
        $mock->shouldReceive('syncDriverLocation')->twice();
    });

    $this->mock(FcmService::class, function ($mock) use ($expectedRecipients, $otherBarangayAdmin, $studentUser, $parentUser): void {
        $mock->shouldReceive('sendToUser')
            ->twice()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $expectedRecipients->contains($userId)
                && $title === 'Overspeed Alert'
                && $data['type'] === NotificationEventService::TYPE_OVERSPEED_ALERT
                && $data['overspeed_event_id'] !== ''
                && in_array($data['click_action'], ['/driver/dashboard', '/admin/overspeed'], true)
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);

        $mock->shouldReceive('sendToUser')
            ->withArgs(fn ($userId) => in_array($userId, [$otherBarangayAdmin->id, $studentUser->id, $parentUser->id], true))
            ->never();
    });

    $overspeedPayload = [
            'latitude' => 14.6000000,
            'longitude' => 121.0000000,
            'speed_kmh' => 55,
            'location_accuracy_meters' => 10,
    ];

    $this->actingAs($context['driverUser'])
        ->postJson(route('driver.location.update'), $overspeedPayload)
        ->assertOk()
        ->assertJsonPath('data.overspeed_event_logged', false);

    $this->actingAs($context['driverUser'])
        ->postJson(route('driver.location.update'), $overspeedPayload)
        ->assertOk()
        ->assertJsonPath('data.overspeed_event_logged', true);

    $overspeedEvent = OverspeedEvent::firstOrFail();

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $context['barangay']->id,
        'trip_id' => $context['trip']->id,
        'user_id' => $context['driverUser']->id,
        'type' => NotificationEventService::TYPE_OVERSPEED_ALERT,
        'dedupe_key' => "overspeed:{$overspeedEvent->id}:user:{$context['driverUser']->id}:type:overspeed_alert",
    ]);

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $context['barangay']->id,
        'trip_id' => $context['trip']->id,
        'user_id' => $sameBarangayAdmin->id,
        'type' => NotificationEventService::TYPE_OVERSPEED_ALERT,
        'dedupe_key' => "overspeed:{$overspeedEvent->id}:user:{$sameBarangayAdmin->id}:type:overspeed_alert",
    ]);

    $this->assertDatabaseMissing('notification_events', [
        'user_id' => $otherBarangayAdmin->id,
        'type' => NotificationEventService::TYPE_OVERSPEED_ALERT,
    ]);
    $this->assertDatabaseMissing('notification_events', [
        'user_id' => $studentUser->id,
        'type' => NotificationEventService::TYPE_OVERSPEED_ALERT,
    ]);
    $this->assertDatabaseMissing('notification_events', [
        'user_id' => $parentUser->id,
        'type' => NotificationEventService::TYPE_OVERSPEED_ALERT,
    ]);
});

it('does not send repeated overspeed alerts while the overspeed cooldown prevents a new event', function () {
    Cache::flush();
    $context = notificationEventTripContext();
    $sameBarangayAdmin = notificationEventUser('admin', $context['barangay']->id, 'overspeed-cooldown-admin@example.test');

    $this->mock(LiveTrackingFirestoreService::class, function ($mock): void {
        $mock->shouldReceive('syncDriverLocation')->times(3);
    });

    $this->mock(FcmService::class, function ($mock): void {
        $mock->shouldReceive('sendToUser')
            ->twice()
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($context['driverUser'])
        ->postJson(route('driver.location.update'), [
            'latitude' => 14.6000000,
            'longitude' => 121.0000000,
            'speed_kmh' => 55,
            'location_accuracy_meters' => 10,
        ])
        ->assertOk()
        ->assertJsonPath('data.overspeed_event_logged', false);

    $this->actingAs($context['driverUser'])
        ->postJson(route('driver.location.update'), [
            'latitude' => 14.6000000,
            'longitude' => 121.0000000,
            'speed_kmh' => 55,
            'location_accuracy_meters' => 10,
        ])
        ->assertOk()
        ->assertJsonPath('data.overspeed_event_logged', true);

    $this->actingAs($context['driverUser'])
        ->postJson(route('driver.location.update'), [
            'latitude' => 14.6000001,
            'longitude' => 121.0000001,
            'speed_kmh' => 58,
            'location_accuracy_meters' => 10,
        ])
        ->assertOk()
        ->assertJsonPath('data.overspeed_event_logged', false);

    expect(OverspeedEvent::query()->count())->toBe(1)
        ->and(NotificationEvent::where('type', NotificationEventService::TYPE_OVERSPEED_ALERT)->count())->toBe(2);

    $this->assertDatabaseHas('notification_events', [
        'user_id' => $context['driverUser']->id,
        'type' => NotificationEventService::TYPE_OVERSPEED_ALERT,
    ]);
    $this->assertDatabaseHas('notification_events', [
        'user_id' => $sameBarangayAdmin->id,
        'type' => NotificationEventService::TYPE_OVERSPEED_ALERT,
    ]);
});

it('dedupes overspeed alerts per overspeed event and user', function () {
    $context = notificationEventTripContext();
    $user = notificationEventUser('admin', $context['barangay']->id, 'overspeed-dedupe-admin@example.test');

    $overspeedEvent = OverspeedEvent::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $context['trip']->id,
        'route_model_id' => $context['route']->id,
        'detected_speed_kmh' => 55,
        'speed_limit_kmh' => 40,
        'latitude' => 14.6000000,
        'longitude' => 121.0000000,
        'detected_at' => now(),
    ]);

    $this->mock(FcmService::class, function ($mock): void {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $service = app(NotificationEventService::class);

    $first = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $user->id,
        type: NotificationEventService::TYPE_OVERSPEED_ALERT,
        title: 'Overspeed Alert',
        body: 'Driver exceeded the speed limit.',
        data: [
            'type' => NotificationEventService::TYPE_OVERSPEED_ALERT,
            'overspeed_event_id' => (string) $overspeedEvent->id,
        ],
        tripId: $context['trip']->id,
    );

    $second = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $user->id,
        type: NotificationEventService::TYPE_OVERSPEED_ALERT,
        title: 'Overspeed Alert',
        body: 'Driver exceeded the speed limit.',
        data: [
            'type' => NotificationEventService::TYPE_OVERSPEED_ALERT,
            'overspeed_event_id' => (string) $overspeedEvent->id,
        ],
        tripId: $context['trip']->id,
    );

    expect($first['status'])->toBe(NotificationEventService::STATUS_SENT)
        ->and($second['status'])->toBe(NotificationEventService::STATUS_SKIPPED)
        ->and($first['event']->dedupe_key)->toBe(
            "overspeed:{$overspeedEvent->id}:user:{$user->id}:type:overspeed_alert"
        )
        ->and(NotificationEvent::where('type', NotificationEventService::TYPE_OVERSPEED_ALERT)->count())->toBe(1);
});

it('dedupes student boarding confirmations per boarding log and user', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'student-boarding-dedupe@example.test');
    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000065',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $boardingLog = BoardingLog::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $student->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $context['trip']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'boarded_at' => now(),
        'boarding_status' => 'boarded',
        'scan_source' => 'manual',
    ]);

    $this->mock(FcmService::class, function ($mock): void {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $service = app(NotificationEventService::class);

    $first = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $studentUser->id,
        type: NotificationEventService::TYPE_STUDENT_BOARDING_CONFIRMATION,
        title: 'Boarding Confirmed',
        body: 'Your boarding has been confirmed.',
        data: [
            'type' => NotificationEventService::TYPE_STUDENT_BOARDING_CONFIRMATION,
            'boarding_log_id' => (string) $boardingLog->id,
        ],
        tripId: $context['trip']->id,
        pickupPointId: $context['pickupPoint']->id,
        studentId: $student->id,
    );

    $second = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $studentUser->id,
        type: NotificationEventService::TYPE_STUDENT_BOARDING_CONFIRMATION,
        title: 'Boarding Confirmed',
        body: 'Your boarding has been confirmed.',
        data: [
            'type' => NotificationEventService::TYPE_STUDENT_BOARDING_CONFIRMATION,
            'boarding_log_id' => (string) $boardingLog->id,
        ],
        tripId: $context['trip']->id,
        pickupPointId: $context['pickupPoint']->id,
        studentId: $student->id,
    );

    expect($first['status'])->toBe(NotificationEventService::STATUS_SENT)
        ->and($second['status'])->toBe(NotificationEventService::STATUS_SKIPPED)
        ->and($first['event']->dedupe_key)->toBe(
            "boarding:{$boardingLog->id}:user:{$studentUser->id}:type:student_boarding_confirmation"
        )
        ->and(NotificationEvent::where('type', NotificationEventService::TYPE_STUDENT_BOARDING_CONFIRMATION)->count())->toBe(1);
});

it('sends student feedback alerts only to active same barangay admins', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'feedback-student@example.test');
    $sameBarangayAdmin = notificationEventUser('admin', $context['barangay']->id, 'feedback-admin@example.test');
    $inactiveAdmin = User::factory()->create([
        'name' => 'Inactive Feedback Admin',
        'email' => 'inactive-feedback-admin@example.test',
        'role' => 'admin',
        'barangay_id' => $context['barangay']->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => false,
    ]);
    $otherBarangay = Barangay::create([
        'name' => 'Other Feedback Barangay',
        'code' => 'OFB',
        'is_active' => true,
    ]);
    $otherBarangayAdmin = notificationEventUser('admin', $otherBarangay->id, 'other-feedback-admin@example.test');
    $superAdmin = notificationEventUser('super_admin', null, 'feedback-superadmin@example.test');
    $driverUser = notificationEventUser('driver', $context['barangay']->id, 'feedback-driver@example.test');
    $parentUser = notificationEventUser('parent', $context['barangay']->id, 'feedback-parent@example.test');

    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000066',
        'full_name' => 'Feedback Student',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $this->mock(FcmService::class, function ($mock) use ($sameBarangayAdmin, $inactiveAdmin, $otherBarangayAdmin, $superAdmin, $driverUser, $parentUser): void {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $sameBarangayAdmin->id
                && $title === 'New Student Feedback'
                && $body === 'Safety Concern: Broken bus seatbelt'
                && $data['type'] === NotificationEventService::TYPE_STUDENT_FEEDBACK_ALERT
                && $data['feedback_id'] !== ''
                && $data['category'] === 'safety_concern'
                && $data['click_action'] === '/admin/student-feedback'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);

        $mock->shouldReceive('sendToUser')
            ->withArgs(fn ($userId) => in_array($userId, [
                $inactiveAdmin->id,
                $otherBarangayAdmin->id,
                $superAdmin->id,
                $driverUser->id,
                $parentUser->id,
                $studentUser->id,
            ], true))
            ->never();
    });

    $this->actingAs($studentUser)
        ->post(route('student.feedback.store'), [
            'category' => 'safety_concern',
            'subject' => 'Broken bus seatbelt',
            'message' => 'The seatbelt in the middle row is not working.',
        ])
        ->assertRedirect(route('student.feedback.index'));

    $feedback = StudentFeedback::where('student_id', $student->id)->firstOrFail();

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $context['barangay']->id,
        'student_id' => $student->id,
        'user_id' => $sameBarangayAdmin->id,
        'type' => NotificationEventService::TYPE_STUDENT_FEEDBACK_ALERT,
        'dedupe_key' => "feedback:{$feedback->id}:user:{$sameBarangayAdmin->id}:type:student_feedback_alert",
    ]);

    foreach ([$inactiveAdmin, $otherBarangayAdmin, $superAdmin, $driverUser, $parentUser, $studentUser] as $excludedUser) {
        $this->assertDatabaseMissing('notification_events', [
            'user_id' => $excludedUser->id,
            'type' => NotificationEventService::TYPE_STUDENT_FEEDBACK_ALERT,
        ]);
    }
});

it('dedupes student feedback alerts per feedback and admin user', function () {
    $context = notificationEventTripContext();
    $admin = notificationEventUser('admin', $context['barangay']->id, 'feedback-dedupe-admin@example.test');
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'feedback-dedupe-student@example.test');
    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000067',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $feedback = StudentFeedback::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $student->id,
        'category' => 'safety_concern',
        'subject' => 'Unsafe stop',
        'message' => 'The pickup point is hard to see at night.',
        'status' => 'submitted',
        'submitted_at' => now(),
    ]);

    $this->mock(FcmService::class, function ($mock): void {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $service = app(NotificationEventService::class);

    $first = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $admin->id,
        type: NotificationEventService::TYPE_STUDENT_FEEDBACK_ALERT,
        title: 'New Student Feedback',
        body: 'Safety Concern: Unsafe stop',
        data: [
            'type' => NotificationEventService::TYPE_STUDENT_FEEDBACK_ALERT,
            'feedback_id' => (string) $feedback->id,
        ],
        studentId: $student->id,
    );

    $second = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $admin->id,
        type: NotificationEventService::TYPE_STUDENT_FEEDBACK_ALERT,
        title: 'New Student Feedback',
        body: 'Safety Concern: Unsafe stop',
        data: [
            'type' => NotificationEventService::TYPE_STUDENT_FEEDBACK_ALERT,
            'feedback_id' => (string) $feedback->id,
        ],
        studentId: $student->id,
    );

    expect($first['status'])->toBe(NotificationEventService::STATUS_SENT)
        ->and($second['status'])->toBe(NotificationEventService::STATUS_SKIPPED)
        ->and($first['event']->dedupe_key)->toBe(
            "feedback:{$feedback->id}:user:{$admin->id}:type:student_feedback_alert"
        )
        ->and(NotificationEvent::where('type', NotificationEventService::TYPE_STUDENT_FEEDBACK_ALERT)->count())->toBe(1);
});

it('notifies the student when an admin updates feedback status', function () {
    $context = notificationEventTripContext();
    $admin = notificationEventUser('admin', $context['barangay']->id, 'feedback-status-admin@example.test');
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'feedback-status-student@example.test');
    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000068',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $feedback = StudentFeedback::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $student->id,
        'category' => 'safety_concern',
        'subject' => 'Loose handrail',
        'message' => 'The handrail near the door is loose.',
        'status' => 'submitted',
        'submitted_at' => now(),
    ]);

    $this->mock(FcmService::class, function ($mock) use ($studentUser): void {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $studentUser->id
                && $title === 'Feedback Status Updated'
                && $body === 'Your feedback "Loose handrail" is now In Progress. Refresh your dashboard to view the update.'
                && $data['type'] === NotificationEventService::TYPE_STUDENT_FEEDBACK_STATUS_UPDATE
                && $data['feedback_id'] !== ''
                && $data['status'] === 'in_progress'
                && $data['updated_at'] !== ''
                && $data['click_action'] === '/student/dashboard'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($admin)
        ->put(route('admin.feedback.updateStatus', $feedback->id), [
            'status' => 'in_progress',
        ])
        ->assertRedirect(route('admin.feedback.index'));

    $feedback->refresh();

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $context['barangay']->id,
        'student_id' => $student->id,
        'user_id' => $studentUser->id,
        'type' => NotificationEventService::TYPE_STUDENT_FEEDBACK_STATUS_UPDATE,
        'dedupe_key' => 'feedback:' . $feedback->id . ':status:in_progress:updated:' . $feedback->updated_at->toISOString() . ':user:' . $studentUser->id . ':type:student_feedback_status_update',
    ]);
});

it('does not notify the student when feedback status is unchanged', function () {
    $context = notificationEventTripContext();
    $admin = notificationEventUser('admin', $context['barangay']->id, 'feedback-unchanged-admin@example.test');
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'feedback-unchanged-student@example.test');
    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000069',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $feedback = StudentFeedback::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $student->id,
        'category' => 'safety_concern',
        'subject' => 'Already reviewed',
        'message' => 'This feedback already has this status.',
        'status' => 'in_progress',
        'submitted_at' => now(),
    ]);

    $this->mock(FcmService::class, function ($mock): void {
        $mock->shouldReceive('sendToUser')->never();
    });

    $this->actingAs($admin)
        ->put(route('admin.feedback.updateStatus', $feedback->id), [
            'status' => 'in_progress',
        ])
        ->assertRedirect(route('admin.feedback.index'));

    $this->assertDatabaseMissing('notification_events', [
        'user_id' => $studentUser->id,
        'type' => NotificationEventService::TYPE_STUDENT_FEEDBACK_STATUS_UPDATE,
    ]);
});

it('sends announcement alerts only to approved same barangay students and parents', function () {
    $context = notificationEventTripContext();
    $admin = notificationEventUser('admin', $context['barangay']->id, 'announcement-admin@example.test');
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'announcement-student@example.test');
    $parentUser = notificationEventUser('parent', $context['barangay']->id, 'announcement-parent@example.test');
    $driverUser = notificationEventUser('driver', $context['barangay']->id, 'announcement-driver@example.test');
    $superAdmin = notificationEventUser('super_admin', null, 'announcement-superadmin@example.test');
    $otherBarangay = Barangay::create([
        'name' => 'Other Announcement Barangay',
        'code' => 'OAB',
        'is_active' => true,
    ]);
    $otherStudentUser = notificationEventUser('student', $otherBarangay->id, 'other-announcement-student@example.test');
    $pendingStudentUser = notificationEventUser('student', $context['barangay']->id, 'pending-announcement-student@example.test');
    $pendingParentUser = notificationEventUser('parent', $context['barangay']->id, 'pending-announcement-parent@example.test');

    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000070',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $parent = notificationEventParent($context['barangay']->id, $parentUser->id, [
        'student_id_number' => $student->student_id_number,
        'status' => 'approved',
        'is_approved' => true,
    ]);

    notificationEventStudent($otherBarangay->id, $otherStudentUser->id, [
        'student_id_number' => '900000071',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    notificationEventStudent($context['barangay']->id, $pendingStudentUser->id, [
        'student_id_number' => '900000072',
        'status' => 'pending',
        'is_approved' => false,
    ]);

    notificationEventParent($context['barangay']->id, $pendingParentUser->id, [
        'student_id_number' => $student->student_id_number,
        'status' => 'pending',
        'is_approved' => false,
    ]);

    $expectedRecipients = collect([$studentUser->id, $parentUser->id]);

    $this->mock(FcmService::class, function ($mock) use ($expectedRecipients, $driverUser, $superAdmin, $otherStudentUser, $pendingStudentUser, $pendingParentUser, $admin): void {
        $mock->shouldReceive('sendToUser')
            ->twice()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $expectedRecipients->contains($userId)
                && $title === 'New Announcement'
                && $body === 'Class schedule reminder. Refresh your dashboard to view it.'
                && $data['type'] === NotificationEventService::TYPE_ANNOUNCEMENT_ALERT
                && $data['announcement_id'] !== ''
                && in_array($data['click_action'], ['/student/dashboard', '/parent/dashboard'], true)
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);

        $mock->shouldReceive('sendToUser')
            ->withArgs(fn ($userId) => in_array($userId, [
                $driverUser->id,
                $superAdmin->id,
                $otherStudentUser->id,
                $pendingStudentUser->id,
                $pendingParentUser->id,
                $admin->id,
            ], true))
            ->never();
    });

    $this->actingAs($admin)
        ->post(route('admin.announcements.store'), [
            'title' => 'Class schedule reminder',
            'message' => 'Please check your pickup time before tomorrow morning.',
        ])
        ->assertRedirect(route('admin.announcements.index'));

    $announcement = Announcement::where('title', 'Class schedule reminder')->firstOrFail();

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $context['barangay']->id,
        'student_id' => $student->id,
        'parent_id' => null,
        'user_id' => $studentUser->id,
        'type' => NotificationEventService::TYPE_ANNOUNCEMENT_ALERT,
        'dedupe_key' => "announcement:{$announcement->id}:user:{$studentUser->id}:type:announcement_alert",
    ]);

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $context['barangay']->id,
        'student_id' => null,
        'parent_id' => $parent->id,
        'user_id' => $parentUser->id,
        'type' => NotificationEventService::TYPE_ANNOUNCEMENT_ALERT,
        'dedupe_key' => "announcement:{$announcement->id}:user:{$parentUser->id}:type:announcement_alert",
    ]);

    foreach ([$driverUser, $superAdmin, $otherStudentUser, $pendingStudentUser, $pendingParentUser, $admin] as $excludedUser) {
        $this->assertDatabaseMissing('notification_events', [
            'user_id' => $excludedUser->id,
            'type' => NotificationEventService::TYPE_ANNOUNCEMENT_ALERT,
        ]);
    }
});

it('dedupes announcement alerts per announcement and user', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'announcement-dedupe-student@example.test');

    $announcement = Announcement::create([
        'barangay_id' => $context['barangay']->id,
        'created_by' => $context['driverUser']->id,
        'title' => 'Dedupe announcement',
        'message' => 'This announcement should send once per user.',
        'is_active' => true,
        'published_at' => now(),
    ]);

    $this->mock(FcmService::class, function ($mock): void {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $service = app(NotificationEventService::class);

    $first = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $studentUser->id,
        type: NotificationEventService::TYPE_ANNOUNCEMENT_ALERT,
        title: 'New Announcement',
        body: 'Dedupe announcement',
        data: [
            'type' => NotificationEventService::TYPE_ANNOUNCEMENT_ALERT,
            'announcement_id' => (string) $announcement->id,
        ],
    );

    $second = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $studentUser->id,
        type: NotificationEventService::TYPE_ANNOUNCEMENT_ALERT,
        title: 'New Announcement',
        body: 'Dedupe announcement',
        data: [
            'type' => NotificationEventService::TYPE_ANNOUNCEMENT_ALERT,
            'announcement_id' => (string) $announcement->id,
        ],
    );

    expect($first['status'])->toBe(NotificationEventService::STATUS_SENT)
        ->and($second['status'])->toBe(NotificationEventService::STATUS_SKIPPED)
        ->and($first['event']->dedupe_key)->toBe(
            "announcement:{$announcement->id}:user:{$studentUser->id}:type:announcement_alert"
        )
        ->and(NotificationEvent::where('type', NotificationEventService::TYPE_ANNOUNCEMENT_ALERT)->count())->toBe(1);
});

it('sends bus status alerts to approved same barangay students and linked parents only', function () {
    $context = notificationEventTripContext();
    $admin = notificationEventUser('admin', $context['barangay']->id, 'bus-status-admin@example.test');
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'bus-status-student@example.test');
    $parentUser = notificationEventUser('parent', $context['barangay']->id, 'bus-status-parent@example.test');
    $unlinkedParentUser = notificationEventUser('parent', $context['barangay']->id, 'bus-status-unlinked-parent@example.test');

    $otherBarangay = Barangay::create([
        'name' => 'Other Bus Status Barangay',
        'code' => 'OBS',
        'is_active' => true,
    ]);
    $otherStudentUser = notificationEventUser('student', $otherBarangay->id, 'bus-status-other-student@example.test');

    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => 'BUSSTATUS001',
    ]);
    $parent = notificationEventParent($context['barangay']->id, $parentUser->id, [
        'student_id_number' => $student->student_id_number,
    ]);
    notificationEventParent($context['barangay']->id, $unlinkedParentUser->id, [
        'student_id_number' => 'UNLINKED001',
    ]);
    notificationEventStudent($otherBarangay->id, $otherStudentUser->id, [
        'student_id_number' => 'OTHERBUS001',
    ]);

    $expectedRecipients = collect([$studentUser->id, $parentUser->id]);

    $this->mock(FcmService::class, function ($mock) use ($expectedRecipients, $unlinkedParentUser, $otherStudentUser): void {
        $mock->shouldReceive('sendToUser')
            ->twice()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $expectedRecipients->contains($userId)
                && $title === 'Bus Status Update'
                && $body === 'Notification Bus is under maintenance.'
                && $data['type'] === NotificationEventService::TYPE_BUS_STATUS_ALERT
                && $data['bus_status'] === 'maintenance'
                && $data['previous_status'] === 'available'
                && $data['bus_id'] !== ''
                && $data['status_changed_at'] !== ''
                && in_array($data['click_action'], ['/student/dashboard', '/parent/dashboard'], true)
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);

        $mock->shouldReceive('sendToUser')
            ->withArgs(fn ($userId) => in_array($userId, [$unlinkedParentUser->id, $otherStudentUser->id], true))
            ->never();
    });

    $this->actingAs($admin)
        ->put(route('admin.buses.update', $context['bus']), [
            'bus_name' => $context['bus']->bus_name,
            'plate_number' => $context['bus']->plate_number,
            'route_id' => $context['route']->id,
            'status' => 'maintenance',
            'capacity' => $context['bus']->capacity,
            'notes' => $context['bus']->notes,
        ])
        ->assertRedirect(route('admin.buses.index'));

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $context['barangay']->id,
        'student_id' => $student->id,
        'parent_id' => null,
        'user_id' => $studentUser->id,
        'type' => NotificationEventService::TYPE_BUS_STATUS_ALERT,
        'title' => 'Bus Status Update',
        'body' => 'Notification Bus is under maintenance.',
    ]);

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $context['barangay']->id,
        'student_id' => null,
        'parent_id' => $parent->id,
        'user_id' => $parentUser->id,
        'type' => NotificationEventService::TYPE_BUS_STATUS_ALERT,
        'title' => 'Bus Status Update',
        'body' => 'Notification Bus is under maintenance.',
    ]);

    foreach ([$unlinkedParentUser, $otherStudentUser] as $excludedUser) {
        $this->assertDatabaseMissing('notification_events', [
            'user_id' => $excludedUser->id,
            'type' => NotificationEventService::TYPE_BUS_STATUS_ALERT,
        ]);
    }
});

it('does not send bus status alerts when the bus status is unchanged', function () {
    $context = notificationEventTripContext();
    $admin = notificationEventUser('admin', $context['barangay']->id, 'bus-status-no-change-admin@example.test');
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'bus-status-no-change-student@example.test');

    notificationEventStudent($context['barangay']->id, $studentUser->id);

    $this->mock(FcmService::class, function ($mock): void {
        $mock->shouldReceive('sendToUser')->never();
    });

    $this->actingAs($admin)
        ->put(route('admin.buses.update', $context['bus']), [
            'bus_name' => 'Notification Bus Renamed',
            'plate_number' => $context['bus']->plate_number,
            'route_id' => $context['route']->id,
            'status' => 'available',
            'capacity' => $context['bus']->capacity,
            'notes' => 'Status stayed available.',
        ])
        ->assertRedirect(route('admin.buses.index'));

    expect(NotificationEvent::where('type', NotificationEventService::TYPE_BUS_STATUS_ALERT)->count())->toBe(0);
});

it('sends schedule change alerts to approved same barangay students and linked parents only', function () {
    $context = notificationEventTripContext();
    $admin = notificationEventUser('admin', $context['barangay']->id, 'schedule-admin@example.test');
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'schedule-student@example.test');
    $parentUser = notificationEventUser('parent', $context['barangay']->id, 'schedule-parent@example.test');
    $otherBarangay = Barangay::create([
        'name' => 'Other Schedule Barangay',
        'code' => 'OSB',
        'is_active' => true,
    ]);
    $otherStudentUser = notificationEventUser('student', $otherBarangay->id, 'schedule-other-student@example.test');
    $driverUser = notificationEventUser('driver', $context['barangay']->id, 'schedule-driver@example.test');
    $superAdmin = notificationEventUser('super_admin', null, 'schedule-super-admin@example.test');
    $pendingStudentUser = notificationEventUser('student', $context['barangay']->id, 'schedule-pending-student@example.test');

    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000091',
    ]);
    $parent = notificationEventParent($context['barangay']->id, $parentUser->id, [
        'student_id_number' => $student->student_id_number,
    ]);
    notificationEventStudent($otherBarangay->id, $otherStudentUser->id, [
        'student_id_number' => '900000092',
    ]);
    notificationEventStudent($context['barangay']->id, $pendingStudentUser->id, [
        'student_id_number' => '900000093',
        'status' => 'pending',
        'is_approved' => false,
    ]);

    $expectedRecipients = collect([$studentUser->id, $parentUser->id]);

    $this->mock(FcmService::class, function ($mock) use ($expectedRecipients, $otherStudentUser, $driverUser, $superAdmin, $pendingStudentUser, $admin): void {
        $mock->shouldReceive('sendToUser')
            ->twice()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $expectedRecipients->contains($userId)
                && $title === 'Schedule Update'
                && $body === 'The Morning Trip schedule is now available. Refresh your dashboard to see the latest schedule.'
                && $data['type'] === NotificationEventService::TYPE_SCHEDULE_CHANGE_ALERT
                && $data['schedule_id'] !== ''
                && $data['action'] === 'created'
                && $data['changed_at'] !== ''
                && in_array($data['click_action'], ['/student/dashboard', '/parent/dashboard'], true)
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);

        $mock->shouldReceive('sendToUser')
            ->withArgs(fn ($userId) => in_array($userId, [
                $otherStudentUser->id,
                $driverUser->id,
                $superAdmin->id,
                $pendingStudentUser->id,
                $admin->id,
            ], true))
            ->never();
    });

    $this->actingAs($admin)
        ->post(route('admin.schedules.store'), [
            'route_model_id' => $context['route']->id,
            'schedule_name' => 'Morning Schedule',
            'trip_direction' => 'outbound',
            'monday' => '1',
            'departure_time' => '07:00',
            'arrival_time' => '08:00',
            'notes' => 'Initial schedule.',
        ])
        ->assertRedirect(route('admin.schedules.index'));

    $schedule = Schedule::where('schedule_name', 'Morning Schedule')->firstOrFail();

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $context['barangay']->id,
        'student_id' => $student->id,
        'parent_id' => null,
        'user_id' => $studentUser->id,
        'type' => NotificationEventService::TYPE_SCHEDULE_CHANGE_ALERT,
    ]);

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $context['barangay']->id,
        'student_id' => null,
        'parent_id' => $parent->id,
        'user_id' => $parentUser->id,
        'type' => NotificationEventService::TYPE_SCHEDULE_CHANGE_ALERT,
    ]);

    foreach ([$otherStudentUser, $driverUser, $superAdmin, $pendingStudentUser, $admin] as $excludedUser) {
        $this->assertDatabaseMissing('notification_events', [
            'user_id' => $excludedUser->id,
            'type' => NotificationEventService::TYPE_SCHEDULE_CHANGE_ALERT,
        ]);
    }

    expect(NotificationEvent::where('type', NotificationEventService::TYPE_SCHEDULE_CHANGE_ALERT)
        ->where('dedupe_key', 'like', "schedule:{$schedule->id}:action:created:%")
        ->count())->toBe(2);
});

it('sends schedule update alerts only for meaningful schedule changes', function () {
    $context = notificationEventTripContext();
    $admin = notificationEventUser('admin', $context['barangay']->id, 'schedule-update-admin@example.test');
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'schedule-update-student@example.test');
    $parentUser = notificationEventUser('parent', $context['barangay']->id, 'schedule-update-parent@example.test');
    $student = notificationEventStudent($context['barangay']->id, $studentUser->id, [
        'student_id_number' => '900000094',
    ]);
    notificationEventParent($context['barangay']->id, $parentUser->id, [
        'student_id_number' => $student->student_id_number,
    ]);

    $schedule = Schedule::create([
        'barangay_id' => $context['barangay']->id,
        'route_model_id' => $context['route']->id,
        'schedule_name' => 'Original Schedule',
        'trip_direction' => 'outbound',
        'monday' => true,
        'tuesday' => false,
        'wednesday' => false,
        'thursday' => false,
        'friday' => false,
        'saturday' => false,
        'sunday' => false,
        'departure_time' => '07:00',
        'arrival_time' => '08:00',
        'notes' => 'Original notes.',
    ]);

    $this->mock(FcmService::class, function ($mock): void {
        $mock->shouldReceive('sendToUser')
            ->twice()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $title === 'Schedule Update'
                && $body === 'The Morning Trip schedule has changed. Refresh your dashboard to see the latest schedule.'
                && $data['type'] === NotificationEventService::TYPE_SCHEDULE_CHANGE_ALERT
                && $data['action'] === 'updated'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->actingAs($admin)
        ->put(route('admin.schedules.update', $schedule), [
            'route_model_id' => $context['route']->id,
            'schedule_name' => 'Updated Schedule',
            'trip_direction' => 'outbound',
            'monday' => '1',
            'departure_time' => '07:30',
            'arrival_time' => '08:30',
            'notes' => 'Original notes.',
        ])
        ->assertRedirect(route('admin.schedules.index'));

    expect(NotificationEvent::where('type', NotificationEventService::TYPE_SCHEDULE_CHANGE_ALERT)
        ->where('dedupe_key', 'like', "schedule:{$schedule->id}:action:updated:%")
        ->count())->toBe(2);
});

it('does not send schedule alerts for note only updates or force deletes', function () {
    $context = notificationEventTripContext();
    $admin = notificationEventUser('admin', $context['barangay']->id, 'schedule-quiet-admin@example.test');
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'schedule-quiet-student@example.test');
    notificationEventStudent($context['barangay']->id, $studentUser->id);

    $schedule = Schedule::create([
        'barangay_id' => $context['barangay']->id,
        'route_model_id' => $context['route']->id,
        'schedule_name' => 'Quiet Schedule',
        'trip_direction' => 'outbound',
        'monday' => true,
        'tuesday' => false,
        'wednesday' => false,
        'thursday' => false,
        'friday' => false,
        'saturday' => false,
        'sunday' => false,
        'departure_time' => '07:00',
        'arrival_time' => '08:00',
        'notes' => 'Original notes.',
    ]);

    $this->mock(FcmService::class, function ($mock): void {
        $mock->shouldReceive('sendToUser')->never();
    });

    $this->actingAs($admin)
        ->put(route('admin.schedules.update', $schedule), [
            'route_model_id' => $context['route']->id,
            'schedule_name' => 'Quiet Schedule',
            'trip_direction' => 'outbound',
            'monday' => '1',
            'departure_time' => '07:00',
            'arrival_time' => '08:00',
            'notes' => 'Changed notes only.',
        ])
        ->assertRedirect(route('admin.schedules.index'));

    $schedule->delete();

    $this->actingAs($admin)
        ->delete(route('admin.schedules.forceDelete', $schedule->id))
        ->assertRedirect(route('admin.schedules.index'));

    expect(NotificationEvent::where('type', NotificationEventService::TYPE_SCHEDULE_CHANGE_ALERT)->count())->toBe(0);
});

it('dedupes schedule change alerts per schedule action timestamp and user', function () {
    $context = notificationEventTripContext();
    $studentUser = notificationEventUser('student', $context['barangay']->id, 'schedule-dedupe-student@example.test');
    $schedule = Schedule::create([
        'barangay_id' => $context['barangay']->id,
        'route_model_id' => $context['route']->id,
        'schedule_name' => 'Dedupe Schedule',
        'trip_direction' => 'outbound',
        'monday' => true,
        'departure_time' => '07:00',
        'arrival_time' => '08:00',
    ]);
    $changedAt = now()->toISOString();

    $this->mock(FcmService::class, function ($mock): void {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $service = app(NotificationEventService::class);

    $first = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $studentUser->id,
        type: NotificationEventService::TYPE_SCHEDULE_CHANGE_ALERT,
        title: 'Schedule Update',
        body: 'Schedule changed.',
        data: [
            'type' => NotificationEventService::TYPE_SCHEDULE_CHANGE_ALERT,
            'schedule_id' => (string) $schedule->id,
            'action' => 'updated',
            'changed_at' => $changedAt,
        ],
    );

    $second = $service->sendOnce(
        barangayId: $context['barangay']->id,
        userId: $studentUser->id,
        type: NotificationEventService::TYPE_SCHEDULE_CHANGE_ALERT,
        title: 'Schedule Update',
        body: 'Schedule changed.',
        data: [
            'type' => NotificationEventService::TYPE_SCHEDULE_CHANGE_ALERT,
            'schedule_id' => (string) $schedule->id,
            'action' => 'updated',
            'changed_at' => $changedAt,
        ],
    );

    expect($first['status'])->toBe(NotificationEventService::STATUS_SENT)
        ->and($second['status'])->toBe(NotificationEventService::STATUS_SKIPPED)
        ->and($first['event']->dedupe_key)->toBe(
            "schedule:{$schedule->id}:action:updated:changed:{$changedAt}:user:{$studentUser->id}:type:schedule_change_alert"
        )
        ->and(NotificationEvent::where('type', NotificationEventService::TYPE_SCHEDULE_CHANGE_ALERT)->count())->toBe(1);
});

function notificationEventTripContext(): array
{
    $barangay = Barangay::create([
        'name' => 'Notification Barangay ' . fake()->unique()->numberBetween(10000, 99999),
        'code' => 'NE' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);

    $route = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => 'Notification Route',
        'route_description' => 'Route for notification regression tests',
    ]);

    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Notification Bus',
        'plate_number' => 'NE-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
        'capacity' => 30,
    ]);

    $driverUser = notificationEventUser('driver', $barangay->id, 'driver-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test');

    $driver = Driver::create([
        'user_id' => $driverUser->id,
        'barangay_id' => $barangay->id,
        'bus_id' => $bus->id,
        'full_name' => 'Notification Driver',
        'email' => 'driver-model-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09170000000',
        'license_number' => 'NE-DL-' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);

    $trip = Trip::create([
        'barangay_id' => $barangay->id,
        'driver_id' => $driver->id,
        'bus_id' => $bus->id,
        'route_model_id' => $route->id,
        'trip_status' => 'active',
        'started_at' => now(),
    ]);

    $pickupPoint = PickupPoint::create([
        'barangay_id' => $barangay->id,
        'route_model_id' => $route->id,
        'pickup_point_name' => 'Notification Pickup Point',
        'pickup_point_description' => 'Pickup point for notification regression tests',
        'latitude' => 14.6000000,
        'longitude' => 121.0000000,
        'radius_meters' => 100,
    ]);

    return compact('barangay', 'route', 'bus', 'driverUser', 'driver', 'trip', 'pickupPoint');
}

function notificationEventPickupPoint(array $context, array $overrides = []): PickupPoint
{
    return PickupPoint::create(array_merge([
        'barangay_id' => $context['barangay']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_name' => 'Additional Notification Pickup Point',
        'pickup_point_description' => 'Additional pickup point for notification regression tests',
        'latitude' => 14.6000000,
        'longitude' => 121.0000000,
        'radius_meters' => 100,
    ], $overrides));
}

function notificationEventUser(string $role, ?int $barangayId, string $email): User
{
    return User::factory()->create([
        'name' => ucwords(str_replace(['-', '@example.test'], [' ', ''], $email)),
        'email' => $email,
        'role' => $role,
        'barangay_id' => $barangayId,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
}

function notificationEventStudent(int $barangayId, ?int $userId = null, array $overrides = []): Student
{
    return Student::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'student_id_number' => '9' . fake()->unique()->numerify('########'),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Notification Student',
        'email' => 'notification-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171234567',
        'status' => 'approved',
        'is_approved' => true,
    ], $overrides));
}

function notificationEventParent(int $barangayId, ?int $userId = null, array $overrides = []): ParentModel
{
    return ParentModel::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'full_name' => 'Notification Parent',
        'email' => 'notification-parent-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09179876543',
        'student_id_number' => '9' . fake()->unique()->numerify('########'),
        'relationship' => 'Guardian',
        'status' => 'approved',
        'is_approved' => true,
    ], $overrides));
}

function notificationEventWaitingState(array $context, Student $student, array $overrides = []): StudentWaitingState
{
    return StudentWaitingState::create(array_merge([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $student->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'action_type' => 'wait_request',
        'driver_response' => null,
        'requested_at' => now(),
        'driver_responded_at' => null,
        'completed_at' => null,
        'is_active' => true,
    ], $overrides));
}
