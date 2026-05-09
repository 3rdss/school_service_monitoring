<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Services\Firestore\LiveTrackingFirestoreService;
use App\Services\NotificationEventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class DriverTripController extends Controller
{
    public function __construct(
        private LiveTrackingFirestoreService $liveTrackingFirestoreService,
        private NotificationEventService $notificationEventService
    ) {
    }

    public function start(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user->role !== 'driver') {
            abort(403, 'Unauthorized action.');
        }

        $driver = Driver::where('user_id', $user->id)->firstOrFail();

        if (!$driver->bus_id) {
            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'You do not have an assigned bus yet.');
        }

        $bus = Bus::where('id', $driver->bus_id)
            ->where('barangay_id', $user->barangay_id)
            ->firstOrFail();

        if (!$bus->route_id) {
            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'Your assigned bus does not have an assigned route yet.');
        }

        if ($request->input('trip_action') === 'correct_direction') {
            return $this->correctDirection($request, $driver, $bus);
        }

        if ($bus->status !== 'available') {
            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'You cannot start a trip because your assigned bus is not available.');
        }

        $existingDriverTrip = Trip::where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->exists();

        if ($existingDriverTrip) {
            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'You already have an active trip.');
        }

        $existingBusTrip = Trip::where('bus_id', $bus->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->exists();

        if ($existingBusTrip) {
            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'This bus already has an active trip.');
        }

        $validated = request()->validate([
            'trip_direction' => 'required|in:outbound,return',
            'notes' => 'nullable|string|max:500',
        ]);

        $trip = Trip::create([
            'barangay_id' => $user->barangay_id,
            'driver_id' => $driver->id,
            'bus_id' => $bus->id,
            'route_model_id' => $bus->route_id,
            'trip_status' => 'active',
            'trip_direction' => $validated['trip_direction'],
            'started_at' => now(),
            'ended_at' => null,
            'notes' => $validated['notes'] ?? null,
        ]);

        Log::info('Trip direction saved', [
            'request_trip_direction' => request()->input('trip_direction'),
            'validated_trip_direction' => $validated['trip_direction'],
            'saved_trip_direction' => $trip->trip_direction,
            'trip_id' => $trip->id,
        ]);

        AuditLog::create([
            'barangay_id' => $user->barangay_id,
            'driver_id' => $driver->id,
            'bus_id' => $bus->id,
            'route_model_id' => $bus->route_id,
            'trip_id' => $trip->id,
            'action_type' => 'trip_started',
            'description' => 'Driver ' . $driver->full_name . ' started '
                . $validated['trip_direction'] . ' trip on ' . $bus->bus_name . '.',
            'logged_at' => now(),
        ]);

        $successMessage = 'Trip started successfully.';

        try {
            $this->liveTrackingFirestoreService->syncTripStarted($trip);
            $successMessage .= ' Firestore live tracking groundwork synced successfully.';
        } catch (Throwable $exception) {
            Log::error('Firestore trip start sync failed.', [
                'trip_id' => $trip->id,
                'driver_id' => $driver->id,
                'bus_id' => $bus->id,
                'message' => $exception->getMessage(),
            ]);

            $successMessage .= ' Local trip start succeeded, but Firestore sync failed. Check Firebase configuration.';
        }

        $this->notifyBusOnTheWay($trip);

        return redirect()
            ->route('driver.dashboard')
            ->with('success', $successMessage);
    }

    private function notifyBusOnTheWay(Trip $trip): void
    {
        foreach ($this->approvedTripAudienceStudents($trip) as $student) {
            $this->sendBusOnTheWayNotification(
                trip: $trip,
                userId: (int) $student->user_id,
                clickAction: '/student/dashboard',
                studentId: $student->id,
            );

            foreach ($this->approvedLinkedParentsForStudent($trip, $student) as $parent) {
                $this->sendBusOnTheWayNotification(
                    trip: $trip,
                    userId: (int) $parent->user_id,
                    clickAction: '/parent/dashboard',
                    studentId: $student->id,
                    parentId: $parent->id,
                );
            }
        }
    }

    private function approvedTripAudienceStudents(Trip $trip)
    {
        return Student::where('barangay_id', $trip->barangay_id)
            ->where('status', 'approved')
            ->where('is_approved', true)
            ->whereNotNull('user_id')
            ->whereHas('user')
            ->get();
    }

    private function approvedLinkedParentsForStudent(Trip $trip, Student $student)
    {
        return ParentModel::where('barangay_id', $trip->barangay_id)
            ->where('student_id_number', $student->student_id_number)
            ->where('status', 'approved')
            ->where('is_approved', true)
            ->whereNotNull('user_id')
            ->whereHas('user')
            ->get();
    }

    private function sendBusOnTheWayNotification(
        Trip $trip,
        int $userId,
        string $clickAction,
        ?int $studentId = null,
        ?int $parentId = null,
    ): void {
        try {
            $this->notificationEventService->sendOnce(
                barangayId: $trip->barangay_id,
                userId: $userId,
                type: NotificationEventService::TYPE_BUS_ON_THE_WAY,
                title: 'Bus is on the way',
                body: 'Your school service has started the trip.',
                data: [
                    'type' => NotificationEventService::TYPE_BUS_ON_THE_WAY,
                    'trip_id' => (string) $trip->id,
                    'bus_id' => (string) $trip->bus_id,
                    'route_model_id' => (string) $trip->route_model_id,
                    'click_action' => $clickAction,
                ],
                tripId: $trip->id,
                studentId: $studentId,
                parentId: $parentId,
            );
        } catch (Throwable $exception) {
            Log::error('Bus on the way notification failed unexpectedly.', [
                'trip_id' => $trip->id,
                'user_id' => $userId,
                'student_id' => $studentId,
                'parent_id' => $parentId,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function correctDirection(Request $request, Driver $driver, Bus $bus): RedirectResponse
    {
        $validated = $request->validate([
            'trip_direction' => 'required|in:outbound,return',
            'trip_action' => 'required|in:correct_direction',
        ]);

        $trip = Trip::where('driver_id', $driver->id)
            ->where('bus_id', $bus->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->latest('id')
            ->first();

        if (!$trip) {
            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'No active trip was found.');
        }

        if ($trip->trip_direction === $validated['trip_direction']) {
            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'The active trip already uses that direction.');
        }

        if (!$this->canCorrectTripDirection($trip)) {
            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'Direction cannot be changed because trip activity has already started. End the trip and start a new one with the correct direction.');
        }

        $oldDirection = $trip->trip_direction;

        $trip->update([
            'trip_direction' => $validated['trip_direction'],
        ]);

        AuditLog::create([
            'barangay_id' => $trip->barangay_id,
            'driver_id' => $trip->driver_id,
            'bus_id' => $trip->bus_id,
            'route_model_id' => $trip->route_model_id,
            'trip_id' => $trip->id,
            'action_type' => 'trip_direction_corrected',
            'description' => 'Driver ' . $driver->full_name . ' corrected trip direction from '
                . $oldDirection . ' to ' . $validated['trip_direction'] . ' on '
                . ($bus->bus_name ?: 'the assigned bus') . '.',
            'logged_at' => now(),
        ]);

        $successMessage = 'Trip direction corrected successfully.';

        try {
            $this->liveTrackingFirestoreService->syncTripDirectionCorrected($trip->fresh());
            $successMessage .= ' Firestore live tracking direction synced successfully.';
        } catch (Throwable $exception) {
            Log::error('Firestore trip direction correction sync failed.', [
                'trip_id' => $trip->id,
                'driver_id' => $trip->driver_id,
                'bus_id' => $trip->bus_id,
                'message' => $exception->getMessage(),
            ]);

            $successMessage .= ' Local direction correction succeeded, but Firestore sync failed. Check Firebase configuration.';
        }

        return redirect()
            ->route('driver.dashboard')
            ->with('success', $successMessage);
    }

    private function canCorrectTripDirection(Trip $trip): bool
    {
        $hasBoardingLogs = BoardingLog::where('trip_id', $trip->id)->exists();

        if ($hasBoardingLogs) {
            return false;
        }

        return !StudentWaitingState::where('barangay_id', $trip->barangay_id)
            ->where('bus_id', $trip->bus_id)
            ->where('route_model_id', $trip->route_model_id)
            ->whereIn('action_type', ['wait_request', 'im_here'])
            ->where('requested_at', '>=', $trip->started_at)
            ->exists();
    }

    public function end(): RedirectResponse
    {
        $user = Auth::user();

        if ($user->role !== 'driver') {
            abort(403, 'Unauthorized action.');
        }

        $driver = Driver::where('user_id', $user->id)->firstOrFail();

        $trip = Trip::where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->latest('id')
            ->first();

        if (!$trip) {
            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'No active trip was found.');
        }

        $endedAt = now();

        $trip->update([
            'trip_status' => 'ended',
            'ended_at' => $endedAt,
        ]);

        StudentWaitingState::where('barangay_id', $trip->barangay_id)
            ->where('bus_id', $trip->bus_id)
            ->where('route_model_id', $trip->route_model_id)
            ->whereIn('action_type', ['wait_request', 'im_here'])
            ->where('is_active', true)
            ->whereBetween('requested_at', [$trip->started_at, $endedAt])
            ->update([
                'is_active' => false,
                'completed_at' => $endedAt,
            ]);

        AuditLog::create([
            'barangay_id' => $trip->barangay_id,
            'driver_id' => $trip->driver_id,
            'bus_id' => $trip->bus_id,
            'route_model_id' => $trip->route_model_id,
            'trip_id' => $trip->id,
            'action_type' => 'trip_ended',
            'description' => 'Driver ' . $driver->full_name . ' ended trip on '
                . ($trip->bus?->bus_name ?: 'the assigned bus') . '.',
            'logged_at' => now(),
        ]);

        $successMessage = 'Trip ended successfully.';

        try {
            $this->liveTrackingFirestoreService->syncTripEnded($trip->fresh());
            $successMessage .= ' Firestore live tracking groundwork synced successfully.';
        } catch (Throwable $exception) {
            Log::error('Firestore trip end sync failed.', [
                'trip_id' => $trip->id,
                'driver_id' => $trip->driver_id,
                'bus_id' => $trip->bus_id,
                'message' => $exception->getMessage(),
            ]);

            $successMessage .= ' Local trip end succeeded, but Firestore sync failed. Check Firebase configuration.';
        }

        $this->notifyBusArrivedAtDestination($trip->fresh());

        return redirect()
            ->route('driver.dashboard')
            ->with('success', $successMessage);
    }

    private function notifyBusArrivedAtDestination(Trip $trip): void
    {
        $notifiedParentUserIds = [];

        foreach ($this->approvedTripAudienceStudents($trip) as $student) {
            $this->sendBusArrivedDestinationNotification(
                trip: $trip,
                userId: (int) $student->user_id,
                clickAction: '/student/dashboard',
                studentId: $student->id,
            );

            foreach ($this->approvedLinkedParentsForStudent($trip, $student) as $parent) {
                if (in_array((int) $parent->user_id, $notifiedParentUserIds, true)) {
                    continue;
                }

                $notifiedParentUserIds[] = (int) $parent->user_id;

                $this->sendBusArrivedDestinationNotification(
                    trip: $trip,
                    userId: (int) $parent->user_id,
                    clickAction: '/parent/dashboard',
                    studentId: $student->id,
                    parentId: $parent->id,
                );
            }
        }
    }

    private function sendBusArrivedDestinationNotification(
        Trip $trip,
        int $userId,
        string $clickAction,
        ?int $studentId = null,
        ?int $parentId = null,
    ): void {
        try {
            $this->notificationEventService->sendOnce(
                barangayId: $trip->barangay_id,
                userId: $userId,
                type: NotificationEventService::TYPE_BUS_ARRIVED_DESTINATION,
                title: 'Bus arrived at school',
                body: 'Your school service has arrived at the destination.',
                data: [
                    'type' => NotificationEventService::TYPE_BUS_ARRIVED_DESTINATION,
                    'trip_id' => (string) $trip->id,
                    'bus_id' => (string) $trip->bus_id,
                    'route_model_id' => (string) $trip->route_model_id,
                    'click_action' => $clickAction,
                ],
                tripId: $trip->id,
                studentId: $studentId,
                parentId: $parentId,
            );
        } catch (Throwable $exception) {
            Log::error('Bus arrived destination notification failed unexpectedly.', [
                'trip_id' => $trip->id,
                'user_id' => $userId,
                'student_id' => $studentId,
                'parent_id' => $parentId,
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
