<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Trip;
use App\Services\Firestore\LiveTrackingFirestoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class DriverLocationController extends Controller
{
    public function __construct(
        private LiveTrackingFirestoreService $liveTrackingFirestoreService
    ) {
    }

    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();

        if ($user->role !== 'driver') {
            abort(403, 'Unauthorized action.');
        }

        $driver = Driver::where('user_id', $user->id)->firstOrFail();

        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'speed_kmh' => 'nullable|numeric|min:0|max:300',
        ]);

        $activeTrip = Trip::where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->latest('id')
            ->first();

        if (!$activeTrip) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No active trip was found for location update.',
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'No active trip was found for location update.');
        }

        try {
            $this->liveTrackingFirestoreService->syncDriverLocation(
                $activeTrip,
                (float) $validated['latitude'],
                (float) $validated['longitude'],
                isset($validated['speed_kmh']) && $validated['speed_kmh'] !== null
                    ? (float) $validated['speed_kmh']
                    : null
            );
        } catch (Throwable $exception) {
            Log::error('Driver location Firestore sync failed.', [
                'trip_id' => $activeTrip->id,
                'driver_id' => $driver->id,
                'message' => $exception->getMessage(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Location update failed during Firestore sync.',
                ], 500);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'Location update failed during Firestore sync.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Driver live location updated successfully.',
                'data' => [
                    'trip_id' => $activeTrip->id,
                    'bus_id' => $activeTrip->bus_id,
                    'barangay_id' => $activeTrip->barangay_id,
                    'latitude' => (float) $validated['latitude'],
                    'longitude' => (float) $validated['longitude'],
                    'speed_kmh' => isset($validated['speed_kmh']) && $validated['speed_kmh'] !== null
                        ? (float) $validated['speed_kmh']
                        : null,
                ],
            ]);
        }

        return redirect()
            ->route('driver.dashboard')
            ->with('success', 'Driver live location updated successfully.');
    }
}