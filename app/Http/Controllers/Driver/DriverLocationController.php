<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Driver;
use App\Models\OverspeedEvent;
use App\Models\ParentModel;
use App\Models\PickupPoint;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Models\User;
use App\Services\Firestore\LiveTrackingFirestoreService;
use App\Services\NotificationEventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class DriverLocationController extends Controller
{
    public function __construct(
        private LiveTrackingFirestoreService $liveTrackingFirestoreService,
        private NotificationEventService $notificationEventService
    ) {
    }

    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user() ?? Auth::user();

        if ($user->role !== 'driver') {
            if ($this->shouldReturnJson($request)) {
                return response()->json([
                    'message' => 'Only driver accounts can access this mobile endpoint.',
                ], 403);
            }

            abort(403, 'Unauthorized action.');
        }

        $driver = Driver::where('user_id', $user->id)->first();

        if (!$driver) {
            if ($this->shouldReturnJson($request)) {
                return response()->json([
                    'message' => 'No driver profile was found for this account.',
                ], 404);
            }

            abort(404);
        }

        $barangay = $user->barangay()->first();
        $speedLimitKmh = $barangay?->overspeed_limit_kmh !== null
            ? round((float) $barangay->overspeed_limit_kmh, 2)
            : OverspeedEvent::SPEED_LIMIT_KMH;

        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'speed_kmh' => 'nullable|numeric|min:0|max:300',
            'location_accuracy_meters' => 'nullable|numeric|min:0|max:10000',
        ]);

        $speedKmh = isset($validated['speed_kmh']) && $validated['speed_kmh'] !== null
            ? round((float) $validated['speed_kmh'], 2)
            : null;
        $locationAccuracyMeters = isset($validated['location_accuracy_meters'])
            ? round((float) $validated['location_accuracy_meters'], 2)
            : null;

        $activeTrip = Trip::where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->latest('id')
            ->first();

        if (!$activeTrip) {
            if ($this->shouldReturnJson($request)) {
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
                $speedLimitKmh,
                $locationAccuracyMeters
            );
        }

        $arrivedPickupPoint = $this->findArrivedPickupPoint(
            $activeTrip,
            (float) $validated['latitude'],
            (float) $validated['longitude']
        );
        $isReliableArrivalSample = $locationAccuracyMeters !== null && $locationAccuracyMeters <= 100;
        $confirmedArrivedPickupPoint = $isReliableArrivalSample ? $arrivedPickupPoint : null;
        $hasDepartedForBarangayRoute = $activeTrip->trip_direction === 'return'
            && AuditLog::where('trip_id', $activeTrip->id)
                ->where('action_type', 'trip_departed_barangay_route')
                ->exists();
        $hasDepartedForSchool = $activeTrip->trip_direction === 'outbound'
            && AuditLog::where('trip_id', $activeTrip->id)
                ->where('action_type', 'trip_departed_for_school')
                ->exists();
        $operationalStatus = $activeTrip->trip_direction === 'return'
            ? ($hasDepartedForBarangayRoute ? 'departed' : 'arrived')
            : ($hasDepartedForSchool ? 'departed' : ($confirmedArrivedPickupPoint ? 'arrived' : 'on_the_way'));
        $operationalStatusContext = $operationalStatus === 'arrived'
            ? ($activeTrip->trip_direction === 'return' ? 'School' : $confirmedArrivedPickupPoint?->pickup_point_name)
            : ($operationalStatus === 'departed' ? 'School' : null);

        try {
            $this->liveTrackingFirestoreService->syncDriverLocation(
                $activeTrip,
                (float) $validated['latitude'],
                (float) $validated['longitude'],
                $speedKmh,
                $operationalStatus,
                $operationalStatusContext
            );
        } catch (Throwable $exception) {
            Log::error('Driver location Firestore sync failed.', [
                'trip_id' => $activeTrip->id,
                'driver_id' => $driver->id,
                'message' => $exception->getMessage(),
            ]);

            if ($this->shouldReturnJson($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Location update failed during Firestore sync.',
                ], 500);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'Location update failed during Firestore sync.');
        }

        $activeTrip->update([
            'last_location_at' => now(),
        ]);

        if ($confirmedArrivedPickupPoint) {
            $this->notifyBusArrivedAtPickup($activeTrip, $confirmedArrivedPickupPoint);
        }

        if ($this->shouldReturnJson($request)) {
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
                    'location_accuracy_meters' => $locationAccuracyMeters,
                    'speed_sample_eligible_for_overspeed' => $this->isReliableSpeedSample(
                        $speedKmh,
                        $speedLimitKmh,
                        $locationAccuracyMeters
                    ),
                    'overspeed_event_logged' => $overspeedEventLogged,
                    'speed_limit_kmh' => $speedLimitKmh,
                    'arrived_pickup_point_id' => $confirmedArrivedPickupPoint?->id,
                    'operational_status' => $operationalStatus,
                    'operational_status_context' => $operationalStatusContext,
                ],
            ]);
        }

        return redirect()
            ->route('driver.dashboard')
            ->with('success', 'Driver live location updated successfully.');
    }

    private function shouldReturnJson(Request $request): bool
    {
        return $request->expectsJson() || $request->is('api/*');
    }

    private function findArrivedPickupPoint(Trip $activeTrip, float $latitude, float $longitude): ?PickupPoint
    {
        $pickupPoints = PickupPoint::where('barangay_id', $activeTrip->barangay_id)
            ->where('route_model_id', $activeTrip->route_model_id)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereNotNull('radius_meters')
            ->get();

        $nearestPickupPoint = null;
        $nearestDistanceMeters = null;

        foreach ($pickupPoints as $pickupPoint) {
            $distanceMeters = $this->calculateDistanceMeters(
                $latitude,
                $longitude,
                (float) $pickupPoint->latitude,
                (float) $pickupPoint->longitude
            );

            if ($distanceMeters <= (int) $pickupPoint->radius_meters) {
                if ($nearestPickupPoint === null || $distanceMeters < $nearestDistanceMeters) {
                    $nearestPickupPoint = $pickupPoint;
                    $nearestDistanceMeters = $distanceMeters;
                }
            }
        }

        return $nearestPickupPoint;
    }

    private function notifyBusArrivedAtPickup(Trip $activeTrip, PickupPoint $pickupPoint): void
    {
        $waitingStates = StudentWaitingState::with('student')
            ->where('barangay_id', $activeTrip->barangay_id)
            ->where('bus_id', $activeTrip->bus_id)
            ->where('route_model_id', $activeTrip->route_model_id)
            ->where('pickup_point_id', $pickupPoint->id)
            ->where('is_active', true)
            ->get();

        foreach ($waitingStates as $waitingState) {
            $student = $waitingState->student;

            if (!$this->isApprovedStudentNotificationRecipient($student, $activeTrip)) {
                continue;
            }

            $this->sendBusArrivedPickupNotification(
                activeTrip: $activeTrip,
                pickupPoint: $pickupPoint,
                userId: (int) $student->user_id,
                clickAction: '/student/dashboard',
                studentId: $student->id,
            );

            $parents = ParentModel::where('barangay_id', $activeTrip->barangay_id)
                ->where('student_id_number', $student->student_id_number)
                ->where('status', 'approved')
                ->where('is_approved', true)
                ->whereNotNull('user_id')
                ->whereHas('user')
                ->get();

            foreach ($parents as $parent) {
                $this->sendBusArrivedPickupNotification(
                    activeTrip: $activeTrip,
                    pickupPoint: $pickupPoint,
                    userId: (int) $parent->user_id,
                    clickAction: '/parent/dashboard',
                    studentId: $student->id,
                    parentId: $parent->id,
                );
            }
        }
    }

    private function isApprovedStudentNotificationRecipient(?Student $student, Trip $activeTrip): bool
    {
        return $student !== null
            && (int) $student->barangay_id === (int) $activeTrip->barangay_id
            && $student->status === 'approved'
            && $student->is_approved
            && $student->user_id !== null
            && $student->user !== null;
    }

    private function sendBusArrivedPickupNotification(
        Trip $activeTrip,
        PickupPoint $pickupPoint,
        int $userId,
        string $clickAction,
        ?int $studentId = null,
        ?int $parentId = null,
    ): void {
        try {
            $this->notificationEventService->sendOnce(
                barangayId: $activeTrip->barangay_id,
                userId: $userId,
                type: NotificationEventService::TYPE_BUS_ARRIVED_PICKUP,
                title: 'Bus has arrived',
                body: 'Your school service has arrived at your pickup point.',
                data: [
                    'type' => NotificationEventService::TYPE_BUS_ARRIVED_PICKUP,
                    'trip_id' => (string) $activeTrip->id,
                    'bus_id' => (string) $activeTrip->bus_id,
                    'route_model_id' => (string) $activeTrip->route_model_id,
                    'pickup_point_id' => (string) $pickupPoint->id,
                    'click_action' => $clickAction,
                ],
                tripId: $activeTrip->id,
                pickupPointId: $pickupPoint->id,
                studentId: $studentId,
                parentId: $parentId,
            );
        } catch (Throwable $exception) {
            Log::error('Bus arrived pickup notification failed unexpectedly.', [
                'trip_id' => $activeTrip->id,
                'pickup_point_id' => $pickupPoint->id,
                'user_id' => $userId,
                'student_id' => $studentId,
                'parent_id' => $parentId,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function calculateDistanceMeters(
        float $lat1,
        float $lon1,
        float $lat2,
        float $lon2
    ): float {
        $earthRadius = 6371000;

        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lon2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(
            pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)
        ));

        return $earthRadius * $angle;
    }

    private function logOverspeedEventIfNeeded(
        Driver $driver,
        Trip $activeTrip,
        float $latitude,
        float $longitude,
        float $speedKmh,
        float $speedLimitKmh,
        ?float $locationAccuracyMeters
    ): bool {
        $candidateKey = "overspeed:candidate:trip:{$activeTrip->id}:driver:{$driver->id}";

        if (!$this->isReliableSpeedSample($speedKmh, $speedLimitKmh, $locationAccuracyMeters)) {
            Cache::forget($candidateKey);
            return false;
        }

        $hasRecentOverspeedEvent = OverspeedEvent::where('trip_id', $activeTrip->id)
            ->where('driver_id', $driver->id)
            ->where('detected_at', '>=', now()->subSeconds(OverspeedEvent::COOLDOWN_SECONDS))
            ->exists();

        if ($hasRecentOverspeedEvent) {
            Cache::forget($candidateKey);
            return false;
        }

        try {
            $confirmed = Cache::lock("{$candidateKey}:lock", 5)->block(2, function () use ($candidateKey): bool {
                $candidate = Cache::get($candidateKey);
                $recordedAt = is_array($candidate) ? (int) ($candidate['recorded_at'] ?? 0) : 0;
                $isCurrent = $recordedAt >= now()->subSeconds(OverspeedEvent::CONFIRMATION_WINDOW_SECONDS)->timestamp;
                $count = $isCurrent ? ((int) ($candidate['count'] ?? 0) + 1) : 1;

                if ($count < OverspeedEvent::REQUIRED_CONSECUTIVE_SAMPLES) {
                    Cache::put($candidateKey, [
                        'count' => $count,
                        'recorded_at' => now()->timestamp,
                    ], now()->addSeconds(OverspeedEvent::CONFIRMATION_WINDOW_SECONDS));

                    return false;
                }

                Cache::forget($candidateKey);

                return true;
            });
        } catch (Throwable $exception) {
            Log::warning('Overspeed confirmation sample was skipped because its short cache lock was unavailable.', [
                'trip_id' => $activeTrip->id,
                'driver_id' => $driver->id,
            ]);

            $confirmed = false;
        }

        if (!$confirmed) {
            return false;
        }

        $overspeedEvent = OverspeedEvent::create([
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

        $this->notifyOverspeedAlert($overspeedEvent, $driver, $activeTrip);

        return true;
    }

    private function isReliableSpeedSample(
        ?float $speedKmh,
        float $speedLimitKmh,
        ?float $locationAccuracyMeters
    ): bool {
        return $speedKmh !== null
            && $locationAccuracyMeters !== null
            && $locationAccuracyMeters <= OverspeedEvent::MAX_LOCATION_ACCURACY_METERS
            && $speedKmh >= $speedLimitKmh;
    }

    private function notifyOverspeedAlert(OverspeedEvent $overspeedEvent, Driver $driver, Trip $activeTrip): void
    {
        $busName = $activeTrip->bus?->bus_name ?? 'the assigned bus';

        $recipients = collect();

        if ($driver->user_id) {
            $recipients->push([
                'user_id' => (int) $driver->user_id,
                'title' => 'Overspeed Alert',
                'body' => 'Overspeed detected. Please slow down and drive safely.',
                'click_action' => '/driver/dashboard',
            ]);
        }

        User::where('role', 'admin')
            ->where('barangay_id', $activeTrip->barangay_id)
            ->where('is_active', true)
            ->get(['id'])
            ->each(function (User $admin) use ($recipients, $driver, $busName): void {
                $recipients->push([
                    'user_id' => (int) $admin->id,
                    'title' => 'Overspeed Alert',
                    'body' => "Driver {$driver->full_name} exceeded the speed limit on {$busName}.",
                    'click_action' => '/admin/overspeed',
                ]);
            });

        $recipients->unique('user_id')->each(function (array $recipient) use ($overspeedEvent, $activeTrip): void {
            try {
                $this->notificationEventService->sendOnce(
                    barangayId: (int) $activeTrip->barangay_id,
                    userId: $recipient['user_id'],
                    type: NotificationEventService::TYPE_OVERSPEED_ALERT,
                    title: $recipient['title'],
                    body: $recipient['body'],
                    data: [
                        'type' => NotificationEventService::TYPE_OVERSPEED_ALERT,
                        'overspeed_event_id' => (string) $overspeedEvent->id,
                        'trip_id' => (string) $activeTrip->id,
                        'driver_id' => (string) $overspeedEvent->driver_id,
                        'bus_id' => (string) $overspeedEvent->bus_id,
                        'detected_speed_kmh' => (string) $overspeedEvent->detected_speed_kmh,
                        'speed_limit_kmh' => (string) $overspeedEvent->speed_limit_kmh,
                        'click_action' => $recipient['click_action'],
                    ],
                    tripId: $activeTrip->id,
                );
            } catch (Throwable $exception) {
                Log::error('Overspeed notification failed unexpectedly.', [
                    'overspeed_event_id' => $overspeedEvent->id,
                    'trip_id' => $activeTrip->id,
                    'user_id' => $recipient['user_id'],
                    'message' => $exception->getMessage(),
                ]);
            }
        });
    }
}
