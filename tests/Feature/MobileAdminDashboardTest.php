<?php

use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('requires a bearer token for the admin mobile dashboard endpoint', function () {
    $this->getJson('/api/mobile/admin/dashboard')
        ->assertUnauthorized();
});

it('rejects non-admin tokens for the admin mobile dashboard endpoint', function () {
    $barangay = mobileAdminDashboardBarangay('Wrong Role');
    $user = mobileAdminDashboardUser('student', $barangay->id);
    $token = $user->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/admin/dashboard')
        ->assertForbidden();
});

it('returns only the authenticated admins barangay dashboard context', function () {
    $barangay = mobileAdminDashboardBarangay('Own Barangay');
    $otherBarangay = mobileAdminDashboardBarangay('Other Barangay');
    $admin = mobileAdminDashboardUser('admin', $barangay->id);
    mobileAdminDashboardUser('student', $otherBarangay->id);
    $token = $admin->createToken('admin-phone', ['mobile:admin'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/admin/dashboard')
        ->assertOk()
        ->assertJsonPath('dashboard.role', 'admin')
        ->assertJsonPath('dashboard.barangay.id', $barangay->id)
        ->assertJsonPath('dashboard.barangay.name', $barangay->name)
        ->assertJsonPath('summary.total_students', 0)
        ->assertJsonMissing(['name' => $otherBarangay->name]);
});

function mobileAdminDashboardBarangay(string $label): Barangay
{
    return Barangay::create([
        'name' => $label . ' ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MAD' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function mobileAdminDashboardUser(string $role, ?int $barangayId): User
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
