<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\ParentModel;
use App\Models\PickupPoint;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileParentDashboardController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'parent') {
            abort(403, 'Only parent accounts can access this mobile endpoint.');
        }

        $parent = ParentModel::where('user_id', $user->id)->first();

        if (!$parent) {
            abort(404, 'Parent profile not found.');
        }

        $isApproved = $parent->status === 'approved'
            && (bool) $parent->is_approved
            && (bool) $user->is_approved;

        $payload = [
            'parent' => $this->parentPayload($parent, $user),
            'linked_student' => null,
            'dashboard' => [
                'can_monitor' => false,
                'approval_status' => $parent->status,
                'current_status' => $isApproved
                    ? 'No Linked Student'
                    : ($parent->status === 'rejected' ? 'Registration Needs Changes' : 'Registration Under Review'),
                'tracking_message' => $isApproved
                    ? 'No linked student record was found for this parent account.'
                    : ($parent->status === 'rejected'
                        ? 'Review the rejection reason and update your parent registration form on the web.'
                        : 'Your registration is waiting for Company Admin review. You may review or correct your registration form on the web while it is pending.'),
                'rejection_reason' => $parent->status === 'rejected' ? $parent->rejection_reason : null,
                'registration_edit_path' => route('parent.registration.edit', absolute: false),
            ],
            'bus_trip_summary' => null,
            'active_waiting_state' => null,
            'latest_closed_cannot_wait_state' => null,
            'latest_boarding' => null,
            'pickup_points' => [],
            'announcements' => [],
        ];

        if (!$isApproved) {
            return response()->json($payload);
        }

        $announcements = Announcement::where('barangay_id', $user->barangay_id)
            ->where('is_active', true)
            ->latest('published_at')
            ->latest('id')
            ->get();

        $payload['announcements'] = $announcements
            ->map(fn (Announcement $announcement): array => $this->announcementPayload($announcement))
            ->values()
            ->all();

        $linkedStudent = Student::where('student_id_number', $parent->student_id_number)
            ->where('barangay_id', $user->barangay_id)
            ->first();

        if (!$linkedStudent) {
            return response()->json($payload);
        }

        $payload['linked_student'] = $this->studentPayload($linkedStudent);

        if ($linkedStudent->status !== 'approved' || !$linkedStudent->is_approved) {
            $payload['dashboard'] = [
                'can_monitor' => false,
                'approval_status' => $parent->status,
                'current_status' => 'Student Approval Required',
                'tracking_message' => 'Linked student found, but student approval is still required before live tracking becomes available.',
                'rejection_reason' => null,
                'registration_edit_path' => route('parent.registration.edit', absolute: false),
            ];

            return response()->json($payload);
        }

        $assignedBus = $this->resolveParentTrackedBus($linkedStudent->id, $user->barangay_id);
        $assignedBus?->loadMissing(['route', 'driver']);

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

        $latestBoarding = BoardingLog::with(['bus', 'route', 'pickupPoint'])
            ->where('student_id', $linkedStudent->id)
            ->where('barangay_id', $user->barangay_id)
            ->latest('boarded_at')
            ->latest('id')
            ->first();

        $trackedTrip = null;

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

        $canMonitor = $assignedBus
            && $assignedBus->status === 'available'
            && $assignedBus->route_id
            && $assignedBus->route;

        $pickupPoints = collect();

        if ($canMonitor) {
            $pickupPoints = PickupPoint::where('barangay_id', $user->barangay_id)
                ->where('route_model_id', $assignedBus->route_id)
                ->orderBy('pickup_point_name')
                ->get();
        }

        $payload['dashboard'] = [
            'can_monitor' => (bool) $canMonitor,
            'approval_status' => $parent->status,
            'current_status' => $this->currentStatusLabel($activeWaitingState, $latestClosedCannotWaitState, $trackedTrip, $latestBoarding),
            'tracking_message' => $this->trackingMessage($assignedBus, $canMonitor, $activeWaitingState, $latestClosedCannotWaitState),
            'rejection_reason' => null,
            'registration_edit_path' => route('parent.registration.edit', absolute: false),
        ];
        $payload['bus_trip_summary'] = $this->busTripSummaryPayload($assignedBus, $trackedTrip);
        $payload['active_waiting_state'] = $this->waitingStatePayload($activeWaitingState);
        $payload['latest_closed_cannot_wait_state'] = $this->closedCannotWaitPayload($latestClosedCannotWaitState);
        $payload['latest_boarding'] = $this->boardingPayload($latestBoarding);
        $payload['pickup_points'] = $pickupPoints
            ->map(fn (PickupPoint $pickupPoint): array => $this->pickupPointPayload($pickupPoint))
            ->values()
            ->all();

        return response()->json($payload);
    }

    private function parentPayload(ParentModel $parent, $user): array
    {
        return [
            'id' => $parent->id,
            'user_id' => $user->id,
            'full_name' => $parent->full_name,
            'email' => $parent->email,
            'contact_number' => $parent->contact_number,
            'student_id_number' => $parent->student_id_number,
            'relationship' => $parent->relationship,
            'barangay_id' => $parent->barangay_id,
            'approval_status' => $parent->status,
            'is_approved' => (bool) $parent->is_approved,
        ];
    }

    private function studentPayload(Student $student): array
    {
        return [
            'id' => $student->id,
            'full_name' => $student->full_name,
            'student_id_number' => $student->student_id_number,
            'course' => $student->course,
            'year_level' => $student->year_level,
            // Additive: legacy rows without a level are College; grade_level is null for College.
            'education_level' => $student->education_level ?? 'college',
            'grade_level' => $student->grade_level,
            'approval_status' => $student->status,
            'is_approved' => (bool) $student->is_approved,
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

    private function busTripSummaryPayload(?Bus $bus, ?Trip $trip): ?array
    {
        if (!$bus) {
            return null;
        }

        return [
            'bus' => [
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
                'driver' => $bus->driver ? [
                    'id' => $bus->driver->id,
                    'full_name' => $bus->driver->full_name,
                ] : null,
            ],
            'tracked_trip' => $trip ? [
                'id' => $trip->id,
                'trip_status' => $trip->trip_status,
                'trip_direction' => $trip->trip_direction,
                'started_at' => optional($trip->started_at)?->toIso8601String(),
                'ended_at' => optional($trip->ended_at)?->toIso8601String(),
            ] : null,
        ];
    }

    private function waitingStatePayload(?StudentWaitingState $waitingState): ?array
    {
        if (!$waitingState) {
            return null;
        }

        return [
            'id' => $waitingState->id,
            'action_type' => $waitingState->action_type,
            'action_label' => $waitingState->action_type === 'wait_request'
                ? 'Wait Request'
                : "I'm at the Pick-up Point",
            'bus_name' => $waitingState->bus?->bus_name,
            'pickup_point' => $waitingState->pickupPoint ? [
                'id' => $waitingState->pickupPoint->id,
                'pickup_point_name' => $waitingState->pickupPoint->pickup_point_name,
                'latitude' => $waitingState->pickupPoint->latitude,
                'longitude' => $waitingState->pickupPoint->longitude,
            ] : null,
            'driver_response' => $waitingState->driver_response,
            'driver_response_label' => $waitingState->action_type === 'im_here'
                ? 'At pickup point'
                : $this->driverResponseLabel($waitingState->driver_response),
            'requested_at' => optional($waitingState->requested_at)?->toIso8601String(),
        ];
    }

    private function closedCannotWaitPayload(?StudentWaitingState $waitingState): ?array
    {
        if (!$waitingState) {
            return null;
        }

        return [
            'id' => $waitingState->id,
            'bus_name' => $waitingState->bus?->bus_name,
            'pickup_point_name' => $waitingState->pickupPoint?->pickup_point_name,
            'driver_responded_at' => optional($waitingState->driver_responded_at)?->toIso8601String(),
        ];
    }

    private function boardingPayload(?BoardingLog $boardingLog): ?array
    {
        if (!$boardingLog) {
            return null;
        }

        return [
            'id' => $boardingLog->id,
            'trip_id' => $boardingLog->trip_id,
            'boarding_status' => $boardingLog->boarding_status,
            'scan_source' => $boardingLog->scan_source,
            'boarded_at' => optional($boardingLog->boarded_at)?->toIso8601String(),
            'boarded_at_label' => optional($boardingLog->boarded_at)?->format('M d, Y h:i A'),
            'bus_name' => $boardingLog->bus?->bus_name,
            'route_name' => $boardingLog->route?->route_name,
            'pickup_point_name' => $boardingLog->pickupPoint?->pickup_point_name,
            'pickup_point_id' => $boardingLog->pickup_point_id,
            'pickup_point_latitude' => $boardingLog->pickupPoint?->latitude,
            'pickup_point_longitude' => $boardingLog->pickupPoint?->longitude,
        ];
    }

    private function pickupPointPayload(PickupPoint $pickupPoint): array
    {
        return [
            'id' => $pickupPoint->id,
            'pickup_point_name' => $pickupPoint->pickup_point_name,
            'latitude' => $pickupPoint->latitude,
            'longitude' => $pickupPoint->longitude,
            'radius_meters' => $pickupPoint->radius_meters,
            'distance_from_previous_meters' => $pickupPoint->distance_from_previous_meters,
            'duration_from_previous_seconds' => $pickupPoint->duration_from_previous_seconds,
        ];
    }

    private function currentStatusLabel(
        ?StudentWaitingState $activeWaitingState,
        ?StudentWaitingState $latestClosedCannotWaitState,
        ?Trip $trackedTrip,
        ?BoardingLog $latestBoarding
    ): string {
        if ($activeWaitingState) {
            if ($activeWaitingState->action_type === 'im_here') {
                return 'At Pickup Point';
            }

            return $activeWaitingState->driver_response
                ? $this->driverResponseLabel($activeWaitingState->driver_response)
                : 'Waiting';
        }

        if ($latestClosedCannotWaitState) {
            return 'Driver cannot wait';
        }

        if ($this->isActiveTrackedTrip($trackedTrip)) {
            if ($latestBoarding && (int) $latestBoarding->trip_id === (int) $trackedTrip->id) {
                return 'Boarded';
            }

            return 'Bus Active';
        }

        if (
            $trackedTrip?->trip_status === 'ended'
            && $latestBoarding
            && (int) $latestBoarding->trip_id === (int) $trackedTrip->id
        ) {
            return 'Last Trip Boarded';
        }

        return 'No Active Trip';
    }

    private function trackingMessage(
        ?Bus $assignedBus,
        bool $canMonitor,
        ?StudentWaitingState $activeWaitingState = null,
        ?StudentWaitingState $latestClosedCannotWaitState = null
    ): ?string {
        if ($activeWaitingState) {
            if ($activeWaitingState->action_type === 'im_here') {
                return 'Your child is at the pickup point.';
            }

            return $activeWaitingState->driver_response
                ? 'Your child has an active request with a driver response.'
                : 'Your child has an active request. Waiting for driver response.';
        }

        if ($latestClosedCannotWaitState) {
            return 'The latest child request was closed by the driver.';
        }

        if (!$assignedBus) {
            return 'No readable bus context is available yet for this linked student.';
        }

        if ($assignedBus->status !== 'available') {
            return 'Live tracking is unavailable because the tracked bus is currently not available for service.';
        }

        if (!$assignedBus->route_id || !$assignedBus->route) {
            return 'Live tracking is unavailable because no route is assigned to the tracked bus yet.';
        }

        return $canMonitor ? null : 'Live tracking is unavailable right now.';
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
