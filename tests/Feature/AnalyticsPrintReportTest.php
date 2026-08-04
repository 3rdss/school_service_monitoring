<?php

use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders the formal analytics print report from the existing filtered analytics data', function () {
    $barangay = analyticsPrintBarangay();
    $admin = analyticsPrintUser('admin', $barangay->id, 'Analytics Report Admin');

    $this->actingAs($admin)
        ->get(route('admin.analytics.print', [
            'analytics_range' => 'custom',
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-03',
        ]))
        ->assertOk()
        ->assertSee('Operational Analytics Summary Report')
        ->assertSee($barangay->name)
        ->assertSee('Analytics Report Admin')
        ->assertSee('Custom Range: Aug 01, 2026 to Aug 03, 2026')
        ->assertSee('Executive Summary')
        ->assertSee('System Insights')
        ->assertSee('Driver Compliance Score')
        ->assertSee('Bus Utilization');
});

it('keeps the existing analytics validation on the print report', function () {
    $barangay = analyticsPrintBarangay();
    $admin = analyticsPrintUser('admin', $barangay->id, 'Validation Admin');

    $this->actingAs($admin)
        ->get(route('admin.analytics.print', [
            'analytics_range' => 'custom',
            'start_date' => '2026-08-03',
            'end_date' => '2026-08-01',
        ]))
        ->assertSessionHasErrors('end_date');
});

function analyticsPrintBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Analytics Print Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'AP' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function analyticsPrintUser(string $role, int $barangayId, string $name): User
{
    return User::factory()->create([
        'name' => $name,
        'role' => $role,
        'barangay_id' => $barangayId,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
        'privacy_terms_accepted_at' => now(),
        'privacy_terms_version' => config('privacy.terms_version'),
    ]);
}
