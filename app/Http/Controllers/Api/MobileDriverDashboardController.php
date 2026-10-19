<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\BoardingLog;
use App\Models\Driver;
use App\Models\PickupPoint;
use App\Models\Schedule;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MobileDriverDashboardController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'driver') {
            abort(403, 'Only driver accounts can access this mobile endpoint.');
        }

        $driver = Driver::with(['bus.route'])
            ->where('user_id', $user->id)
            ->first();

        if (!$driver) {
            return response()->json([
                'message' => 'No driver profile was found for this account.',
                'driver' => null,
                'dashboard' => [
                    'can_operate' => false,
                    'current_status' => 'No Driver Profile',
                    'status_message' => 'No driver profile was found for this account.',
                ],
            ], 404);
        }

        $activeTrip = Trip::with(['bus', 'route'])
            ->where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->latest('id')
            ->first();

        $recentTrips = Trip::with(['bus', 'route'])
            ->where('driver_id', $driver->id)
            ->latest('id')
            ->take(10)
            ->get();

        $activeWaitingStates = $this->buildActiveWaitingStates($user->barangay_id, $driver, $activeTrip);
        $waitingCountsByPickupPoint = $this->buildWaitingCountsByPickupPoint($user->barangay_id, $driver, $activeTrip);

        $activeTripBoardingCount = $activeTrip
            ? BoardingLog::where('trip_id', $activeTrip->id)->count()
            : 0;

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

        $operationalRouteId = $activeTrip?->route_model_id ?? $driver->bus?->route_id;
        $visibleSchedules = $operationalRouteId
            ? Schedule::with('route')
                ->where('barangay_id', $user->barangay_id)
                ->where('route_model_id', $operationalRouteId)
                ->orderBy('departure_time')
                ->get()
            : collect();

        $tripDirectionSuggestion = $this->resolveTripDirectionSuggestion($driver, $user->barangay_id);
        $activeTripDirectionCorrectionAllowed = $activeTrip
            ? $activeTripBoardingCount === 0 && !$this->hasWaitingActionsAfterTripStart($activeTrip)
            : false;

        return response()->json([
            'driver' => $this->driverPayload($driver),
            'dashboard' => [
                'can_operate' => $this->canOperateDashboard($driver, $activeTrip),
                'current_status' => $this->currentStatus($driver, $activeTrip),
                'status_message' => $this->statusMessage($driver, $activeTrip),
            ],
            'assigned_bus' => $this->busPayload($activeTrip?->bus ?? $driver->bus),
            'active_trip' => $this->tripPayload($activeTrip),
            'active_trip_boarding_count' => $activeTripBoardingCount,
            'active_trip_direction_correction' => [
                'allowed' => (bool) $activeTripDirectionCorrectionAllowed,
                'message' => $activeTrip
                    ? ($activeTripDirectionCorrectionAllowed
                        ? null
                        : 'Direction cannot be changed because trip activity has already started. End the trip and start a new one with the correct direction.')
                    : null,
            ],
            'trip_direction_suggestion' => $tripDirectionSuggestion,
            'recent_trips' => $recentTrips->map(fn (Trip $trip): array => $this->tripPayload($trip))->values()->all(),
            'active_waiting_states' => $activeWaitingStates->map(fn (StudentWaitingState $state): array => $this->waitingStatePayload($state))->values()->all(),
            'waiting_counts' => $waitingCountsByPickupPoint->map(function ($count, $pickupPointName): array {
                return [
                    'pickup_point_name' => $pickupPointName,
                    'count' => $count,
                ];
            })->values()->all(),
            'pickup_points' => $this->buildPickupPointsForMap($driver, $user->barangay_id, $activeTrip),
            'recent_boarding_logs' => $recentBoardingLogs->map(fn (BoardingLog $boardingLog): array => $this->boardingLogPayload($boardingLog))->values()->all(),
            'visible_schedules' => $visibleSchedules->map(fn (Schedule $schedule): array => $this->schedulePayload($schedule))->values()->all(),
            'announcements' => $announcements->map(fn (Announcement $announcement): array => $this->announcementPayload($announcement))->values()->all(),
        ]);
    }

    private function driverPayload(Driver $driver): array
    {
        return [
            'id' => $driver->id,
            'user_id' => $driver->user_id,
            'full_name' => $driver->full_name,
            'email' => $driver->email,
            'contact_number' => $driver->contact_number,
            'license_number' => $driver->license_number,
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
            'capacity' => $bus->capacity,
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
            'bus_name' => $trip->bus?->bus_name,
            'route_name' => $trip->route?->route_name,
            'departed_for_barangay_route' => $this->hasDepartedForBarangayRoute($trip),
            'departed_for_school' => $this->hasDepartedForSchool($trip),
        ];
    }

    private function hasDepartedForSchool(Trip $trip): bool
    {
        return $trip->trip_direction === 'outbound'
            && AuditLog::where('trip_id', $trip->id)
                ->where('action_type', 'trip_departed_for_school')
                ->exists();
    }

    private function hasDepartedForBarangayRoute(Trip $trip): bool
    {
        return $trip->trip_direction === 'return'
            && AuditLog::where('trip_id', $trip->id)
                ->where('action_type', 'trip_departed_barangay_route')
                ->exists();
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
                'latitude' => $waitingState->pickupPoint->latitude,
                'longitude' => $waitingState->pickupPoint->longitude,
            ] : null,
            'requested_at' => optional($waitingState->requested_at)?->toIso8601String(),
            'driver_response' => $waitingState->driver_response,
            'is_active' => (bool) $waitingState->is_active,
            'bus_id' => $waitingState->bus_id,
        ];
    }

    private function boardingLogPayload(BoardingLog $boardingLog): array
    {
        return [
            'id' => $boardingLog->id,
            'trip_id' => $boardingLog->trip_id,
            'boarding_status' => $boardingLog->boarding_status,
            'scan_source' => $boardingLog->scan_source,
            'boarded_at' => optional($boardingLog->boarded_at)?->toIso8601String(),
            'boarded_at_label' => optional($boardingLog->boarded_at)?->format('M d, Y h:i A'),
            'student' => $boardingLog->student ? [
                'id' => $boardingLog->student->id,
                'full_name' => $boardingLog->student->full_name,
                'student_id_number' => $boardingLog->student->student_id_number,
            ] : null,
            'bus_name' => $boardingLog->bus?->bus_name,
            'pickup_point_name' => $boardingLog->pickupPoint?->pickup_point_name,
        ];
    }

    private function schedulePayload(Schedule $schedule): array
    {
        return [
            'id' => $schedule->id,
            'schedule_name' => $schedule->schedule_name,
            'trip_direction' => $schedule->trip_direction,
            'departure_time' => Carbon::parse($schedule->departure_time)->format('H:i:s'),
            'departure_time_label' => Carbon::parse($schedule->departure_time)->format('h:i A'),
            'arrival_time' => Carbon::parse($schedule->arrival_time)->format('H:i:s'),
            'arrival_time_label' => Carbon::parse($schedule->arrival_time)->format('h:i A'),
            'days' => $this->activeDays($schedule),
            'route' => $schedule->route ? [
                'id' => $schedule->route->id,
                'route_name' => $schedule->route->route_name,
            ] : null,
        ];
    }

    private function announcementPayload(Announcement $announcement): array
    {
        return [
            'id' => $announcement->id,
            'title' => $announcement->title,
            'message' => $announcement->message,
            'published_at' => optional($announcement->published_at)?->toIso8601String(),
            'published_date_label' => optional($announcement->published_at)?->format('M d'),
        ];
    }

    private function statusMessage(Driver $driver, ?Trip $activeTrip): ?string
    {
        if (!$driver->is_active) {
            return $activeTrip
                ? 'Your account is inactive. You can continue current-trip tools and end this trip. Access will be blocked after the trip ends.'
                : 'Driver account is inactive.';
        }

        if (!$driver->bus) {
            return $activeTrip
                ? 'No bus is currently assigned to your driver account. Current-trip tools remain available until you end this trip.'
                : 'No assigned bus is available for this driver.';
        }

        if (!$driver->bus->route) {
            return $activeTrip
                ? 'Assigned bus has no route now. Current-trip tools remain available until you end this trip.'
                : 'Assigned bus has no route yet.';
        }

        if ($driver->bus->status !== 'available') {
            $message = match ($driver->bus->status) {
                'maintenance' => "{$driver->bus->bus_name} is under maintenance.",
                'not_available' => "{$driver->bus->bus_name} is not available right now.",
                default => "{$driver->bus->bus_name} is not available right now.",
            };

            return $activeTrip
                ? "{$message} Finish and end the current trip when safe. A new trip cannot be started until this bus is available again."
                : "{$message} Start Trip is disabled until this bus is available again.";
        }

        return $activeTrip ? 'Active trip is running.' : 'No active trip is running.';
    }

    private function currentStatus(Driver $driver, ?Trip $activeTrip): string
    {
        if ($activeTrip) {
            return 'Trip Active';
        }

        if (!$driver->bus) {
            return 'No Active Trip';
        }

        return $driver->bus->status === 'available'
            ? 'No Active Trip'
            : 'Bus Unavailable';
    }

    private function canOperateDashboard(Driver $driver, ?Trip $activeTrip): bool
    {
        if ($activeTrip) {
            return true;
        }

        if (!$driver->is_active || !$driver->bus || !$driver->bus->route) {
            return false;
        }

        return $driver->bus->status === 'available';
    }

    private function resolveTripDirectionSuggestion(?Driver $driver, int $barangayId): array
    {
        if (!$driver?->bus?->route_id) {
            return [
                'direction' => null,
                'label' => null,
                'highlight' => null,
                'message' => 'No matching schedule found today. Please choose manually.',
            ];
        }

        $lastTrip = Trip::query()
            ->where('barangay_id', $barangayId)
            ->where('driver_id', $driver->id)
            ->where('bus_id', $driver->bus_id)
            ->whereIn('trip_direction', ['outbound', 'return'])
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->first();

        if ($lastTrip) {
            $direction = $lastTrip->trip_direction === 'outbound' ? 'return' : 'outbound';
            $label = $direction === 'outbound'
                ? 'Morning Pickup / Barangay to School'
                : 'Afternoon Return / School to Barangay';

            return [
                'direction' => $direction,
                'label' => $label,
                'message' => 'Suggested based on your most recently started Trip. Please confirm before starting.',
                'highlight' => $label,
            ];
        }

        $now = Carbon::now();
        $todayColumn = strtolower($now->englishDayOfWeek);

        $todaySchedules = Schedule::where('barangay_id', $barangayId)
            ->where('route_model_id', $driver->bus->route_id)
            ->where($todayColumn, true)
            ->whereIn('trip_direction', ['outbound', 'return'])
            ->get();

        if ($todaySchedules->isEmpty()) {
            return [
                'direction' => null,
                'label' => null,
                'highlight' => null,
                'message' => 'No matching schedule found today. Please choose manually.',
            ];
        }

        $candidate = $todaySchedules
            ->map(function (Schedule $schedule) use ($now): array {
                $departureAt = $now->copy()->setTimeFromTimeString($schedule->departure_time);

                return [
                    'schedule' => $schedule,
                    'departure_at' => $departureAt,
                    'is_upcoming' => $departureAt->greaterThanOrEqualTo($now),
                    'distance_seconds' => abs($departureAt->diffInSeconds($now, false)),
                ];
            })
            ->sortBy([
                ['is_upcoming', 'desc'],
                ['distance_seconds', 'asc'],
            ])
            ->first();

        $schedule = $candidate['schedule'];
        $label = match ($schedule->trip_direction) {
            'outbound' => 'Morning Pickup / Barangay to School',
            'return' => 'Afternoon Return / School to Barangay',
            default => 'Not specified',
        };

        return [
            'direction' => $schedule->trip_direction,
            'label' => $label,
            'message' => 'Please confirm before starting.',
            'highlight' => $label . ' - ' . $candidate['departure_at']->format('h:i A'),
        ];
    }

    private function buildActiveWaitingStates(int $barangayId, ?Driver $driver = null, ?Trip $activeTrip = null)
    {
        $query = StudentWaitingState::with(['student', 'bus', 'pickupPoint'])
            ->where('barangay_id', $barangayId)
            ->where('is_active', true)
            ->whereIn('action_type', ['wait_request', 'im_here']);

        if ($activeTrip) {
            $query->where('bus_id', $activeTrip->bus_id);
            $query->where('route_model_id', $activeTrip->route_model_id);
        } elseif ($driver?->bus_id) {
            $query->where('bus_id', $driver->bus_id);
        }

        return $query->latest('requested_at')->get();
    }

    private function buildWaitingCountsByPickupPoint(int $barangayId, ?Driver $driver = null, ?Trip $activeTrip = null)
    {
        $query = StudentWaitingState::with('pickupPoint')
            ->where('barangay_id', $barangayId)
            ->where('is_active', true)
            ->whereIn('action_type', ['wait_request', 'im_here']);

        if ($activeTrip) {
            $query->where('bus_id', $activeTrip->bus_id);
            $query->where('route_model_id', $activeTrip->route_model_id);
        } elseif ($driver?->bus_id) {
            $query->where('bus_id', $driver->bus_id);
        }

        return $query->get()
            ->groupBy(function ($state): string {
                return $state->pickupPoint?->pickup_point_name ?? 'Unknown Pickup Point';
            })
            ->map(function ($group): int {
                return $group->count();
            });
    }

    private function hasWaitingActionsAfterTripStart(Trip $trip): bool
    {
        return StudentWaitingState::where('barangay_id', $trip->barangay_id)
            ->where('bus_id', $trip->bus_id)
            ->where('route_model_id', $trip->route_model_id)
            ->whereIn('action_type', ['wait_request', 'im_here'])
            ->where('requested_at', '>=', $trip->started_at)
            ->exists();
    }

    private function buildPickupPointsForMap(Driver $driver, int $barangayId, ?Trip $activeTrip = null): array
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
                'latitude' => $pickupPoint->latitude,
                'longitude' => $pickupPoint->longitude,
                'radius_meters' => $pickupPoint->radius_meters,
                'stop_order' => $pickupPoint->stop_order,
                'distance_from_previous_meters' => $pickupPoint->distance_from_previous_meters,
                'duration_from_previous_seconds' => $pickupPoint->duration_from_previous_seconds,
                'total_active_count' => $states->count(),
                'wait_request_count' => $states->where('action_type', 'wait_request')->count(),
                'im_here_count' => $states->where('action_type', 'im_here')->count(),
            ];
        })->values()->toArray();
    }

    private function activeDays(Schedule $schedule): array
    {
        return collect([
            'monday' => 'Mon',
            'tuesday' => 'Tue',
            'wednesday' => 'Wed',
            'thursday' => 'Thu',
            'friday' => 'Fri',
            'saturday' => 'Sat',
            'sunday' => 'Sun',
        ])->filter(fn (string $label, string $column): bool => (bool) $schedule->{$column})
            ->values()
            ->all();
    }
}
