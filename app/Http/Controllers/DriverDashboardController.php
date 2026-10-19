<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\BoardingLog;
use App\Models\Driver;
use App\Models\PickupPoint;
use App\Models\Schedule;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Services\StudentWaitingStateLifecycleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DriverDashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $driver = Driver::with(['bus.route'])
            ->where('user_id', $user->id)
            ->first();

        $activeTrip = null;
        $recentTrips = collect();
        $activeWaitingStates = collect();
        $waitingCountsByPickupPoint = collect();
        $recentBoardingLogs = collect();
        $announcements = collect();
        $visibleSchedules = collect();
        $pickupPointsForMap = [];
        $activeTripBoardingCount = 0;
        $routeStartLat = null;
        $routeStartLng = null;
        $routeEndLat = null;
        $routeEndLng = null;
        $activeTripDirectionCorrectionAllowed = false;
        $activeTripDirectionCorrectionMessage = null;
        $activeTripDepartedForBarangay = false;
        $activeTripDepartedForSchool = false;
        $suggestedTripDirection = null;
        $suggestedTripDirectionLabel = null;
        $suggestedTripDirectionHighlight = null;
        $tripDirectionSuggestionMessage = 'No matching schedule found today. Please choose manually.';
        $driverAccountInactiveWithActiveTrip = false;

        if ($driver) {
            $activeTrip = Trip::with(['bus', 'route'])
                ->where('driver_id', $driver->id)
                ->where('trip_status', 'active')
                ->whereNull('ended_at')
                ->latest('id')
                ->first();

            $operationalRoute = $activeTrip?->route ?? $driver->bus?->route;

            if ($operationalRoute) {
                $routeStartLat = $operationalRoute->start_latitude;
                $routeStartLng = $operationalRoute->start_longitude;
                $routeEndLat = $operationalRoute->end_latitude;
                $routeEndLng = $operationalRoute->end_longitude;
            }

            if ($activeTrip) {
                $activeTripBoardingCount = BoardingLog::where('trip_id', $activeTrip->id)->count();
                $activeTripDirectionCorrectionAllowed = $activeTripBoardingCount === 0
                    && !$this->hasWaitingActionsAfterTripStart($activeTrip);
                $activeTripDirectionCorrectionMessage = $activeTripDirectionCorrectionAllowed
                    ? null
                    : 'Direction cannot be changed because trip activity has already started. End the trip and start a new one with the correct direction.';
                $activeTripDepartedForBarangay = $activeTrip->trip_direction === 'return'
                    && AuditLog::where('trip_id', $activeTrip->id)
                        ->where('action_type', 'trip_departed_barangay_route')
                        ->exists();
                $activeTripDepartedForSchool = $activeTrip->trip_direction === 'outbound'
                    && AuditLog::where('trip_id', $activeTrip->id)
                        ->where('action_type', 'trip_departed_for_school')
                        ->exists();
            }

            $recentTrips = Trip::with(['bus', 'route'])
                ->where('driver_id', $driver->id)
                ->latest('id')
                ->take(10)
                ->get();

            app(StudentWaitingStateLifecycleService::class)->reconcileDueForDriver($driver->id, $activeTrip?->id);
            $activeWaitingStates = $this->buildActiveWaitingStates($user->barangay_id, $driver, $activeTrip);

            $waitingCountsByPickupPoint = $this->buildWaitingCountsByPickupPoint($user->barangay_id, $driver, $activeTrip);

            $recentBoardingLogs = BoardingLog::with(['student', 'bus', 'pickupPoint'])
                ->where('barangay_id', $user->barangay_id)
                ->where('driver_id', $driver->id)
                ->whereHas('trip', function ($query) use ($driver, $user): void {
                    $query->where('driver_id', $driver->id)
                        ->where('barangay_id', $user->barangay_id);
                })
                ->latest('boarded_at')
                ->take(10)
                ->get();

            $announcements = Announcement::where('barangay_id', $user->barangay_id)
                ->where('is_active', true)
                ->latest('published_at')
                ->latest('id')
                ->get();

            $operationalRouteId = $activeTrip?->route_model_id ?? $driver->bus?->route_id;

            if ($operationalRouteId) {
                $visibleSchedules = Schedule::with('route')
                    ->where('barangay_id', $user->barangay_id)
                    ->where('route_model_id', $operationalRouteId)
                    ->orderBy('departure_time')
                    ->get();
            }

            $tripDirectionSuggestion = $this->resolveTripDirectionSuggestion($driver, $user->barangay_id);
            $suggestedTripDirection = $tripDirectionSuggestion['direction'];
            $suggestedTripDirectionLabel = $tripDirectionSuggestion['label'];
            $suggestedTripDirectionHighlight = $tripDirectionSuggestion['highlight'] ?? null;
            $tripDirectionSuggestionMessage = $tripDirectionSuggestion['message'];

            $pickupPointsForMap = $this->buildPickupPointsForMap($driver, $user->barangay_id, $activeTrip);
        }

        $driverAccountInactiveWithActiveTrip = $driver
            && !$user->is_active
            && $activeTrip;

        return view('driver.dashboard', compact(
            'driver',
            'activeTrip',
            'recentTrips',
            'activeWaitingStates',
            'waitingCountsByPickupPoint',
            'recentBoardingLogs',
            'announcements',
            'visibleSchedules',
            'pickupPointsForMap',
            'routeStartLat',
            'routeStartLng',
            'routeEndLat',
            'routeEndLng',
            'activeTripBoardingCount',
            'activeTripDirectionCorrectionAllowed',
            'activeTripDirectionCorrectionMessage',
            'activeTripDepartedForBarangay',
            'activeTripDepartedForSchool',
            'suggestedTripDirection',
            'suggestedTripDirectionLabel',
            'suggestedTripDirectionHighlight',
            'tripDirectionSuggestionMessage',
            'driverAccountInactiveWithActiveTrip'
        ));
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
            ->map(function (Schedule $schedule) use ($now) {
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
            'highlight' => $label . ' · ' . $candidate['departure_at']->format('h:i A'),
        ];
    }

    public function pickupPointSummaries(): JsonResponse
    {
        $user = Auth::user();

        $driver = Driver::with(['bus.route'])
            ->where('user_id', $user->id)
            ->first();

        if (!$driver) {
            return response()->json([
                'success' => true,
                'pickup_points' => [],
            ]);
        }

        $activeTrip = Trip::where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->latest('id')
            ->first();

        return response()->json([
            'success' => true,
            'pickup_points' => $this->buildPickupPointsForMap($driver, $user->barangay_id, $activeTrip),
        ]);
    }

    public function waitingStateSnapshot(): JsonResponse
    {
        $user = Auth::user();

        $driver = Driver::with('bus')
            ->where('user_id', $user->id)
            ->first();

        if (!$driver) {
            return response()->json([
                'success' => false,
                'message' => 'No driver profile was found for this account.',
                'data' => [
                    'driver_bus_id' => null,
                    'active_trip_boarding_count' => 0,
                    'waiting_counts' => [],
                    'active_waiting_states' => [],
                ],
            ], 404);
        }

        $activeTrip = Trip::where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->latest('id')
            ->first();

        $waitingLifecycle = app(StudentWaitingStateLifecycleService::class);
        $waitingLifecycle->reconcileDueForDriver($driver->id, $activeTrip?->id);

        $activeWaitingStates = $this->buildActiveWaitingStates($user->barangay_id, $driver, $activeTrip);
        $waitingCountsByPickupPoint = $this->buildWaitingCountsByPickupPoint($user->barangay_id, $driver, $activeTrip);

        $boardingCount = 0;
        if ($activeTrip) {
            $boardingCount = BoardingLog::where('trip_id', $activeTrip->id)->count();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'driver_bus_id' => $activeTrip?->bus_id ?? $driver?->bus_id,
                'active_trip_boarding_count' => $boardingCount,
                'waiting_counts' => $waitingCountsByPickupPoint->map(function ($count, $pickupPointName) {
                    return [
                        'pickup_point_name' => $pickupPointName,
                        'count' => $count,
                    ];
                })->values()->toArray(),
                'active_waiting_states' => $activeWaitingStates->map(function ($waitingState) use ($waitingLifecycle) {
                    return [
                        'id' => $waitingState->id,
                        'student_name' => $waitingState->student?->full_name ?? '—',
                        'action_type' => $waitingState->action_type,
                        'pickup_point_name' => $waitingState->pickupPoint?->pickup_point_name ?? '—',
                        'requested_at' => $waitingState->requested_at?->format('Y-m-d h:i A') ?? '—',
                        'driver_response' => $waitingState->driver_response,
                        'is_active' => (bool) $waitingState->is_active,
                        'bus_id' => $waitingState->bus_id,
                        ...$waitingLifecycle->payload($waitingState),
                        'unread_message_count' => (int) ($waitingState->unread_message_count ?? 0),
                    ];
                })->values()->toArray(),
            ],
        ]);
    }

    private function buildActiveWaitingStates(int $barangayId, ?Driver $driver = null, ?Trip $activeTrip = null)
    {
        $query = StudentWaitingState::with(['student', 'bus', 'pickupPoint'])
            ->where('barangay_id', $barangayId)
            ->where('is_active', true)
            ->whereIn('action_type', ['wait_request', 'im_here']);

        if ($driver?->user_id) {
            $query->withCount(['messages as unread_message_count' => fn ($messages) => $messages->where('sender_user_id', '!=', $driver->user_id)->whereNull('read_at')]);
        }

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
            ->groupBy(function ($state) {
                return $state->pickupPoint?->pickup_point_name ?? 'Unknown Pickup Point';
            })
            ->map(function ($group) {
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

        return $pickupPoints->map(function ($pickupPoint) use ($activeStatesByPickupPointId) {
            $states = $activeStatesByPickupPointId->get($pickupPoint->id, collect());

            $waitRequestCount = $states->where('action_type', 'wait_request')->count();
            $imHereCount = $states->where('action_type', 'im_here')->count();
            $totalActiveCount = $states->count();

            return [
                'id' => $pickupPoint->id,
                'name' => $pickupPoint->pickup_point_name,
                'latitude' => $pickupPoint->latitude,
                'longitude' => $pickupPoint->longitude,
                'radius_meters' => $pickupPoint->radius_meters,
                'stop_order' => $pickupPoint->stop_order,
                'distance_from_previous_meters' => $pickupPoint->distance_from_previous_meters,
                'duration_from_previous_seconds' => $pickupPoint->duration_from_previous_seconds,
                'total_active_count' => $totalActiveCount,
                'wait_request_count' => $waitRequestCount,
                'im_here_count' => $imHereCount,
            ];
        })->values()->toArray();
    }
}
