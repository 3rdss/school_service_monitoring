<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Services\NotificationEventService;
use App\Services\StudentWaitingStateLifecycleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StudentWaitingStateController extends Controller
{
    private const WAIT_REQUEST_RADIUS_MULTIPLIER = 3;
    private const WAIT_REQUEST_MIN_RADIUS_METERS = 300;
    private const WAIT_REQUEST_MAX_RADIUS_METERS = 500;

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();

        if ($user->role !== 'student') {
            abort(403, 'Unauthorized action.');
        }

        $student = Student::where('user_id', $user->id)->firstOrFail();

        if (!$student->is_approved || $student->status !== 'approved') {
            return $this->errorResponse(
                $request,
                null,
                'Only approved students can use wait request and I’m here actions.',
                403
            );
        }

        $validated = $request->validate([
            'bus_id' => 'required|exists:buses,id',
            'pickup_point_id' => 'nullable|exists:pickup_points,id',
            'action_type' => 'required|in:wait_request,im_here',
            'current_latitude' => 'required|numeric|between:-90,90',
            'current_longitude' => 'required|numeric|between:-180,180',
            'location_accuracy_meters' => 'nullable|numeric|min:0',
        ]);

        $bus = Bus::with('driver')->where('id', $validated['bus_id'])
            ->where('barangay_id', $user->barangay_id)
            ->where('status', 'available')
            ->firstOrFail();

        if ((int) $student->selected_bus_id !== (int) $bus->id) {
            $student->forceFill(['selected_bus_id' => $bus->id])->save();
        }

        if (!$bus->route_id) {
            return $this->errorResponse(
                $request,
                $bus->id,
                'The selected bus does not yet have an assigned route.'
            );
        }

        $route = RouteModel::where('id', $bus->route_id)
            ->where('barangay_id', $user->barangay_id)
            ->firstOrFail();

        $activeTrip = Trip::where('barangay_id', $user->barangay_id)
            ->where('bus_id', $bus->id)
            ->where('route_model_id', $route->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->latest('id')
            ->first();

        if (!$activeTrip) {
            return $this->errorResponse(
                $request,
                $bus->id,
                'Wait Request and I\'m Here are available only while this bus has an active trip.'
            );
        }

        $alreadyBoardedActiveTrip = BoardingLog::where('student_id', $student->id)
            ->where('boarding_status', 'boarded')
            ->whereHas('trip', function ($query) {
                $query->where('trip_status', 'active')
                    ->whereNull('ended_at');
            })
            ->exists();

        if ($alreadyBoardedActiveTrip) {
            return $this->errorResponse(
                $request,
                $bus->id,
                'You have already boarded this active trip. Wait Request and I\'m Here are no longer available until the trip ends.',
                422,
                ['waiting_actions_blocked_by_boarding' => true]
            );
        }

        $routePickupPoints = PickupPoint::where('barangay_id', $user->barangay_id)
            ->where('route_model_id', $route->id)
            ->orderBy('pickup_point_name')
            ->get();

        if ($routePickupPoints->isEmpty()) {
            return $this->errorResponse(
                $request,
                $bus->id,
                'No pickup points are available yet for this bus route.'
            );
        }

        $resolvedPickupPoint = null;
        $detectionMode = 'auto_detected';

        if (!empty($validated['pickup_point_id'])) {
            $resolvedPickupPoint = $routePickupPoints->firstWhere('id', (int) $validated['pickup_point_id']);

            if (!$resolvedPickupPoint) {
                return $this->errorResponse(
                    $request,
                    $bus->id,
                    'The selected pickup point is not valid for this bus route.'
                );
            }

            if (
                $resolvedPickupPoint->latitude === null ||
                $resolvedPickupPoint->longitude === null ||
                $resolvedPickupPoint->radius_meters === null
            ) {
                return $this->errorResponse(
                    $request,
                    $bus->id,
                    'This pickup point does not yet have complete location settings.'
                );
            }

            $distanceMeters = $this->calculateDistanceMeters(
                (float) $validated['current_latitude'],
                (float) $validated['current_longitude'],
                (float) $resolvedPickupPoint->latitude,
                (float) $resolvedPickupPoint->longitude
            );

            $effectiveRadiusMeters = $this->effectivePickupRadiusMeters(
                (float) $resolvedPickupPoint->radius_meters,
                $validated['location_accuracy_meters'] ?? null,
                $validated['action_type']
            );

            if ($distanceMeters > $effectiveRadiusMeters) {
                return $this->errorResponse(
                    $request,
                    $bus->id,
                    'You are outside the allowed pickup point radius for the selected fallback pickup point.'
                );
            }

            $detectionMode = 'manual_fallback';
        } else {
            $nearestMatchedPickupPoint = null;
            $nearestDistanceMeters = null;

            foreach ($routePickupPoints as $pickupPoint) {
                if (
                    $pickupPoint->latitude === null ||
                    $pickupPoint->longitude === null ||
                    $pickupPoint->radius_meters === null
                ) {
                    continue;
                }

                $distanceMeters = $this->calculateDistanceMeters(
                    (float) $validated['current_latitude'],
                    (float) $validated['current_longitude'],
                    (float) $pickupPoint->latitude,
                    (float) $pickupPoint->longitude
                );

                $effectiveRadiusMeters = $this->effectivePickupRadiusMeters(
                    (float) $pickupPoint->radius_meters,
                    $validated['location_accuracy_meters'] ?? null,
                    $validated['action_type']
                );

                if ($distanceMeters <= $effectiveRadiusMeters) {
                    if ($nearestMatchedPickupPoint === null || $distanceMeters < $nearestDistanceMeters) {
                        $nearestMatchedPickupPoint = $pickupPoint;
                        $nearestDistanceMeters = $distanceMeters;
                    }
                }
            }

            if (!$nearestMatchedPickupPoint) {
                return $this->errorResponse(
                    $request,
                    $bus->id,
                    'We could not detect a valid pickup point from your current location. You may use the manual fallback selection below.',
                    422,
                    [
                        'error_code' => 'pickup_point_detection_failed',
                        'manual_fallback_available' => true,
                    ]
                );
            }

            $resolvedPickupPoint = $nearestMatchedPickupPoint;
        }

        $waitingLifecycle = app(StudentWaitingStateLifecycleService::class);
        $transitionedToArrived = false;

        $activeExistingState = StudentWaitingState::query()
            ->where('student_id', $student->id)
            ->where('is_active', true)
            ->latest('requested_at')
            ->first();

        if ($activeExistingState) {
            if ((int) $activeExistingState->bus_id !== (int) $bus->id) {
                return $this->errorResponse(
                    $request,
                    $bus->id,
                    'You already have an active request for another bus. Finish or cancel it before using ride actions for this bus.',
                    409,
                    ['active_request_bus_id' => $activeExistingState->bus_id]
                );
            }

            if ($validated['action_type'] === 'wait_request') {
                return $this->errorResponse(
                    $request,
                    $bus->id,
                    'You already have an active Wait Request for this bus.',
                    409,
                    ['active_request_bus_id' => $activeExistingState->bus_id]
                );
            }

            if ($activeExistingState->action_type === 'im_here') {
                return $this->errorResponse(
                    $request,
                    $bus->id,
                    'You already marked that you are at the pickup point.',
                    409,
                    ['active_request_bus_id' => $activeExistingState->bus_id]
                );
            }

            if ((int) $activeExistingState->pickup_point_id !== (int) $resolvedPickupPoint->id) {
                return $this->errorResponse(
                    $request,
                    $bus->id,
                    'Your active request belongs to another pickup point. Cancel it before changing pickup points.',
                    409,
                    ['active_request_bus_id' => $activeExistingState->bus_id]
                );
            }

            $existingState = DB::transaction(function () use ($activeExistingState): StudentWaitingState {
                $lockedState = StudentWaitingState::query()
                    ->whereKey($activeExistingState->id)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->firstOrFail();

                $updateData = [
                    'action_type' => 'im_here',
                    'completed_at' => null,
                ];
                if (app(StudentWaitingStateLifecycleService::class)->isAvailable()) {
                    $updateData['expires_at'] = null;
                    $updateData['lifecycle_status'] = StudentWaitingStateLifecycleService::STATUS_ARRIVED;
                }

                $lockedState->update($updateData);

                return $lockedState->fresh();
            }, 3);
            $transitionedToArrived = true;
        }

        if (!$transitionedToArrived && !$waitingLifecycle->isAvailable()) {
            $existingState = StudentWaitingState::where('student_id', $student->id)->first();

            $waitingStateData = [
                'barangay_id' => $user->barangay_id,
                'bus_id' => $bus->id,
                'route_model_id' => $route->id,
                'pickup_point_id' => $resolvedPickupPoint->id,
                'action_type' => $validated['action_type'],
                'driver_response' => null,
                'requested_at' => now(),
                'driver_responded_at' => null,
                'completed_at' => null,
                'is_active' => true,
            ];

            if ($existingState) {
                $existingState->update($waitingStateData);
            } else {
                $existingState = StudentWaitingState::create([
                    ...$waitingStateData,
                    'student_id' => $student->id,
                ]);
            }
        } elseif (!$transitionedToArrived) {
            $existingState = DB::transaction(function () use (
            $student,
            $user,
            $bus,
            $route,
            $activeTrip,
            $resolvedPickupPoint,
            $validated
        ): StudentWaitingState {
            Student::query()->whereKey($student->id)->lockForUpdate()->firstOrFail();

            $activeStates = StudentWaitingState::query()
                ->where('student_id', $student->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->get();

            if ($activeStates->isNotEmpty()) {
                abort(409, 'You already have an active ride request.');
            }

            return StudentWaitingState::create([
                'barangay_id' => $user->barangay_id,
                'student_id' => $student->id,
                'bus_id' => $bus->id,
                'route_model_id' => $route->id,
                'pickup_point_id' => $resolvedPickupPoint->id,
                'trip_id' => $activeTrip->id,
                'driver_id' => $activeTrip->driver_id,
                'action_type' => $validated['action_type'],
                'driver_response' => null,
                'lifecycle_status' => StudentWaitingStateLifecycleService::STATUS_PENDING,
                'requested_at' => now(),
                'driver_responded_at' => null,
                'expires_at' => null,
                'completed_at' => null,
                'is_active' => true,
            ]);
            }, 3);
        }

        AuditLog::create([
            'barangay_id' => $user->barangay_id,
            'student_id' => $student->id,
            'bus_id' => $bus->id,
            'route_model_id' => $route->id,
            'pickup_point_id' => $resolvedPickupPoint->id,
            'action_type' => $validated['action_type'],
            'description' => $validated['action_type'] === 'wait_request'
                ? 'Student ' . $student->full_name . ' asked the driver to wait at '
                    . $resolvedPickupPoint->pickup_point_name . ' for ' . $bus->bus_name . '.'
                : 'Student ' . $student->full_name . ' marked I\'m here at '
                    . $resolvedPickupPoint->pickup_point_name . ' for ' . $bus->bus_name . '.',
            'logged_at' => now(),
        ]);

        // Trigger 1: Notify assigned driver via durable notification memory.
        $driver = $bus->driver;
        if ($driver && $driver->user_id) {
            $notificationTitle = $validated['action_type'] === 'wait_request'
                ? 'New Wait Request'
                : 'Student at Pickup Point';

            $notificationBody = $validated['action_type'] === 'wait_request'
                ? "{$student->full_name} is requesting to wait at {$resolvedPickupPoint->pickup_point_name}."
                : "{$student->full_name} has arrived at {$resolvedPickupPoint->pickup_point_name}.";

            try {
                app(NotificationEventService::class)->sendOnce(
                    barangayId: (int) $user->barangay_id,
                    userId: (int) $driver->user_id,
                    type: NotificationEventService::TYPE_STUDENT_WAITING_STATE,
                    title: $notificationTitle,
                    body: $notificationBody,
                    data: [
                        'type' => NotificationEventService::TYPE_STUDENT_WAITING_STATE,
                        'state_id' => (string) $existingState->id,
                        'action_type' => $validated['action_type'],
                        'submitted_at' => $existingState->requested_at?->toIso8601String() ?? now()->toIso8601String(),
                        'click_action' => '/driver/dashboard',
                    ],
                    pickupPointId: $resolvedPickupPoint->id,
                    studentId: $student->id,
                );
            } catch (\Exception $e) {
                Log::error("[FCM Trigger] Failed to notify driver: " . $e->getMessage(), [
                    'waiting_state_id' => $existingState->id,
                    'driver_id' => $driver->id,
                    'user_id' => $driver->user_id,
                ]);
            }
        }

        $successMessage = $validated['action_type'] === 'wait_request'
            ? 'Wait request submitted successfully.'
            : 'Your "I’m here at a pickup point" status was submitted successfully.';

        if ($request->expectsJson()) {
            $existingState->loadMissing(['bus', 'pickupPoint']);

            return response()->json([
                'success' => true,
                'message' => $successMessage,
                'detection_mode' => $detectionMode,
                'detected_pickup_point' => [
                    'id' => $resolvedPickupPoint->id,
                    'name' => $resolvedPickupPoint->pickup_point_name,
                ],
                'active_waiting_state' => [
                    'id' => $existingState->id,
                    'bus_id' => $existingState->bus_id,
                    'action_type' => $existingState->action_type,
                    'action_label' => $existingState->action_type === 'wait_request'
                        ? 'Wait Request'
                        : 'I’m at the Pick-up Point',
                    'bus_name' => $existingState->bus?->bus_name ?? '—',
                    'pickup_point_id' => $existingState->pickup_point_id,
                    'pickup_point_name' => $existingState->pickupPoint?->pickup_point_name ?? '—',
                    'pickup_point_latitude' => $existingState->pickupPoint?->latitude,
                    'pickup_point_longitude' => $existingState->pickupPoint?->longitude,
                    'driver_response' => $existingState->driver_response,
                    'driver_response_label' => match ($existingState->driver_response) {
                        'wait_5_minutes' => 'Wait 5 minutes',
                        'wait_10_minutes' => 'Wait 10 minutes',
                        'cannot_wait' => 'Cannot wait',
                        default => 'No response yet',
                    },
                    ...app(StudentWaitingStateLifecycleService::class)->payload($existingState),
                ],
            ]);
        }

        return redirect()
            ->route('student.dashboard', ['bus_id' => $bus->id])
            ->with('success', $successMessage);
    }

    public function clear(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();

        if ($user->role !== 'student') {
            abort(403, 'Unauthorized action.');
        }

        $student = Student::where('user_id', $user->id)->firstOrFail();

        $waitingState = StudentWaitingState::where('student_id', $student->id)
            ->where('is_active', true)
            ->latest('requested_at')
            ->first();
        $busId = $waitingState?->bus_id;

        if ($waitingState) {
            app(StudentWaitingStateLifecycleService::class)->close(
                $waitingState,
                StudentWaitingStateLifecycleService::STATUS_CANCELLED
            );

            AuditLog::create([
                'barangay_id' => $waitingState->barangay_id,
                'student_id' => $student->id,
                'bus_id' => $waitingState->bus_id,
                'route_model_id' => $waitingState->route_model_id,
                'pickup_point_id' => $waitingState->pickup_point_id,
                'action_type' => 'waiting_state_cleared',
                'description' => 'Student ' . $student->full_name
                    . ' cleared the active waiting state for '
                    . ($waitingState->bus?->bus_name ?: 'the assigned bus') . '.',
                'logged_at' => now(),
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Your active waiting state was cleared successfully.',
                'cleared_bus_id' => $busId,
            ]);
        }

        if ($busId) {
            return redirect()
                ->route('student.dashboard', ['bus_id' => $busId])
                ->with('success', 'Your active waiting state was cleared successfully.');
        }

        return redirect()
            ->route('student.dashboard')
            ->with('success', 'Your active waiting state was cleared successfully.');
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

    private function effectivePickupRadiusMeters(
        float $baseRadiusMeters,
        mixed $accuracyMeters = null,
        string $actionType = 'im_here'
    ): float {
        $actionRadiusMeters = $baseRadiusMeters;

        if ($actionType === 'wait_request') {
            $actionRadiusMeters = min(
                max(
                    $baseRadiusMeters * self::WAIT_REQUEST_RADIUS_MULTIPLIER,
                    self::WAIT_REQUEST_MIN_RADIUS_METERS
                ),
                self::WAIT_REQUEST_MAX_RADIUS_METERS
            );
        }

        if (!is_numeric($accuracyMeters)) {
            return $actionRadiusMeters;
        }

        $accuracyBufferMeters = min(max((float) $accuracyMeters, 0), 75);

        return $actionRadiusMeters + $accuracyBufferMeters;
    }

    private function errorResponse(
        Request $request,
        ?int $busId,
        string $message,
        int $status = 422,
        array $extra = []
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            return response()->json(array_merge([
                'success' => false,
                'message' => $message,
            ], $extra), $status);
        }

        if ($busId) {
            return redirect()
                ->route('student.dashboard', ['bus_id' => $busId])
                ->with('error', $message);
        }

        return redirect()
            ->route('student.dashboard')
            ->with('error', $message);
    }
}
