<?php

use App\Models\Barangay;
use App\Models\ContactRequest;
use App\Models\NotificationEvent;
use App\Models\NotificationEventDismissal;
use App\Models\User;

it('redirects guests away from the web notification inbox', function () {
    $this->get(route('notifications.index'))
        ->assertRedirect(route('login'));
});

it('shows browser notification readiness and state-aware registration controls with inbox fallback', function () {
    $context = notificationInboxContext();

    $this->actingAs($context['user'])
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Browser notification readiness')
        ->assertSee('Checking Device...')
        ->assertSee('✓ Device Registered', false)
        ->assertSee('Retry Device Registration', false)
        ->assertSee('Notification Inbox remains available as the permanent fallback')
        ->assertSee('app-notification-readiness-changed', false);
});

it('shows only the authenticated users own notifications', function () {
    $context = notificationInboxContext();
    $otherContext = notificationInboxContext();

    $older = notificationInboxEvent($context['barangay']->id, $context['user']->id, [
        'type' => 'announcement_alert',
        'title' => 'Own Older Notification',
        'body' => 'This belongs to the signed in user.',
        'created_at' => now()->subMinutes(5),
        'updated_at' => now()->subMinutes(5),
    ]);

    $newer = notificationInboxEvent($context['barangay']->id, $context['user']->id, [
        'type' => 'student_feedback_status_update',
        'title' => 'Own Newer Notification',
        'body' => 'This newer notification should appear first.',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    notificationInboxEvent($otherContext['barangay']->id, $otherContext['user']->id, [
        'title' => 'Other User Notification',
        'body' => 'This should never appear.',
    ]);

    $response = $this->actingAs($context['user'])
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Own Older Notification')
        ->assertSee('Own Newer Notification')
        ->assertSee('Student Feedback Status Update')
        ->assertDontSee('Other User Notification');

    expect(strpos($response->getContent(), 'Own Newer Notification'))
        ->toBeLessThan(strpos($response->getContent(), 'Own Older Notification'));

    expect($older->user_id)->toBe($context['user']->id)
        ->and($newer->user_id)->toBe($context['user']->id);
});

it('does not show another users notification to an authenticated user', function () {
    $context = notificationInboxContext();
    $otherContext = notificationInboxContext();

    notificationInboxEvent($otherContext['barangay']->id, $otherContext['user']->id, [
        'title' => 'Private Other Notification',
        'body' => 'This belongs to someone else.',
    ]);

    $this->actingAs($context['user'])
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('No notifications yet.')
        ->assertDontSee('Private Other Notification');
});

it('lets a user dismiss their own notification without deleting the notification event', function () {
    $context = notificationInboxContext();
    $notification = notificationInboxEvent($context['barangay']->id, $context['user']->id, [
        'title' => 'Dismiss Me',
    ]);

    $this->actingAs($context['user'])
        ->post(route('notifications.dismiss', $notification))
        ->assertRedirect(route('notifications.index'))
        ->assertSessionHas('success', 'Notification removed from your inbox.');

    $this->assertDatabaseHas('notification_event_dismissals', [
        'user_id' => $context['user']->id,
        'notification_event_id' => $notification->id,
    ]);

    $this->assertDatabaseHas('notification_events', [
        'id' => $notification->id,
        'title' => 'Dismiss Me',
    ]);
});

it('hides dismissed notifications from the web inbox', function () {
    $context = notificationInboxContext();

    $hidden = notificationInboxEvent($context['barangay']->id, $context['user']->id, [
        'title' => 'Hidden Web Notification',
    ]);
    notificationInboxEvent($context['barangay']->id, $context['user']->id, [
        'title' => 'Visible Web Notification',
    ]);

    NotificationEventDismissal::create([
        'user_id' => $context['user']->id,
        'notification_event_id' => $hidden->id,
        'dismissed_at' => now(),
    ]);

    $this->actingAs($context['user'])
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Visible Web Notification')
        ->assertDontSee('Hidden Web Notification');

    $this->assertDatabaseHas('notification_events', [
        'id' => $hidden->id,
    ]);
});

it('prevents a user from dismissing another users notification', function () {
    $context = notificationInboxContext();
    $otherContext = notificationInboxContext();
    $notification = notificationInboxEvent($otherContext['barangay']->id, $otherContext['user']->id, [
        'title' => 'Other User Dismiss Target',
    ]);

    $this->actingAs($context['user'])
        ->post(route('notifications.dismiss', $notification))
        ->assertForbidden();

    $this->assertDatabaseMissing('notification_event_dismissals', [
        'user_id' => $context['user']->id,
        'notification_event_id' => $notification->id,
    ]);

    $this->assertDatabaseHas('notification_events', [
        'id' => $notification->id,
        'title' => 'Other User Dismiss Target',
    ]);
});

it('does not touch contact requests when notification inbox items are dismissed', function () {
    $context = notificationInboxContext(['role' => 'super_admin']);
    $notification = notificationInboxEvent(null, $context['user']->id, [
        'title' => 'Future Contact Alert',
        'type' => 'contact_request_alert',
        'data' => [
            'type' => 'contact_request_alert',
            'contact_request_id' => 'pending',
            'click_action' => '/superadmin/contact-requests',
        ],
    ]);
    $contactRequest = ContactRequest::create([
        'barangay_office_name' => 'Sample Office',
        'contact_person' => 'Inbox Contact',
        'email' => 'inbox-contact@example.test',
        'phone' => null,
        'message' => 'Please contact us.',
        'status' => 'unread',
    ]);

    $this->actingAs($context['user'])
        ->post(route('notifications.dismiss', $notification))
        ->assertRedirect(route('notifications.index'));

    $this->assertDatabaseHas('contact_requests', [
        'id' => $contactRequest->id,
        'status' => 'unread',
    ]);

    $this->assertDatabaseHas('notification_events', [
        'id' => $notification->id,
        'barangay_id' => null,
        'type' => 'contact_request_alert',
    ]);
});

function notificationInboxContext(array $overrides = []): array
{
    $barangay = Barangay::create([
        'name' => 'Web Notification Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'WNI' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);

    $user = User::factory()->create(array_merge([
        'name' => 'Web Notification User',
        'email' => 'web-notification-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'role' => 'student',
        'barangay_id' => $barangay->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides));

    return compact('barangay', 'user');
}

function notificationInboxEvent(?int $barangayId, int $userId, array $overrides = []): NotificationEvent
{
    return NotificationEvent::create(array_merge([
        'barangay_id' => $barangayId,
        'user_id' => $userId,
        'type' => 'announcement_alert',
        'dedupe_key' => 'web-notification-' . fake()->unique()->uuid(),
        'title' => 'Announcement',
        'body' => 'A new notification is available.',
        'data' => ['type' => 'announcement_alert'],
    ], $overrides));
}
