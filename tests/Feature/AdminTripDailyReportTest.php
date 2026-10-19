<?php

use App\Models\Barangay;
use App\Models\AuditLog;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('groups the Company Trip History by date and applies single-date and direction filters', function () {
    $context = tripDailyReportContext();
    $morning = tripDailyReportTrip($context, 'outbound', '2026-09-29 07:00:00');
    tripDailyReportTrip($context, 'return', '2026-09-29 15:00:00');
    tripDailyReportTrip($context, 'outbound', '2026-09-30 07:00:00');

    $this->actingAs($context['admin'])
        ->get(route('admin.trip-history.index', [
            'date_from' => '2026-09-29',
            'trip_direction' => 'outbound',
        ]))
        ->assertOk()
        ->assertSee('Reports by Date')
        ->assertSee('September 29, 2026')
        ->assertDontSee('September 30, 2026')
        ->assertSee(route('admin.trip-history.daily', ['date' => '2026-09-29', 'trip_direction' => 'outbound']))
        ->assertViewHas('dailyDates', fn ($dates) => $dates->total() === 1)
        ->assertViewHas('dailyTrips', fn ($groups) => $groups->get('2026-09-29')->count() === 1
            && $groups->get('2026-09-29')->first()->id === $morning->id);
});

it('shows each Trip boarders and only the waiting activity linked to that Trip', function () {
    $context = tripDailyReportContext();
    $trip = tripDailyReportTrip($context, 'outbound', '2026-09-29 07:00:00');
    $afternoonTrip = tripDailyReportTrip($context, 'return', '2026-09-29 15:00:00');
    $student = tripDailyReportStudent($context, 'Report Boarding Student');
    $otherStudent = tripDailyReportStudent($context, 'Unlinked Request Student');

    BoardingLog::create([
        'barangay_id' => $context['company']->id,
        'student_id' => $student->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $trip->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'boarded_at' => '2026-09-29 07:15:00',
        'boarding_status' => 'boarded',
        'scan_source' => 'qr',
    ]);
    BoardingLog::create([
        'barangay_id' => $context['company']->id,
        'student_id' => $student->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $afternoonTrip->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'boarded_at' => '2026-09-29 15:12:00',
        'boarding_status' => 'boarded',
        'scan_source' => 'qr',
    ]);

    StudentWaitingState::create([
        'barangay_id' => $context['company']->id,
        'student_id' => $student->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'trip_id' => $trip->id,
        'driver_id' => $context['driver']->id,
        'action_type' => 'wait_request',
        'driver_response' => 'wait_5_minutes',
        'lifecycle_status' => 'expired',
        'requested_at' => '2026-09-29 07:05:00',
        'driver_responded_at' => '2026-09-29 07:06:00',
        'expires_at' => '2026-09-29 07:11:00',
        'completed_at' => '2026-09-29 07:11:00',
        'is_active' => false,
    ]);

    AuditLog::create([
        'barangay_id' => $context['company']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_id' => $trip->id,
        'action_type' => 'trip_started',
        'description' => 'Driver Daily Report Driver started morning Trip on Daily Report Bus.',
        'logged_at' => '2026-09-29 07:00:00',
    ]);
    StudentWaitingState::create([
        'barangay_id' => $context['company']->id,
        'student_id' => $otherStudent->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'trip_id' => null,
        'driver_id' => null,
        'action_type' => 'wait_request',
        'requested_at' => '2026-09-29 07:20:00',
        'is_active' => false,
    ]);

    $this->actingAs($context['admin'])
        ->get(route('admin.trip-history.daily', ['date' => '2026-09-29']))
        ->assertOk()
        ->assertSee('Daily Summary')
        ->assertSee('Daily Student Boarding Summary')
        ->assertSee('Morning Trip')
        ->assertSee('Afternoon Trip')
        ->assertSee('Report Boarding Student')
        ->assertSee('Date')
        ->assertSee('Time')
        ->assertSee('Sep 29, 2026')
        ->assertSee('Morning')
        ->assertSee('7:15 AM')
        ->assertSee('Afternoon')
        ->assertSee('3:12 PM')
        ->assertSee('Dynamic QR')
        ->assertSee('Trip Activity Logs')
        ->assertSee('Date')
        ->assertSee('Time')
        ->assertSee('Performed By')
        ->assertSee('Action Taken')
        ->assertSee('Driver: Daily Report Driver')
        ->assertSee('Started Morning Trip')
        ->assertSee('Sep 29, 2026')
        ->assertSee('7:00 AM')
        ->assertDontSee('Driver Daily Report Driver started morning Trip on Daily Report Bus.')
        ->assertSee('Wait 5 Minutes')
        ->assertSee('Expired')
        ->assertDontSee('Unlinked Request Student')
        ->assertSee(route('admin.trip-history.show', $trip->id))
        ->assertViewHas('dailyBoardingSummary', fn ($rows) => $rows->count() === 1
        && $rows->first()['student_name'] === 'Report Boarding Student'
        && $rows->first()['pattern'] === 'Both Trips'
        && count($rows->first()['morning']) === 1
        && count($rows->first()['afternoon']) === 1
        && count($rows->first()['times']) === 2
        && $rows->first()['times'][0]['period'] === 'Morning'
        && $rows->first()['times'][0]['time'] === '7:15 AM'
        && $rows->first()['times'][1]['period'] === 'Afternoon'
        && $rows->first()['times'][1]['time'] === '3:12 PM');
});

it('prints the date-first report using the selected direction and Company scope', function () {
    $context = tripDailyReportContext();
    $morning = tripDailyReportTrip($context, 'outbound', '2026-09-29 07:00:00');
    $afternoon = tripDailyReportTrip($context, 'return', '2026-09-29 15:00:00');
    $student = tripDailyReportStudent($context, 'Print Report Student');

    StudentWaitingState::create([
        'barangay_id' => $context['company']->id,
        'student_id' => $student->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'trip_id' => $afternoon->id,
        'driver_id' => $context['driver']->id,
        'action_type' => 'wait_request',
        'driver_response' => 'wait_5_minutes',
        'lifecycle_status' => 'expired',
        'requested_at' => '2026-09-29 15:05:00',
        'is_active' => false,
    ]);
    BoardingLog::create([
        'barangay_id' => $context['company']->id,
        'student_id' => $student->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $afternoon->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'boarded_at' => '2026-09-29 15:03:00',
        'boarding_status' => 'boarded',
        'scan_source' => 'qr',
    ]);
    AuditLog::create([
        'barangay_id' => $context['company']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_id' => $afternoon->id,
        'action_type' => 'trip_started',
        'description' => 'Driver started the afternoon Trip.',
        'logged_at' => '2026-09-29 15:00:00',
    ]);

    $this->actingAs($context['admin'])
        ->get(route('admin.trip-history.print', [
            'date' => '2026-09-29',
            'trip_direction' => 'return',
        ]))
        ->assertOk()
        ->assertSee('Daily Trip Report')
        ->assertSee('Report Coverage')
        ->assertSee('Daily Trip Report Company')
        ->assertSee('Daily Student Boarding Summary')
        ->assertSee('Date')
        ->assertSee('Time')
        ->assertSee('Sep 29, 2026')
        ->assertSee('Afternoon')
        ->assertSee('3:03 PM')
        ->assertSee('Generated by:')
        ->assertSee('Afternoon only')
        ->assertSee('Afternoon Trip')
        ->assertDontSee('Morning Trip')
        ->assertSee('Trip #'.$afternoon->id)
        ->assertSee('Wait Requests and Pickup Updates')
        ->assertSee('Print Report Student')
        ->assertSee('Afternoon only')
        ->assertSee('Trip Activity Logs')
        ->assertSee('Date')
        ->assertSee('Time')
        ->assertSee('Performed By')
        ->assertSee('Action Taken')
        ->assertSee('Driver: Daily Report Driver')
        ->assertSee('Started Afternoon Trip')
        ->assertDontSee('Trip #'.$morning->id)
        ->assertViewHas('dailyBoardingSummaries', function ($summaries) {
            $rows = $summaries->get('2026-09-29');

            return $rows->count() === 1
                && $rows->first()['pattern'] === null
                && $rows->first()['morning'] === []
                && count($rows->first()['afternoon']) === 1
                && count($rows->first()['times']) === 1
                && $rows->first()['times'][0]['period'] === 'Afternoon';
        });
});

it('does not expose another Company Trips or linked records in a daily report', function () {
    $context = tripDailyReportContext();
    $otherCompany = Barangay::create(['name' => 'Other Trip Report Company', 'is_active' => true]);
    $otherRoute = RouteModel::create(['barangay_id' => $otherCompany->id, 'route_name' => 'Other Report Route']);
    $otherBus = Bus::create([
        'barangay_id' => $otherCompany->id,
        'route_id' => $otherRoute->id,
        'bus_name' => 'Private Other Company Bus',
        'plate_number' => 'OTHER-01',
        'status' => 'available',
        'capacity' => 20,
    ]);
    $otherDriverUser = User::factory()->create([
        'role' => 'driver',
        'barangay_id' => $otherCompany->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
    $otherDriver = Driver::create([
        'user_id' => $otherDriverUser->id,
        'barangay_id' => $otherCompany->id,
        'bus_id' => $otherBus->id,
        'full_name' => 'Private Other Company Driver',
        'email' => 'other-driver-trip-report@example.test',
        'contact_number' => '09170000091',
        'license_number' => 'OTHER-DL-01',
        'is_active' => true,
    ]);
    Trip::create([
        'barangay_id' => $otherCompany->id,
        'driver_id' => $otherDriver->id,
        'bus_id' => $otherBus->id,
        'route_model_id' => $otherRoute->id,
        'trip_status' => 'ended',
        'trip_direction' => 'outbound',
        'started_at' => '2026-09-29 07:00:00',
        'ended_at' => '2026-09-29 08:00:00',
    ]);
    $companyTrip = tripDailyReportTrip($context, 'outbound', '2026-09-29 07:30:00');
    $otherStudentUser = User::factory()->create([
        'role' => 'student',
        'barangay_id' => $otherCompany->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
    $otherStudent = Student::create([
        'user_id' => $otherStudentUser->id,
        'barangay_id' => $otherCompany->id,
        'student_id_number' => '2999999999',
        'full_name' => 'Private Other Company Boarder',
        'status' => 'approved',
        'is_approved' => true,
    ]);
    BoardingLog::create([
        'barangay_id' => $otherCompany->id,
        'student_id' => $otherStudent->id,
        'driver_id' => $otherDriver->id,
        'bus_id' => $otherBus->id,
        'trip_id' => $companyTrip->id,
        'route_model_id' => $otherRoute->id,
        'boarded_at' => '2026-09-29 07:45:00',
        'boarding_status' => 'boarded',
        'scan_source' => 'qr',
    ]);
    AuditLog::create([
        'barangay_id' => $otherCompany->id,
        'driver_id' => $otherDriver->id,
        'bus_id' => $otherBus->id,
        'route_model_id' => $otherRoute->id,
        'trip_id' => $companyTrip->id,
        'action_type' => 'trip_started',
        'description' => 'Private Other Company Trip Audit Log',
        'logged_at' => '2026-09-29 07:30:00',
    ]);

    $this->actingAs($context['admin'])
        ->get(route('admin.trip-history.daily', ['date' => '2026-09-29']))
        ->assertOk()
        ->assertDontSee('Private Other Company Bus')
        ->assertDontSee('Private Other Company Driver')
        ->assertDontSee('Private Other Company Boarder')
        ->assertDontSee('Private Other Company Trip Audit Log')
        ->assertViewHas('trips', fn ($trips) => $trips->where('id', $companyTrip->id)->first()->boarding_logs_count === 0)
        ->assertViewHas('dailyBoardingSummary', fn ($rows) => $rows->isEmpty());
});

function tripDailyReportContext(): array
{
    $company = Barangay::create(['name' => 'Daily Trip Report Company', 'is_active' => true]);
    $admin = User::factory()->create([
        'role' => 'admin',
        'barangay_id' => $company->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
        'privacy_terms_accepted_at' => now(),
        'privacy_terms_version' => config('privacy.terms_version'),
    ]);
    $route = RouteModel::create(['barangay_id' => $company->id, 'route_name' => 'Daily Report Route']);
    $bus = Bus::create([
        'barangay_id' => $company->id,
        'route_id' => $route->id,
        'bus_name' => 'Daily Report Bus',
        'plate_number' => 'DAILY-01',
        'status' => 'available',
        'capacity' => 30,
    ]);
    $driverUser = User::factory()->create([
        'role' => 'driver',
        'barangay_id' => $company->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
    $driver = Driver::create([
        'user_id' => $driverUser->id,
        'barangay_id' => $company->id,
        'bus_id' => $bus->id,
        'full_name' => 'Daily Report Driver',
        'email' => 'daily-report-driver@example.test',
        'contact_number' => '09170000081',
        'license_number' => 'DAILY-DL-01',
        'is_active' => true,
    ]);
    $pickupPoint = PickupPoint::create([
        'barangay_id' => $company->id,
        'route_model_id' => $route->id,
        'pickup_point_name' => 'Daily Report Pickup',
    ]);

    return compact('company', 'admin', 'route', 'bus', 'driver', 'pickupPoint');
}

function tripDailyReportTrip(array $context, string $direction, string $startedAt): Trip
{
    return Trip::create([
        'barangay_id' => $context['company']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'ended',
        'trip_direction' => $direction,
        'started_at' => $startedAt,
        'ended_at' => date('Y-m-d H:i:s', strtotime($startedAt.' + 45 minutes')),
    ]);
}

function tripDailyReportStudent(array $context, string $name): Student
{
    static $nextStudentId = 0;
    $nextStudentId++;

    $studentUser = User::factory()->create([
        'role' => 'student',
        'barangay_id' => $context['company']->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);

    return Student::create([
        'user_id' => $studentUser->id,
        'barangay_id' => $context['company']->id,
        'student_id_number' => '290000'.str_pad((string) $nextStudentId, 4, '0', STR_PAD_LEFT),
        'full_name' => $name,
        'status' => 'approved',
        'is_approved' => true,
    ]);
}
