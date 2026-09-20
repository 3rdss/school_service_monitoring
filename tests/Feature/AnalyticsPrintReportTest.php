<?php

use App\Models\Barangay;
use App\Models\AuditLog;
use App\Models\NotificationEvent;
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

it('reports defined operational metrics only for the authenticated company and selected range', function () {
    $barangay = analyticsPrintBarangay();
    $otherBarangay = analyticsPrintBarangay();
    $admin = analyticsPrintUser('admin', $barangay->id, 'Metrics Admin');
    $recipient = analyticsPrintUser('student', $barangay->id, 'Metrics Recipient');
    $otherRecipient = analyticsPrintUser('student', $otherBarangay->id, 'Other Recipient');
    $selectedDate = now()->toDateString();

    AuditLog::create([
        'barangay_id' => $barangay->id,
        'action_type' => 'qr_boarding_failed',
        'description' => 'QR boarding was rejected: token used.',
        'logged_at' => now(),
    ]);
    AuditLog::create([
        'barangay_id' => $otherBarangay->id,
        'action_type' => 'qr_boarding_failed',
        'description' => 'Other Company QR rejection.',
        'logged_at' => now(),
    ]);
    NotificationEvent::create([
        'barangay_id' => $barangay->id,
        'user_id' => $recipient->id,
        'type' => 'announcement_alert',
        'dedupe_key' => 'metrics-own-delivered',
        'title' => 'Delivered',
        'body' => 'Delivered notification',
        'sent_at' => now(),
    ]);
    NotificationEvent::create([
        'barangay_id' => $otherBarangay->id,
        'user_id' => $otherRecipient->id,
        'type' => 'announcement_alert',
        'dedupe_key' => 'metrics-other-failed',
        'title' => 'Failed',
        'body' => 'Other Company notification',
        'failed_at' => now(),
        'failure_reason' => 'test',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.analytics.index', [
            'analytics_range' => 'custom',
            'start_date' => $selectedDate,
            'end_date' => $selectedDate,
        ]))
        ->assertOk()
        ->assertViewHas('operationalMetricRows', function ($rows) {
            return $rows->firstWhere('label', 'QR boarding failures')['total'] === 1
                && $rows->firstWhere('label', 'Notifications delivered')['total'] === 1
                && $rows->firstWhere('label', 'Notification failures')['total'] === 0;
        })
        ->assertViewHas('measuredSuccessfulTransactionCount', 1)
        ->assertViewHas('measuredFailedTransactionCount', 1)
        ->assertViewHas('latestQrBoardingAttempts', fn ($rows) => $rows->count() === 1 && $rows->first()->barangay_id === $barangay->id)
        ->assertViewHas('latestNotificationEvents', fn ($rows) => $rows->count() === 1 && $rows->first()->barangay_id === $barangay->id)
        ->assertSee('Recorded QR and notification outcomes');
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
