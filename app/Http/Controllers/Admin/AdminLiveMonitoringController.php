<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\PickupPoint;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminLiveMonitoringController extends Controller
{
    public function index(): View
    {
        $admin = Auth::user();

        $availableBuses = Bus::with('route')
            ->where('barangay_id', $admin->barangay_id)
            ->orderBy('bus_name')
            ->get();

        $selectedBus = null;
        $pickupPoints = collect();
        $pickupPointsForMap = [];
        $routeData = null;

        $selectedBusId = request('bus_id');

        if ($selectedBusId) {
            $selectedBus = Bus::with('route')
                ->where('barangay_id', $admin->barangay_id)
                ->where('id', $selectedBusId)
                ->first();

            if ($selectedBus && $selectedBus->route_id) {
                $pickupPoints = PickupPoint::where('barangay_id', $admin->barangay_id)
                    ->where('route_model_id', $selectedBus->route_id)
                    ->orderBy('pickup_point_name')
                    ->get();

                $pickupPointsForMap = $pickupPoints->map(function ($pickupPoint) {
                    return [
                        'id' => $pickupPoint->id,
                        'name' => $pickupPoint->pickup_point_name,
                        'latitude' => $pickupPoint->latitude,
                        'longitude' => $pickupPoint->longitude,
                        'radius_meters' => $pickupPoint->radius_meters,
                        'distance_from_previous_meters' => $pickupPoint->distance_from_previous_meters,
                        'duration_from_previous_seconds' => $pickupPoint->duration_from_previous_seconds,
                    ];
                })->values()->toArray();

                $routeData = [
                    'start_latitude' => $selectedBus->route->start_latitude,
                    'start_longitude' => $selectedBus->route->start_longitude,
                    'end_latitude' => $selectedBus->route->end_latitude,
                    'end_longitude' => $selectedBus->route->end_longitude,
                    'route_polyline' => $selectedBus->route->route_polyline,
                ];
            }
        }

        return view('admin.live-monitoring.index', compact(
            'availableBuses',
            'selectedBus',
            'pickupPoints',
            'pickupPointsForMap',
            'routeData'
        ));
    }
}