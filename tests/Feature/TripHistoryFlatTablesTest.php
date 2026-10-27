<?php

use App\Models\AuditLog;
use App\Models\Barangay;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\OverspeedEvent;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('searches Student boardings by name or Student ID and keeps the Activity Logs on that Student', function () {
    $context = flatTripContext();
    $tripA = flatTrip($context, 'outbound', '2026-10-15 06:14:00', '2026-10-15 06:55:00');
    $tripB = flatTrip($context, 'return', '2026-10-15 16:21:00', '2026-10-15 16:54:00');
    $thirdee = flatStudent($context, 'Thirdee Ondis', 'HS-2026-0560');
    $elaine = flatStudent($context, 'Elaine Garcia', '2023-1001');
    flatBoarding($context, $tripA, $thirdee, '2026-10-15 06:26:58');
    flatBoarding($context, $tripB, $elaine, '2026-10-15 16:22:48');
    flatWait($context, $tripA, $thirdee, '2026-10-15 06:18:00', 'wait_5_minutes', '2026-10-15 06:19:00');
    flatWait($context, $tripB, $elaine, '2026-10-15 16:22:00', 'cannot_wait', '2026-10-15 16:22:30');

    foreach (['thirdee', 'HS-2026-0560'] as $term) {
        $this->actingAs($context['admin'])->get(route('admin.trip-history.index', ['student' => $term]))
            ->assertOk()
            ->assertViewHas('boardings', fn ($rows) => $rows->total() === 1 && $rows->items()[0]['student'] === 'Thirdee Ondis')
            // Only the Trip that Student was on, and only that Student's Wait Request.
            ->assertViewHas('activity', fn ($rows) => collect($rows->items())->pluck('trip_id')->unique()->values()->all() === [$tripA->id]
                && collect($rows->items())->pluck('action')->all() === ['Started Morning Trip', 'Wait Request Received', 'Driver Response', 'Ended Morning Trip'])
            ->assertSee('From Student: Thirdee Ondis (Stop: Main Gate)')
            ->assertSee('Approved (Wait Duration: 5 mins) · Student: Thirdee Ondis')
            ->assertDontSee('Elaine Garcia');
    }

    $this->actingAs($context['admin'])->get(route('admin.trip-history.index', ['student' => 'Elaine']))
        ->assertSee('Denied (Driver cannot wait) · Student: Elaine Garcia');

    $this->actingAs($context['admin'])->get(route('admin.trip-history.index', ['student' => 'Nobody Here']))
        ->assertViewHas('boardings', fn ($rows) => $rows->total() === 0)
        ->assertViewHas('activity', fn ($rows) => $rows->total() === 0)
        ->assertSee('No Student boardings match the selected filters.');
});

it('lists only Trip lifecycle events in the Activity Logs, with accurate details', function () {
    $context = flatTripContext();
    $trip = flatTrip($context, 'return', '2026-10-15 16:21:00', '2026-10-15 16:54:00');
    $needsReview = flatTrip($context, 'outbound', '2026-10-16 07:00:00', '2026-10-16 06:30:00');
    $student = flatStudent($context, 'Angelica Garcia', '2023-1002');
    flatBoarding($context, $trip, $student, '2026-10-15 16:22:40', 'manual');

    foreach (['qr_boarding_validated', 'manual_boarding_logged', 'qr_boarding_failed', 'trip_started', 'overspeed_detected', 'trip_departed_barangay_route'] as $minute => $action) {
        AuditLog::create([
            'barangay_id' => $context['company']->id, 'driver_id' => $context['driver']->id, 'bus_id' => $context['bus']->id,
            'trip_id' => $trip->id, 'action_type' => $action, 'description' => 'Logged '.$action,
            'logged_at' => '2026-10-15 16:'.str_pad((string) (30 + $minute), 2, '0', STR_PAD_LEFT).':00',
        ]);
    }
    OverspeedEvent::create([
        'barangay_id' => $context['company']->id, 'driver_id' => $context['driver']->id, 'bus_id' => $context['bus']->id,
        'trip_id' => $trip->id, 'route_model_id' => $context['route']->id, 'detected_speed_kmh' => 65.5, 'speed_limit_kmh' => 40,
        'latitude' => 15.1, 'longitude' => 120.7, 'detected_at' => '2026-10-15 16:36:00',
    ]);

    $response = $this->actingAs($context['admin'])->get(route('admin.trip-history.index'))->assertOk();
    $actions = fn () => collect($response->viewData('activity')->items());

    expect($actions()->pluck('action')->all())->toBe([
        // Newest date first: the Trip whose end is before its start is flagged, not shown as completed.
        'Started Morning Trip', 'Ended Morning Trip',
        'Started Afternoon Trip', 'Departed for Barangay route', 'System Alert', 'Ended Afternoon Trip',
    ])
        ->and($actions()->firstWhere('action', 'Ended Morning Trip')['details'])->toBe('End time is before the start time; this Trip needs review.')
        ->and($actions()->firstWhere('action', 'Started Afternoon Trip')['details'])->toBe('Route: PSAU to San Isidro Brgy Hall')
        ->and($actions()->firstWhere('action', 'Ended Afternoon Trip')['details'])->toBe('Trip completed in 33 mins')
        ->and($actions()->firstWhere('action', 'System Alert'))->toMatchArray([
            'details' => 'Overspeed Triggered (Speed: 65.5 km/h, Limit: 40 km/h)', 'alert' => true, 'time' => '4:36 PM',
            'bus_driver' => 'San Isidro Bus #2 ('.$context['driver']->user->display_name.')',
        ]);

    $response->assertDontSee('Validated QR boarding')
        ->assertDontSee('Recorded manual boarding')
        ->assertDontSee('Rejected QR boarding')
        ->assertSeeInOrder(['data-table="boardings"', 'Angelica Garcia', '4:22:40 PM', 'Manual Confirmation', '</table>'], false);
    expect($needsReview->id)->toBeInt();
});

it('fills a month into the date range unless exact dates were chosen', function () {
    $context = flatTripContext();
    flatTrip($context, 'outbound', '2026-09-30 07:00:00', '2026-09-30 07:40:00');
    $october = flatTrip($context, 'outbound', '2026-10-15 07:00:00', '2026-10-15 07:40:00');
    flatTrip($context, 'outbound', '2026-11-01 07:00:00', '2026-11-01 07:40:00');

    $this->actingAs($context['admin'])->get(route('admin.trip-history.index', ['month' => '2026-10']))
        ->assertOk()
        ->assertViewHas('filters', fn (array $filters) => $filters['date_from'] === '2026-10-01' && $filters['date_to'] === '2026-10-31')
        ->assertViewHas('periodSummary', fn (array $summary) => $summary['trips'] === 1)
        ->assertViewHas('activity', fn ($rows) => collect($rows->items())->pluck('trip_id')->unique()->all() === [$october->id]);

    $this->actingAs($context['admin'])->get(route('admin.trip-history.index', ['month' => '2026-10', 'date_from' => '2026-09-30', 'date_to' => '2026-09-30']))
        ->assertViewHas('periodSummary', fn (array $summary) => $summary['trips'] === 1)
        ->assertViewHas('filters', fn (array $filters) => $filters['date_from'] === '2026-09-30');

    $this->actingAs($context['admin'])->get(route('admin.trip-history.index', ['month' => 'October']))
        ->assertSessionHasErrors('month');
});

it('pairs a Bus with its one assigned Driver for the filter auto-select, without guessing', function () {
    $context = flatTripContext();
    $sharedBus = Bus::create(['barangay_id' => $context['company']->id, 'route_id' => $context['route']->id, 'bus_name' => 'Shared Bus', 'plate_number' => 'SHR-01', 'status' => 'available', 'capacity' => 20]);
    $first = flatDriver($context, 'First Shared Driver', $sharedBus);
    $second = flatDriver($context, 'Second Shared Driver', $sharedBus);
    $unassigned = flatDriver($context, 'Unassigned Driver', null);

    $this->actingAs($context['admin'])->get(route('admin.trip-history.index'))
        ->assertOk()
        ->assertViewHas('busDriverPairs', fn (array $pairs) => $pairs['busToDriver'] === [$context['bus']->id => $context['driver']->id]
            && $pairs['driverToBus'] === [$context['driver']->id => $context['bus']->id])
        ->assertSee('id="busDriverPairNote"', false)
        ->assertSee('Choose \' + resetText + \' to include Trips by others.', false);

    // Filtering stays exact: a Bus and Driver chosen together only show Trips with both.
    flatTrip($context, 'outbound', '2026-10-15 07:00:00', '2026-10-15 07:40:00');
    $this->actingAs($context['admin'])->get(route('admin.trip-history.index', ['bus_id' => $context['bus']->id, 'driver_id' => $first->id]))
        ->assertViewHas('periodSummary', fn (array $summary) => $summary['trips'] === 0);
    expect([$second->id, $unassigned->id])->each->toBeInt();
});

it('keeps archived names in both tables and the print, and stays inside the Company', function () {
    $context = flatTripContext();
    $trip = flatTrip($context, 'outbound', '2026-10-15 06:14:00', '2026-10-15 06:55:00');
    $student = flatStudent($context, 'Archived Student', '2023-9999');
    flatBoarding($context, $trip, $student, '2026-10-15 06:26:58');
    $driverName = $context['driver']->user->display_name;

    foreach ([$context['bus'], $context['route'], $context['pickupPoint'], $student, $context['driver']] as $record) {
        $record->delete();
    }

    // Another Company with a same-named Student never shows up.
    $other = flatTripContext('Other Flat Company');
    $otherTrip = flatTrip($other, 'outbound', '2026-10-15 06:14:00', '2026-10-15 06:55:00');
    flatBoarding($other, $otherTrip, flatStudent($other, 'Archived Student Twin', '2023-9998'), '2026-10-15 06:30:00');

    foreach ([route('admin.trip-history.index', ['student' => 'Archived']), route('admin.trip-history.print', ['student' => 'Archived'])] as $url) {
        $this->actingAs($context['admin'])->get($url)->assertOk()
            ->assertSeeInOrder(['data-table="boardings"', 'Archived Student', 'San Isidro Bus #2', $driverName, 'Main Gate', '</table>'], false)
            ->assertSee('Route: PSAU to San Isidro Brgy Hall')
            ->assertDontSee('Archived Student Twin')
            ->assertDontSee('Bus unavailable')
            ->assertDontSee('Driver unavailable')
            ->assertDontSee('Student unavailable');
    }

    $this->actingAs($context['admin'])->get(route('admin.trip-history.print', ['student' => 'Archived']))
        ->assertSee('Trip History Report')
        ->assertSee('/ “Archived”', false);
});

it('pages each flat table on its own', function () {
    $context = flatTripContext();
    $trip = flatTrip($context, 'outbound', '2026-10-15 06:00:00', '2026-10-15 08:00:00');
    $student = flatStudent($context, 'Paging Student', '2023-5000');
    for ($second = 0; $second < 51; $second++) {
        flatBoarding($context, $trip, $student, '2026-10-15 06:30:'.str_pad((string) $second, 2, '0', STR_PAD_LEFT));
    }

    $this->actingAs($context['admin'])->get(route('admin.trip-history.index'))
        ->assertViewHas('boardings', fn ($rows) => $rows->total() === 51 && count($rows->items()) === 50)
        ->assertSee('boardings_page=2', false);

    $this->actingAs($context['admin'])->get(route('admin.trip-history.index', ['boardings_page' => 2]))
        ->assertViewHas('boardings', fn ($rows) => count($rows->items()) === 1 && $rows->items()[0]['boarding_time'] === '6:30:50 AM')
        ->assertViewHas('activity', fn ($rows) => $rows->currentPage() === 1 && $rows->total() === 2);
});

function flatTripContext(string $companyName = 'Flat Table Company'): array
{
    $company = Barangay::create(['name' => $companyName, 'is_active' => true]);
    $admin = User::factory()->create([
        'role' => 'admin', 'barangay_id' => $company->id, 'approval_status' => 'approved', 'is_approved' => true, 'is_active' => true,
        'privacy_terms_accepted_at' => now(), 'privacy_terms_version' => config('privacy.terms_version'),
    ]);
    $route = RouteModel::create(['barangay_id' => $company->id, 'route_name' => 'PSAU to San Isidro Brgy Hall']);
    $bus = Bus::create(['barangay_id' => $company->id, 'route_id' => $route->id, 'bus_name' => 'San Isidro Bus #2', 'plate_number' => 'SIB-'.$company->id, 'status' => 'available', 'capacity' => 30]);
    $pickupPoint = PickupPoint::create(['barangay_id' => $company->id, 'route_model_id' => $route->id, 'pickup_point_name' => 'Main Gate']);
    $context = compact('company', 'admin', 'route', 'bus', 'pickupPoint');
    $context['driver'] = flatDriver($context, 'Jun', $bus);

    return $context;
}

function flatDriver(array $context, string $name, ?Bus $bus): Driver
{
    $user = User::factory()->create(['role' => 'driver', 'barangay_id' => $context['company']->id, 'approval_status' => 'approved', 'is_approved' => true, 'is_active' => true]);

    return Driver::create([
        'user_id' => $user->id, 'barangay_id' => $context['company']->id, 'bus_id' => $bus?->id, 'full_name' => $name,
        'email' => $user->email, 'contact_number' => '09170000081', 'license_number' => 'FLAT-'.$user->id, 'is_active' => true,
    ]);
}

function flatTrip(array $context, string $direction, string $startedAt, string $endedAt): Trip
{
    return Trip::create([
        'barangay_id' => $context['company']->id, 'driver_id' => $context['driver']->id, 'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id, 'trip_status' => 'ended', 'trip_direction' => $direction,
        'started_at' => $startedAt, 'ended_at' => $endedAt,
    ]);
}

function flatStudent(array $context, string $name, string $studentIdNumber): Student
{
    $user = User::factory()->create(['role' => 'student', 'barangay_id' => $context['company']->id, 'approval_status' => 'approved', 'is_approved' => true, 'is_active' => true]);

    return Student::create([
        'user_id' => $user->id, 'barangay_id' => $context['company']->id, 'student_id_number' => $studentIdNumber,
        'full_name' => $name, 'status' => 'approved', 'is_approved' => true,
    ]);
}

function flatBoarding(array $context, Trip $trip, Student $student, string $boardedAt, string $source = 'qr_reusable'): BoardingLog
{
    return BoardingLog::create([
        'barangay_id' => $context['company']->id, 'student_id' => $student->id, 'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id, 'trip_id' => $trip->id, 'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id, 'boarded_at' => $boardedAt, 'boarding_status' => 'boarded', 'scan_source' => $source,
    ]);
}

function flatWait(array $context, Trip $trip, Student $student, string $requestedAt, ?string $response, ?string $respondedAt): StudentWaitingState
{
    return StudentWaitingState::create([
        'barangay_id' => $context['company']->id, 'student_id' => $student->id, 'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id, 'pickup_point_id' => $context['pickupPoint']->id, 'trip_id' => $trip->id,
        'driver_id' => $context['driver']->id, 'action_type' => 'wait_request', 'driver_response' => $response,
        'lifecycle_status' => 'expired', 'requested_at' => $requestedAt, 'driver_responded_at' => $respondedAt, 'is_active' => false,
    ]);
}
