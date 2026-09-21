<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\BoardingLog;
use App\Models\Driver;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverBoardingHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $driver = Driver::where('user_id', $user->id)
            ->where('barangay_id', $user->barangay_id)
            ->firstOrFail();

        $boardingLogs = BoardingLog::with(['student', 'bus', 'pickupPoint', 'trip'])
            ->where('barangay_id', $user->barangay_id)
            ->where('driver_id', $driver->id)
            ->whereHas('trip', function ($query) use ($driver, $user): void {
                $query->where('driver_id', $driver->id)
                    ->where('barangay_id', $user->barangay_id);
            })
            ->latest('boarded_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('driver.boarding-history.index', compact('driver', 'boardingLogs'));
    }
}
