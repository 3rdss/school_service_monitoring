<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\OverspeedEvent;
use App\Models\NotificationEvent;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Services\NotificationEventService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminAnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $admin = Auth::user();
        $barangayId = $admin->barangay_id;
        $operationalTimezone = 'Asia/Manila';

        $validated = $request->validate([
            'analytics_range' => 'nullable|in:today,this_week,this_month,custom',
            'start_date' => 'nullable|required_if:analytics_range,custom|date',
            'end_date' => 'nullable|required_if:analytics_range,custom|date|after_or_equal:start_date',
        ], [
            'analytics_range.in' => 'Please choose a valid analytics date range.',
            'start_date.required_if' => 'Please select a start date for the custom range.',
            'end_date.required_if' => 'Please select an end date for the custom range.',
            'end_date.after_or_equal' => 'The end date must be the same as or after the start date.',
        ]);

        $analyticsRange = $validated['analytics_range'] ?? 'this_month';
        $analyticsStartDate = now($operationalTimezone)->startOfMonth()->setTimezone(config('app.timezone'));
        $analyticsEndDate = now($operationalTimezone)->endOfMonth()->setTimezone(config('app.timezone'));
        $analyticsRangeLabel = 'This Month';
        $analyticsStartInput = $validated['start_date'] ?? null;
        $analyticsEndInput = $validated['end_date'] ?? null;

        if ($analyticsRange === 'today') {
            $analyticsStartDate = now($operationalTimezone)->startOfDay()->setTimezone(config('app.timezone'));
            $analyticsEndDate = now($operationalTimezone)->endOfDay()->setTimezone(config('app.timezone'));
            $analyticsRangeLabel = 'Today';
        } elseif ($analyticsRange === 'this_week') {
            $analyticsStartDate = now($operationalTimezone)->startOfWeek()->setTimezone(config('app.timezone'));
            $analyticsEndDate = now($operationalTimezone)->endOfWeek()->setTimezone(config('app.timezone'));
            $analyticsRangeLabel = 'This Week';
        } elseif ($analyticsRange === 'custom') {
            $analyticsStartDate = Carbon::parse($validated['start_date'], $operationalTimezone)
                ->startOfDay()
                ->setTimezone(config('app.timezone'));
            $analyticsEndDate = Carbon::parse($validated['end_date'], $operationalTimezone)
                ->endOfDay()
                ->setTimezone(config('app.timezone'));
            $analyticsRangeLabel = 'Custom Range: '
                . $analyticsStartDate->copy()->setTimezone($operationalTimezone)->format('M d, Y')
                . ' to '
                . $analyticsEndDate->copy()->setTimezone($operationalTimezone)->format('M d, Y');
            $analyticsStartInput = $analyticsStartDate->copy()->setTimezone($operationalTimezone)->toDateString();
            $analyticsEndInput = $analyticsEndDate->copy()->setTimezone($operationalTimezone)->toDateString();
        }

        $overspeedEventsByDate = OverspeedEvent::where('barangay_id', $barangayId)
            ->whereBetween('detected_at', [$analyticsStartDate, $analyticsEndDate])
            ->selectRaw('DATE(detected_at) as event_date, COUNT(*) as total')
            ->groupBy('event_date')
            ->pluck('total', 'event_date');

        $overspeedByDayChart = collect();
        $dateCursor = $analyticsStartDate->copy()->startOfDay();
        $chartEndDate = $analyticsEndDate->copy()->startOfDay();

        while ($dateCursor->lte($chartEndDate)) {
            $dateKey = $dateCursor->toDateString();

            $overspeedByDayChart->push([
                'label' => $dateCursor->format('M d'),
                'date' => $dateKey,
                'total' => (int) ($overspeedEventsByDate[$dateKey] ?? 0),
            ]);

            $dateCursor->addDay();
        }

        $maxOverspeedByDay = max(1, (int) $overspeedByDayChart->max('total'));
        $totalOverspeedByDayCount = (int) $overspeedByDayChart->sum('total');
        $topOverspeedDay = $overspeedByDayChart->sortByDesc('total')->first();
        $overspeedByDayInsight = $totalOverspeedByDayCount === 0 || $topOverspeedDay === null
            ? 'No overspeed pattern was detected in this range.'
            : sprintf(
                '%s had the highest overspeed activity with %s%% of recorded overspeed events in this range. This helps admins identify days that may need closer route or driver monitoring.',
                $topOverspeedDay['label'],
                $this->percentage((int) $topOverspeedDay['total'], $totalOverspeedByDayCount)
            );

        $overspeedByDriverChart = OverspeedEvent::with([
            'driver' => fn ($query) => $query->withTrashed(),
        ])
            ->where('barangay_id', $barangayId)
            ->whereBetween('detected_at', [$analyticsStartDate, $analyticsEndDate])
            ->selectRaw('driver_id, COUNT(*) as total')
            ->groupBy('driver_id')
            ->orderByDesc('total')
            ->take(5)
            ->get()
            ->map(function (OverspeedEvent $event) {
                $driverLabel = $event->driver?->full_name;

                if ($event->driver?->trashed()) {
                    $driverLabel .= ' (Archived)';
                }

                return [
                    'label' => $driverLabel ?? 'Deleted Driver Record',
                    'total' => (int) $event->total,
                ];
            });

        $maxOverspeedByDriver = max(1, (int) $overspeedByDriverChart->max('total'));
        $totalOverspeedByDriverCount = (int) $overspeedByDriverChart->sum('total');
        $topOverspeedDriver = $overspeedByDriverChart->first();
        $overspeedByDriverInsight = $totalOverspeedByDriverCount === 0 || $topOverspeedDriver === null
            ? 'No driver overspeed pattern was detected in this range.'
            : sprintf(
                '%s has the highest overspeed count with %s%% of recorded driver overspeed events in this range. This helps admins identify who may need coaching or speed-limit reminders.',
                $topOverspeedDriver['label'],
                $this->percentage((int) $topOverspeedDriver['total'], $totalOverspeedByDriverCount)
            );

        $waitFiveCount = StudentWaitingState::where('barangay_id', $barangayId)
            ->where('action_type', 'wait_request')
            ->where('driver_response', 'wait_5_minutes')
            ->whereBetween('driver_responded_at', [$analyticsStartDate, $analyticsEndDate])
            ->count();

        $waitTenCount = StudentWaitingState::where('barangay_id', $barangayId)
            ->where('action_type', 'wait_request')
            ->where('driver_response', 'wait_10_minutes')
            ->whereBetween('driver_responded_at', [$analyticsStartDate, $analyticsEndDate])
            ->count();

        $cannotWaitCount = StudentWaitingState::where('barangay_id', $barangayId)
            ->where('action_type', 'wait_request')
            ->where('driver_response', 'cannot_wait')
            ->whereBetween('driver_responded_at', [$analyticsStartDate, $analyticsEndDate])
            ->count();

        $doneWaitingStateCount = StudentWaitingState::where('barangay_id', $barangayId)
            ->where('action_type', 'wait_request')
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$analyticsStartDate, $analyticsEndDate])
            ->where(function ($query) {
                $query->whereNull('driver_response')
                    ->orWhere('driver_response', '!=', 'cannot_wait');
            })
            ->count();

        $waitRequestStatusChart = collect([
            [
                'label' => 'Wait 5 minutes',
                'total' => $waitFiveCount,
                'class' => 'bg-success',
            ],
            [
                'label' => 'Wait 10 minutes',
                'total' => $waitTenCount,
                'class' => 'bg-success-subtle',
            ],
            [
                'label' => 'Cannot wait',
                'total' => $cannotWaitCount,
                'class' => 'bg-warning',
            ],
            [
                'label' => 'Done',
                'total' => $doneWaitingStateCount,
                'class' => 'bg-primary',
            ],
        ]);

        $maxWaitRequestStatus = max(1, (int) $waitRequestStatusChart->max('total'));
        $totalWaitRequestStatusCount = (int) $waitRequestStatusChart->sum('total');
        $topWaitRequestStatus = $waitRequestStatusChart->sortByDesc('total')->first();
        $cannotWaitRate = $this->percentage($cannotWaitCount, $totalWaitRequestStatusCount);
        $waitRequestInsight = $totalWaitRequestStatusCount === 0
            ? 'No wait-request outcomes were recorded in this range yet.'
            : sprintf(
                '%s is the most common displayed status at %s%% of the wait-request chart. Cannot-wait responses are %s%%, helping admins see whether drivers usually have enough time to accommodate waiting students.',
                $topWaitRequestStatus['label'],
                $this->percentage((int) $topWaitRequestStatus['total'], $totalWaitRequestStatusCount),
                $cannotWaitRate
            );

        $boardingByPickupPointChart = BoardingLog::with('pickupPoint')
            ->where('barangay_id', $barangayId)
            ->whereNotNull('pickup_point_id')
            ->whereBetween('boarded_at', [$analyticsStartDate, $analyticsEndDate])
            ->selectRaw('pickup_point_id, COUNT(*) as total')
            ->groupBy('pickup_point_id')
            ->orderByDesc('total')
            ->take(8)
            ->get()
            ->map(function (BoardingLog $log) {
                return [
                    'label' => $log->pickupPoint?->pickup_point_name ?? 'Unknown Pickup Point',
                    'total' => (int) $log->total,
                ];
            });

        $maxBoardingByPickupPoint = max(1, (int) $boardingByPickupPointChart->max('total'));
        $totalBoardingByPickupPoint = (int) $boardingByPickupPointChart->sum('total');
        $topBoardingPickupPoint = $boardingByPickupPointChart->first();
        $boardingPickupPointInsight = $totalBoardingByPickupPoint === 0 || $topBoardingPickupPoint === null
            ? 'No pickup point boarding pattern is available yet for this range.'
            : sprintf(
                '%s has the highest boarding demand with %s%% of recorded pickup-point boardings. This helps the barangay identify where dispatch attention or waiting-area support may be needed.',
                $topBoardingPickupPoint['label'],
                $this->percentage((int) $topBoardingPickupPoint['total'], $totalBoardingByPickupPoint)
            );

        $tripUsageByRouteChart = Trip::with('route')
            ->where('barangay_id', $barangayId)
            ->whereNotNull('route_model_id')
            ->whereBetween('started_at', [$analyticsStartDate, $analyticsEndDate])
            ->selectRaw('route_model_id, COUNT(*) as total')
            ->groupBy('route_model_id')
            ->orderByDesc('total')
            ->take(8)
            ->get()
            ->map(function (Trip $trip) {
                return [
                    'label' => $trip->route?->route_name ?? 'Unknown Route',
                    'total' => (int) $trip->total,
                ];
            });

        $maxTripUsageByRoute = max(1, (int) $tripUsageByRouteChart->max('total'));
        $totalTripUsageByRoute = (int) $tripUsageByRouteChart->sum('total');
        $topTripUsageRoute = $tripUsageByRouteChart->first();
        $leastTripUsageRoute = $tripUsageByRouteChart->sortBy('total')->first();
        $tripUsageRouteInsight = $totalTripUsageByRoute === 0 || $topTripUsageRoute === null
            ? 'No route trip usage pattern is available yet for this range.'
            : sprintf(
                '%s is the most used route with %s%% of recorded route trips%s. This helps admins see which route is most active in the selected range.',
                $topTripUsageRoute['label'],
                $this->percentage((int) $topTripUsageRoute['total'], $totalTripUsageByRoute),
                $leastTripUsageRoute !== null && $leastTripUsageRoute['label'] !== $topTripUsageRoute['label']
                    ? ', while ' . $leastTripUsageRoute['label'] . ' is the least used route'
                    : ''
            );

        $boardingByRouteChart = BoardingLog::with('route')
            ->where('barangay_id', $barangayId)
            ->whereNotNull('route_model_id')
            ->whereBetween('boarded_at', [$analyticsStartDate, $analyticsEndDate])
            ->selectRaw('route_model_id, COUNT(*) as total')
            ->groupBy('route_model_id')
            ->orderByDesc('total')
            ->take(8)
            ->get()
            ->map(function (BoardingLog $log) {
                return [
                    'label' => $log->route?->route_name ?? 'Unknown Route',
                    'total' => (int) $log->total,
                ];
            });

        $maxBoardingByRoute = max(1, (int) $boardingByRouteChart->max('total'));
        $totalBoardingByRoute = (int) $boardingByRouteChart->sum('total');
        $topBoardingRoute = $boardingByRouteChart->first();
        $averageBoardingsPerRouteTrip = $totalTripUsageByRoute > 0
            ? round($totalBoardingByRoute / $totalTripUsageByRoute, 1)
            : null;
        $boardingRouteInsight = $totalBoardingByRoute === 0 || $topBoardingRoute === null
            ? 'No route boarding pattern is available yet for this range.'
            : sprintf(
                '%s has the highest student load with %s%% of route boardings. Average boardings per recorded route trip: %s.',
                $topBoardingRoute['label'],
                $this->percentage((int) $topBoardingRoute['total'], $totalBoardingByRoute),
                $averageBoardingsPerRouteTrip === null ? 'not available yet' : $averageBoardingsPerRouteTrip
            );

        $declinedWaitRequestCount = StudentWaitingState::where('barangay_id', $barangayId)
            ->where('driver_response', 'cannot_wait')
            ->whereRaw(
                'COALESCE(driver_responded_at, updated_at, created_at) BETWEEN ? AND ?',
                [$analyticsStartDate, $analyticsEndDate]
            )
            ->count();

        $endedTripWindow = function ($query) use ($analyticsStartDate, $analyticsEndDate) {
            $query->select(DB::raw(1))
                ->from('trips')
                ->whereColumn('trips.barangay_id', 'student_waiting_states.barangay_id')
                ->whereColumn('trips.bus_id', 'student_waiting_states.bus_id')
                ->whereColumn('trips.route_model_id', 'student_waiting_states.route_model_id')
                ->where('trips.trip_status', 'ended')
                ->whereNotNull('trips.ended_at')
                ->whereBetween('trips.ended_at', [$analyticsStartDate, $analyticsEndDate])
                ->whereColumn('student_waiting_states.requested_at', '>=', 'trips.started_at')
                ->whereColumn('student_waiting_states.requested_at', '<=', 'trips.ended_at');
        };

        $missingBoardingLogForEndedTrip = function ($query) {
            $query->select(DB::raw(1))
                ->from('boarding_logs')
                ->join('trips', 'trips.id', '=', 'boarding_logs.trip_id')
                ->whereColumn('trips.barangay_id', 'student_waiting_states.barangay_id')
                ->whereColumn('trips.bus_id', 'student_waiting_states.bus_id')
                ->whereColumn('trips.route_model_id', 'student_waiting_states.route_model_id')
                ->whereColumn('boarding_logs.student_id', 'student_waiting_states.student_id')
                ->whereColumn('boarding_logs.pickup_point_id', 'student_waiting_states.pickup_point_id')
                ->whereColumn('student_waiting_states.requested_at', '>=', 'trips.started_at')
                ->whereColumn('student_waiting_states.requested_at', '<=', 'trips.ended_at')
                ->where('trips.trip_status', 'ended')
                ->whereNotNull('trips.ended_at')
                ->where('boarding_logs.boarding_status', 'boarded');
        };

        $confirmedMissedBoardingQuery = StudentWaitingState::where('barangay_id', $barangayId)
            ->where('action_type', 'wait_request')
            ->where(function ($query) {
                $query->whereNull('driver_response')
                    ->orWhere('driver_response', '!=', 'cannot_wait');
            })
            ->whereExists($endedTripWindow)
            ->whereNotExists($missingBoardingLogForEndedTrip);

        $missedBoardingIncidentCount = (clone $confirmedMissedBoardingQuery)->count();

        $latestConfirmedMissedBoardings = (clone $confirmedMissedBoardingQuery)
            ->with(['student', 'bus', 'pickupPoint'])
            ->orderByDesc('requested_at')
            ->latest('id')
            ->take(8)
            ->get()
            ->map(function (StudentWaitingState $state) {
                $state->missed_boarding_reason = 'Wait request without boarding log after ended trip';
                $state->missed_boarding_time = $state->requested_at ?? $state->updated_at ?? $state->created_at;

                return $state;
            });

        $unboardedPickupPresenceQuery = StudentWaitingState::where('barangay_id', $barangayId)
            ->where('action_type', 'im_here')
            ->whereExists($endedTripWindow)
            ->whereNotExists($missingBoardingLogForEndedTrip);

        $unboardedPickupPresenceCount = (clone $unboardedPickupPresenceQuery)->count();

        $latestUnboardedPickupPresence = (clone $unboardedPickupPresenceQuery)
            ->with(['student', 'bus', 'pickupPoint'])
            ->orderByDesc('requested_at')
            ->latest('id')
            ->take(8)
            ->get()
            ->map(function (StudentWaitingState $state) {
                $state->missed_boarding_reason = 'Pickup presence without boarding log after ended trip';
                $state->missed_boarding_time = $state->requested_at ?? $state->updated_at ?? $state->created_at;

                return $state;
            });

        $latestMissedBoardingIncidents = $latestConfirmedMissedBoardings
            ->concat($latestUnboardedPickupPresence)
            ->sortByDesc('missed_boarding_time')
            ->take(8)
            ->values();

        $boardingExceptionBreakdown = collect([
            [
                'label' => 'Confirmed missed boardings',
                'total' => $missedBoardingIncidentCount,
            ],
            [
                'label' => 'Unboarded pickup presence',
                'total' => $unboardedPickupPresenceCount,
            ],
            [
                'label' => 'Declined wait requests',
                'total' => $declinedWaitRequestCount,
            ],
        ]);
        $totalBoardingExceptionCount = (int) $boardingExceptionBreakdown->sum('total');
        $topBoardingException = $boardingExceptionBreakdown->sortByDesc('total')->first();
        $missedBoardingRate = $this->percentage($missedBoardingIncidentCount, $totalBoardingExceptionCount);
        $unboardedPickupPresenceRate = $this->percentage($unboardedPickupPresenceCount, $totalBoardingExceptionCount);
        $declinedWaitRequestRate = $this->percentage($declinedWaitRequestCount, $totalBoardingExceptionCount);
        $missedBoardingInsight = $totalBoardingExceptionCount === 0 || $topBoardingException === null
            ? 'No missed boarding or unboarded pickup pattern was detected in this range.'
            : sprintf(
                '%s represent %s%% of boarding-related exception records. Confirmed missed boardings are %s%%, unboarded pickup presence is %s%%, and declined wait requests are %s%%, helping admins separate student no-board cases from driver-declined waits.',
                $topBoardingException['label'],
                $this->percentage((int) $topBoardingException['total'], $totalBoardingExceptionCount),
                $missedBoardingRate,
                $unboardedPickupPresenceRate,
                $declinedWaitRequestRate
            );

        $completedTripsByDriver = Trip::where('barangay_id', $barangayId)
            ->whereNotNull('driver_id')
            ->whereNotNull('ended_at')
            ->whereBetween('started_at', [$analyticsStartDate, $analyticsEndDate])
            ->selectRaw('driver_id, COUNT(*) as total')
            ->groupBy('driver_id')
            ->pluck('total', 'driver_id');

        $overspeedEventsByDriverForCompliance = OverspeedEvent::where('barangay_id', $barangayId)
            ->whereBetween('detected_at', [$analyticsStartDate, $analyticsEndDate])
            ->selectRaw('driver_id, COUNT(*) as total')
            ->groupBy('driver_id')
            ->pluck('total', 'driver_id');

        $driverComplianceRows = Driver::where('barangay_id', $barangayId)
            ->orderBy('full_name')
            ->get()
            ->map(function (Driver $driver) use ($completedTripsByDriver, $overspeedEventsByDriverForCompliance) {
                $completedTrips = (int) ($completedTripsByDriver[$driver->id] ?? 0);
                $overspeedEvents = (int) ($overspeedEventsByDriverForCompliance[$driver->id] ?? 0);
                $score = null;
                $status = 'No completed trips';
                $statusClass = 'bg-secondary';
                $progressClass = 'bg-secondary';

                if ($completedTrips > 0) {
                    $score = max(0, 100 - (int) round(($overspeedEvents / $completedTrips) * 25));

                    if ($score >= 90) {
                        $status = 'Good';
                        $statusClass = 'bg-success';
                        $progressClass = 'bg-success';
                    } elseif ($score >= 70) {
                        $status = 'Watch';
                        $statusClass = 'bg-warning text-dark';
                        $progressClass = 'bg-warning';
                    } else {
                        $status = 'Needs Review';
                        $statusClass = 'bg-danger';
                        $progressClass = 'bg-danger';
                    }
                }

                return [
                    'driver_name' => $driver->full_name,
                    'completed_trips' => $completedTrips,
                    'overspeed_events' => $overspeedEvents,
                    'score' => $score,
                    'status' => $status,
                    'status_class' => $statusClass,
                    'progress_class' => $progressClass,
                ];
            });
        $driversWithCompletedTrips = $driverComplianceRows->where('completed_trips', '>', 0)->count();
        $driversNeedingReview = $driverComplianceRows->where('status', 'Needs Review')->count();
        $driversOnWatch = $driverComplianceRows->where('status', 'Watch')->count();
        $goodComplianceDrivers = $driverComplianceRows->where('status', 'Good')->count();
        $driverComplianceInsight = $driversWithCompletedTrips === 0
            ? 'No driver compliance pattern is available yet because no completed trips were recorded in this range.'
            : sprintf(
                '%s of %s drivers with completed trips are in Good status, while %s need review and %s are on watch. This helps admins prioritize driver coaching based on overspeed activity.',
                $goodComplianceDrivers,
                $driversWithCompletedTrips,
                $driversNeedingReview,
                $driversOnWatch
            );

        $tripsByBus = Trip::where('barangay_id', $barangayId)
            ->whereNotNull('bus_id')
            ->whereBetween('started_at', [$analyticsStartDate, $analyticsEndDate])
            ->selectRaw('bus_id, COUNT(*) as total')
            ->groupBy('bus_id')
            ->pluck('total', 'bus_id');

        $completedTripsByBus = Trip::where('barangay_id', $barangayId)
            ->whereNotNull('bus_id')
            ->whereNotNull('ended_at')
            ->whereBetween('started_at', [$analyticsStartDate, $analyticsEndDate])
            ->selectRaw('bus_id, COUNT(*) as total')
            ->groupBy('bus_id')
            ->pluck('total', 'bus_id');

        $activeTripsByBus = Trip::where('barangay_id', $barangayId)
            ->whereNotNull('bus_id')
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->whereBetween('started_at', [$analyticsStartDate, $analyticsEndDate])
            ->selectRaw('bus_id, COUNT(*) as total')
            ->groupBy('bus_id')
            ->pluck('total', 'bus_id');

        $boardingByBus = BoardingLog::where('barangay_id', $barangayId)
            ->whereNotNull('bus_id')
            ->whereBetween('boarded_at', [$analyticsStartDate, $analyticsEndDate])
            ->selectRaw('bus_id, COUNT(*) as total')
            ->groupBy('bus_id')
            ->pluck('total', 'bus_id');

        $busUtilizationRows = Bus::where('barangay_id', $barangayId)
            ->orderBy('bus_name')
            ->get()
            ->map(function (Bus $bus) use ($tripsByBus, $completedTripsByBus, $activeTripsByBus, $boardingByBus) {
                return [
                    'bus_name' => $bus->bus_name,
                    'total_trips' => (int) ($tripsByBus[$bus->id] ?? 0),
                    'completed_trips' => (int) ($completedTripsByBus[$bus->id] ?? 0),
                    'active_trips' => (int) ($activeTripsByBus[$bus->id] ?? 0),
                    'boarding_count' => (int) ($boardingByBus[$bus->id] ?? 0),
                ];
            });
        $totalBusTrips = (int) $busUtilizationRows->sum('total_trips');
        $totalBusBoardings = (int) $busUtilizationRows->sum('boarding_count');
        $topTripBus = $busUtilizationRows->sortByDesc('total_trips')->first();
        $topBoardingBus = $busUtilizationRows->sortByDesc('boarding_count')->first();
        $busUtilizationInsight = $totalBusTrips === 0 && $totalBusBoardings === 0
            ? 'No bus utilization pattern is available yet for this range.'
            : sprintf(
                '%s handled the most trips at %s%% of recorded bus trips, while %s carried the highest boarding load at %s%% of bus boardings. This helps admins compare vehicle usage and student load.',
                $topTripBus['bus_name'] ?? 'No bus',
                $this->percentage((int) ($topTripBus['total_trips'] ?? 0), $totalBusTrips),
                $topBoardingBus['bus_name'] ?? 'No bus',
                $this->percentage((int) ($topBoardingBus['boarding_count'] ?? 0), $totalBusBoardings)
            );

        $boardingSourceCounts = BoardingLog::where('barangay_id', $barangayId)
            ->whereBetween('boarded_at', [$analyticsStartDate, $analyticsEndDate])
            ->selectRaw('LOWER(scan_source) as source, COUNT(*) as total')
            ->groupBy('source')
            ->pluck('total', 'source');

        $qrBoardingCount = 0;
        $manualBoardingCount = 0;
        $otherBoardingCount = 0;

        foreach ($boardingSourceCounts as $source => $total) {
            $normalizedSource = strtolower((string) $source);

            if (str_contains($normalizedSource, 'qr')) {
                $qrBoardingCount += (int) $total;
            } elseif (str_contains($normalizedSource, 'manual')) {
                $manualBoardingCount += (int) $total;
            } else {
                $otherBoardingCount += (int) $total;
            }
        }

        $totalFilteredBoardingCount = $qrBoardingCount + $manualBoardingCount + $otherBoardingCount;

        $boardingSourceBreakdown = collect([
            [
                'label' => 'QR Boardings',
                'total' => $qrBoardingCount,
                'class' => 'bg-success',
            ],
            [
                'label' => 'Non-QR Boardings',
                'total' => $manualBoardingCount,
                'class' => 'bg-warning',
            ],
            [
                'label' => 'Other Sources',
                'total' => $otherBoardingCount,
                'class' => 'bg-secondary',
            ],
        ]);

        $maxBoardingSourceCount = max(1, (int) $boardingSourceBreakdown->max('total'));
        $qrBoardingRate = $this->percentage($qrBoardingCount, $totalFilteredBoardingCount);
        $manualBoardingRate = $this->percentage($manualBoardingCount, $totalFilteredBoardingCount);
        $boardingSourceInsight = $totalFilteredBoardingCount === 0
            ? 'No boarding source pattern is available yet for this range.'
            : ($qrBoardingRate >= 80
                ? sprintf('QR adoption is high at %s%% of boardings. Only %s%% used non-QR fallback boarding, suggesting most students are using QR verification successfully.', $qrBoardingRate, $manualBoardingRate)
                : sprintf('QR boardings are %s%% and non-QR fallback boardings are %s%%. A higher non-QR share may indicate forgotten QR access, scanning issues, or cases that needed staff assistance.', $qrBoardingRate, $manualBoardingRate));

        $trackingSessionCount = Trip::where('barangay_id', $barangayId)
            ->whereBetween('started_at', [$analyticsStartDate, $analyticsEndDate])
            ->count();
        $completedTrackingSessionCount = Trip::where('barangay_id', $barangayId)
            ->whereBetween('started_at', [$analyticsStartDate, $analyticsEndDate])
            ->whereNotNull('ended_at')
            ->count();
        $waitRequestSubmissionCount = StudentWaitingState::where('barangay_id', $barangayId)
            ->where('action_type', 'wait_request')
            ->whereBetween('requested_at', [$analyticsStartDate, $analyticsEndDate])
            ->count();

        $notificationEvents = NotificationEvent::where('barangay_id', $barangayId)
            ->whereBetween('created_at', [$analyticsStartDate, $analyticsEndDate]);
        $notificationDeliveredCount = (clone $notificationEvents)
            ->whereNotNull('sent_at')
            ->count();
        $notificationFailedCount = (clone $notificationEvents)
            ->whereNotNull('failed_at')
            ->count();
        $notificationPendingCount = (clone $notificationEvents)
            ->whereNull('sent_at')
            ->whereNull('failed_at')
            ->count();
        $staleLocationIncidentCount = (clone $notificationEvents)
            ->where('type', NotificationEventService::TYPE_BUS_DELAYED)
            ->whereNotNull('trip_id')
            ->distinct()
            ->count('trip_id');

        $qrBoardingSuccessCount = BoardingLog::where('barangay_id', $barangayId)
            ->whereBetween('boarded_at', [$analyticsStartDate, $analyticsEndDate])
            ->whereIn(DB::raw('LOWER(scan_source)'), ['qr', 'qr_reusable'])
            ->count();
        $qrBoardingFailureCount = AuditLog::where('barangay_id', $barangayId)
            ->where('action_type', 'qr_boarding_failed')
            ->whereBetween('logged_at', [$analyticsStartDate, $analyticsEndDate])
            ->count();

        $operationalMetricRows = collect([
            ['label' => 'Trips / tracking sessions', 'total' => $trackingSessionCount, 'definition' => 'Trips started in the selected range. Each persisted Trip is one tracking session.'],
            ['label' => 'Completed tracking sessions', 'total' => $completedTrackingSessionCount, 'definition' => 'Selected-range Trips with a recorded server end time.'],
            ['label' => 'QR boarding successes', 'total' => $qrBoardingSuccessCount, 'definition' => 'Boarding Logs recorded from a validated dynamic or reusable QR credential.'],
            ['label' => 'QR boarding failures', 'total' => $qrBoardingFailureCount, 'definition' => 'Rejected QR boarding submissions recorded by the system. Earlier unrecorded failures are not included.'],
            ['label' => 'Wait Requests', 'total' => $waitRequestSubmissionCount, 'definition' => 'Wait Request rows submitted in the selected range, regardless of later outcome.'],
            ['label' => 'Notifications delivered', 'total' => $notificationDeliveredCount, 'definition' => 'Notification Events with at least one recorded successful delivery.'],
            ['label' => 'Notification failures', 'total' => $notificationFailedCount, 'definition' => 'Notification Events with a recorded failed or partially failed delivery.'],
            ['label' => 'Notifications pending', 'total' => $notificationPendingCount, 'definition' => 'Notification Events with neither a sent nor failed timestamp.'],
            ['label' => 'Overspeed events', 'total' => $totalOverspeedByDayCount, 'definition' => 'Persisted overspeed detections in the selected range.'],
            ['label' => 'Stale-location incidents', 'total' => $staleLocationIncidentCount, 'definition' => 'Distinct Trips that generated a delayed/stale-location notification in the selected range.'],
        ]);

        $measuredSuccessfulTransactionCount = $qrBoardingSuccessCount + $notificationDeliveredCount;
        $measuredFailedTransactionCount = $qrBoardingFailureCount + $notificationFailedCount;

        $latestTrackingSessions = Trip::with(['driver' => fn ($query) => $query->withTrashed(), 'bus' => fn ($query) => $query->withTrashed(), 'route' => fn ($query) => $query->withTrashed()])
            ->where('barangay_id', $barangayId)
            ->whereBetween('started_at', [$analyticsStartDate, $analyticsEndDate])
            ->latest('started_at')
            ->take(20)
            ->get();
        $latestQrBoardingAttempts = AuditLog::with(['student', 'driver', 'bus', 'trip'])
            ->where('barangay_id', $barangayId)
            ->whereIn('action_type', ['qr_boarding_validated', 'qr_boarding_failed'])
            ->whereBetween('logged_at', [$analyticsStartDate, $analyticsEndDate])
            ->latest('logged_at')
            ->take(20)
            ->get();
        $latestWaitRequests = StudentWaitingState::with(['student', 'driver', 'bus', 'pickupPoint'])
            ->where('barangay_id', $barangayId)
            ->where('action_type', 'wait_request')
            ->whereBetween('requested_at', [$analyticsStartDate, $analyticsEndDate])
            ->latest('requested_at')
            ->take(20)
            ->get();
        $latestNotificationEvents = NotificationEvent::with(['user', 'trip'])
            ->where('barangay_id', $barangayId)
            ->whereBetween('created_at', [$analyticsStartDate, $analyticsEndDate])
            ->latest('created_at')
            ->take(20)
            ->get();
        $latestOverspeedEvents = OverspeedEvent::with(['driver', 'bus', 'trip'])
            ->where('barangay_id', $barangayId)
            ->whereBetween('detected_at', [$analyticsStartDate, $analyticsEndDate])
            ->latest('detected_at')
            ->take(20)
            ->get();

        return view('admin.analytics.index', compact(
            'analyticsRange',
            'analyticsRangeLabel',
            'analyticsStartInput',
            'analyticsEndInput',
            'analyticsStartDate',
            'analyticsEndDate',
            'overspeedByDayChart',
            'maxOverspeedByDay',
            'overspeedByDayInsight',
            'overspeedByDriverChart',
            'maxOverspeedByDriver',
            'overspeedByDriverInsight',
            'waitRequestStatusChart',
            'maxWaitRequestStatus',
            'waitRequestInsight',
            'boardingByPickupPointChart',
            'maxBoardingByPickupPoint',
            'boardingPickupPointInsight',
            'tripUsageByRouteChart',
            'maxTripUsageByRoute',
            'tripUsageRouteInsight',
            'boardingByRouteChart',
            'maxBoardingByRoute',
            'boardingRouteInsight',
            'declinedWaitRequestCount',
            'missedBoardingIncidentCount',
            'unboardedPickupPresenceCount',
            'missedBoardingInsight',
            'latestMissedBoardingIncidents',
            'driverComplianceRows',
            'driverComplianceInsight',
            'busUtilizationRows',
            'busUtilizationInsight',
            'boardingSourceBreakdown',
            'maxBoardingSourceCount',
            'totalFilteredBoardingCount',
            'boardingSourceInsight',
            'operationalMetricRows',
            'measuredSuccessfulTransactionCount',
            'measuredFailedTransactionCount',
            'latestTrackingSessions',
            'latestQrBoardingAttempts',
            'latestWaitRequests',
            'latestNotificationEvents',
            'latestOverspeedEvents'
        ));
    }

    public function print(Request $request): View
    {
        $analyticsData = $this->index($request)->getData();
        $admin = Auth::user()->loadMissing('barangay');

        return view('admin.analytics.print', array_merge($analyticsData, [
            'admin' => $admin,
            'barangayName' => $admin->barangay?->name ?? 'Assigned Company',
            'generatedAt' => now('Asia/Manila'),
        ]));
    }

    private function percentage(int $part, int $whole): int
    {
        if ($whole <= 0) {
            return 0;
        }

        return (int) round(($part / $whole) * 100);
    }
}
