<?php

use App\Mail\CompanyAdminCreatedMail;
use App\Mail\CompanyAdminVerificationMail;
use App\Models\Barangay;
use App\Models\User;
use App\Support\AccountEmailVerification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Mail::fake();
});

it('creates an unconfirmed Company Admin and emails a signed 72-hour confirmation link', function () {
    $company = verificationCompany();

    $this->actingAs(verificationUser('super_admin'))
        ->post(route('superadmin.admins.store'), [
            'first_name' => 'Maria',
            'middle_name' => null,
            'last_name' => 'Santos',
            'suffix' => null,
            'email' => 'confirm-admin@example.test',
            'password' => 'SensitivePass!234',
            'password_confirmation' => 'SensitivePass!234',
            'barangay_id' => $company->id,
            'contact_number' => '09171234567',
        ])
        ->assertRedirect(route('superadmin.management.admins'))
        ->assertSessionHasNoErrors();

    $admin = User::where('email', 'confirm-admin@example.test')->firstOrFail();
    expect($admin->email_verified_at)->toBeNull();

    Mail::assertSent(CompanyAdminCreatedMail::class, function (CompanyAdminCreatedMail $mail) use ($admin): bool {
        $query = [];
        parse_str((string) parse_url((string) $mail->verificationUrl, PHP_URL_QUERY), $query);

        return $mail->hasTo($admin->email)
            && str_contains((string) $mail->verificationUrl, "/account/confirm-email/{$admin->id}/" . sha1($admin->email))
            && isset($query['signature'])
            && abs((int) $query['expires'] - now()->addHours(72)->getTimestamp()) <= 5;
    });
});

it('blocks an unconfirmed Company Admin at web login with a clear message', function () {
    $admin = verificationUser('admin', verificationCompany()->id, verified: false);

    $this->post(route('login'), ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => AccountEmailVerification::COMPANY_ADMIN_BLOCKED_MESSAGE]);

    $this->assertGuest();
});

it('confirms the email from a valid link and then allows login', function () {
    $admin = verificationUser('admin', verificationCompany()->id, verified: false);

    $this->get(AccountEmailVerification::url($admin))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Your email address has been confirmed. You may now log in.');

    expect($admin->fresh()->hasVerifiedEmail())->toBeTrue();

    $this->post(route('login'), ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($admin->fresh());
});

it('treats a second click on a valid link as already confirmed', function () {
    $admin = verificationUser('admin', verificationCompany()->id, verified: false);
    $url = AccountEmailVerification::url($admin);

    $this->get($url)->assertSessionHas('status');
    $firstConfirmedAt = $admin->fresh()->email_verified_at;

    $this->travel(5)->minutes();
    $this->get($url)->assertSessionHas('status', 'Your email address has been confirmed. You may now log in.');

    expect($admin->fresh()->email_verified_at->equalTo($firstConfirmedAt))->toBeTrue();
});

it('rejects expired, tampered, foreign, and non-admin confirmation links gracefully', function (Closure $makeUrl) {
    $admin = verificationUser('admin', verificationCompany()->id, verified: false);

    $this->get($makeUrl($admin))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => 'This confirmation link is invalid or has expired. Please ask the Super Admin to resend the confirmation email.']);

    expect($admin->fresh()->hasVerifiedEmail())->toBeFalse();
})->with([
    'expired' => [function (User $admin): string {
        $url = AccountEmailVerification::url($admin);
        test()->travel(73)->hours();

        return $url;
    }],
    'tampered signature' => [fn (User $admin): string => AccountEmailVerification::url($admin) . 'x'],
    'wrong hash' => [fn (User $admin): string => URL::temporarySignedRoute('company-admin.verification.verify', now()->addHour(), ['id' => $admin->id, 'hash' => sha1('other@example.test')])],
    'unsigned' => [fn (User $admin): string => route('company-admin.verification.verify', ['id' => $admin->id, 'hash' => sha1($admin->email)])],
]);

it('never confirms a Super Admin through an account confirmation link', function () {
    $superAdmin = verificationUser('super_admin', null, verified: false);

    $this->get(URL::temporarySignedRoute('account.verification.verify', now()->addHour(), ['id' => $superAdmin->id, 'hash' => sha1($superAdmin->email)]))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    expect($superAdmin->fresh()->email_verified_at)->toBeNull();
});

it('invalidates an old link after the Super Admin changes the email', function () {
    $admin = verificationUser('admin', verificationCompany()->id, verified: false);
    $oldUrl = AccountEmailVerification::url($admin);

    $admin->forceFill(['email' => 'new-address@example.test'])->save();

    $this->get($oldUrl)->assertSessionHasErrors('email');
    expect($admin->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('signs out an open Company Admin session once the email is no longer confirmed', function () {
    $admin = verificationUser('admin', verificationCompany()->id);
    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

    $admin->forceFill(['email_verified_at' => null])->save();

    $this->actingAs($admin->fresh())
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => AccountEmailVerification::COMPANY_ADMIN_BLOCKED_MESSAGE]);
    $this->assertGuest();
});

it('blocks unconfirmed Company Admins on mobile login and existing mobile tokens', function () {
    $admin = verificationUser('admin', verificationCompany()->id, verified: false);

    $this->postJson('/api/mobile/login', ['email' => $admin->email, 'password' => 'password'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => AccountEmailVerification::COMPANY_ADMIN_BLOCKED_MESSAGE]);
    expect($admin->tokens()->count())->toBe(0);

    $token = $admin->createToken('old-phone', ['mobile:admin'])->plainTextToken;
    $this->withToken($token)
        ->getJson(route('api.mobile.admin.dashboard'))
        ->assertForbidden()
        ->assertJsonPath('message', AccountEmailVerification::COMPANY_ADMIN_BLOCKED_MESSAGE);
});

it('keeps the Super Admin unaffected by email confirmation', function (string $role) {
    $user = verificationUser($role, $role === 'super_admin' ? null : verificationCompany()->id, verified: false);

    expect(AccountEmailVerification::blocks($user))->toBeFalse();

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user);
})->with(['super_admin']);

it('re-requires confirmation and emails the new address when the Super Admin changes the email', function () {
    $admin = verificationUser('admin', verificationCompany()->id);
    $admin->createToken('phone', ['mobile:admin']);

    $this->actingAs(verificationUser('super_admin'))
        ->put(route('superadmin.admins.update', $admin), verificationAdminUpdatePayload($admin, ['email' => ' New.Admin@Example.Test ']))
        ->assertRedirect(route('superadmin.management.admins'))
        ->assertSessionHas('success', 'Company Admin updated successfully. A confirmation email was sent to the new address; the admin must confirm it before logging in again.');

    $admin->refresh();
    expect($admin->email)->toBe('new.admin@example.test')
        ->and($admin->hasVerifiedEmail())->toBeFalse()
        ->and($admin->tokens()->count())->toBe(0);

    Mail::assertSent(CompanyAdminVerificationMail::class, fn (CompanyAdminVerificationMail $mail): bool => $mail->hasTo('new.admin@example.test')
        && str_contains($mail->verificationUrl, sha1('new.admin@example.test')));
});

it('keeps confirmation and sends nothing when the email is unchanged or differs only by case', function () {
    $admin = verificationUser('admin', verificationCompany()->id);
    $admin->forceFill(['email' => 'Mixed.Case@Example.Test'])->save();

    $this->actingAs(verificationUser('super_admin'))
        ->put(route('superadmin.admins.update', $admin), verificationAdminUpdatePayload($admin, ['email' => 'mixed.case@example.test']))
        ->assertSessionHas('success', 'Company Admin updated successfully.');

    expect($admin->fresh()->hasVerifiedEmail())->toBeTrue();
    Mail::assertNothingSent();
});

it('lets only the Super Admin resend a confirmation email to an unconfirmed Company Admin', function () {
    $company = verificationCompany();
    $unconfirmed = verificationUser('admin', $company->id, verified: false);
    $confirmed = verificationUser('admin', $company->id);
    $superAdmin = verificationUser('super_admin');

    $this->actingAs($superAdmin)
        ->get(route('superadmin.management.admins'))
        ->assertOk()
        ->assertSee('Email not confirmed')
        ->assertSee(route('superadmin.admins.resend-verification', $unconfirmed->id), false)
        ->assertDontSee(route('superadmin.admins.resend-verification', $confirmed->id), false);

    $this->actingAs($superAdmin)
        ->post(route('superadmin.admins.resend-verification', $unconfirmed))
        ->assertSessionHas('success', 'A new confirmation email was sent to ' . $unconfirmed->email . '.');
    Mail::assertSent(CompanyAdminVerificationMail::class, 1);

    $this->actingAs($superAdmin)
        ->post(route('superadmin.admins.resend-verification', $confirmed))
        ->assertSessionHas('success', 'This Company Admin has already confirmed their email address.');
    Mail::assertSent(CompanyAdminVerificationMail::class, 1);

    $this->actingAs($superAdmin)
        ->post(route('superadmin.admins.resend-verification', verificationUser('student', $company->id)))
        ->assertNotFound();

    $this->actingAs($confirmed)
        ->post(route('superadmin.admins.resend-verification', $unconfirmed))
        ->assertForbidden();
    Mail::assertSent(CompanyAdminVerificationMail::class, 1);
});

it('returns a sanitized warning when the resend email cannot be delivered', function () {
    $admin = verificationUser('admin', verificationCompany()->id, verified: false);
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP password rejected for smtp.example.test'));

    $this->actingAs(verificationUser('super_admin'))
        ->post(route('superadmin.admins.resend-verification', $admin))
        ->assertSessionHas('warning', 'The confirmation email could not be delivered. Please check the mail settings and try again.');

    expect(session('warning'))->not->toContain('SMTP');
});

it('keeps a Company Admin email read-only in Profile while other roles can still change theirs', function () {
    $admin = verificationUser('admin', verificationCompany()->id);
    $originalEmail = $admin->email;

    $this->actingAs($admin)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('To change your email address, ask the Super Admin.')
        ->assertSee('readonly', false);

    $this->actingAs($admin)
        ->patch(route('profile.update'), [
            'first_name' => 'Maria',
            'middle_name' => null,
            'last_name' => 'Santos',
            'suffix' => null,
            'email' => 'self-changed@example.test',
        ])
        ->assertSessionHasNoErrors();

    $admin->refresh();
    expect($admin->email)->toBe($originalEmail)
        ->and($admin->hasVerifiedEmail())->toBeTrue()
        ->and($admin->first_name)->toBe('Maria');

    $student = verificationUser('student', $admin->barangay_id);
    $this->actingAs($student)
        ->patch(route('profile.update'), [
            'first_name' => 'Juan',
            'middle_name' => null,
            'last_name' => 'Cruz',
            'suffix' => null,
            'email' => 'student-new@example.test',
        ])
        ->assertSessionHasNoErrors();
    expect($student->fresh()->email)->toBe('student-new@example.test');
});

it('renders the confirmation button, expiry, and fallback link in both emails', function () {
    $url = 'https://test-environment.example/company-admin/confirm-email/5/abc?expires=1&signature=xyz';

    $created = (new CompanyAdminCreatedMail('Maria Santos', 'Safe Transport', route('login'), $url))->render();
    $resend = (new CompanyAdminVerificationMail('Maria Santos', 'Safe Transport', $url, route('login')))->render();

    foreach ([$created, $resend] as $html) {
        expect($html)
            ->toContain('Confirm Email &amp; Activate Account')
            ->toContain('expires in 72 hours')
            ->toContain(e($url))
            ->toContain('Safe Transport')
            ->not->toContain('verification token');
    }

    expect((new CompanyAdminVerificationMail('Maria Santos', 'Safe Transport', $url, route('login')))->envelope()->subject)
        ->toBe('Confirm Your Company Admin Email Address');
});

it('backfills only existing unconfirmed Company Admins in the one-time migration', function () {
    $company = verificationCompany();
    $unconfirmedAdmin = verificationUser('admin', $company->id, verified: false);
    $archivedAdmin = verificationUser('admin', $company->id, verified: false);
    $archivedAdmin->delete();
    $confirmedAdmin = verificationUser('admin', $company->id);
    $confirmedAdmin->forceFill(['email_verified_at' => now()->subYear()->startOfSecond()])->save();
    $student = verificationUser('student', $company->id, verified: false);
    $keptTimestamp = $confirmedAdmin->fresh()->email_verified_at;

    $migration = require database_path('migrations/2026_10_22_000003_mark_existing_company_admins_email_verified.php');
    $migration->up();

    expect($unconfirmedAdmin->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and(DB::table('users')->where('id', $archivedAdmin->id)->value('email_verified_at'))->not->toBeNull()
        ->and($confirmedAdmin->fresh()->email_verified_at->equalTo($keptTimestamp))->toBeTrue()
        ->and($student->fresh()->email_verified_at)->toBeNull();

    $migration->down();
    expect($unconfirmedAdmin->fresh()->hasVerifiedEmail())->toBeTrue();
});

function verificationCompany(): Barangay
{
    return Barangay::create([
        'name' => 'Verification Company ' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);
}

function verificationUser(string $role, ?int $companyId = null, bool $verified = true): User
{
    $factory = User::factory();

    return ($verified ? $factory : $factory->unverified())->create([
        'role' => $role,
        'barangay_id' => $companyId,
        'is_active' => true,
        'is_approved' => true,
        'approval_status' => 'approved',
        'privacy_terms_accepted_at' => now(),
        'privacy_terms_version' => config('privacy.terms_version'),
    ]);
}

function verificationAdminUpdatePayload(User $admin, array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Maria',
        'middle_name' => null,
        'last_name' => 'Santos',
        'suffix' => null,
        'email' => $admin->email,
        'barangay_id' => $admin->barangay_id,
        'contact_number' => '09171234567',
        'is_active' => '1',
    ], $overrides);
}
