<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminTripHistoryController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        
        // Only show trips from the admin's barangay
        $query = Trip::where('barangay_id', $user->barangay_id)
            ->with(['bus', 'driver.user'])
            ->withCount('boardingLogs');

        if ($request->filled('date_from')) {
            $query->whereDate('started_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('started_at', '<=', $request->date_to);
        }

        if ($request->filled('bus_id')) {
            $query->where('bus_id', $request->bus_id);
        }

        if ($request->filled('driver_id')) {
            $query->where('driver_id', $request->driver_id);
        }

        if ($request->filled('trip_direction')) {
            $query->where('trip_direction', $request->trip_direction);
        }

        $trips = $query->orderByRaw('ended_at IS NULL DESC')
            ->orderBy('started_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        $buses = Bus::where('barangay_id', $user->barangay_id)->orderBy('bus_name')->get();
        $drivers = Driver::where('barangay_id', $user->barangay_id)->orderBy('full_name')->get();

        return view('admin.trip-history.index', compact('trips', 'buses', 'drivers'));
    }

    public function show($id)
    {
        $user = Auth::user();

        $trip = Trip::where('id', $id)
            ->where('barangay_id', $user->barangay_id)
            ->with(['bus', 'driver.user', 'route', 'boardingLogs.student', 'boardingLogs.pickupPoint'])
            ->firstOrFail();

        return view('admin.trip-history.show', compact('trip'));
    }
}
