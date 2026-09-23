<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\ParentModel;
use App\Models\PickupPoint;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ParentDashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $parent = ParentModel::where('user_id', $user->id)->first();
        $announcements = collect();

        $linkedStudent = null;
        $assignedBus = null;
        $pickupPoints = collect();
        $pickupPointsForMap = [];
        $canUseParentTracking = false;
        $parentTrackingMessage = null;
        $routeStartLat = null;
        $routeStartLng = null;
        $routeEndLat = null;
        $routeEndLng = null;

        $activeWaitingState = null;
        $latestClosedCannotWaitState = null;
        $lastBoardingStop = null;
        $trackedTrip = null;

        if ($parent && $parent->status === 'approved') {
            $announcements = Announcement::where('barangay_id', $user->barangay_id)
                ->where('is_active', true)
                ->latest('published_at')
                ->latest('id')
                ->get();

            $studentRecord = Student::where('student_id_number', $parent->student_id_number)
                ->where('barangay_id', $user->barangay_id)
                ->first();

            if (!$studentRecord) {
                $parentTrackingMessage = 'No linked student record was found for this parent account.';
            } elseif ($studentRecord->status !== 'approved' || !$studentRecord->is_approved) {
                $linkedStudent = $studentRecord;
                $parentTrackingMessage = 'Linked student found, but student approval is still required before live tracking becomes available.';
            } else {
                $linkedStudent = $studentRecord;

                $assignedBus = $this->resolveParentTrackedBus($studentRecord->id, $user->barangay_id);

                $assignedBus?->loadMissing(['route', 'driver']);

                // Fetch context for ETA
                $activeWaitingState = StudentWaitingState::with(['bus', 'pickupPoint'])
                    ->where('student_id', $linkedStudent->id)
                    ->where('barangay_id', $user->barangay_id)
                    ->where('is_active', true)
                    ->latest('requested_at')
                    ->first();

                $latestClosedCannotWaitState = StudentWaitingState::with(['bus', 'pickupPoint'])
                    ->where('student_id', $linkedStudent->id)
                    ->where('barangay_id', $user->barangay_id)
                    ->where('is_active', false)
                    ->latest('requested_at')
                    ->latest('id')
                    ->first();

                if ($latestClosedCannotWaitState?->driver_response !== 'cannot_wait') {
                    $latestClosedCannotWaitState = null;
                }

                $latestBoardLog = BoardingLog::with('pickupPoint')
                    ->where('student_id', $linkedStudent->id)
                    ->where('barangay_id', $user->barangay_id)
                    ->latest('boarded_at')
                    ->first();

                $lastBoardingStop = $latestBoardLog?->pickupPoint ? [
                    'id' => $latestBoardLog->pickupPoint->id,
                    'name' => $latestBoardLog->pickupPoint->pickup_point_name,
                    'latitude' => $latestBoardLog->pickupPoint->latitude,
                    'longitude' => $latestBoardLog->pickupPoint->longitude,
                    'boarded_at' => $latestBoardLog->boarded_at,
                    'trip_id' => $latestBoardLog->trip_id,
                ] : null;

                if ($assignedBus) {
                    $trackedTrip = Trip::with('driver')
                        ->where('barangay_id', $user->barangay_id)
                        ->where('bus_id', $assignedBus->id)
                        ->latest('id')
                        ->first();
                }

                if ($this->isActiveTrackedTrip($trackedTrip)) {
                    if (!$this->waitingStateBelongsToActiveTrip($latestClosedCannotWaitState, $trackedTrip)) {
                        $latestClosedCannotWaitState = null;
                    }
                }

                if ($activeWaitingState) {
                    $latestClosedCannotWaitState = null;
                }

                if (!$assignedBus) {
                    $parentTrackingMessage = 'No readable bus context is available yet for this linked student.';
                } elseif ($assignedBus->status !== 'available') {
                    $parentTrackingMessage = 'Live tracking is unavailable because the tracked bus is currently not available for service.';
                } elseif (!$assignedBus->route_id || !$assignedBus->route) {
                    $parentTrackingMessage = 'Live tracking is unavailable because no route is assigned to the tracked bus yet.';
                } else {
                    $canUseParentTracking = true;

                    $routeStartLat = $assignedBus->route->start_latitude;
                    $routeStartLng = $assignedBus->route->start_longitude;
                    $routeEndLat = $assignedBus->route->end_latitude;
                    $routeEndLng = $assignedBus->route->end_longitude;

                    $pickupPoints = PickupPoint::where('barangay_id', $user->barangay_id)
                        ->where('route_model_id', $assignedBus->route_id)
                        ->orderBy('pickup_point_name')
                        ->get();

                    $pickupPointsForMap = $pickupPoints->map(function ($pickupPoint) {
                        return [
                            'id' => $pickupPoint->id,
                            'name' => $pickupPoint->pickup_point_name,
                            'latitude' => $pickupPoint->latitude,
                            'longitude' => $pickupPoint->longitude,
                            'radius_meters' => $pickupPoint->radius_meters,
                            'distance_from_previous_meters' => $pickupPoint->distance_from_previous_meters,
                            'duration_from_previous_seconds' => $pickupPoint->duration_from_previous_seconds,
                        ];
                    })->values()->toArray();
                }
            }
        }

        return view('parent.dashboard', compact(
            'parent',
            'announcements',
            'linkedStudent',
            'assignedBus',
            'pickupPoints',
            'pickupPointsForMap',
            'canUseParentTracking',
            'routeStartLat',
            'routeStartLng',
            'routeEndLat',
            'routeEndLng',
            'parentTrackingMessage',
            'activeWaitingState',
            'latestClosedCannotWaitState',
            'lastBoardingStop',
            'trackedTrip'
        ));
    }

    public function waitingStateStatus(): JsonResponse
    {
        $user = Auth::user();

        $parent = ParentModel::where('user_id', $user->id)->firstOrFail();

        abort_unless($parent->status === 'approved', 403, 'Parent approval is required.');

        $linkedStudent = Student::where('student_id_number', $parent->student_id_number)
            ->where('barangay_id', $user->barangay_id)
            ->where('status', 'approved')
            ->where('is_approved', true)
            ->first();

        if (!$linkedStudent) {
            return response()->json([
                'tracked_bus_id' => null,
                'has_active_trip' => false,
                'child_status' => 'No linked student',
                'child_status_class' => 'bg-secondary',
                'driver_response_label' => 'No response yet',
            ]);
        }

        $activeWaitingState = StudentWaitingState::with('pickupPoint')
            ->where('student_id', $linkedStudent->id)
            ->where('barangay_id', $user->barangay_id)
            ->where('is_active', true)
            ->latest('requested_at')
            ->first();

        $latestClosedCannotWaitState = StudentWaitingState::with('pickupPoint')
            ->where('student_id', $linkedStudent->id)
            ->where('barangay_id', $user->barangay_id)
            ->where('is_active', false)
            ->latest('requested_at')
            ->latest('id')
            ->first();

        if ($latestClosedCannotWaitState?->driver_response !== 'cannot_wait') {
            $latestClosedCannotWaitState = null;
        }

        $assignedBus = $this->resolveParentTrackedBus($linkedStudent->id, $user->barangay_id);
        $trackedTrip = null;
        $lastBoardingStop = null;

        if ($assignedBus) {
            $trackedTrip = Trip::where('barangay_id', $user->barangay_id)
                ->where('bus_id', $assignedBus->id)
                ->latest('id')
                ->first();
        }

        $latestBoardLog = BoardingLog::where('student_id', $linkedStudent->id)
            ->where('barangay_id', $user->barangay_id)
            ->latest('boarded_at')
            ->first();

        if ($latestBoardLog) {
            $lastBoardingStop = [
                'trip_id' => $latestBoardLog->trip_id,
            ];
        }

        if ($this->isActiveTrackedTrip($trackedTrip)) {
            if (!$this->waitingStateBelongsToActiveTrip($latestClosedCannotWaitState, $trackedTrip)) {
                $latestClosedCannotWaitState = null;
            }
        }

        if ($activeWaitingState) {
            $latestClosedCannotWaitState = null;
        }

        $hasActiveTrip = $this->isActiveTrackedTrip($trackedTrip);

        if ($activeWaitingState) {
            if ($activeWaitingState->action_type === 'im_here') {
                return response()->json([
                    'tracked_bus_id' => $assignedBus?->id,
                    'has_active_trip' => $hasActiveTrip,
                    'child_status' => 'At Pickup Point',
                    'child_status_class' => 'bg-success',
                    'driver_response_label' => 'At pickup point',
                    'wait_pickup_point' => $activeWaitingState->pickupPoint?->pickup_point_name ?? 'N/A',
                    'status_helper' => 'Your child is at the pickup point.',
                ]);
            }

            $driverResponseLabel = $this->driverResponseLabel($activeWaitingState->driver_response);

            return response()->json([
                'tracked_bus_id' => $assignedBus?->id,
                'has_active_trip' => $hasActiveTrip,
                'child_status' => $activeWaitingState->driver_response ? $driverResponseLabel : 'Waiting',
                'child_status_class' => $this->driverResponseBadgeClass($activeWaitingState->driver_response),
                'driver_response_label' => $driverResponseLabel,
                'wait_pickup_point' => $activeWaitingState->pickupPoint?->pickup_point_name ?? 'N/A',
                'status_helper' => $activeWaitingState->driver_response
                    ? 'Your child has an active request with a driver response.'
                    : 'Your child has an active request. Waiting for driver response.',
            ]);
        }

        if ($latestClosedCannotWaitState) {
            return response()->json([
                'tracked_bus_id' => $assignedBus?->id,
                'has_active_trip' => $hasActiveTrip,
                'child_status' => 'Driver cannot wait',
                'child_status_class' => 'bg-danger',
                'driver_response_label' => 'Driver cannot wait',
                'wait_pickup_point' => $latestClosedCannotWaitState->pickupPoint?->pickup_point_name ?? 'N/A',
                'status_helper' => 'The latest child request was closed by the driver.',
            ]);
        }

        $lastBoardingTripId = $lastBoardingStop['trip_id'] ?? null;
        $lastBoardingMatchesTrackedTrip = $trackedTrip
            && $lastBoardingTripId
            && (int) $lastBoardingTripId === (int) $trackedTrip->id;

        if ($this->isActiveTrackedTrip($trackedTrip)) {
            return response()->json([
                'tracked_bus_id' => $assignedBus?->id,
                'has_active_trip' => true,
                'child_status' => $lastBoardingMatchesTrackedTrip ? 'Boarded' : 'Bus Active',
                'child_status_class' => $lastBoardingMatchesTrackedTrip ? 'bg-primary' : 'bg-success',
                'driver_response_label' => 'No response yet',
                'wait_pickup_point' => 'N/A',
                'status_helper' => 'Child status is based on the current active trip.',
            ]);
        }

        if ($trackedTrip?->trip_status === 'ended' && $lastBoardingMatchesTrackedTrip) {
            return response()->json([
                'tracked_bus_id' => $assignedBus?->id,
                'has_active_trip' => false,
                'child_status' => 'Last Trip Boarded',
                'child_status_class' => 'bg-info text-dark',
                'driver_response_label' => 'No response yet',
                'wait_pickup_point' => 'N/A',
                'status_helper' => 'The latest boarding record belongs to the last tracked trip.',
            ]);
        }

        return response()->json([
            'tracked_bus_id' => $assignedBus?->id,
            'has_active_trip' => false,
            'child_status' => 'No Active Trip',
            'child_status_class' => 'bg-secondary',
            'driver_response_label' => 'No response yet',
            'wait_pickup_point' => 'N/A',
            'status_helper' => 'There is no active tracked trip right now.',
        ]);
    }

    private function resolveParentTrackedBus(int $studentId, int $barangayId): ?Bus
    {
        $activeWaitingState = StudentWaitingState::with('bus.route')
            ->where('student_id', $studentId)
            ->where('barangay_id', $barangayId)
            ->where('is_active', true)
            ->latest('requested_at')
            ->first();

        if ($activeWaitingState?->bus) {
            return $activeWaitingState->bus;
        }

        $selectedBusId = Student::whereKey($studentId)->value('selected_bus_id');
        if ($selectedBusId) {
            return Bus::with('route')
                ->whereKey($selectedBusId)
                ->where('barangay_id', $barangayId)
                ->where('status', 'available')
                ->first();
        }

        $latestBoardingLog = BoardingLog::with('bus.route')
            ->where('student_id', $studentId)
            ->where('barangay_id', $barangayId)
            ->latest('boarded_at')
            ->first();

        if ($latestBoardingLog?->bus) {
            return $latestBoardingLog->bus;
        }

        return null;
    }

    private function driverResponseLabel(?string $driverResponse): string
    {
        return match ($driverResponse) {
            'wait_5_minutes' => 'Driver will wait 5 minutes',
            'wait_10_minutes' => 'Driver will wait 10 minutes',
            'cannot_wait' => 'Driver cannot wait',
            default => 'Waiting for driver response',
        };
    }

    private function driverResponseBadgeClass(?string $driverResponse): string
    {
        return match ($driverResponse) {
            'wait_5_minutes', 'wait_10_minutes' => 'bg-success',
            'cannot_wait' => 'bg-danger',
            default => 'bg-warning text-dark',
        };
    }

    private function isActiveTrackedTrip(?Trip $trip): bool
    {
        return $trip !== null
            && $trip->trip_status === 'active'
            && $trip->ended_at === null;
    }

    private function waitingStateBelongsToActiveTrip(?StudentWaitingState $waitingState, ?Trip $trip): bool
    {
        if (!$waitingState || !$this->isActiveTrackedTrip($trip)) {
            return false;
        }

        if (
            (int) $waitingState->barangay_id !== (int) $trip->barangay_id ||
            (int) $waitingState->bus_id !== (int) $trip->bus_id ||
            (int) $waitingState->route_model_id !== (int) $trip->route_model_id
        ) {
            return false;
        }

        if ($waitingState->requested_at && $trip->started_at) {
            return $waitingState->requested_at->greaterThanOrEqualTo($trip->started_at);
        }

        return true;
    }
}
