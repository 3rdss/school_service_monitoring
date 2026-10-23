<?php

use App\Mail\AccountVerificationMail;
use App\Models\Barangay;
use App\Models\Driver;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

function profileNamePayload(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Test',
        'middle_name' => null,
        'last_name' => 'User',
        'suffix' => null,
    ], $overrides);
}

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', profileNamePayload([
            'email' => 'test@example.com',
        ]));

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('Test', $user->first_name);
    $this->assertNull($user->middle_name);
    $this->assertSame('User', $user->last_name);
    $this->assertNull($user->suffix);
    $this->assertSame('test@example.com', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('profile information is synchronized with each linked role profile', function (string $role, string $modelClass) {
    Mail::fake();
    $barangay = Barangay::create([
        'name' => 'Profile Sync Barangay',
    ]);

    $user = User::factory()->create([
        'role' => $role,
        'barangay_id' => $barangay->id,
    ]);

    $profile = $modelClass::create(array_filter([
        'user_id' => $user->id,
        'barangay_id' => $barangay->id,
        'full_name' => 'Original Profile Name',
        'email' => $user->email,
        'student_id_number' => in_array($role, ['student', 'parent'], true) ? 'PROFILE-SYNC-001' : null,
        'status' => in_array($role, ['student', 'parent'], true) ? 'approved' : null,
        'is_approved' => in_array($role, ['student', 'parent'], true) ? true : null,
        'is_active' => $role === 'driver' ? true : null,
    ], static fn (mixed $value): bool => $value !== null));

    $response = $this
        ->actingAs($user)
        ->patch('/profile', profileNamePayload([
            'first_name' => '  Updated   Profile  ',
            'middle_name' => 'C.',
            'last_name' => 'De la Cruz',
            'suffix' => 'Jr.',
            'email' => 'updated-' . $role . '@example.com',
        ]));

    // A changed email must be confirmed again, so the account is signed out with a new link sent.
    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'updated-' . $role . '@example.com'));
    $this->assertGuest();
    Mail::assertSent(AccountVerificationMail::class, fn (AccountVerificationMail $mail): bool => $mail->hasTo('updated-' . $role . '@example.com')
        && $mail->purpose === AccountVerificationMail::PURPOSE_EMAIL_CHANGED);

    expect($user->refresh()->email_verified_at)->toBeNull()
        ->and($user->name)->toBe('Updated Profile C. De la Cruz Jr.')
        ->and($user->first_name)->toBe('Updated Profile')
        ->and($user->middle_name)->toBe('C.')
        ->and($user->last_name)->toBe('De la Cruz')
        ->and($user->suffix)->toBe('Jr.')
        ->and($user->email)->toBe('updated-' . $role . '@example.com')
        ->and($profile->refresh()->full_name)->toBe('Updated Profile C. De la Cruz Jr.')
        ->and($profile->email)->toBe('updated-' . $role . '@example.com');
})->with([
    'student' => ['student', Student::class],
    'parent' => ['parent', ParentModel::class],
    'driver' => ['driver', Driver::class],
]);

test('profile validation errors use the profile information error bag', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->patch('/profile', profileNamePayload([
            'email' => $otherUser->email,
        ]));

    $response
        ->assertSessionHasErrorsIn('updateProfileInformation', 'email')
        ->assertRedirect('/profile');
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', profileNamePayload([
            'email' => $user->email,
        ]));

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('legacy profile shows guidance and requires structured first and last names', function () {
    $user = User::factory()->create([
        'name' => 'Legacy Account Name',
        'first_name' => null,
        'last_name' => null,
    ]);

    $this->actingAs($user)
        ->get('/profile')
        ->assertOk()
        ->assertSee('Current name:')
        ->assertSee('Legacy Account Name')
        ->assertSee('was not split automatically');

    $this->actingAs($user)
        ->from('/profile')
        ->patch('/profile', [
            'first_name' => '',
            'middle_name' => '',
            'last_name' => '',
            'suffix' => '',
            'email' => $user->email,
        ])
        ->assertSessionHasErrorsIn('updateProfileInformation', ['first_name', 'last_name'])
        ->assertRedirect('/profile');

    expect($user->refresh()->name)->toBe('Legacy Account Name');
});

test('super administrator can save structured profile name without changing role or compatibility fields', function () {
    $user = User::factory()->create([
        'role' => 'super_admin',
        'name' => 'Legacy Super Admin',
        'first_name' => null,
        'middle_name' => null,
        'last_name' => null,
        'suffix' => null,
    ]);

    $this->actingAs($user)
        ->patch('/profile', profileNamePayload([
            'first_name' => 'María-José',
            'middle_name' => "D’Angelo",
            'last_name' => "O'Connor-Santos",
            'suffix' => 'III',
            'email' => '  SUPER.ADMIN@EXAMPLE.COM ',
        ]))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'profile-updated')
        ->assertRedirect('/profile');

    $user->refresh();

    expect($user->name)->toBe("María-José D’Angelo O'Connor-Santos III")
        ->and($user->first_name)->toBe('María-José')
        ->and($user->middle_name)->toBe('D’Angelo')
        ->and($user->last_name)->toBe("O'Connor-Santos")
        ->and($user->suffix)->toBe('III')
        ->and($user->email)->toBe('super.admin@example.com')
        ->and($user->role)->toBe('super_admin');
});

test('profile page uses responsive structured name inputs with field-specific feedback', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/profile')
        ->assertOk()
        ->assertSee('name="first_name"', false)
        ->assertSee('name="middle_name"', false)
        ->assertSee('name="last_name"', false)
        ->assertSee('name="suffix"', false)
        ->assertSee('autocomplete="given-name"', false)
        ->assertSee('autocomplete="additional-name"', false)
        ->assertSee('autocomplete="family-name"', false)
        ->assertSee('autocomplete="honorific-suffix"', false)
        ->assertSee('col-12 col-md-8 col-xl-3', false)
        ->assertSee('col-12 col-md-4 col-xl-2', false)
        ->assertSee('<strong>Name guidance:</strong>', false)
        ->assertSee("emailInput?.addEventListener('blur'", false)
        ->assertSee("normalizeAndValidateEmail(true);", false)
        ->assertSee("successIcon.textContent = '\\u2713'", false)
        ->assertSee('Email format is valid.')
        ->assertSee('profile-password-content', false)
        ->assertSee('Update Password')
        ->assertDontSee('name="name"', false);
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertSoftDeleted($user);
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
});
