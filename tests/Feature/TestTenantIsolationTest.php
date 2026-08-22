<?php

use App\Models\AuditLog;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('shows only active official barangays on public registration pages', function () {
    $official = testTenantBarangay('Official Barangay');
    $test = testTenantBarangay('Google Review Barangay', true, true);
    $inactive = testTenantBarangay('Inactive Barangay', false);

    $this->get(route('student.register.create'))
        ->assertOk()
        ->assertSee($official->name)
        ->assertDontSee($test->name)
        ->assertDontSee($inactive->name);

    $this->get(route('parent.register.create'))
        ->assertOk()
        ->assertSee($official->name)
        ->assertDontSee($test->name)
        ->assertDontSee($inactive->name);
});

it('rejects a forged public student registration for a test barangay', function () {
    Storage::fake('local');
    $test = testTenantBarangay('Google Review Barangay', true, true);

    $this->post(route('student.register.store'), [
        'barangay_id' => $test->id,
        'full_name' => 'Public Test Student',
        'email' => 'public-test-student@example.test',
        'password' => 'ValidPassword123!',
        'password_confirmation' => 'ValidPassword123!',
        'contact_number' => '09170000000',
        'student_id_number' => '202600001',
        'course' => 'Test Course',
        'year_level' => '1',
        'student_id_photo' => UploadedFile::fake()->create('student-id.jpg', 100, 'image/jpeg'),
        'privacy_terms_agreed' => '1',
    ])->assertSessionHasErrors('barangay_id');

    $this->assertDatabaseMissing('users', ['email' => 'public-test-student@example.test']);
});

it('rejects a forged public parent registration for a test barangay', function () {
    Storage::fake('local');
    $test = testTenantBarangay('Google Review Barangay', true, true);

    $this->post(route('parent.register.store'), [
        'barangay_id' => $test->id,
        'full_name' => 'Public Test Parent',
        'email' => 'public-test-parent@example.test',
        'password' => 'ValidPassword123!',
        'password_confirmation' => 'ValidPassword123!',
        'contact_number' => '09170000001',
        'student_id_number' => '202600001',
        'relationship' => 'Guardian',
        'proof_document' => UploadedFile::fake()->create('proof.jpg', 100, 'image/jpeg'),
        'privacy_terms_agreed' => '1',
    ])->assertSessionHasErrors('barangay_id');

    $this->assertDatabaseMissing('users', ['email' => 'public-test-parent@example.test']);
});

it('lets an authorized super admin classify and see a test barangay', function () {
    $superAdmin = User::factory()->create([
        'role' => 'super_admin',
        'barangay_id' => null,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);

    $this->actingAs($superAdmin)
        ->post(route('superadmin.barangays.store'), [
            'name' => 'Google Play Review',
            'code' => 'GPR',
            'is_test' => '1',
        ])
        ->assertRedirect(route('superadmin.management'));

    $barangay = Barangay::where('code', 'GPR')->firstOrFail();
    expect($barangay->is_test)->toBeTrue();
    $this->assertDatabaseHas('audit_logs', [
        'barangay_id' => $barangay->id,
        'action_type' => 'reviewer_test_barangay_created',
    ]);

    $this->actingAs($superAdmin)
        ->get(route('superadmin.management'))
        ->assertOk()
        ->assertSee('Google Play Review')
        ->assertSee('TEST');
});

it('allows only one active reviewer test barangay through super admin management', function () {
    $existing = testTenantBarangay('Existing Reviewer Tenant', true, true);
    $superAdmin = testTenantAdmin(null, 'single-reviewer-owner@example.test', 'super_admin');

    $this->actingAs($superAdmin)
        ->from(route('superadmin.management'))
        ->post(route('superadmin.barangays.store'), [
            'name' => 'Duplicate Reviewer Tenant',
            'code' => 'DRT',
            'is_test' => '1',
        ])
        ->assertRedirect(route('superadmin.management'))
        ->assertSessionHasErrors('is_test');

    expect(Barangay::where('is_test', true)->where('is_active', true)->count())->toBe(1)
        ->and(Barangay::whereKey($existing->id)->exists())->toBeTrue();
    $this->assertDatabaseMissing('barangays', ['code' => 'DRT']);
});

it('blocks classifying another active barangay as reviewer test and allows editing the current one', function () {
    $existing = testTenantBarangay('Existing Reviewer Tenant', true, true);
    $official = testTenantBarangay('Official Candidate');
    $superAdmin = testTenantAdmin(null, 'classification-owner@example.test', 'super_admin');

    $this->actingAs($superAdmin)
        ->from(route('superadmin.barangays.edit', $official))
        ->put(route('superadmin.barangays.update', $official), [
            'name' => $official->name,
            'code' => $official->code,
            'is_active' => '1',
            'is_test' => '1',
        ])
        ->assertSessionHasErrors('is_test');

    expect($official->fresh()->is_test)->toBeFalse();

    $this->actingAs($superAdmin)
        ->put(route('superadmin.barangays.update', $existing), [
            'name' => $existing->name,
            'code' => $existing->code,
            'is_active' => '1',
            'is_test' => '1',
        ])
        ->assertRedirect(route('superadmin.management'))
        ->assertSessionHasNoErrors();
});

it('audits reviewer test classification changes', function () {
    $barangay = testTenantBarangay('Classification Candidate');
    $superAdmin = testTenantAdmin(null, 'audit-owner@example.test', 'super_admin');

    $this->actingAs($superAdmin)
        ->put(route('superadmin.barangays.update', $barangay), [
            'name' => $barangay->name,
            'code' => $barangay->code,
            'is_active' => '1',
            'is_test' => '1',
        ])
        ->assertRedirect(route('superadmin.management'));

    $this->assertDatabaseHas('audit_logs', [
        'barangay_id' => $barangay->id,
        'action_type' => 'reviewer_test_barangay_enabled',
    ]);

    $this->actingAs($superAdmin)
        ->put(route('superadmin.barangays.update', $barangay), [
            'name' => $barangay->name,
            'code' => $barangay->code,
            'is_active' => '1',
            'is_test' => '0',
        ])
        ->assertRedirect(route('superadmin.management'));

    $this->assertDatabaseHas('audit_logs', [
        'barangay_id' => $barangay->id,
        'action_type' => 'reviewer_test_barangay_disabled',
    ]);
    expect(AuditLog::where('barangay_id', $barangay->id)->count())->toBe(2);
});

it('excludes test tenants from desktop official global totals while keeping their labeled row', function () {
    $official = testTenantBarangay('Official Barangay');
    $test = testTenantBarangay('Google Review Barangay', true, true);
    testTenantAdmin($official->id, 'official-admin@example.test');
    testTenantAdmin($test->id, 'review-admin@example.test');
    $superAdmin = testTenantAdmin(null, 'owner@example.test', 'super_admin');

    $this->actingAs($superAdmin)
        ->get(route('superadmin.dashboard'))
        ->assertOk()
        ->assertViewHas('totalBarangays', 1)
        ->assertViewHas('totalBarangayAdmins', 1)
        ->assertSee($test->name)
        ->assertSee('TEST');
});

function testTenantBarangay(string $name, bool $isActive = true, bool $isTest = false): Barangay
{
    return Barangay::create([
        'name' => $name . ' ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'TT' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => $isActive,
        'is_test' => $isTest,
    ]);
}

function testTenantAdmin(?int $barangayId, string $email, string $role = 'admin'): User
{
    return User::factory()->create([
        'email' => $email,
        'role' => $role,
        'barangay_id' => $barangayId,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
}
