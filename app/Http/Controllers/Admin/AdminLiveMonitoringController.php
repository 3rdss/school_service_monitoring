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
                    ];
                })->values()->toArray();
            }
        }

        return view('admin.live-monitoring.index', compact(
            'availableBuses',
            'selectedBus',
            'pickupPoints',
            'pickupPointsForMap'
        ));
    }
}