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
            ->assertViewHas('summary', fn ($rows) => $rows->total() === 1 && $rows->items()[0]['student'] === 'Thirdee Ondis')
            ->assertViewHas('waits', fn ($rows) => $rows->total() === 1 && $rows->items()[0]['student'] === 'Thirdee Ondis')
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
        ->assertViewHas('summary', fn ($rows) => $rows->total() === 0)
        ->assertViewHas('waits', fn ($rows) => $rows->total() === 0)
        ->assertViewHas('activity', fn ($rows) => $rows->total() === 0)
        ->assertSee('No Student boardings match the selected filters.')
        ->assertSee('No Wait Requests match the selected filters.');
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
            'bus' => 'San Isidro Bus #2', 'driver' => $context['driver']->user->display_name,
        ]);

    $response->assertSeeInOrder(['data-table="activity"', '<th scope="col">Date</th>', '<th scope="col">Time</th>', '<th scope="col">Trip ID</th>',
        '<th scope="col">Bus</th>', '<th scope="col">Driver</th>', '<th scope="col">Action Taken</th>', '<th scope="col">Details / Remarks</th>', '</thead>'], false)
        ->assertSeeInOrder(['data-table="activity"', 'System Alert', '</table>'], false)
        ->assertDontSee('<th scope="col">Bus / Driver</th>', false)
        ->assertDontSee('San Isidro Bus #2 ('.$context['driver']->user->display_name.')')
        ->assertDontSee('Validated QR boarding')
        ->assertDontSee('Recorded manual boarding')
        ->assertDontSee('Rejected QR boarding')
        ->assertSeeInOrder(['data-table="summary"', 'Angelica Garcia', '4:22 PM', '</table>'], false);
    expect($needsReview->id)->toBeInt();
});

it('filters by date range and Trip only, with no Month filter', function () {
    $context = flatTripContext();
    flatTrip($context, 'outbound', '2026-09-30 07:00:00', '2026-09-30 07:40:00');
    $october = flatTrip($context, 'outbound', '2026-10-15 07:00:00', '2026-10-15 07:40:00');
    flatTrip($context, 'return', '2026-10-15 16:00:00', '2026-10-15 16:40:00');

    $this->actingAs($context['admin'])->get(route('admin.trip-history.index'))
        ->assertOk()
        ->assertDontSee('id="month"', false)
        ->assertSee('<label for="trip_direction" class="form-label">Trips</label>', false)
        ->assertSee('>All Trips</option>', false)
        ->assertDontSee('All Sessions')
        ->assertDontSee('Unique Students')
        ->assertSee('<option value="">All Buses</option>', false)
        ->assertSee('<option value="">All Drivers</option>', false);

    $noBuses = flatTripContext('Company Without Buses');
    $noBuses['driver']->update(['bus_id' => null]);
    $noBuses['bus']->delete();
    $this->actingAs($noBuses['admin'])->get(route('admin.trip-history.index'))
        ->assertOk()
        ->assertSee('<option value="">All Buses</option>', false)
        ->assertDontSee('No buses in this Company');

    // An old bookmarked month link is ignored rather than rejected; Date From and Date To decide the range.
    $this->actingAs($context['admin'])->get(route('admin.trip-history.index', ['month' => '2026-10']))
        ->assertOk()
        ->assertSessionHasNoErrors()
        ->assertViewHas('filters', fn (array $filters) => !array_key_exists('month', $filters) && $filters['date_from'] === null)
        ->assertViewHas('periodSummary', fn (array $summary) => $summary['trips'] === 3);

    $this->actingAs($context['admin'])->get(route('admin.trip-history.index', ['date_from' => '2026-10-01', 'date_to' => '2026-10-31', 'trip_direction' => 'outbound']))
        ->assertViewHas('periodSummary', fn (array $summary) => $summary['trips'] === 1)
        ->assertViewHas('activity', fn ($rows) => collect($rows->items())->pluck('trip_id')->unique()->all() === [$october->id]);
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
    flatWait($context, $trip, $student, '2026-10-15 06:20:00', 'wait_10_minutes', '2026-10-15 06:21:00');
    $driverName = $context['driver']->user->display_name;

    foreach ([$context['bus'], $context['route'], $context['pickupPoint'], $student, $context['driver']] as $record) {
        $record->delete();
    }

    // Another Company with a same-named Student never shows up.
    $other = flatTripContext('Other Flat Company');
    $otherTrip = flatTrip($other, 'outbound', '2026-10-15 06:14:00', '2026-10-15 06:55:00');
    $twin = flatStudent($other, 'Archived Student Twin', '2023-9998');
    flatBoarding($other, $otherTrip, $twin, '2026-10-15 06:30:00');
    flatWait($other, $otherTrip, $twin, '2026-10-15 06:25:00', 'cannot_wait', '2026-10-15 06:26:00');

    foreach ([route('admin.trip-history.index', ['student' => 'Archived']), route('admin.trip-history.print', ['student' => 'Archived'])] as $url) {
        $this->actingAs($context['admin'])->get($url)->assertOk()
            ->assertSeeInOrder(['data-table="summary"', 'Archived Student', 'Main Gate', 'San Isidro Bus #2', $driverName, '</table>'], false)
            ->assertSeeInOrder(['data-table="waits"', 'Archived Student', 'San Isidro Bus #2', $driverName, 'Main Gate', 'Approved (Wait Duration: 10 mins)', '</table>'], false)
            ->assertDontSee('Denied (Driver cannot wait)')
            ->assertSee('Route: PSAU to San Isidro Brgy Hall')
            ->assertDontSee('Archived Student Twin')
            ->assertDontSee('Bus unavailable')
            ->assertDontSee('Driver unavailable')
            ->assertDontSee('Student unavailable');
    }

    // The print coverage lists Trip, Bus and Driver separately, plus the Student search when one is used.
    $this->actingAs($context['admin'])->get(route('admin.trip-history.print', ['student' => 'Archived']))
        ->assertSee('Trip History Report')
        ->assertSeeInOrder([
            'report-label">Trip</span><span class="report-value">Morning and Afternoon',
            'report-label">Bus</span><span class="report-value">All Buses',
            'report-label">Driver</span><span class="report-value">All Drivers',
            'report-label">Student Search</span><span class="report-value">“Archived”',
        ], false)
        ->assertDontSee('Unique Students')
        ->assertDontSee('report-label">Session', false);

    $this->actingAs($context['admin'])->get(route('admin.trip-history.print'))
        ->assertDontSee('Student Search');
});

it('pages each flat table 10 rows at a time on its own, while the print lists every row', function () {
    $context = flatTripContext();
    $trip = flatTrip($context, 'outbound', '2026-10-15 06:00:00', '2026-10-15 08:00:00');
    for ($number = 0; $number < 11; $number++) {
        $padded = str_pad((string) $number, 2, '0', STR_PAD_LEFT);
        $student = flatStudent($context, 'Paging Student '.$padded, '2023-50'.$padded);
        flatBoarding($context, $trip, $student, '2026-10-15 06:30:'.$padded);
        flatWait($context, $trip, $student, '2026-10-15 06:10:'.$padded, null, null);
    }

    // 11 summary rows, 11 Wait Requests, and 13 Activity events (Trip start and end plus 11 requests).
    $this->actingAs($context['admin'])->get(route('admin.trip-history.index'))
        ->assertViewHas('summary', fn ($rows) => $rows->total() === 11 && count($rows->items()) === 10)
        ->assertViewHas('waits', fn ($rows) => $rows->total() === 11 && count($rows->items()) === 10)
        ->assertViewHas('activity', fn ($rows) => $rows->total() === 13 && count($rows->items()) === 10)
        ->assertSee('Showing <strong>1–10</strong> of <strong>11</strong> rows<span class="trip-flat-pager-page">Page 1 of 2</span>', false)
        ->assertSee('Showing <strong>1–10</strong> of <strong>11</strong> requests<span class="trip-flat-pager-page">Page 1 of 2</span>', false)
        ->assertSee('Showing <strong>1–10</strong> of <strong>13</strong> events<span class="trip-flat-pager-page">Page 1 of 2</span>', false)
        // Each page link returns to its own table.
        ->assertSee('summary_page=2#dailySummary', false)
        ->assertSee('waits_page=2#waitRequests', false)
        ->assertSee('activity_page=2#tripActivity', false)
        ->assertSee('aria-label="Wait Requests pages"', false)
        // After a page link reloads the page, a small script brings that table back into view.
        ->assertSee("target.hasAttribute('data-trip-section')", false)
        // Every table starts hidden behind a Show button; the rows are still in the page for when it opens.
        ->assertSee('<div class="collapse" id="dailySummaryTable" data-trip-table>', false)
        ->assertSee('<div class="collapse" id="waitRequestsTable" data-trip-table>', false)
        ->assertSee('<div class="collapse" id="tripActivityTable" data-trip-table>', false)
        // The whole card header is the button; it names the table and its count, and says whether it is open.
        ->assertSee('<button type="button" class="trip-flat-section-toggle collapsed" data-bs-toggle="collapse" data-bs-target="#waitRequestsTable" aria-expanded="false" aria-controls="waitRequestsTable" data-trip-toggle>', false)
        ->assertSeeInOrder(['id="waitRequestsHeading"', 'Wait Requests', '11 requests', 'Requests to wait and how the Driver responded.', '<span class="trip-flat-toggle-show">Show</span><span class="trip-flat-toggle-hide">Hide</span>', '</h2>'], false)
        ->assertSee('<span class="trip-flat-page-word" aria-hidden="true">Next</span><span aria-hidden="true">&rsaquo;</span><span class="visually-hidden">Next page</span>', false)
        ->assertSee("storageKey = 'tripHistoryOpenTables'", false);

    $this->actingAs($context['admin'])->get(route('admin.trip-history.index', ['waits_page' => 2]))
        ->assertViewHas('waits', fn ($rows) => count($rows->items()) === 1 && $rows->items()[0]['student'] === 'Paging Student 10')
        ->assertViewHas('summary', fn ($rows) => $rows->currentPage() === 1 && count($rows->items()) === 10)
        ->assertViewHas('activity', fn ($rows) => $rows->currentPage() === 1)
        ->assertSee('Showing <strong>11–11</strong> of <strong>11</strong> requests<span class="trip-flat-pager-page">Page 2 of 2</span>', false)
        // The table being paged opens on its own; the others stay hidden.
        ->assertSee('<div class="collapse show" id="waitRequestsTable" data-trip-table>', false)
        ->assertSee('data-bs-target="#waitRequestsTable" aria-expanded="true"', false)
        ->assertSee('<div class="collapse" id="dailySummaryTable" data-trip-table>', false)
        // Paging another table keeps this table on its page.
        ->assertSee('waits_page=2&amp;summary_page=2#dailySummary', false);

    $this->actingAs($context['admin'])->get(route('admin.trip-history.index', ['summary_page' => 2]))
        ->assertViewHas('summary', fn ($rows) => count($rows->items()) === 1 && $rows->items()[0]['student'] === 'Paging Student 10')
        ->assertViewHas('waits', fn ($rows) => $rows->currentPage() === 1);

    // A page past the end (for example after narrowing the filters) shows the last page instead of an empty table.
    $this->actingAs($context['admin'])->get(route('admin.trip-history.index', ['waits_page' => 9, 'activity_page' => 'abc']))
        ->assertOk()
        ->assertViewHas('waits', fn ($rows) => $rows->currentPage() === 2 && count($rows->items()) === 1)
        ->assertViewHas('activity', fn ($rows) => $rows->currentPage() === 1 && count($rows->items()) === 10)
        ->assertDontSee('No Wait Requests match the selected filters.');

    // The print is the full report: every row, no paging.
    $this->actingAs($context['admin'])->get(route('admin.trip-history.print'))
        ->assertOk()
        ->assertViewHas('summary', fn ($rows) => $rows->count() === 11)
        ->assertViewHas('waits', fn ($rows) => $rows->count() === 11)
        ->assertViewHas('activity', fn ($rows) => $rows->count() === 13)
        ->assertSee('Paging Student 10')
        ->assertDontSee('<nav class="trip-flat-pager"', false);
});

it('summarizes each Student per date with every boarding and separate Bus and Driver columns', function () {
    $context = flatTripContext();
    $otherBus = Bus::create(['barangay_id' => $context['company']->id, 'route_id' => $context['route']->id, 'bus_name' => 'San Isidro Bus #3', 'plate_number' => 'SIB3-'.$context['company']->id, 'status' => 'available', 'capacity' => 30]);
    $maria = flatDriver($context, 'Maria', $otherBus);
    $morning = flatTrip($context, 'outbound', '2026-10-15 06:14:00', '2026-10-15 06:55:00');
    $secondMorning = flatTrip($context, 'outbound', '2026-10-15 07:05:00', '2026-10-15 07:40:00');
    $afternoon = Trip::create([
        'barangay_id' => $context['company']->id, 'driver_id' => $maria->id, 'bus_id' => $otherBus->id, 'route_model_id' => $context['route']->id,
        'trip_status' => 'ended', 'trip_direction' => 'return', 'started_at' => '2026-10-15 16:21:00', 'ended_at' => '2026-10-15 16:54:00',
    ]);
    $nextDay = flatTrip($context, 'outbound', '2026-10-16 06:14:00', '2026-10-16 06:55:00');
    $thirdee = flatStudent($context, 'Thirdee Ondis', '2023-0001');
    $andrea = flatStudent($context, 'ANDREA PALO LAPUZ', '2023-0002');
    $angelica = flatStudent($context, 'Angelica Garcia', '2023-0003');
    flatBoarding($context, $morning, $thirdee, '2026-10-15 06:26:00');
    flatBoarding($context, $afternoon, $thirdee, '2026-10-15 16:22:00');
    flatBoarding($context, $morning, $andrea, '2026-10-15 06:27:00');
    flatBoarding($context, $secondMorning, $andrea, '2026-10-15 07:10:00');
    flatBoarding($context, $afternoon, $angelica, '2026-10-15 16:23:00');
    flatBoarding($context, $nextDay, $angelica, '2026-10-16 06:30:00');

    $response = $this->actingAs($context['admin'])->get(route('admin.trip-history.index'))->assertOk();
    $rows = collect($response->viewData('summary')->items());
    $jun = $context['driver']->user->display_name;
    $mariaName = $maria->user->display_name;

    // Newest date first, then Students A to Z (case-insensitive).
    expect($rows->map(fn (array $row) => $row['date'].' '.$row['student'].' '.$row['status'])->all())->toBe([
        'Oct 16, 2026 Angelica Garcia Morning only',
        'Oct 15, 2026 ANDREA PALO LAPUZ Morning only',
        'Oct 15, 2026 Angelica Garcia Afternoon only',
        'Oct 15, 2026 Thirdee Ondis Both Trips',
    ])
        // Each boarding keeps its own Bus and Driver.
        ->and($rows[3]['Morning'])->toBe([['time' => '6:26 AM', 'trip_id' => $morning->id, 'pickup' => 'Main Gate', 'bus' => 'San Isidro Bus #2', 'driver' => $jun]])
        ->and($rows[3]['Afternoon'])->toBe([['time' => '4:22 PM', 'trip_id' => $afternoon->id, 'pickup' => 'Main Gate', 'bus' => 'San Isidro Bus #3', 'driver' => $mariaName]])
        // A different Bus and Driver per Trip are each shown with their Trip; the same one all day is shown once.
        ->and($rows[3]['buses'])->toBe(['San Isidro Bus #2 (Morning)', 'San Isidro Bus #3 (Afternoon)'])
        ->and($rows[3]['drivers'])->toBe([$jun.' (Morning)', $mariaName.' (Afternoon)'])
        ->and($rows[1]['buses'])->toBe(['San Isidro Bus #2'])
        ->and($rows[1]['drivers'])->toBe([$jun])
        // Two boardings in one Trip are both listed, in time order.
        ->and(collect($rows[1]['Morning'])->pluck('trip_id')->all())->toBe([$morning->id, $secondMorning->id])
        ->and($rows[1]['Afternoon'])->toBe([]);

    $response->assertSeeInOrder(['data-table="summary"', 'Overall Status', 'Morning Boarding', 'Morning Pickup', 'Afternoon Boarding', 'Afternoon Pickup', '<th scope="col">Bus</th>', '<th scope="col">Driver</th>', '</thead>'], false)
        ->assertSeeInOrder(['data-table="summary"', 'Thirdee Ondis', 'Both Trips', '6:26 AM', '(#'.$morning->id.')', '4:22 PM', '(#'.$afternoon->id.')', 'San Isidro Bus #2 (Morning)', 'San Isidro Bus #3 (Afternoon)', $jun.' (Morning)', $mariaName.' (Afternoon)', '</table>'], false)
        ->assertDontSee('Morning Bus / Driver')
        ->assertDontSee('Afternoon Bus / Driver')
        ->assertSee('No boarding recorded')
        ->assertDontSee('No Boarding<', false)
        ->assertSeeInOrder(['href="#dailySummary"', 'href="#waitRequests"', 'href="#tripActivity"'], false)
        // The summary is listed first, as the overview.
        ->assertSeeInOrder(['data-table="summary"', 'data-table="waits"', 'data-table="activity"'], false);

    // With one Trip chosen, the other Trip's columns and the Overall Status are hidden, and Bus and Driver
    // show only that Trip's values.
    $this->actingAs($context['admin'])->get(route('admin.trip-history.index', ['trip_direction' => 'return']))
        ->assertViewHas('summary', fn ($summary) => $summary->total() === 2
            && collect($summary->items())->firstWhere('student', 'Thirdee Ondis')['buses'] === ['San Isidro Bus #3']
            && collect($summary->items())->firstWhere('student', 'Thirdee Ondis')['drivers'] === [$mariaName])
        ->assertDontSee('Morning Boarding')
        ->assertDontSee('Overall Status')
        ->assertSee('Afternoon Boarding');

    $this->actingAs($context['admin'])->get(route('admin.trip-history.print', ['student' => 'Thirdee']))
        ->assertOk()
        ->assertSeeInOrder(['Daily Student Summary', 'data-table="summary"', 'Thirdee Ondis', 'Both Trips', '</table>', 'data-table="waits"', 'data-table="activity"'], false)
        ->assertDontSee('ANDREA PALO LAPUZ');
});

it('lists every Wait Request with the Driver response, newest date first, inside the Company', function () {
    $context = flatTripContext();
    $morning = flatTrip($context, 'outbound', '2026-10-15 06:14:00', '2026-10-15 06:55:00');
    $afternoon = flatTrip($context, 'return', '2026-10-15 16:21:00', '2026-10-15 16:54:00');
    $nextDay = flatTrip($context, 'outbound', '2026-10-16 06:05:00', '2026-10-16 06:50:00');
    $thirdee = flatStudent($context, 'Thirdee Ondis', '2023-0001');
    $elaine = flatStudent($context, 'Elaine Garcia', '2023-0002');
    flatWait($context, $afternoon, $elaine, '2026-10-15 16:22:00', 'cannot_wait', '2026-10-15 16:22:30');
    flatWait($context, $morning, $thirdee, '2026-10-15 06:18:00', 'wait_5_minutes', '2026-10-15 06:19:00');
    flatWait($context, $nextDay, $thirdee, '2026-10-16 06:10:00', null, null);
    // An "I'm Here" update is not a Wait Request, and a request without a Trip is outside Trip History.
    flatWait($context, $morning, $elaine, '2026-10-15 06:20:00', null, null)->update(['action_type' => 'im_here']);
    flatWait($context, $morning, $elaine, '2026-10-15 06:21:00', null, null)->update(['trip_id' => null]);
    // Another Company's Wait Request on the same day never shows up.
    $other = flatTripContext('Other Wait Company');
    flatWait($other, flatTrip($other, 'outbound', '2026-10-15 06:14:00', '2026-10-15 06:55:00'), flatStudent($other, 'Other Company Student', '2023-0009'), '2026-10-15 06:15:00', 'wait_10_minutes', '2026-10-15 06:16:00');
    $jun = $context['driver']->user->display_name;

    $response = $this->actingAs($context['admin'])->get(route('admin.trip-history.index'))->assertOk();
    $rows = collect($response->viewData('waits')->items());

    expect($rows->all())->toBe([
        ['trip_id' => $nextDay->id, 'student' => 'Thirdee Ondis', 'date' => 'Oct 16, 2026', 'trip' => 'Morning', 'bus' => 'San Isidro Bus #2', 'driver' => $jun,
            'pickup_point' => 'Main Gate', 'response' => 'No response', 'response_time' => ''],
        ['trip_id' => $morning->id, 'student' => 'Thirdee Ondis', 'date' => 'Oct 15, 2026', 'trip' => 'Morning', 'bus' => 'San Isidro Bus #2', 'driver' => $jun,
            'pickup_point' => 'Main Gate', 'response' => 'Approved (Wait Duration: 5 mins)', 'response_time' => '6:19 AM'],
        ['trip_id' => $afternoon->id, 'student' => 'Elaine Garcia', 'date' => 'Oct 15, 2026', 'trip' => 'Afternoon', 'bus' => 'San Isidro Bus #2', 'driver' => $jun,
            'pickup_point' => 'Main Gate', 'response' => 'Denied (Driver cannot wait)', 'response_time' => '4:22 PM'],
    ])
        // The table lists exactly the requests the Period Summary counts.
        ->and($response->viewData('periodSummary')['wait_requests'])->toBe(3);

    $response->assertSeeInOrder(['data-table="waits"', '<th scope="col">Trip ID</th>', '<th scope="col">Student Name</th>', '<th scope="col">Date</th>',
        '<th scope="col">Trip</th>', '<th scope="col">Bus</th>', '<th scope="col">Driver</th>', '<th scope="col">Pickup Point</th>',
        '<th scope="col">Driver Response</th>', '<th scope="col">Response Time</th>', '</thead>'], false)
        ->assertDontSee('<th scope="col">Stop</th>', false)
        ->assertDontSee('<th scope="col">Requested</th>', false)
        ->assertDontSee('<th scope="col">Outcome</th>', false)
        ->assertSee('class="trip-flat-alert">Denied (Driver cannot wait)</td>', false)
        ->assertSee('class="trip-flat-none">No response</td>', false)
        // One page only: the footer still says what is shown, without page links.
        ->assertSee('Showing <strong>1–3</strong> of <strong>3</strong> requests</p>', false)
        ->assertDontSee('waits_page=', false)
        ->assertDontSee('Other Company Student');

    $this->actingAs($context['admin'])->get(route('admin.trip-history.index', ['trip_direction' => 'outbound']))
        ->assertViewHas('waits', fn ($waits) => collect($waits->items())->pluck('trip_id')->all() === [$nextDay->id, $morning->id]);

    $this->actingAs($context['admin'])->get(route('admin.trip-history.index', ['student' => 'Elaine']))
        ->assertViewHas('waits', fn ($waits) => $waits->total() === 1 && $waits->items()[0]['trip_id'] === $afternoon->id);

    $this->actingAs($context['admin'])->get(route('admin.trip-history.print', ['date_from' => '2026-10-15']))
        ->assertOk()
        ->assertSeeInOrder(['Wait Requests', 'data-table="waits"', '#'.$morning->id, 'Thirdee Ondis', '#'.$afternoon->id, 'Elaine Garcia', '</table>'], false)
        ->assertDontSee('>#'.$nextDay->id.'<', false)
        ->assertDontSee('Other Company Student');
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
