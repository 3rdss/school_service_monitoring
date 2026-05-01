<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\OverspeedEvent;
use App\Models\ParentModel;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentFeedback;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminAnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $admin = Auth::user();
        $barangayId = $admin->barangay_id;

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
        $analyticsStartDate = now()->startOfMonth();
        $analyticsEndDate = now()->endOfMonth();
        $analyticsRangeLabel = 'This Month';
        $analyticsStartInput = $validated['start_date'] ?? null;
        $analyticsEndInput = $validated['end_date'] ?? null;

        if ($analyticsRange === 'today') {
            $analyticsStartDate = now()->startOfDay();
            $analyticsEndDate = now()->endOfDay();
            $analyticsRangeLabel = 'Today';
        } elseif ($analyticsRange === 'this_week') {
            $analyticsStartDate = now()->startOfWeek();
            $analyticsEndDate = now()->endOfWeek();
            $analyticsRangeLabel = 'This Week';
        } elseif ($analyticsRange === 'custom') {
            $analyticsStartDate = Carbon::parse($validated['start_date'])->startOfDay();
            $analyticsEndDate = Carbon::parse($validated['end_date'])->endOfDay();
            $analyticsRangeLabel = 'Custom Range: '
                . $analyticsStartDate->format('M d, Y')
                . ' to '
                . $analyticsEndDate->format('M d, Y');
            $analyticsStartInput = $analyticsStartDate->toDateString();
            $analyticsEndInput = $analyticsEndDate->toDateString();
        }

        $feedbackRange = $request->query('feedback_range', 'today');

        $studentCount = Student::where('barangay_id', $barangayId)
            ->where('status', 'approved')
            ->count();

        $parentCount = ParentModel::where('barangay_id', $barangayId)
            ->where('status', 'approved')
            ->count();

        $driverCount = Driver::where('barangay_id', $barangayId)->count();

        $busCount = Bus::where('barangay_id', $barangayId)->count();

        $availableBusCount = Bus::where('barangay_id', $barangayId)
            ->where('status', 'available')
            ->count();

        $scheduleCount = Schedule::where('barangay_id', $barangayId)->count();

        $activeWaitingStateCount = StudentWaitingState::where('barangay_id', $barangayId)
            ->where('is_active', true)
            ->count();

        $boardingLogCount = BoardingLog::where('barangay_id', $barangayId)->count();

        $tripCount = Trip::where('barangay_id', $barangayId)->count();

        $activeTripCount = Trip::where('barangay_id', $barangayId)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->count();

        $auditLogCount = AuditLog::where('barangay_id', $barangayId)->count();

        $overspeedEventCount = OverspeedEvent::where('barangay_id', $barangayId)->count();

        $overspeedEventTodayCount = OverspeedEvent::where('barangay_id', $barangayId)
            ->whereDate('detected_at', now()->toDateString())
            ->count();

        $overspeedDriverCount = OverspeedEvent::where('barangay_id', $barangayId)
            ->distinct('driver_id')
            ->count('driver_id');

        $overspeedBusCount = OverspeedEvent::where('barangay_id', $barangayId)
            ->distinct('bus_id')
            ->count('bus_id');

        $latestOverspeedEvents = OverspeedEvent::with(['driver', 'bus'])
            ->where('barangay_id', $barangayId)
            ->whereBetween('detected_at', [$analyticsStartDate, $analyticsEndDate])
            ->latest('detected_at')
            ->latest('id')
            ->take(5)
            ->get();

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

        $overspeedByDriverChart = OverspeedEvent::with('driver')
            ->where('barangay_id', $barangayId)
            ->whereBetween('detected_at', [$analyticsStartDate, $analyticsEndDate])
            ->selectRaw('driver_id, COUNT(*) as total')
            ->groupBy('driver_id')
            ->orderByDesc('total')
            ->take(5)
            ->get()
            ->map(function (OverspeedEvent $event) {
                return [
                    'label' => $event->driver?->full_name ?? 'Unknown Driver',
                    'total' => (int) $event->total,
                ];
            });

        $maxOverspeedByDriver = max(1, (int) $overspeedByDriverChart->max('total'));

        $waitFiveCount = StudentWaitingState::where('barangay_id', $barangayId)
            ->whereBetween('created_at', [$analyticsStartDate, $analyticsEndDate])
            ->where('driver_response', 'wait_5_minutes')
            ->count();

        $waitTenCount = StudentWaitingState::where('barangay_id', $barangayId)
            ->whereBetween('created_at', [$analyticsStartDate, $analyticsEndDate])
            ->where('driver_response', 'wait_10_minutes')
            ->count();

        $cannotWaitCount = StudentWaitingState::where('barangay_id', $barangayId)
            ->whereBetween('created_at', [$analyticsStartDate, $analyticsEndDate])
            ->where('driver_response', 'cannot_wait')
            ->count();

        $doneWaitingStateCount = StudentWaitingState::where('barangay_id', $barangayId)
            ->whereBetween('created_at', [$analyticsStartDate, $analyticsEndDate])
            ->whereNotNull('completed_at')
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

        $missedBoardingIncidentCount = StudentWaitingState::where('barangay_id', $barangayId)
            ->where('driver_response', 'cannot_wait')
            ->whereRaw(
                'COALESCE(driver_responded_at, updated_at, created_at) BETWEEN ? AND ?',
                [$analyticsStartDate, $analyticsEndDate]
            )
            ->count();

        $latestMissedBoardingIncidents = StudentWaitingState::with('student')
            ->where('barangay_id', $barangayId)
            ->where('driver_response', 'cannot_wait')
            ->whereRaw(
                'COALESCE(driver_responded_at, updated_at, created_at) BETWEEN ? AND ?',
                [$analyticsStartDate, $analyticsEndDate]
            )
            ->orderByRaw('COALESCE(driver_responded_at, updated_at, created_at) DESC')
            ->latest('id')
            ->take(8)
            ->get();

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

        $feedbackBaseQuery = StudentFeedback::where('barangay_id', $barangayId);

        if ($feedbackRange === 'this_week') {
            $feedbackBaseQuery->whereBetween('submitted_at', [
                now()->startOfWeek(),
                now()->endOfWeek(),
            ]);
            $feedbackRangeLabel = 'This Week';
        } elseif ($feedbackRange === 'this_month') {
            $feedbackBaseQuery->whereYear('submitted_at', now()->year)
                ->whereMonth('submitted_at', now()->month);
            $feedbackRangeLabel = 'This Month';
        } else {
            $feedbackBaseQuery->whereDate('submitted_at', now()->toDateString());
            $feedbackRange = 'today';
            $feedbackRangeLabel = 'Today';
        }

        $feedbackSubmittedCount = (clone $feedbackBaseQuery)->count();

        $feedbackBusDelayCount = (clone $feedbackBaseQuery)
            ->where('category', 'bus_delay')
            ->count();

        $feedbackDriverBehaviorCount = (clone $feedbackBaseQuery)
            ->where('category', 'driver_behavior')
            ->count();

        $feedbackSafetyConcernCount = (clone $feedbackBaseQuery)
            ->where('category', 'safety_concern')
            ->count();

        $feedbackServiceSuggestionCount = (clone $feedbackBaseQuery)
            ->where('category', 'service_suggestion')
            ->count();

        $feedbackOtherCount = (clone $feedbackBaseQuery)
            ->where('category', 'other')
            ->count();

        $feedbackSubmittedStatusCount = (clone $feedbackBaseQuery)
            ->where('status', 'submitted')
            ->count();

        $feedbackInProgressStatusCount = (clone $feedbackBaseQuery)
            ->where('status', 'in_progress')
            ->count();

        $feedbackResolvedStatusCount = (clone $feedbackBaseQuery)
            ->where('status', 'resolved')
            ->count();

        $feedbackDismissedStatusCount = (clone $feedbackBaseQuery)
            ->where('status', 'dismissed')
            ->count();

        $latestAuditLogs = AuditLog::with(['student', 'driver', 'bus', 'route', 'pickupPoint', 'trip', 'boardingLog'])
            ->where('barangay_id', $barangayId)
            ->latest('logged_at')
            ->latest('id')
            ->take(10)
            ->get();

        return view('admin.analytics.index', compact(
            'studentCount',
            'analyticsRange',
            'analyticsRangeLabel',
            'analyticsStartInput',
            'analyticsEndInput',
            'parentCount',
            'driverCount',
            'busCount',
            'availableBusCount',
            'scheduleCount',
            'activeWaitingStateCount',
            'boardingLogCount',
            'tripCount',
            'activeTripCount',
            'auditLogCount',
            'overspeedEventCount',
            'overspeedEventTodayCount',
            'overspeedDriverCount',
            'overspeedBusCount',
            'latestOverspeedEvents',
            'overspeedByDayChart',
            'maxOverspeedByDay',
            'overspeedByDriverChart',
            'maxOverspeedByDriver',
            'waitRequestStatusChart',
            'maxWaitRequestStatus',
            'boardingByPickupPointChart',
            'maxBoardingByPickupPoint',
            'tripUsageByRouteChart',
            'maxTripUsageByRoute',
            'boardingByRouteChart',
            'maxBoardingByRoute',
            'missedBoardingIncidentCount',
            'latestMissedBoardingIncidents',
            'driverComplianceRows',
            'feedbackRange',
            'feedbackRangeLabel',
            'feedbackSubmittedCount',
            'feedbackBusDelayCount',
            'feedbackDriverBehaviorCount',
            'feedbackSafetyConcernCount',
            'feedbackServiceSuggestionCount',
            'feedbackOtherCount',
            'feedbackSubmittedStatusCount',
            'feedbackInProgressStatusCount',
            'feedbackResolvedStatusCount',
            'feedbackDismissedStatusCount',
            'latestAuditLogs'
        ));
    }
}
