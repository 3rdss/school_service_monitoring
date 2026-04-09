<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\BoardingLog;
use App\Models\Driver;
use App\Models\Schedule;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DriverDashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $driver = Driver::with(['bus.route'])
            ->where('user_id', $user->id)
            ->first();

        $activeTrip = null;
        $recentTrips = collect();
        $activeWaitingStates = collect();
        $waitingCountsByPickupPoint = collect();
        $recentBoardingLogs = collect();
        $announcements = collect();
        $visibleSchedules = collect();

        if ($driver) {
            $activeTrip = Trip::where('driver_id', $driver->id)
                ->where('trip_status', 'active')
                ->whereNull('ended_at')
                ->latest('id')
                ->first();

            $recentTrips = Trip::with(['bus', 'route'])
                ->where('driver_id', $driver->id)
                ->latest('id')
                ->take(10)
                ->get();

            $activeWaitingStates = StudentWaitingState::with(['student', 'bus', 'pickupPoint'])
                ->where('barangay_id', $user->barangay_id)
                ->where('is_active', true)
                ->latest('requested_at')
                ->get();

            $waitingCountsByPickupPoint = StudentWaitingState::with('pickupPoint')
                ->where('barangay_id', $user->barangay_id)
                ->where('is_active', true)
                ->get()
                ->groupBy(function ($state) {
                    return $state->pickupPoint?->pickup_point_name ?? 'Unknown Pickup Point';
                })
                ->map(function ($group) {
                    return $group->count();
                });

            $recentBoardingLogs = BoardingLog::with(['student', 'bus', 'pickupPoint'])
                ->where('barangay_id', $user->barangay_id)
                ->latest('boarded_at')
                ->take(10)
                ->get();

            $announcements = Announcement::where('barangay_id', $user->barangay_id)
                ->where('is_active', true)
                ->latest('published_at')
                ->latest('id')
                ->get();

            $visibleSchedules = Schedule::with('route')
                ->where('barangay_id', $user->barangay_id)
                ->orderBy('departure_time')
                ->get();
        }

        return view('driver.dashboard', compact(
            'driver',
            'activeTrip',
            'recentTrips',
            'activeWaitingStates',
            'waitingCountsByPickupPoint',
            'recentBoardingLogs',
            'announcements',
            'visibleSchedules'
        ));
    }
}