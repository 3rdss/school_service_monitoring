<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BoardingLog;
use App\Models\Driver;
use App\Models\PickupPoint;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Services\StudentWaitingStateLifecycleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileDriverWaitingStateSnapshotController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'driver') {
            return response()->json([
                'message' => 'Only driver accounts can access this mobile endpoint.',
            ], 403);
        }

        $driver = Driver::with(['bus.route'])
            ->where('user_id', $user->id)
            ->first();

        if (!$driver) {
            return response()->json([
                'message' => 'No driver profile was found for this account.',
                'driver' => null,
                'assigned_bus' => null,
                'snapshot' => $this->emptySnapshot(false, 'No driver profile was found for this account.'),
            ], 404);
        }

        $activeTrip = Trip::with(['bus', 'route'])
            ->where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->latest('id')
            ->first();

        if (!$driver->bus && !$activeTrip) {
            return response()->json([
                'message' => 'No assigned bus is available for this driver.',
                'driver' => $this->driverPayload($driver),
                'assigned_bus' => null,
                'snapshot' => $this->emptySnapshot(false, 'No assigned bus is available for this driver.'),
            ]);
        }

        app(StudentWaitingStateLifecycleService::class)->reconcileDueForDriver($driver->id, $activeTrip?->id);
        $activeWaitingStates = $this->buildActiveWaitingStates($user->barangay_id, $driver, $activeTrip);
        $waitingCountsByPickupPoint = $this->buildWaitingCountsByPickupPoint($user->barangay_id, $driver, $activeTrip);

        $activeTripBoardingCount = $activeTrip
            ? BoardingLog::where('trip_id', $activeTrip->id)->count()
            : 0;

        return response()->json([
            'driver' => $this->driverPayload($driver),
            'assigned_bus' => $this->busPayload($activeTrip?->bus ?? $driver->bus),
            'active_trip' => $this->tripPayload($activeTrip),
            'snapshot' => [
                'can_view_requests' => true,
                'status_message' => 'Waiting-state snapshot is available.',
                'active_trip_boarding_count' => $activeTripBoardingCount,
                'total_active_count' => $activeWaitingStates->count(),
                'wait_request_count' => $activeWaitingStates->where('action_type', 'wait_request')->count(),
                'im_here_count' => $activeWaitingStates->where('action_type', 'im_here')->count(),
                'waiting_counts' => $waitingCountsByPickupPoint->map(function ($count, $pickupPointName): array {
                    return [
                        'pickup_point_name' => $pickupPointName,
                        'count' => $count,
                    ];
                })->values()->all(),
                'pickup_points' => $this->buildPickupPointSummaries($driver, $user->barangay_id, $activeTrip),
                'active_waiting_states' => $activeWaitingStates
                    ->map(fn (StudentWaitingState $waitingState): array => $this->waitingStatePayload($waitingState))
                    ->values()
                    ->all(),
            ],
        ]);
    }

    private function emptySnapshot(bool $canViewRequests, string $message): array
    {
        return [
            'can_view_requests' => $canViewRequests,
            'status_message' => $message,
            'active_trip_boarding_count' => 0,
            'total_active_count' => 0,
            'wait_request_count' => 0,
            'im_here_count' => 0,
            'waiting_counts' => [],
            'pickup_points' => [],
            'active_waiting_states' => [],
        ];
    }

    private function driverPayload(Driver $driver): array
    {
        return [
            'id' => $driver->id,
            'user_id' => $driver->user_id,
            'full_name' => $driver->full_name,
            'barangay_id' => $driver->barangay_id,
            'bus_id' => $driver->bus_id,
            'is_active' => (bool) $driver->is_active,
        ];
    }

    private function busPayload($bus): ?array
    {
        if (!$bus) {
            return null;
        }

        return [
            'id' => $bus->id,
            'bus_name' => $bus->bus_name,
            'plate_number' => $bus->plate_number,
            'status' => $bus->status,
            'route' => $bus->route ? [
                'id' => $bus->route->id,
                'route_name' => $bus->route->route_name,
                'start_latitude' => $bus->route->start_latitude,
                'start_longitude' => $bus->route->start_longitude,
                'end_latitude' => $bus->route->end_latitude,
                'end_longitude' => $bus->route->end_longitude,
                'route_polyline' => $bus->route->route_polyline,
                'route_path_status' => method_exists($bus->route, 'routePathStatus') ? $bus->route->routePathStatus() : null,
                'has_complete_coordinates' => method_exists($bus->route, 'hasCompleteCoordinates') ? $bus->route->hasCompleteCoordinates() : null,
                'has_saved_route_polyline' => method_exists($bus->route, 'hasSavedRoutePolyline') ? $bus->route->hasSavedRoutePolyline() : null,
            ] : null,
        ];
    }

    private function tripPayload(?Trip $trip): ?array
    {
        if (!$trip) {
            return null;
        }

        return [
            'id' => $trip->id,
            'barangay_id' => $trip->barangay_id,
            'driver_id' => $trip->driver_id,
            'bus_id' => $trip->bus_id,
            'route_model_id' => $trip->route_model_id,
            'trip_status' => $trip->trip_status,
            'trip_direction' => $trip->trip_direction,
            'started_at' => optional($trip->started_at)?->toIso8601String(),
            'last_location_at' => optional($trip->last_location_at)?->toIso8601String(),
            'ended_at' => optional($trip->ended_at)?->toIso8601String(),
        ];
    }

    private function waitingStatePayload(StudentWaitingState $waitingState): array
    {
        return [
            'id' => $waitingState->id,
            'student' => $waitingState->student ? [
                'id' => $waitingState->student->id,
                'full_name' => $waitingState->student->full_name,
                'student_id_number' => $waitingState->student->student_id_number,
            ] : null,
            'action_type' => $waitingState->action_type,
            'action_label' => $waitingState->action_type === 'wait_request'
                ? 'Wait Request'
                : "I'm at the Pick-up Point",
            'pickup_point' => $waitingState->pickupPoint ? [
                'id' => $waitingState->pickupPoint->id,
                'pickup_point_name' => $waitingState->pickupPoint->pickup_point_name,
                'latitude' => $waitingState->pickupPoint->latitude !== null ? (float) $waitingState->pickupPoint->latitude : null,
                'longitude' => $waitingState->pickupPoint->longitude !== null ? (float) $waitingState->pickupPoint->longitude : null,
            ] : null,
            'requested_at' => optional($waitingState->requested_at)?->toIso8601String(),
            'driver_response' => $waitingState->driver_response,
            'is_active' => (bool) $waitingState->is_active,
            'bus_id' => $waitingState->bus_id,
            ...app(StudentWaitingStateLifecycleService::class)->payload($waitingState),
            'unread_message_count' => (int) ($waitingState->unread_message_count ?? 0),
        ];
    }

    private function buildActiveWaitingStates(int $barangayId, Driver $driver, ?Trip $activeTrip)
    {
        $query = StudentWaitingState::with(['student', 'bus', 'pickupPoint'])
            ->where('barangay_id', $barangayId)
            ->where('is_active', true)
            ->whereIn('action_type', ['wait_request', 'im_here']);

        $query->withCount(['messages as unread_message_count' => fn ($messages) => $messages->where('sender_user_id', '!=', $driver->user_id)->whereNull('read_at')]);

        if ($activeTrip) {
            $query->where('bus_id', $activeTrip->bus_id);
            $query->where('route_model_id', $activeTrip->route_model_id);
        } else {
            $query->where('bus_id', $driver->bus_id);
        }

        return $query->latest('requested_at')->get();
    }

    private function buildWaitingCountsByPickupPoint(int $barangayId, Driver $driver, ?Trip $activeTrip)
    {
        $query = StudentWaitingState::with('pickupPoint')
            ->where('barangay_id', $barangayId)
            ->where('is_active', true)
            ->whereIn('action_type', ['wait_request', 'im_here']);

        if ($activeTrip) {
            $query->where('bus_id', $activeTrip->bus_id);
            $query->where('route_model_id', $activeTrip->route_model_id);
        } else {
            $query->where('bus_id', $driver->bus_id);
        }

        return $query->get()
            ->groupBy(function (StudentWaitingState $state): string {
                return $state->pickupPoint?->pickup_point_name ?? 'Unknown Pickup Point';
            })
            ->map(function ($group): int {
                return $group->count();
            });
    }

    private function buildPickupPointSummaries(Driver $driver, int $barangayId, ?Trip $activeTrip = null): array
    {
        $routeModelId = $activeTrip?->route_model_id ?? $driver->bus?->route_id;
        $busId = $activeTrip?->bus_id ?? $driver->bus_id;

        if (!$routeModelId || !$busId) {
            return [];
        }

        $pickupPoints = PickupPoint::where('barangay_id', $barangayId)
            ->where('route_model_id', $routeModelId)
            ->orderBy('stop_order')
            ->orderBy('pickup_point_name')
            ->get();

        $activeStatesByPickupPointId = StudentWaitingState::with('pickupPoint')
            ->where('barangay_id', $barangayId)
            ->where('is_active', true)
            ->where('bus_id', $busId)
            ->whereIn('action_type', ['wait_request', 'im_here'])
            ->whereIn('pickup_point_id', $pickupPoints->pluck('id'))
            ->get()
            ->groupBy('pickup_point_id');

        return $pickupPoints->map(function (PickupPoint $pickupPoint) use ($activeStatesByPickupPointId): array {
            $states = $activeStatesByPickupPointId->get($pickupPoint->id, collect());

            return [
                'id' => $pickupPoint->id,
                'name' => $pickupPoint->pickup_point_name,
                'latitude' => $pickupPoint->latitude !== null ? (float) $pickupPoint->latitude : null,
                'longitude' => $pickupPoint->longitude !== null ? (float) $pickupPoint->longitude : null,
                'radius_meters' => $pickupPoint->radius_meters,
                'stop_order' => $pickupPoint->stop_order,
                'distance_from_previous_meters' => $pickupPoint->distance_from_previous_meters,
                'duration_from_previous_seconds' => $pickupPoint->duration_from_previous_seconds,
                'total_active_count' => $states->count(),
                'wait_request_count' => $states->where('action_type', 'wait_request')->count(),
                'im_here_count' => $states->where('action_type', 'im_here')->count(),
            ];
        })->values()->all();
    }
}
