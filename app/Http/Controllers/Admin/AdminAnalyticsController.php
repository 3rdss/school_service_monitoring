<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\ParentModel;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminAnalyticsController extends Controller
{
    public function index(): View
    {
        $admin = Auth::user();
        $barangayId = $admin->barangay_id;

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

        $latestAuditLogs = AuditLog::with(['student', 'driver', 'bus', 'pickupPoint'])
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
            'latestAuditLogs'
        ));
    }
}