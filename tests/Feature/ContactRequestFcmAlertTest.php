<?php

use App\Mail\ContactRequestSubmittedMail;
use App\Models\ContactRequest;
use App\Models\NotificationEvent;
use App\Models\NotificationEventDismissal;
use App\Models\User;
use App\Services\FcmService;
use App\Services\NotificationEventService;
use Illuminate\Support\Facades\Mail;

it('hides the public contact request UI and blocks direct submissions when disabled', function () {
    config()->set('features.public_contact_requests', false);

    $this->get('/')
        ->assertOk()
        ->assertDontSee('Contact Us')
        ->assertDontSee('Send Contact Request')
        ->assertDontSee('Want to manage your school transport Company?')
        ->assertDontSee('Contact for barangay access');

    $this->post(route('contact-requests.store'), validContactRequestPayload())
        ->assertNotFound();

    expect(ContactRequest::count())->toBe(0);
});

it('shows the public contact request UI when enabled', function () {
    config()->set('features.public_contact_requests', true);

    $this->get('/')
        ->assertOk()
        ->assertSee('Contact Us')
        ->assertSee('Send Contact Request')
        ->assertSee('Want to manage your school transport Company?')
        ->assertSee('Contact for barangay access');
});

it('saves a valid contact request and preserves the existing email notification', function () {
    Mail::fake();

    $superAdmin = contactRequestUser('super_admin', 'contact-owner@example.test');

    $this->mock(FcmService::class, function ($mock) use ($superAdmin): void {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn (int $userId, string $title, string $body, array $data): bool =>
                $userId === $superAdmin->id
                && $title === 'New Contact Request'
                && $body === 'Maria Santos submitted a contact request. Open or refresh the inbox to view it.'
                && $data['type'] === 'contact_request_alert'
                && $data['click_action'] === '/superadmin/contact-requests'
                && filled($data['contact_request_id'] ?? null)
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->post(route('contact-requests.store'), validContactRequestPayload())
        ->assertRedirect(url('/#contact-us'))
        ->assertSessionHas('contact_success');

    $this->assertDatabaseHas('contact_requests', [
        'contact_person' => 'Maria Santos',
        'status' => 'unread',
    ]);

    $contactRequest = ContactRequest::where('contact_person', 'Maria Santos')->firstOrFail();
    $notificationEvent = NotificationEvent::where('type', NotificationEventService::TYPE_CONTACT_REQUEST_ALERT)->firstOrFail();

    expect($notificationEvent->barangay_id)->toBeNull()
        ->and($notificationEvent->user_id)->toBe($superAdmin->id)
        ->and($notificationEvent->title)->toBe('New Contact Request')
        ->and($notificationEvent->body)->toBe('Maria Santos submitted a contact request. Open or refresh the inbox to view it.')
        ->and($notificationEvent->dedupe_key)->toBe("contact_request:{$contactRequest->id}:user:{$superAdmin->id}:type:contact_request_alert")
        ->and($notificationEvent->data['type'])->toBe('contact_request_alert')
        ->and((int) $notificationEvent->data['contact_request_id'])->toBe($contactRequest->id)
        ->and($notificationEvent->data['click_action'])->toBe('/superadmin/contact-requests');

    Mail::assertSent(ContactRequestSubmittedMail::class, function (ContactRequestSubmittedMail $mail): bool {
        return $mail->contactRequest->contact_person === 'Maria Santos';
    });
});

it('does not save or notify when contact request validation fails', function () {
    Mail::fake();

    $this->mock(FcmService::class, function ($mock): void {
        $mock->shouldReceive('sendToUser')->never();
    });

    $this->from('/#contact-us')
        ->post(route('contact-requests.store'), [
            'barangay_office_name' => 'Incomplete Office',
            'email' => '',
            'phone' => '',
        ])
        ->assertRedirect('/#contact-us')
        ->assertSessionHasErrors(['contact_person', 'message', 'contact_method']);

    expect(ContactRequest::count())->toBe(0);
    expect(NotificationEvent::where('type', NotificationEventService::TYPE_CONTACT_REQUEST_ALERT)->count())->toBe(0);
    Mail::assertNothingSent();
});

it('sends the contact request alert only to active super admin users', function () {
    Mail::fake();

    $activeSuperAdmin = contactRequestUser('super_admin', 'active-owner@example.test');
    $inactiveSuperAdmin = contactRequestUser('super_admin', 'inactive-owner@example.test', ['is_active' => false]);
    $admin = contactRequestUser('admin', 'barangay-admin@example.test');
    $student = contactRequestUser('student', 'student-contact@example.test');

    $this->mock(FcmService::class, function ($mock) use ($activeSuperAdmin, $inactiveSuperAdmin, $admin, $student): void {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn (int $userId, string $title, string $body, array $data): bool =>
                $userId === $activeSuperAdmin->id
                && $userId !== $inactiveSuperAdmin->id
                && $userId !== $admin->id
                && $userId !== $student->id
                && $title === 'New Contact Request'
                && $body === 'Maria Santos submitted a contact request. Open or refresh the inbox to view it.'
                && $data['click_action'] === '/superadmin/contact-requests'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->post(route('contact-requests.store'), validContactRequestPayload())
        ->assertRedirect(url('/#contact-us'));

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => null,
        'user_id' => $activeSuperAdmin->id,
        'type' => NotificationEventService::TYPE_CONTACT_REQUEST_ALERT,
        'title' => 'New Contact Request',
    ]);

    foreach ([$inactiveSuperAdmin, $admin, $student] as $excludedUser) {
        $this->assertDatabaseMissing('notification_events', [
            'user_id' => $excludedUser->id,
            'type' => NotificationEventService::TYPE_CONTACT_REQUEST_ALERT,
        ]);
    }
});

it('does not block contact request submission when fcm sending fails', function () {
    Mail::fake();

    $superAdmin = contactRequestUser('super_admin', 'failing-owner@example.test');

    $this->mock(FcmService::class, function ($mock) use ($superAdmin): void {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn (int $userId): bool => $userId === $superAdmin->id)
            ->andThrow(new RuntimeException('FCM unavailable'));
    });

    $this->post(route('contact-requests.store'), validContactRequestPayload())
        ->assertRedirect(url('/#contact-us'))
        ->assertSessionHas('contact_success');

    $this->assertDatabaseHas('contact_requests', [
        'contact_person' => 'Maria Santos',
        'status' => 'unread',
    ]);

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => null,
        'user_id' => $superAdmin->id,
        'type' => NotificationEventService::TYPE_CONTACT_REQUEST_ALERT,
        'title' => 'New Contact Request',
    ]);

    Mail::assertSent(ContactRequestSubmittedMail::class);
});

it('shows super admin contact request alert in notifications and hides it without touching records', function () {
    Mail::fake();

    $superAdmin = contactRequestUser('super_admin', 'history-owner@example.test');

    $this->mock(FcmService::class, function ($mock) use ($superAdmin): void {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn (int $userId): bool => $userId === $superAdmin->id)
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->post(route('contact-requests.store'), validContactRequestPayload([
        'contact_person' => 'History Sender',
    ]))->assertRedirect(url('/#contact-us'));

    $contactRequest = ContactRequest::where('contact_person', 'History Sender')->firstOrFail();
    $notificationEvent = NotificationEvent::where('type', NotificationEventService::TYPE_CONTACT_REQUEST_ALERT)->firstOrFail();

    $this->actingAs($superAdmin)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('New Contact Request')
        ->assertSee('History Sender submitted a contact request. Open or refresh the inbox to view it.')
        ->assertSee('Contact Request Alert');

    $this->actingAs($superAdmin)
        ->post(route('notifications.dismiss', $notificationEvent))
        ->assertRedirect(route('notifications.index'));

    $this->actingAs($superAdmin)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertDontSee('History Sender submitted a contact request.');

    $this->assertDatabaseHas('notification_events', [
        'id' => $notificationEvent->id,
        'user_id' => $superAdmin->id,
        'type' => NotificationEventService::TYPE_CONTACT_REQUEST_ALERT,
    ]);
    $this->assertDatabaseHas('notification_event_dismissals', [
        'user_id' => $superAdmin->id,
        'notification_event_id' => $notificationEvent->id,
    ]);
    $this->assertDatabaseHas('contact_requests', [
        'id' => $contactRequest->id,
        'status' => 'unread',
    ]);
});

it('does not show super admin contact request alerts to other roles or non-recipient super admins', function () {
    Mail::fake();

    $recipientSuperAdmin = contactRequestUser('super_admin', 'recipient-owner@example.test');

    $this->mock(FcmService::class, function ($mock) use ($recipientSuperAdmin): void {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn (int $userId): bool => $userId === $recipientSuperAdmin->id)
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->post(route('contact-requests.store'), validContactRequestPayload([
        'contact_person' => 'Private Recipient',
    ]))->assertRedirect(url('/#contact-us'));

    $student = contactRequestUser('student', 'contact-student-viewer@example.test');
    $parent = contactRequestUser('parent', 'contact-parent-viewer@example.test');
    $driver = contactRequestUser('driver', 'contact-driver-viewer@example.test');
    $admin = contactRequestUser('admin', 'contact-admin-viewer@example.test');
    $laterSuperAdmin = contactRequestUser('super_admin', 'later-owner@example.test');

    foreach ([$student, $parent, $driver, $admin, $laterSuperAdmin] as $viewer) {
        $this->actingAs($viewer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('No notifications yet.')
            ->assertDontSee('Private Recipient submitted a contact request.');
    }

    $this->actingAs($recipientSuperAdmin)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Private Recipient submitted a contact request.');
});

it('dedupes contact request notification events per contact request and super admin user', function () {
    Mail::fake();

    $superAdmin = contactRequestUser('super_admin', 'dedupe-owner@example.test');

    $this->mock(FcmService::class, function ($mock) use ($superAdmin): void {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn (int $userId): bool => $userId === $superAdmin->id)
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $contactRequest = ContactRequest::create([
        'barangay_office_name' => 'Sample Office',
        'contact_person' => 'Dedupe Sender',
        'email' => 'dedupe@example.test',
        'phone' => null,
        'message' => 'Please contact us.',
        'status' => 'unread',
    ]);

    $controller = app(\App\Http\Controllers\ContactRequestController::class);
    $method = new ReflectionMethod($controller, 'notifySuperAdmins');
    $method->setAccessible(true);

    $method->invoke($controller, $contactRequest);
    $method->invoke($controller, $contactRequest);

    expect(NotificationEvent::where('type', NotificationEventService::TYPE_CONTACT_REQUEST_ALERT)->count())->toBe(1);
    $this->assertDatabaseHas('notification_events', [
        'dedupe_key' => "contact_request:{$contactRequest->id}:user:{$superAdmin->id}:type:contact_request_alert",
    ]);
});

it('shows only unarchived contact requests in the normal inbox', function () {
    Mail::fake();

    $superAdmin = contactRequestUser('super_admin', 'active-inbox-owner@example.test');
    $active = contactRequestRecord(['contact_person' => 'Active Request']);
    $archived = contactRequestRecord([
        'contact_person' => 'Archived Request',
        'archived_at' => now(),
    ]);

    $this->actingAs($superAdmin)
        ->get(route('superadmin.contact-requests.index'))
        ->assertOk()
        ->assertSee('Active Request')
        ->assertSee('action="'.route('superadmin.contact-requests.archive', $active).'"', false)
        ->assertSee('Archive Contact Request?')
        ->assertSee('move to Archived Contact Requests and may be restored later')
        ->assertSee('data-confirm-label="Archive Request"', false)
        ->assertDontSee('onsubmit="return confirm(', false)
        ->assertDontSee('Archived Request');

    expect($active->archived_at)->toBeNull()
        ->and($archived->archived_at)->not->toBeNull();
});

it('shows only archived contact requests in the archived page', function () {
    Mail::fake();

    $superAdmin = contactRequestUser('super_admin', 'archived-page-owner@example.test');
    contactRequestRecord(['contact_person' => 'Active Page Request']);
    contactRequestRecord([
        'contact_person' => 'Archived Page Request',
        'archived_at' => now(),
    ]);

    $this->actingAs($superAdmin)
        ->get(route('superadmin.contact-requests.archived'))
        ->assertOk()
        ->assertSee('Archived Page Request')
        ->assertSee('Delete Permanently')
        ->assertSee('Permanently delete Contact Request?')
        ->assertSee('This permanently deletes the archived Contact Request. This action cannot be undone.')
        ->assertSee('data-confirm-label="Delete Permanently"', false)
        ->assertDontSee('onsubmit="return confirm(', false)
        ->assertDontSee('Active Page Request');
});

it('archives a contact request and hides it from the normal inbox without deleting notification events', function () {
    Mail::fake();

    $superAdmin = contactRequestUser('super_admin', 'archive-owner@example.test');
    $contactRequest = contactRequestRecord(['contact_person' => 'Archive Target']);
    $notificationEvent = contactRequestNotificationEvent($contactRequest, $superAdmin);

    $this->actingAs($superAdmin)
        ->patch(route('superadmin.contact-requests.archive', $contactRequest))
        ->assertRedirect(route('superadmin.contact-requests.index'))
        ->assertSessionHas('success', 'Contact request archived.');

    $contactRequest->refresh();
    expect($contactRequest->archived_at)->not->toBeNull();

    $this->actingAs($superAdmin)
        ->get(route('superadmin.contact-requests.index'))
        ->assertOk()
        ->assertDontSee('Archive Target');

    $this->assertDatabaseHas('notification_events', [
        'id' => $notificationEvent->id,
        'type' => NotificationEventService::TYPE_CONTACT_REQUEST_ALERT,
    ]);
});

it('restores an archived contact request and keeps notification events untouched', function () {
    Mail::fake();

    $superAdmin = contactRequestUser('super_admin', 'restore-owner@example.test');
    $contactRequest = contactRequestRecord([
        'contact_person' => 'Restore Target',
        'archived_at' => now(),
    ]);
    $notificationEvent = contactRequestNotificationEvent($contactRequest, $superAdmin);

    $this->actingAs($superAdmin)
        ->patch(route('superadmin.contact-requests.restore', $contactRequest))
        ->assertRedirect(route('superadmin.contact-requests.archived'))
        ->assertSessionHas('success', 'Contact request restored.');

    $contactRequest->refresh();
    expect($contactRequest->archived_at)->toBeNull();

    $this->actingAs($superAdmin)
        ->get(route('superadmin.contact-requests.index'))
        ->assertOk()
        ->assertSee('Restore Target');

    $this->assertDatabaseHas('notification_events', [
        'id' => $notificationEvent->id,
        'type' => NotificationEventService::TYPE_CONTACT_REQUEST_ALERT,
    ]);
});

it('permanently deletes archived contact requests only and leaves notification events untouched', function () {
    Mail::fake();

    $superAdmin = contactRequestUser('super_admin', 'delete-owner@example.test');
    $contactRequest = contactRequestRecord([
        'contact_person' => 'Delete Target',
        'archived_at' => now(),
    ]);
    $notificationEvent = contactRequestNotificationEvent($contactRequest, $superAdmin);

    $this->actingAs($superAdmin)
        ->delete(route('superadmin.contact-requests.destroy', $contactRequest))
        ->assertRedirect(route('superadmin.contact-requests.archived'))
        ->assertSessionHas('success', 'Archived contact request permanently deleted.');

    $this->assertDatabaseMissing('contact_requests', [
        'id' => $contactRequest->id,
    ]);
    $this->assertDatabaseHas('notification_events', [
        'id' => $notificationEvent->id,
        'type' => NotificationEventService::TYPE_CONTACT_REQUEST_ALERT,
    ]);
});

it('blocks permanent delete for unarchived contact requests', function () {
    Mail::fake();

    $superAdmin = contactRequestUser('super_admin', 'delete-block-owner@example.test');
    $contactRequest = contactRequestRecord(['contact_person' => 'Do Not Delete Active']);

    $this->actingAs($superAdmin)
        ->delete(route('superadmin.contact-requests.destroy', $contactRequest))
        ->assertRedirect(route('superadmin.contact-requests.index'))
        ->assertSessionHas('error', 'Archive the contact request before deleting it permanently.');

    $this->assertDatabaseHas('contact_requests', [
        'id' => $contactRequest->id,
        'contact_person' => 'Do Not Delete Active',
        'archived_at' => null,
    ]);
});

it('keeps the super admin contact requests inbox read and unread behavior working', function () {
    Mail::fake();

    $superAdmin = contactRequestUser('super_admin', 'inbox-owner@example.test');

    $this->mock(FcmService::class, function ($mock): void {
        $mock->shouldReceive('sendToUser')
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->post(route('contact-requests.store'), validContactRequestPayload([
        'contact_person' => 'Inbox Sender',
        'message' => 'Please contact our office about onboarding.',
    ]));

    $contactRequest = ContactRequest::where('contact_person', 'Inbox Sender')->firstOrFail();

    $this->actingAs($superAdmin)
        ->get(route('superadmin.contact-requests.index'))
        ->assertOk()
        ->assertSee('Inbox Sender')
        ->assertSee('Unread');

    $this->actingAs($superAdmin)
        ->patch(route('superadmin.contact-requests.read', $contactRequest))
        ->assertRedirect(route('superadmin.contact-requests.index'));

    $this->assertDatabaseHas('contact_requests', [
        'id' => $contactRequest->id,
        'status' => 'read',
    ]);
});

it('loads fcm token registration support on super admin standalone pages', function () {
    $superAdmin = contactRequestUser('super_admin', 'standalone-fcm-owner@example.test');

    $this->actingAs($superAdmin)
        ->get(route('superadmin.dashboard'))
        ->assertOk()
        ->assertSee('meta name="csrf-token"', false)
        ->assertSee('/firebase-messaging-sw.js')
        ->assertSee('/fcm/token');

    $this->actingAs($superAdmin)
        ->get(route('superadmin.contact-requests.index'))
        ->assertOk()
        ->assertSee('meta name="csrf-token"', false)
        ->assertSee('/firebase-messaging-sw.js')
        ->assertSee('/fcm/token');
});

it('scopes blue foreground toast styling to super admin contact request alerts', function () {
    $superAdmin = contactRequestUser('super_admin', 'blue-toast-owner@example.test');

    $this->actingAs($superAdmin)
        ->get(route('superadmin.dashboard'))
        ->assertOk()
        ->assertSee("payload.data?.type === 'contact_request_alert'", false)
        ->assertSee("'superadmin-contact-request'", false)
        ->assertSee("toastHeader.style.backgroundColor = '#0d6efd';", false);
});

function validContactRequestPayload(array $overrides = []): array
{
    return array_merge([
        'barangay_office_name' => 'Barangay Sample Office',
        'contact_person' => 'Maria Santos',
        'email' => 'maria@example.test',
        'phone' => '',
        'message' => 'We would like to request access to the school service monitoring system.',
    ], $overrides);
}

function contactRequestUser(string $role, string $email, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'name' => ucfirst(str_replace('_', ' ', $role)) . ' User',
        'email' => $email,
        'role' => $role,
        'barangay_id' => null,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides));
}

function contactRequestRecord(array $overrides = []): ContactRequest
{
    return ContactRequest::create(array_merge([
        'barangay_office_name' => 'Sample Office',
        'contact_person' => 'Sample Contact',
        'email' => 'sample-contact@example.test',
        'phone' => null,
        'message' => 'Please contact us about onboarding.',
        'status' => 'unread',
        'archived_at' => null,
    ], $overrides));
}

function contactRequestNotificationEvent(ContactRequest $contactRequest, User $superAdmin): NotificationEvent
{
    return NotificationEvent::create([
        'barangay_id' => null,
        'user_id' => $superAdmin->id,
        'type' => NotificationEventService::TYPE_CONTACT_REQUEST_ALERT,
        'dedupe_key' => "contact_request:{$contactRequest->id}:user:{$superAdmin->id}:type:contact_request_alert",
        'title' => 'New Contact Request',
        'body' => "{$contactRequest->contact_person} submitted a contact request. Open or refresh the inbox to view it.",
        'data' => [
            'type' => NotificationEventService::TYPE_CONTACT_REQUEST_ALERT,
            'contact_request_id' => (string) $contactRequest->id,
            'click_action' => '/superadmin/contact-requests',
        ],
    ]);
}
