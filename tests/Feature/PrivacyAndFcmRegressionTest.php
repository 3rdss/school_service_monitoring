<?php

use App\Models\Barangay;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\FcmToken;
use App\Models\ParentModel;
use App\Models\RouteModel;
use App\Models\Student;
use App\Models\User;
use App\Services\FcmService;
use App\Services\Firebase\FirebaseCustomTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('limits the student school proof guidance to an id or cropped cor section', function () {
    $this->get(route('privacy.agreement'))
        ->assertOk()
        ->assertSee('Student School Proof and Parent Proof Uploads')
        ->assertSee('cropped COR Student General Information/header section')
        ->assertSee('grades, subjects, units, schedules, payment details');
});

it('requires authenticated login before saving an fcm token', function () {
    $this->post(route('fcm.token.store'), [
        'token' => 'guest-token',
        'device_type' => 'web',
    ])->assertRedirect(route('login'));

    expect(FcmToken::query()->count())->toBe(0);
});

it('saves an fcm token only to the authenticated user', function () {
    $barangay = createBarangay('FCM Barangay', 'FCM');
    $currentUser = createUser('student', $barangay->id, 'current-fcm@example.test');
    $otherUser = createUser('parent', $barangay->id, 'other-fcm@example.test');

    $this->actingAs($currentUser)
        ->postJson(route('fcm.token.store'), [
            'token' => 'web-token-owned-by-current-user',
            'device_type' => 'web',
        ])
        ->assertOk()
        ->assertJsonPath('data.user_id', $currentUser->id);

    $this->assertDatabaseHas('fcm_tokens', [
        'token' => 'web-token-owned-by-current-user',
        'user_id' => $currentUser->id,
        'device_type' => 'web',
    ]);

    $this->assertDatabaseMissing('fcm_tokens', [
        'token' => 'web-token-owned-by-current-user',
        'user_id' => $otherUser->id,
    ]);
});

it('prevents pending or rejected student and parent accounts from registering web fcm tokens', function (string $role, string $approvalStatus) {
    $barangay = createBarangay("Web FCM {$role} {$approvalStatus}", strtoupper(substr($role, 0, 1).substr($approvalStatus, 0, 2)).fake()->unique()->numberBetween(10, 99));
    $user = createUser($role, $barangay->id, "web-fcm-{$role}-{$approvalStatus}@example.test");
    $user->update([
        'approval_status' => $approvalStatus,
        'is_approved' => false,
    ]);

    $this->actingAs($user)
        ->postJson(route('fcm.token.store'), [
            'token' => "web-{$role}-{$approvalStatus}-fcm-token",
            'device_type' => 'web',
        ])
        ->assertForbidden()
        ->assertJsonPath('message', 'Approval is required before this device can receive notifications.');

    $this->assertDatabaseMissing('fcm_tokens', [
        'user_id' => $user->id,
        'token' => "web-{$role}-{$approvalStatus}-fcm-token",
    ]);
})->with([
    ['student', 'pending'],
    ['student', 'rejected'],
    ['parent', 'pending'],
    ['parent', 'rejected'],
]);

it('removes only the current browser fcm token on logout', function () {
    $barangay = createBarangay('FCM Logout Barangay', 'FCL');
    $user = createUser('student', $barangay->id, 'logout-fcm@example.test');

    FcmToken::create([
        'user_id' => $user->id,
        'token' => 'other-device-token-kept',
        'device_type' => 'web',
        'last_used_at' => now(),
    ]);

    $this->actingAs($user)
        ->postJson(route('fcm.token.store'), [
            'token' => 'current-browser-token-removed-on-logout',
            'device_type' => 'web',
        ])
        ->assertOk();

    $this->assertDatabaseHas('fcm_tokens', [
        'token' => 'current-browser-token-removed-on-logout',
        'user_id' => $user->id,
    ]);

    $this->post(route('logout'))->assertRedirect('/');

    $this->assertDatabaseMissing('fcm_tokens', [
        'token' => 'current-browser-token-removed-on-logout',
        'user_id' => $user->id,
    ]);

    $this->assertDatabaseHas('fcm_tokens', [
        'token' => 'other-device-token-kept',
        'user_id' => $user->id,
    ]);
});

it('allows the current browser fcm token to be removed directly', function () {
    $barangay = createBarangay('FCM Delete Barangay', 'FCD');
    $user = createUser('driver', $barangay->id, 'delete-fcm@example.test');

    $this->actingAs($user)
        ->postJson(route('fcm.token.store'), [
            'token' => 'direct-delete-token',
            'device_type' => 'web',
        ])
        ->assertOk();

    $this->deleteJson(route('fcm.token.destroy'), [
        'token' => 'direct-delete-token',
    ])->assertOk();

    $this->assertDatabaseMissing('fcm_tokens', [
        'token' => 'direct-delete-token',
        'user_id' => $user->id,
    ]);
});

it('prevents wrong users from accessing private student and parent uploaded documents', function () {
    Storage::fake('local');

    $barangayA = createBarangay('Private Files A', 'PFA');
    $barangayB = createBarangay('Private Files B', 'PFB');

    $studentOwner = createUser('student', $barangayA->id, 'student-owner@example.test');
    $otherStudentUser = createUser('student', $barangayA->id, 'other-student@example.test');
    $otherBarangayAdmin = createUser('admin', $barangayB->id, 'other-admin@example.test');

    $parentOwner = createUser('parent', $barangayA->id, 'parent-owner@example.test');
    $otherParentUser = createUser('parent', $barangayA->id, 'other-parent@example.test');

    Storage::disk('local')->put('student_id_photos/private-student-id.txt', 'student id');
    Storage::disk('local')->put('parent_proof_documents/private-parent-proof.txt', 'parent proof');

    $student = createStudent($barangayA->id, $studentOwner->id, [
        'student_id_number' => 'PRIVATE-STUDENT-ID-001',
        'student_id_photo' => 'student_id_photos/private-student-id.txt',
    ]);

    $parent = createParent($barangayA->id, $parentOwner->id, [
        'student_id_number' => $student->student_id_number,
        'proof_document' => 'parent_proof_documents/private-parent-proof.txt',
    ]);

    $this->actingAs($studentOwner)
        ->get(route('files.student-id', $student))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs($parentOwner)
        ->get(route('files.parent-proof', $parent))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $studentOwner->update(['is_active' => false]);
    $parentOwner->update(['is_active' => false]);

    $this->actingAs($studentOwner)
        ->get(route('files.student-id', $student))
        ->assertForbidden();

    $this->actingAs($parentOwner)
        ->get(route('files.parent-proof', $parent))
        ->assertForbidden();

    $this->actingAs($otherStudentUser)
        ->get(route('files.student-id', $student))
        ->assertForbidden();

    $this->actingAs($otherParentUser)
        ->get(route('files.parent-proof', $parent))
        ->assertForbidden();

    $this->actingAs($otherBarangayAdmin)
        ->get(route('files.student-id', $student))
        ->assertForbidden();

    $this->actingAs($otherBarangayAdmin)
        ->get(route('files.parent-proof', $parent))
        ->assertForbidden();
});

it('keeps barangay admin protected pages and actions isolated to their barangay', function () {
    $barangayA = createBarangay('Barangay Isolation A', 'BIA');
    $barangayB = createBarangay('Barangay Isolation B', 'BIB');

    $adminA = createUser('admin', $barangayA->id, 'admin-a@example.test');

    $studentA = createStudent($barangayA->id, null, [
        'full_name' => 'Visible Same Barangay Student',
        'email' => 'same-student@example.test',
        'student_id_number' => 'SAME-BRGY-STUDENT',
    ]);

    $studentB = createStudent($barangayB->id, null, [
        'full_name' => 'Hidden Other Barangay Student',
        'email' => 'other-student-hidden@example.test',
        'student_id_number' => 'OTHER-BRGY-STUDENT',
    ]);

    $parentA = createParent($barangayA->id, null, [
        'full_name' => 'Visible Same Barangay Parent',
        'email' => 'same-parent@example.test',
        'student_id_number' => $studentA->student_id_number,
    ]);

    $parentB = createParent($barangayB->id, null, [
        'full_name' => 'Hidden Other Barangay Parent',
        'email' => 'other-parent-hidden@example.test',
        'student_id_number' => $studentB->student_id_number,
    ]);

    $this->actingAs($adminA)
        ->get(route('admin.students.index'))
        ->assertOk()
        ->assertSee('Visible Same Barangay Student')
        ->assertDontSee('Hidden Other Barangay Student')
        ->assertDontSee('other-student-hidden@example.test');

    $this->actingAs($adminA)
        ->get(route('admin.parents.index'))
        ->assertOk()
        ->assertSee('Visible Same Barangay Parent')
        ->assertDontSee('Hidden Other Barangay Parent')
        ->assertDontSee('other-parent-hidden@example.test');

    $this->actingAs($adminA)
        ->post(route('admin.students.approve', $studentB))
        ->assertForbidden();

    $this->actingAs($adminA)
        ->post(route('admin.parents.approve', $parentB))
        ->assertForbidden();

    expect($studentB->fresh()->status)->toBe('pending');
    expect($parentB->fresh()->status)->toBe('pending');
});

it('keeps super admin barangay summary aggregate and free of sensitive student and parent details', function () {
    $barangay = createBarangay('Privacy Summary Barangay', 'PSB');
    $superAdmin = createUser('super_admin', null, 'owner@example.test');
    $driverUser = createUser('driver', $barangay->id, 'driver-summary@example.test');

    $student = createStudent($barangay->id, null, [
        'full_name' => 'Sensitive Student Name',
        'email' => 'sensitive.student@example.test',
        'contact_number' => '09170000001',
        'student_id_number' => 'SECRET-STUDENT-ID-777',
        'student_id_photo' => 'student_id_photos/secret-student-document.pdf',
    ]);

    createParent($barangay->id, null, [
        'full_name' => 'Sensitive Parent Name',
        'email' => 'sensitive.parent@example.test',
        'contact_number' => '09170000002',
        'student_id_number' => $student->student_id_number,
        'proof_document' => 'parent_proof_documents/secret-parent-proof.pdf',
    ]);

    $route = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => 'Privacy Safe Route',
        'route_description' => 'Summary-safe route record',
    ]);

    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Summary Bus 1',
        'plate_number' => 'PSB-001',
        'status' => 'available',
        'capacity' => 30,
    ]);

    Driver::create([
        'user_id' => $driverUser->id,
        'barangay_id' => $barangay->id,
        'bus_id' => $bus->id,
        'full_name' => 'Visible Assigned Driver',
        'email' => 'visible.driver@example.test',
        'contact_number' => '09170000003',
        'license_number' => 'DRV-001',
        'is_active' => true,
    ]);

    $this->actingAs($superAdmin)
        ->get(route('superadmin.barangays.summary', $barangay))
        ->assertOk()
        ->assertSee('Privacy-safe operational summary')
        ->assertSee('Aggregated records only')
        ->assertSee('Summary Bus 1')
        ->assertSee('Privacy Safe Route')
        ->assertSee('Visible Assigned Driver')
        ->assertDontSee('Sensitive Student Name')
        ->assertDontSee('sensitive.student@example.test')
        ->assertDontSee('09170000001')
        ->assertDontSee('SECRET-STUDENT-ID-777')
        ->assertDontSee('secret-student-document.pdf')
        ->assertDontSee('Sensitive Parent Name')
        ->assertDontSee('sensitive.parent@example.test')
        ->assertDontSee('09170000002')
        ->assertDontSee('secret-parent-proof.pdf');
});

it('keeps firebase messaging service worker click action fallback intact', function () {
    $serviceWorker = file_get_contents(public_path('firebase-messaging-sw.js'));

    expect($serviceWorker)->toContain(
        "const targetUrl = event.notification.data?.click_action || '/dashboard';"
    )
        ->and($serviceWorker)->toContain('vibrate: [200, 100, 200]')
        ->and($serviceWorker)->toContain('payload.data?.notification_title')
        ->and($serviceWorker)->toContain('payload.data?.notification_body');
});

it('sends web fcm tokens as data only while keeping mobile notification payloads', function () {
    $service = app(FcmService::class);
    $method = new ReflectionMethod(FcmService::class, 'buildMessagePayload');
    $method->setAccessible(true);

    $webPayload = $method->invoke($service, 'web-token', 'Bus Update', 'Bus is on the way.', [
        'type' => 'bus_on_the_way',
        'click_action' => '/student/dashboard',
    ], 'web');

    $browserPayloads = collect(['web:chrome', 'web:edge', 'web:firefox', 'web:brave'])
        ->mapWithKeys(fn (string $deviceType): array => [
            $deviceType => $method->invoke($service, "{$deviceType}-token", 'Bus Update', 'Bus is on the way.', [
                'type' => 'bus_on_the_way',
                'click_action' => '/student/dashboard',
            ], $deviceType),
        ]);

    $mobilePayload = $method->invoke($service, 'mobile-token', 'Bus Update', 'Bus is on the way.', [
        'type' => 'bus_on_the_way',
        'click_action' => '/student/dashboard',
    ], 'android');

    expect($webPayload['message'])->not->toHaveKey('notification')
        ->and($webPayload['message']['data']['notification_title'])->toBe('Bus Update')
        ->and($webPayload['message']['data']['notification_body'])->toBe('Bus is on the way.')
        ->and($webPayload['message']['data']['click_action'])->toBe('/student/dashboard')
        ->and($browserPayloads->every(
            fn (array $payload): bool => ! array_key_exists('notification', $payload['message'])
        ))->toBeTrue()
        ->and($mobilePayload['message']['notification']['title'])->toBe('Bus Update')
        ->and($mobilePayload['message']['notification']['body'])->toBe('Bus is on the way.')
        ->and($mobilePayload['message']['data']['notification_title'])->toBe('Bus Update');
});

it('keeps foreground notification sound centralized in the shared toast partial', function () {
    $toastPartial = file_get_contents(resource_path('views/partials/toast-notifications.blade.php'));
    $fcmInitPartial = file_get_contents(resource_path('views/partials/fcm-init.blade.php'));

    expect($toastPartial)
        ->toContain('window.playAppNotificationSound')
        ->toContain('window.showAppNotification')
        ->toContain('AudioContext')
        ->toContain('window.playAppNotificationSound();')
        ->toContain('exponentialRampToValueAtTime(0.16')
        ->toContain('oscillator.stop(startAt + 0.3)');

    expect($fcmInitPartial)
        ->toContain("['notification_title', 'title']")
        ->toContain("['notification_body', 'body']")
        ->toContain("window.showAppNotification(title, body, toastType);");

    foreach ([
        resource_path('views/student/dashboard.blade.php'),
        resource_path('views/student/qr/index.blade.php'),
        resource_path('views/parent/dashboard.blade.php'),
        resource_path('views/driver/dashboard.blade.php'),
    ] as $viewPath) {
        $view = file_get_contents($viewPath);

        expect($view)
            ->not->toContain('originalShowAppNotification')
            ->not->toContain('studentNotificationSound')
            ->not->toContain('parentNotificationSound')
            ->not->toContain('notificationSound');
    }
});

it('includes active and approval state in firebase custom token claims', function () {
    $barangay = createBarangay('Firebase Claims Barangay', 'FCB');
    $user = createUser('student', $barangay->id, 'firebase-claims@example.test');

    $this->mock(FirebaseCustomTokenService::class, function ($mock) use ($user, $barangay) {
        $mock->shouldReceive('createToken')
            ->once()
            ->with('web_user_' . $user->id, [
                'user_id' => $user->id,
                'role' => 'student',
                'barangay_id' => $barangay->id,
                'is_active' => true,
                'is_approved' => true,
                'approval_status' => 'approved',
            ])
            ->andReturn('mock-firebase-custom-token');
    });

    $this->actingAs($user)
        ->postJson(route('firebase.custom-token'))
        ->assertOk()
        ->assertJsonPath('custom_token', 'mock-firebase-custom-token');
});

it('marks system-created barangay admin users as approved', function () {
    $barangay = createBarangay('System Admin Barangay', 'SAB');
    $superAdmin = createUser('super_admin', null, 'superadmin-create-admin@example.test');

    $this->actingAs($superAdmin)
        ->post(route('superadmin.admins.store'), [
            'first_name' => 'Created',
            'middle_name' => 'Barangay',
            'last_name' => 'Admin',
            'suffix' => null,
            'email' => 'created-admin@example.test',
            'password' => 'StrongPass!234',
            'password_confirmation' => 'StrongPass!234',
            'barangay_id' => $barangay->id,
            'contact_number' => '09171234567',
        ])
        ->assertRedirect(route('superadmin.management.admins'));

    $this->assertDatabaseHas('users', [
        'email' => 'created-admin@example.test',
        'role' => 'admin',
        'barangay_id' => $barangay->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
});

it('marks system-created driver users as approved', function () {
    // The license upload must land on a fake disk, never in real private storage.
    Storage::fake('local');
    $barangay = createBarangay('System Driver Barangay', 'SDB');
    $admin = createUser('admin', $barangay->id, 'admin-create-driver@example.test');

    $this->actingAs($admin)
        ->post(route('admin.drivers.store'), [
            'first_name' => 'Created',
            'middle_name' => 'Driver',
            'last_name' => 'User',
            'suffix' => null,
            'email' => 'created-driver@example.test',
            'password' => 'StrongPass!234',
            'password_confirmation' => 'StrongPass!234',
            'contact_number' => '09179876543',
            'license_number' => 'A01-00-123456',
            'license_expiry_date' => now()->addYears(3)->toDateString(),
            'address' => '123 Rizal St., Brgy. San Isidro, Arayat, Pampanga',
            'license_document' => UploadedFile::fake()->create('driver-license.pdf', 100, 'application/pdf'),
            'bus_id' => null,
            'notes' => null,
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.drivers.index'));

    $this->assertDatabaseHas('users', [
        'email' => 'created-driver@example.test',
        'role' => 'driver',
        'barangay_id' => $barangay->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
    Storage::disk('local')->assertExists(Driver::where('email', 'created-driver@example.test')->value('license_document'));
});

it('syncs student approval and rejection to the linked user account', function () {
    Mail::fake();

    $barangay = createBarangay('Student Approval Sync Barangay', 'SAS');
    $admin = createUser('admin', $barangay->id, 'student-sync-admin@example.test');
    $studentUser = createUser('student', $barangay->id, 'student-sync@example.test');
    $studentUser->update([
        'approval_status' => 'pending',
        'is_approved' => false,
    ]);

    $student = createStudent($barangay->id, $studentUser->id, [
        'email' => 'student-sync@example.test',
        'status' => 'pending',
        'is_approved' => false,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.students.approve', $student))
        ->assertRedirect(route('admin.students.index'));

    $this->assertDatabaseHas('students', [
        'id' => $student->id,
        'status' => 'approved',
        'is_approved' => true,
        'rejection_reason' => null,
    ]);

    $this->assertDatabaseHas('users', [
        'id' => $studentUser->id,
        'approval_status' => 'approved',
        'is_approved' => true,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.students.reject', $student), [
            'rejection_reason' => 'Missing requirement.',
        ])
        ->assertRedirect(route('admin.students.index'));

    $this->assertDatabaseHas('students', [
        'id' => $student->id,
        'status' => 'rejected',
        'is_approved' => false,
        'rejection_reason' => 'Missing requirement.',
    ]);

    $this->assertDatabaseHas('users', [
        'id' => $studentUser->id,
        'approval_status' => 'rejected',
        'is_approved' => false,
    ]);
});

it('syncs parent approval and rejection to the linked user account', function () {
    Mail::fake();

    $barangay = createBarangay('Parent Approval Sync Barangay', 'PAS');
    $admin = createUser('admin', $barangay->id, 'parent-sync-admin@example.test');
    $parentUser = createUser('parent', $barangay->id, 'parent-sync@example.test');
    $parentUser->update([
        'approval_status' => 'pending',
        'is_approved' => false,
    ]);

    $parent = createParent($barangay->id, $parentUser->id, [
        'email' => 'parent-sync@example.test',
        'status' => 'pending',
        'is_approved' => false,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.parents.approve', $parent))
        ->assertRedirect(route('admin.parents.index'));

    $this->assertDatabaseHas('parents', [
        'id' => $parent->id,
        'status' => 'approved',
        'is_approved' => true,
        'rejection_reason' => null,
    ]);

    $this->assertDatabaseHas('users', [
        'id' => $parentUser->id,
        'approval_status' => 'approved',
        'is_approved' => true,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.parents.reject', $parent), [
            'rejection_reason' => 'Document mismatch.',
        ])
        ->assertRedirect(route('admin.parents.index'));

    $this->assertDatabaseHas('parents', [
        'id' => $parent->id,
        'status' => 'rejected',
        'is_approved' => false,
        'rejection_reason' => 'Document mismatch.',
    ]);

    $this->assertDatabaseHas('users', [
        'id' => $parentUser->id,
        'approval_status' => 'rejected',
        'is_approved' => false,
    ]);
});

it('revokes student mobile tokens when a student is rejected', function () {
    Mail::fake();

    $barangay = createBarangay('Student Token Revoke Barangay', 'STR');
    $admin = createUser('admin', $barangay->id, 'student-token-admin@example.test');
    $studentUser = createUser('student', $barangay->id, 'student-token-revoke@example.test');

    $student = createStudent($barangay->id, $studentUser->id, [
        'email' => 'student-token-revoke@example.test',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $studentUser->createToken('student-phone', ['mobile:student']);
    \App\Models\FcmToken::create([
        'user_id' => $studentUser->id,
        'token' => 'rejected-student-fcm-token',
        'device_type' => 'android',
        'last_used_at' => now(),
    ]);

    expect($studentUser->tokens()->count())->toBe(1);
    expect(\App\Models\FcmToken::where('user_id', $studentUser->id)->count())->toBe(1);

    $this->actingAs($admin)
        ->post(route('admin.students.reject', $student), [
            'rejection_reason' => 'Missing requirement.',
        ])
        ->assertRedirect(route('admin.students.index'));

    expect($studentUser->tokens()->count())->toBe(0);
    expect(\App\Models\FcmToken::where('user_id', $studentUser->id)->count())->toBe(0);
});

it('revokes parent mobile tokens when a parent is rejected', function () {
    Mail::fake();

    $barangay = createBarangay('Parent Token Revoke Barangay', 'PTR');
    $admin = createUser('admin', $barangay->id, 'parent-token-admin@example.test');
    $parentUser = createUser('parent', $barangay->id, 'parent-token-revoke@example.test');

    $parent = createParent($barangay->id, $parentUser->id, [
        'email' => 'parent-token-revoke@example.test',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $parentUser->createToken('parent-phone', ['mobile:parent']);
    \App\Models\FcmToken::create([
        'user_id' => $parentUser->id,
        'token' => 'rejected-parent-fcm-token',
        'device_type' => 'android',
        'last_used_at' => now(),
    ]);

    expect($parentUser->tokens()->count())->toBe(1);
    expect(\App\Models\FcmToken::where('user_id', $parentUser->id)->count())->toBe(1);

    $this->actingAs($admin)
        ->post(route('admin.parents.reject', $parent), [
            'rejection_reason' => 'Document mismatch.',
        ])
        ->assertRedirect(route('admin.parents.index'));

    expect($parentUser->tokens()->count())->toBe(0);
    expect(\App\Models\FcmToken::where('user_id', $parentUser->id)->count())->toBe(0);
});

it('revokes driver mobile tokens when a driver is deactivated or deleted', function () {
    $barangay = createBarangay('Driver Token Revoke Barangay', 'DTR');
    $admin = createUser('admin', $barangay->id, 'driver-token-admin@example.test');
    $driverUser = createUser('driver', $barangay->id, 'driver-token-revoke@example.test');

    $driver = Driver::create([
        'user_id' => $driverUser->id,
        'barangay_id' => $barangay->id,
        'bus_id' => null,
        'full_name' => 'Token Revoke Driver',
        'email' => 'driver-token-revoke@example.test',
        'contact_number' => '09171234567',
        'license_number' => 'A01-00-123456',
        'is_active' => true,
    ]);

    $driverUser->createToken('driver-phone', ['mobile:driver']);

    $this->actingAs($admin)
        ->put(route('admin.drivers.update', $driver), [
            'first_name' => 'Token',
            'middle_name' => 'Revoke',
            'last_name' => 'Driver',
            'suffix' => null,
            'email' => 'driver-token-revoke@example.test',
            'contact_number' => '09171234567',
            'license_number' => 'A01-00-123456',
            'bus_id' => null,
            'notes' => null,
            'is_active' => false,
        ])
        ->assertRedirect(route('admin.drivers.index'));

    expect($driverUser->tokens()->count())->toBe(0);

    $driverUser->createToken('driver-phone-after-deactivate', ['mobile:driver']);

    $this->actingAs($admin)
        ->delete(route('admin.drivers.destroy', $driver->fresh()))
        ->assertRedirect(route('admin.drivers.index'));

    expect($driverUser->tokens()->count())->toBe(0);
});

it('revokes barangay admin mobile tokens when an admin is deactivated or deleted', function () {
    $barangay = createBarangay('Admin Token Revoke Barangay', 'ATR');
    $superAdmin = createUser('super_admin', null, 'super-admin-token@example.test');
    $adminUser = createUser('admin', $barangay->id, 'admin-token-revoke@example.test');
    createUser('admin', $barangay->id, 'backup-admin-token@example.test');

    $adminUser->createToken('admin-phone', ['mobile:admin']);

    $this->actingAs($superAdmin)
        ->put(route('superadmin.admins.update', $adminUser), [
            'first_name' => 'Admin',
            'middle_name' => null,
            'last_name' => 'Token',
            'suffix' => null,
            'email' => $adminUser->email,
            'barangay_id' => $barangay->id,
            'contact_number' => '09170000000',
            'is_active' => false,
        ])
        ->assertRedirect(route('superadmin.management.admins'));

    expect($adminUser->tokens()->count())->toBe(0);

    $adminUser->createToken('admin-phone-after-deactivate', ['mobile:admin']);

    $this->actingAs($superAdmin)
        ->delete(route('superadmin.admins.destroy', $adminUser))
        ->assertRedirect(route('superadmin.management.admins'));

    expect($adminUser->tokens()->count())->toBe(0);
});

function createBarangay(string $name, string $code): Barangay
{
    return Barangay::create([
        'name' => $name,
        'code' => $code,
        'is_active' => true,
    ]);
}

function createUser(string $role, ?int $barangayId, string $email): User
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

function createStudent(int $barangayId, ?int $userId = null, array $overrides = []): Student
{
    return Student::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'student_id_number' => 'STUDENT-' . fake()->unique()->numberBetween(10000, 99999),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Test Student',
        'email' => 'student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171234567',
        'student_id_photo' => null,
        'status' => 'pending',
        'is_approved' => false,
    ], $overrides));
}

function createParent(int $barangayId, ?int $userId = null, array $overrides = []): ParentModel
{
    return ParentModel::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'full_name' => 'Test Parent',
        'email' => 'parent-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09179876543',
        'student_id_number' => 'STUDENT-' . fake()->unique()->numberBetween(10000, 99999),
        'relationship' => 'Guardian',
        'proof_document' => null,
        'status' => 'pending',
        'is_approved' => false,
    ], $overrides));
}
