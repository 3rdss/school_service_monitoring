<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Driver;
use App\Models\OverspeedEvent;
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
        $barangay = $user->barangay()->first();
        $speedLimitKmh = $barangay?->overspeed_limit_kmh !== null
            ? round((float) $barangay->overspeed_limit_kmh, 2)
            : OverspeedEvent::SPEED_LIMIT_KMH;

        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'speed_kmh' => 'nullable|numeric|min:0|max:300',
        ]);

        $speedKmh = isset($validated['speed_kmh']) && $validated['speed_kmh'] !== null
            ? round((float) $validated['speed_kmh'], 2)
            : null;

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

        $overspeedEventLogged = false;

        if ($speedKmh !== null) {
            $overspeedEventLogged = $this->logOverspeedEventIfNeeded(
                $driver,
                $activeTrip,
                (float) $validated['latitude'],
                (float) $validated['longitude'],
                $speedKmh,
                $speedLimitKmh
            );
        }

        try {
            $this->liveTrackingFirestoreService->syncDriverLocation(
                $activeTrip,
                (float) $validated['latitude'],
                (float) $validated['longitude'],
                $speedKmh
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
                    'speed_kmh' => $speedKmh,
                    'overspeed_event_logged' => $overspeedEventLogged,
                    'speed_limit_kmh' => $speedLimitKmh,
                ],
            ]);
        }

        return redirect()
            ->route('driver.dashboard')
            ->with('success', 'Driver live location updated successfully.');
    }

    private function logOverspeedEventIfNeeded(
        Driver $driver,
        Trip $activeTrip,
        float $latitude,
        float $longitude,
        float $speedKmh,
        float $speedLimitKmh
    ): bool {
        if ($speedKmh <= $speedLimitKmh) {
            return false;
        }

        $hasRecentOverspeedEvent = OverspeedEvent::where('trip_id', $activeTrip->id)
            ->where('driver_id', $driver->id)
            ->where('detected_at', '>=', now()->subSeconds(OverspeedEvent::COOLDOWN_SECONDS))
            ->exists();

        if ($hasRecentOverspeedEvent) {
            return false;
        }

        OverspeedEvent::create([
            'barangay_id' => $activeTrip->barangay_id,
            'driver_id' => $driver->id,
            'bus_id' => $activeTrip->bus_id,
            'trip_id' => $activeTrip->id,
            'route_model_id' => $activeTrip->route_model_id,
            'detected_speed_kmh' => $speedKmh,
            'speed_limit_kmh' => $speedLimitKmh,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'detected_at' => now(),
        ]);

        AuditLog::create([
            'barangay_id' => $activeTrip->barangay_id,
            'driver_id' => $driver->id,
            'bus_id' => $activeTrip->bus_id,
            'route_model_id' => $activeTrip->route_model_id,
            'trip_id' => $activeTrip->id,
            'action_type' => 'overspeed_detected',
            'description' => 'Driver ' . $driver->full_name . ' exceeded the speed limit on '
                . ($activeTrip->bus?->bus_name ?: 'the assigned bus') . ' at '
                . number_format($speedKmh, 2) . ' km/h (limit '
                . number_format($speedLimitKmh, 2) . ' km/h).',
            'logged_at' => now(),
        ]);

        return true;
    }
}
