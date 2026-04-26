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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminAnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $admin = Auth::user();
        $barangayId = $admin->barangay_id;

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
            ->latest('detected_at')
            ->latest('id')
            ->take(5)
            ->get();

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
