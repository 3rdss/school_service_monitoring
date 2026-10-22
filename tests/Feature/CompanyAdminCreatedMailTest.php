<?php

use App\Mail\CompanyAdminCreatedMail;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('persists one Company Admin then sends exactly one factual account-created email', function () {
    Mail::fake();
    $company = accountMailCompany();

    $this->actingAs(accountMailOwner())
        ->post(route('superadmin.admins.store'), accountMailPayload($company))
        ->assertRedirect(route('superadmin.management.admins'))
        ->assertSessionHas('success', 'Company Admin created successfully. A confirmation email was sent; the admin must click Confirm Email before the first login.');

    $admin = User::where('email', 'new-company-admin@example.test')->firstOrFail();
    expect($admin->role)->toBe('admin')
        ->and($admin->barangay_id)->toBe($company->id)
        ->and($admin->display_name)->toBe('Maria C. Santos');

    Mail::assertSent(CompanyAdminCreatedMail::class, 1);
    Mail::assertSent(CompanyAdminCreatedMail::class, function (CompanyAdminCreatedMail $mail) use ($admin, $company): bool {
        return $mail->hasTo($admin->email)
            && $mail->recipientName === $admin->display_name
            && $mail->companyName === $company->name
            && $mail->signInUrl === route('login');
    });

    $this->actingAs(accountMailOwner())
        ->post(route('superadmin.admins.store'), accountMailPayload($company))
        ->assertSessionHasErrors('email');

    expect(User::where('email', 'new-company-admin@example.test')->count())->toBe(1);
    Mail::assertSent(CompanyAdminCreatedMail::class, 1);
});

it('renders the account-created email without passwords tokens or private details', function () {
    $plainPassword = 'SensitivePass!234';
    $mail = new CompanyAdminCreatedMail(
        recipientName: 'Maria C. Santos',
        companyName: 'Safe Transport Company',
        signInUrl: route('login'),
    );
    $html = $mail->render();

    expect($html)->toContain('Maria C. Santos')
        ->and($html)->toContain('Safe Transport Company')
        ->and($html)->toContain('Company Admin Account Was Created')
        ->and($html)->toContain('Log In')
        ->and($html)->toContain(route('login'))
        ->and($html)->toContain('contact the authorized system owner')
        ->and($html)->not->toContain($plainPassword)
        ->and(strtolower($html))->not->toContain('password confirmation')
        ->and(strtolower($html))->not->toContain('password hash')
        ->and(strtolower($html))->not->toContain('reset token')
        ->and(strtolower($html))->not->toContain('verification token')
        ->and(strtolower($html))->not->toContain('company_business_permits')
        ->and(strtolower($html))->not->toContain('storage/');
});

it('sends nothing for invalid duplicate inactive deleted forged or unauthorized creation', function () {
    Mail::fake();
    $company = accountMailCompany();
    $owner = accountMailOwner();
    User::factory()->create(['email' => 'duplicate-admin@example.test']);

    $this->actingAs($owner)
        ->post(route('superadmin.admins.store'), accountMailPayload($company, ['email' => 'invalid-email']))
        ->assertSessionHasErrors('email');

    $this->actingAs($owner)
        ->post(route('superadmin.admins.store'), accountMailPayload($company, ['email' => 'duplicate-admin@example.test']))
        ->assertSessionHasErrors('email');

    $inactiveCompany = Barangay::create(['name' => 'Inactive Company', 'is_active' => false]);
    $this->actingAs($owner)
        ->post(route('superadmin.admins.store'), accountMailPayload($inactiveCompany, ['email' => 'inactive@example.test']))
        ->assertSessionHas('error', 'Cannot assign an admin to an inactive Company.');

    $this->actingAs($owner)
        ->post(route('superadmin.admins.store'), accountMailPayload($company, [
            'email' => 'forged@example.test',
            'barangay_id' => 999999,
        ]))
        ->assertSessionHasErrors('barangay_id');

    $deletedCompany = Barangay::create(['name' => 'Deleted Company', 'is_active' => true]);
    $deletedCompany->delete();
    $this->actingAs($owner)
        ->post(route('superadmin.admins.store'), accountMailPayload($deletedCompany, ['email' => 'deleted@example.test']))
        ->assertNotFound();

    $regularAdmin = User::factory()->create([
        'role' => 'admin',
        'barangay_id' => $company->id,
        'is_active' => true,
        'is_approved' => true,
        'approval_status' => 'approved',
    ]);
    $this->actingAs($regularAdmin)
        ->post(route('superadmin.admins.store'), accountMailPayload($company, ['email' => 'unauthorized@example.test']))
        ->assertForbidden();

    Mail::assertNothingSent();
    expect(User::whereIn('email', [
        'invalid-email',
        'duplicate-admin@example.test',
        'inactive@example.test',
        'forged@example.test',
        'deleted@example.test',
        'unauthorized@example.test',
    ])->count())->toBe(1);
});

it('sends nothing when Company Admin persistence fails and rolls back', function () {
    Mail::fake();
    $company = accountMailCompany();
    $owner = accountMailOwner();
    $email = 'database-failure@example.test';

    User::creating(function (User $user) use ($email): void {
        if ($user->email === $email) {
            throw new RuntimeException('simulated create failure');
        }
    });

    try {
        $this->actingAs($owner)
            ->withoutExceptionHandling()
            ->post(route('superadmin.admins.store'), accountMailPayload($company, ['email' => $email]));
        $this->fail('Expected the simulated create failure.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('simulated create failure');
    }

    $this->assertDatabaseMissing('users', ['email' => $email]);
    Mail::assertNothingSent();
});

it('keeps the saved account and returns a sanitized warning when mail transport fails', function () {
    $company = accountMailCompany();
    $owner = accountMailOwner();
    $email = 'mail-failure@example.test';
    $secretTransportDetail = 'smtp-password=do-not-log-this';

    Log::spy();
    Mail::shouldReceive('to')->once()->with($email)->andReturnSelf();
    Mail::shouldReceive('send')->once()->andThrow(new RuntimeException($secretTransportDetail));

    $this->actingAs($owner)
        ->post(route('superadmin.admins.store'), accountMailPayload($company, ['email' => $email]))
        ->assertRedirect(route('superadmin.management.admins'))
        ->assertSessionHas('warning', 'Company Admin created successfully, but the confirmation email could not be delivered. The admin cannot log in until the email is confirmed; use Resend confirmation once email delivery works.');

    expect(User::where('email', $email)->count())->toBe(1);
    Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context) use ($email, $secretTransportDetail): bool {
        $logged = $message.' '.json_encode($context);

        return $message === 'Company Admin account-created email could not be sent after account creation.'
            && isset($context['company_admin_id'], $context['company_id'], $context['exception_class'])
            && !str_contains($logged, $email)
            && !str_contains($logged, $secretTransportDetail)
            && !str_contains(strtolower($logged), 'password');
    });
});

it('does not resend the account-created email when an existing Company Admin is updated', function () {
    Mail::fake();
    $company = accountMailCompany();
    $owner = accountMailOwner();
    $admin = User::factory()->create([
        'role' => 'admin',
        'barangay_id' => $company->id,
        'is_active' => true,
        'is_approved' => true,
        'approval_status' => 'approved',
    ]);

    $this->actingAs($owner)
        ->put(route('superadmin.admins.update', $admin), accountMailPayload($company, [
            'email' => $admin->email,
            'password' => null,
            'password_confirmation' => null,
            'is_active' => true,
        ]))
        ->assertRedirect(route('superadmin.management.admins'));

    Mail::assertNothingSent();
});

function accountMailCompany(): Barangay
{
    return Barangay::create(['name' => 'Account Mail Company', 'is_active' => true]);
}

function accountMailOwner(): User
{
    return User::factory()->create([
        'role' => 'super_admin',
        'is_active' => true,
        'is_approved' => true,
        'approval_status' => 'approved',
    ]);
}

function accountMailPayload(Barangay $company, array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Maria',
        'middle_name' => 'C.',
        'last_name' => 'Santos',
        'suffix' => null,
        'email' => 'new-company-admin@example.test',
        'password' => 'SensitivePass!234',
        'password_confirmation' => 'SensitivePass!234',
        'barangay_id' => $company->id,
        'contact_number' => '09171234567',
    ], $overrides);
}

it('stores a +63 Company Admin contact number as 09XXXXXXXXX and keeps the field optional', function () {
    Mail::fake();
    $company = accountMailCompany();

    $this->actingAs(accountMailOwner())
        ->post(route('superadmin.admins.store'), accountMailPayload($company, ['contact_number' => '+63 917 123 4567']))
        ->assertRedirect(route('superadmin.management.admins'))
        ->assertSessionHasNoErrors();

    expect(User::where('email', 'new-company-admin@example.test')->value('contact_number'))->toBe('09171234567');

    $this->actingAs(accountMailOwner())
        ->post(route('superadmin.admins.store'), accountMailPayload($company, [
            'email' => 'no-phone-company-admin@example.test',
            'contact_number' => '   ',
        ]))
        ->assertRedirect(route('superadmin.management.admins'))
        ->assertSessionHasNoErrors();

    expect(User::where('email', 'no-phone-company-admin@example.test')->value('contact_number'))->toBeNull();

    $this->actingAs(accountMailOwner())
        ->post(route('superadmin.admins.store'), accountMailPayload($company, [
            'email' => 'bad-phone-company-admin@example.test',
            'contact_number' => '+1 917 123 4567',
        ]))
        ->assertSessionHasErrors(['contact_number' => 'Contact number must start with 09 and be exactly 11 digits.']);
});
