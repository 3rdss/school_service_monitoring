<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\BoardingLog;
use App\Models\Driver;
use App\Models\PickupPoint;
use App\Models\Schedule;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;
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
        $pickupPointsForMap = [];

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

            $pickupPointsForMap = $this->buildPickupPointsForMap($driver, $user->barangay_id);
        }

        return view('driver.dashboard', compact(
            'driver',
            'activeTrip',
            'recentTrips',
            'activeWaitingStates',
            'waitingCountsByPickupPoint',
            'recentBoardingLogs',
            'announcements',
            'visibleSchedules',
            'pickupPointsForMap'
        ));
    }

    public function pickupPointSummaries(): JsonResponse
    {
        $user = Auth::user();

        $driver = Driver::with(['bus.route'])
            ->where('user_id', $user->id)
            ->first();

        if (!$driver || !$driver->bus || !$driver->bus->route_id) {
            return response()->json([
                'success' => true,
                'pickup_points' => [],
            ]);
        }

        return response()->json([
            'success' => true,
            'pickup_points' => $this->buildPickupPointsForMap($driver, $user->barangay_id),
        ]);
    }

    private function buildPickupPointsForMap(Driver $driver, int $barangayId): array
    {
        if (!$driver->bus || !$driver->bus->route_id) {
            return [];
        }

        $pickupPoints = PickupPoint::where('barangay_id', $barangayId)
            ->where('route_model_id', $driver->bus->route_id)
            ->orderBy('pickup_point_name')
            ->get();

        $activeStatesByPickupPointId = StudentWaitingState::with('pickupPoint')
            ->where('barangay_id', $barangayId)
            ->where('is_active', true)
            ->whereIn('pickup_point_id', $pickupPoints->pluck('id'))
            ->get()
            ->groupBy('pickup_point_id');

        return $pickupPoints->map(function ($pickupPoint) use ($activeStatesByPickupPointId) {
            $states = $activeStatesByPickupPointId->get($pickupPoint->id, collect());

            $waitRequestCount = $states->where('action_type', 'wait_request')->count();
            $imHereCount = $states->where('action_type', 'im_here')->count();
            $totalActiveCount = $states->count();

            return [
                'id' => $pickupPoint->id,
                'name' => $pickupPoint->pickup_point_name,
                'latitude' => $pickupPoint->latitude,
                'longitude' => $pickupPoint->longitude,
                'radius_meters' => $pickupPoint->radius_meters,
                'total_active_count' => $totalActiveCount,
                'wait_request_count' => $waitRequestCount,
                'im_here_count' => $imHereCount,
            ];
        })->values()->toArray();
    }
}