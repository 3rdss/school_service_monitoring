<?php

use App\Models\AuditLog;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('prints a complete same-barangay audit report with summary beyond the paginated index limit', function () {
    $barangay = auditPrintBarangay('Own');
    $otherBarangay = auditPrintBarangay('Other');
    $admin = auditPrintAdmin($barangay, 'Report Admin');

    foreach (range(1, 21) as $number) {
        AuditLog::create([
            'barangay_id' => $barangay->id,
            'action_type' => 'trip_direction_corrected',
            'description' => "Own trip record {$number}",
            'logged_at' => now()->subMinutes($number),
        ]);
    }

    AuditLog::create([
        'barangay_id' => $barangay->id,
        'action_type' => 'overspeed_detected',
        'description' => 'Own overspeed record',
        'logged_at' => now(),
    ]);

    AuditLog::create([
        'barangay_id' => $otherBarangay->id,
        'action_type' => 'trip_direction_corrected',
        'description' => 'Other barangay private record',
        'logged_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.print'))
        ->assertOk()
        ->assertSee('Audit Log Summary Report')
        ->assertSee('<th class="column-date">Date</th>', false)
        ->assertSee('<th class="column-time">Time</th>', false)
        ->assertSee('Report Admin')
        ->assertSee('Own trip record 21')
        ->assertSee('Trip Direction Corrected')
        ->assertSee('Overspeed Detected')
        ->assertSee('22')
        ->assertDontSee('Other barangay private record');
});

it('applies the existing audit filters to both print summary and detailed records', function () {
    $barangay = auditPrintBarangay('Filtered');
    $admin = auditPrintAdmin($barangay, 'Filter Admin');

    AuditLog::create([
        'barangay_id' => $barangay->id,
        'action_type' => 'wait_request',
        'description' => 'Requested at Riverside',
        'logged_at' => '2026-08-03 08:00:00',
    ]);

    AuditLog::create([
        'barangay_id' => $barangay->id,
        'action_type' => 'trip_ended',
        'description' => 'Unrelated completed trip',
        'logged_at' => '2026-08-03 09:00:00',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.print', [
            'action_type' => 'wait_request',
            'logged_date' => '2026-08-03',
            'search' => 'Riverside',
        ]))
        ->assertOk()
        ->assertSee('Wait Request')
        ->assertSee('2026-08-03')
        ->assertSee('Riverside')
        ->assertSee('A student asked the driver to wait at the pickup point for the assigned bus.')
        ->assertDontSee('Unrelated completed trip');
});

function auditPrintBarangay(string $label): Barangay
{
    return Barangay::create([
        'name' => "{$label} Audit Barangay",
        'code' => strtoupper(substr($label, 0, 3)) . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function auditPrintAdmin(Barangay $barangay, string $name): User
{
    return User::factory()->create([
        'name' => $name,
        'role' => 'admin',
        'barangay_id' => $barangay->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
        'privacy_terms_accepted_at' => now(),
        'privacy_terms_version' => config('privacy.terms_version'),
    ]);
}
