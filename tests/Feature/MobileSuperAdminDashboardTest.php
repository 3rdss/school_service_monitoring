<?php

use App\Models\Barangay;
use App\Models\ContactRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('requires a bearer token for the super admin mobile dashboard endpoint', function () {
    $this->getJson('/api/mobile/super-admin/dashboard')
        ->assertUnauthorized();
});

it('rejects non-super-admin tokens for the super admin mobile dashboard endpoint', function () {
    $barangay = mobileSuperAdminDashboardBarangay('Wrong Role');
    $user = mobileSuperAdminDashboardUser('admin', $barangay->id);
    $token = $user->createToken('admin-phone', ['mobile:admin'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/super-admin/dashboard')
        ->assertForbidden();
});

it('returns system totals and barangay summaries for a super admin', function () {
    $activeBarangay = mobileSuperAdminDashboardBarangay('Active Barangay', true);
    $inactiveBarangay = mobileSuperAdminDashboardBarangay('Inactive Barangay', false);
    mobileSuperAdminDashboardUser('admin', $activeBarangay->id);
    $superAdmin = mobileSuperAdminDashboardUser('super_admin', null);

    ContactRequest::create([
        'barangay_office_name' => 'Requesting Office',
        'contact_person' => 'Request Person',
        'email' => 'request@example.test',
        'phone' => '09170000000',
        'message' => 'Please review this request.',
        'status' => 'unread',
    ]);

    $token = $superAdmin->createToken('super-admin-phone', ['mobile:super-admin'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/super-admin/dashboard')
        ->assertOk()
        ->assertJsonPath('dashboard.role', 'super_admin')
        ->assertJsonPath('summary.unread_contact_requests', 1)
        ->assertJsonPath('summary.total_barangays', 2)
        ->assertJsonPath('summary.active_barangays', 1)
        ->assertJsonPath('summary.inactive_barangays', 1)
        ->assertJsonPath('summary.total_barangay_admins', 1)
        ->assertJsonFragment(['name' => $activeBarangay->name])
        ->assertJsonFragment(['name' => $inactiveBarangay->name]);
});

it('excludes test tenants from official totals while retaining a labeled authorized summary', function () {
    $officialBarangay = mobileSuperAdminDashboardBarangay('Official Barangay');
    $testBarangay = mobileSuperAdminDashboardBarangay('Google Review', true, true);
    mobileSuperAdminDashboardUser('admin', $officialBarangay->id);
    mobileSuperAdminDashboardUser('admin', $testBarangay->id);
    $superAdmin = mobileSuperAdminDashboardUser('super_admin', null);
    $token = $superAdmin->createToken('super-admin-phone', ['mobile:super-admin'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/super-admin/dashboard')
        ->assertOk()
        ->assertJsonPath('summary.total_barangays', 1)
        ->assertJsonPath('summary.total_barangay_admins', 1)
        ->assertJsonFragment([
            'id' => $testBarangay->id,
            'name' => $testBarangay->name,
            'is_test' => true,
        ]);
});

function mobileSuperAdminDashboardBarangay(string $label, bool $isActive = true, bool $isTest = false): Barangay
{
    return Barangay::create([
        'name' => $label . ' ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MSA' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => $isActive,
        'is_test' => $isTest,
    ]);
}

function mobileSuperAdminDashboardUser(string $role, ?int $barangayId): User
{
    return User::factory()->create([
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09170000000',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
}
