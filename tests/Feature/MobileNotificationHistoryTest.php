<?php

use App\Models\Barangay;
use App\Models\NotificationEvent;
use App\Models\User;
use App\Services\NotificationEventService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('requires a bearer token for mobile notification history', function () {
    $this->getJson('/api/mobile/notifications')
        ->assertUnauthorized();
});

it('returns an empty mobile notification list cleanly', function () {
    $context = mobileNotificationContext();
    $token = $context['user']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/notifications')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.notifications', []);
});

it('only returns notifications for the authenticated mobile user', function () {
    $context = mobileNotificationContext();
    $otherContext = mobileNotificationContext();
    $token = $context['user']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $ownOlder = mobileNotificationEvent($context['barangay']->id, $context['user']->id, [
        'type' => 'announcement_alert',
        'title' => 'New Announcement',
        'body' => 'Classes are suspended today.',
        'created_at' => now()->subMinutes(2),
        'updated_at' => now()->subMinutes(2),
    ]);

    $ownNewer = mobileNotificationEvent($context['barangay']->id, $context['user']->id, [
        'type' => 'student_feedback_status_update',
        'title' => 'Feedback Status Updated',
        'body' => 'Your feedback is now resolved.',
        'data' => ['status' => 'resolved'],
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    mobileNotificationEvent($otherContext['barangay']->id, $otherContext['user']->id, [
        'type' => 'bus_delayed',
        'title' => 'Other User Notification',
        'body' => 'This should not leak.',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->withToken($token)
        ->getJson('/api/mobile/notifications')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.notifications.0.id', $ownNewer->id)
        ->assertJsonPath('data.notifications.0.type_label', 'Student Feedback Status Update')
        ->assertJsonPath('data.notifications.0.data.status', 'resolved')
        ->assertJsonPath('data.notifications.1.id', $ownOlder->id)
        ->assertJsonMissing(['title' => 'Other User Notification']);
});

it('shows bus arrived pickup notification details in the student mobile inbox', function () {
    $studentContext = mobileNotificationContext([
        'role' => 'student',
        'email' => 'mobile-pickup-student@example.test',
    ]);

    $studentToken = $studentContext['user']
        ->createToken('student-phone', ['mobile:student'])
        ->plainTextToken;

    $studentNotification = mobileNotificationEvent(
        $studentContext['barangay']->id,
        $studentContext['user']->id,
        [
            'type' => NotificationEventService::TYPE_BUS_ARRIVED_PICKUP,
            'title' => 'Bus has arrived',
            'body' => 'Your school service has arrived at your pickup point.',
            'data' => [
                'type' => NotificationEventService::TYPE_BUS_ARRIVED_PICKUP,
                'trip_id' => '11',
                'bus_id' => '22',
                'route_model_id' => '33',
                'pickup_point_id' => '44',
                'click_action' => '/student/dashboard',
            ],
        ]
    );

    $this->withToken($studentToken)
        ->getJson('/api/mobile/notifications')
        ->assertOk()
        ->assertJsonPath('data.notifications.0.id', $studentNotification->id)
        ->assertJsonPath('data.notifications.0.type', NotificationEventService::TYPE_BUS_ARRIVED_PICKUP)
        ->assertJsonPath('data.notifications.0.title', 'Bus has arrived')
        ->assertJsonPath('data.notifications.0.body', 'Your school service has arrived at your pickup point.')
        ->assertJsonPath('data.notifications.0.data.pickup_point_id', '44')
        ->assertJsonPath('data.notifications.0.data.click_action', '/student/dashboard');
});

it('shows bus arrived pickup notification details in the parent mobile inbox', function () {
    $parentContext = mobileNotificationContext([
        'role' => 'parent',
        'email' => 'mobile-pickup-parent@example.test',
    ]);

    $parentToken = $parentContext['user']
        ->createToken('parent-phone', ['mobile:parent'])
        ->plainTextToken;

    $parentNotification = mobileNotificationEvent(
        $parentContext['barangay']->id,
        $parentContext['user']->id,
        [
            'type' => NotificationEventService::TYPE_BUS_ARRIVED_PICKUP,
            'title' => 'Bus has arrived',
            'body' => 'Your school service has arrived at your pickup point.',
            'data' => [
                'type' => NotificationEventService::TYPE_BUS_ARRIVED_PICKUP,
                'trip_id' => '11',
                'bus_id' => '22',
                'route_model_id' => '33',
                'pickup_point_id' => '44',
                'click_action' => '/parent/dashboard',
            ],
        ]
    );

    $this->withToken($parentToken)
        ->getJson('/api/mobile/notifications')
        ->assertOk()
        ->assertJsonPath('data.notifications.0.id', $parentNotification->id)
        ->assertJsonPath('data.notifications.0.type', NotificationEventService::TYPE_BUS_ARRIVED_PICKUP)
        ->assertJsonPath('data.notifications.0.body', 'Your school service has arrived at your pickup point.')
        ->assertJsonPath('data.notifications.0.data.pickup_point_id', '44')
        ->assertJsonPath('data.notifications.0.data.click_action', '/parent/dashboard');
});

it('does not leak bus arrived pickup notifications to another mobile user', function () {
    $studentContext = mobileNotificationContext([
        'role' => 'student',
        'email' => 'mobile-pickup-leak-source@example.test',
    ]);
    $otherContext = mobileNotificationContext([
        'role' => 'student',
        'email' => 'mobile-pickup-other@example.test',
    ]);

    $otherToken = $otherContext['user']
        ->createToken('other-phone', ['mobile:student'])
        ->plainTextToken;

    mobileNotificationEvent(
        $studentContext['barangay']->id,
        $studentContext['user']->id,
        [
            'type' => NotificationEventService::TYPE_BUS_ARRIVED_PICKUP,
            'title' => 'Bus has arrived',
            'body' => 'Your school service has arrived at your pickup point.',
            'data' => [
                'type' => NotificationEventService::TYPE_BUS_ARRIVED_PICKUP,
                'click_action' => '/student/dashboard',
            ],
        ]
    );

    $this->withToken($otherToken)
        ->getJson('/api/mobile/notifications')
        ->assertOk()
        ->assertJsonPath('data.notifications', [])
        ->assertJsonMissing(['type' => NotificationEventService::TYPE_BUS_ARRIVED_PICKUP]);
});

it('does not leak notifications that belong to another mobile user', function () {
    $context = mobileNotificationContext();
    $otherContext = mobileNotificationContext();
    $token = $context['user']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    mobileNotificationEvent($otherContext['barangay']->id, $otherContext['user']->id, [
        'type' => 'bus_on_the_way',
        'title' => 'Bus On The Way',
        'body' => 'Private notification for another user.',
    ]);

    $this->withToken($token)
        ->getJson('/api/mobile/notifications')
        ->assertOk()
        ->assertJsonPath('data.notifications', [])
        ->assertJsonMissing(['body' => 'Private notification for another user.']);
});

it('lets a mobile user dismiss their own notification without deleting the event', function () {
    $context = mobileNotificationContext();
    $token = $context['user']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $notification = mobileNotificationEvent($context['barangay']->id, $context['user']->id, [
        'title' => 'Feedback Status Updated',
        'body' => 'Your feedback is now resolved.',
    ]);

    $this->withToken($token)
        ->postJson("/api/mobile/notifications/{$notification->id}/dismiss")
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Notification removed from your inbox.');

    $this->assertDatabaseHas('notification_event_dismissals', [
        'user_id' => $context['user']->id,
        'notification_event_id' => $notification->id,
    ]);

    $this->assertDatabaseHas('notification_events', [
        'id' => $notification->id,
        'user_id' => $context['user']->id,
        'title' => 'Feedback Status Updated',
    ]);
});

it('prevents a mobile user from dismissing another users notification', function () {
    $context = mobileNotificationContext();
    $otherContext = mobileNotificationContext();
    $token = $context['user']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $notification = mobileNotificationEvent($otherContext['barangay']->id, $otherContext['user']->id, [
        'title' => 'Private Notification',
    ]);

    $this->withToken($token)
        ->postJson("/api/mobile/notifications/{$notification->id}/dismiss")
        ->assertForbidden()
        ->assertJsonPath('message', 'You can only remove your own notifications from your inbox.');

    $this->assertDatabaseMissing('notification_event_dismissals', [
        'user_id' => $context['user']->id,
        'notification_event_id' => $notification->id,
    ]);
});

it('hides dismissed mobile notifications from the inbox', function () {
    $context = mobileNotificationContext();
    $token = $context['user']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $hiddenNotification = mobileNotificationEvent($context['barangay']->id, $context['user']->id, [
        'title' => 'Hidden Notification',
    ]);
    $visibleNotification = mobileNotificationEvent($context['barangay']->id, $context['user']->id, [
        'title' => 'Visible Notification',
    ]);

    $this->withToken($token)
        ->postJson("/api/mobile/notifications/{$hiddenNotification->id}/dismiss")
        ->assertOk();

    $this->withToken($token)
        ->getJson('/api/mobile/notifications')
        ->assertOk()
        ->assertJsonPath('data.notifications.0.id', $visibleNotification->id)
        ->assertJsonMissing(['title' => 'Hidden Notification']);

    $this->assertDatabaseHas('notification_events', [
        'id' => $hiddenNotification->id,
    ]);
});

it('allows repeated mobile notification dismiss safely', function () {
    $context = mobileNotificationContext();
    $token = $context['user']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $notification = mobileNotificationEvent($context['barangay']->id, $context['user']->id);

    $this->withToken($token)
        ->postJson("/api/mobile/notifications/{$notification->id}/dismiss")
        ->assertOk();

    $this->withToken($token)
        ->postJson("/api/mobile/notifications/{$notification->id}/dismiss")
        ->assertOk()
        ->assertJsonPath('message', 'Notification removed from your inbox.');

    expect(
        \App\Models\NotificationEventDismissal::where('user_id', $context['user']->id)
            ->where('notification_event_id', $notification->id)
            ->count()
    )->toBe(1);
});

it('keeps notification event service behavior separate from mobile inbox dismissals', function () {
    $serviceSource = file_get_contents(app_path('Services/NotificationEventService.php'));

    expect($serviceSource)
        ->toContain('NotificationEvent::create')
        ->not->toContain('NotificationEventDismissal')
        ->not->toContain('notification_event_dismissals');

    expect(app(NotificationEventService::class)->approvedTypes())->toContain('announcement_alert');
});

function mobileNotificationContext(array $overrides = []): array
{
    $barangay = Barangay::create([
        'name' => 'Mobile Notification Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MNH' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);

    $user = User::factory()->create(array_merge([
        'name' => 'Mobile Notification User',
        'email' => 'mobile-notification-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'role' => 'student',
        'barangay_id' => $barangay->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides));

    return compact('barangay', 'user');
}

function mobileNotificationEvent(int $barangayId, int $userId, array $overrides = []): NotificationEvent
{
    return NotificationEvent::create(array_merge([
        'barangay_id' => $barangayId,
        'user_id' => $userId,
        'type' => 'announcement_alert',
        'dedupe_key' => 'mobile-notification-' . fake()->unique()->uuid(),
        'title' => 'Announcement',
        'body' => 'A new school service announcement is available.',
        'data' => ['type' => 'announcement_alert'],
    ], $overrides));
}
