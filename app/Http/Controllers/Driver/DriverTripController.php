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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class DriverTripController extends Controller
{
    public function __construct(
        private LiveTrackingFirestoreService $liveTrackingFirestoreService,
        private NotificationEventService $notificationEventService
    ) {
    }

    public function start(Request $request): RedirectResponse|JsonResponse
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

        if (!$user->is_active && $request->input('trip_action') !== 'correct_direction') {
            return $this->tripErrorResponse(
                $request,
                'Your account is inactive. You can only finish the current active trip.',
                403
            );
        }

        if (!$driver->bus_id) {
            return $this->tripErrorResponse($request, 'You do not have an assigned bus yet.');
        }

        $bus = Bus::where('id', $driver->bus_id)
            ->where('barangay_id', $user->barangay_id)
            ->first();

        if (!$bus) {
            if ($this->shouldReturnJson($request)) {
                return response()->json([
                    'message' => 'Assigned bus was not found for this driver.',
                ], 404);
            }

            abort(404);
        }

        if (!$bus->route_id) {
            return $this->tripErrorResponse($request, 'Your assigned bus does not have an assigned route yet.');
        }

        if ($request->input('trip_action') === 'correct_direction') {
            return $this->correctDirection($request, $driver, $bus);
        }

        if ($bus->status !== 'available') {
            return $this->tripErrorResponse($request, 'You cannot start a trip because your assigned bus is not available.');
        }

        $validated = request()->validate([
            'trip_direction' => 'required|in:outbound,return',
            'notes' => 'nullable|string|max:500',
        ]);

        $startResult = DB::transaction(function () use ($user, $driver, $bus, $validated): array {
            $lockedDriver = Driver::whereKey($driver->id)->lockForUpdate()->firstOrFail();
            $lockedBus = Bus::whereKey($bus->id)->lockForUpdate()->firstOrFail();

            if ($lockedDriver->bus_id !== $lockedBus->id) {
                return ['error' => 'You do not have an assigned bus yet.'];
            }

            if ($lockedBus->status !== 'available') {
                return ['error' => 'You cannot start a trip because your assigned bus is not available.'];
            }

            if (!$lockedBus->route_id) {
                return ['error' => 'Your assigned bus does not have an assigned route yet.'];
            }

            $existingDriverTrip = Trip::where('driver_id', $driver->id)
                ->where('trip_status', 'active')
                ->whereNull('ended_at')
                ->exists();

            if ($existingDriverTrip) {
                return ['error' => 'You already have an active trip.'];
            }

            $existingBusTrip = Trip::where('bus_id', $lockedBus->id)
                ->where('trip_status', 'active')
                ->whereNull('ended_at')
                ->exists();

            if ($existingBusTrip) {
                return ['error' => 'This bus already has an active trip.'];
            }

            $trip = Trip::create([
                'barangay_id' => $user->barangay_id,
                'driver_id' => $driver->id,
                'bus_id' => $lockedBus->id,
                'route_model_id' => $lockedBus->route_id,
                'trip_status' => 'active',
                'trip_direction' => $validated['trip_direction'],
                'started_at' => now(),
                'ended_at' => null,
                'notes' => $validated['notes'] ?? null,
            ]);

            AuditLog::create([
                'barangay_id' => $user->barangay_id,
                'driver_id' => $driver->id,
                'bus_id' => $lockedBus->id,
                'route_model_id' => $lockedBus->route_id,
                'trip_id' => $trip->id,
                'action_type' => 'trip_started',
                'description' => 'Driver ' . $driver->full_name . ' started '
                    . $validated['trip_direction'] . ' trip on ' . $lockedBus->bus_name . '.',
                'logged_at' => now(),
            ]);

            return ['trip' => $trip];
        }, 3);

        if (isset($startResult['error'])) {
            return $this->tripErrorResponse($request, $startResult['error']);
        }

        /** @var Trip $trip */
        $trip = $startResult['trip'];

        if (config('app.debug')) {
            Log::info('Trip direction saved', [
                'request_trip_direction' => request()->input('trip_direction'),
                'validated_trip_direction' => $validated['trip_direction'],
                'saved_trip_direction' => $trip->trip_direction,
                'trip_id' => $trip->id,
            ]);
        }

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

        return $this->tripSuccessResponse($request, $successMessage, $trip->fresh());
    }

    public function departForBarangayRoute(Request $request): RedirectResponse|JsonResponse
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

        $trip = Trip::with('bus')
            ->where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->where('trip_direction', 'return')
            ->whereNull('ended_at')
            ->latest('id')
            ->first();

        if (!$trip) {
            return $this->tripErrorResponse($request, 'No active return trip was found.');
        }

        $departed = DB::transaction(function () use ($trip, $driver): bool {
            $lockedTrip = Trip::with('bus')
                ->whereKey($trip->id)
                ->where('driver_id', $driver->id)
                ->where('trip_status', 'active')
                ->where('trip_direction', 'return')
                ->whereNull('ended_at')
                ->lockForUpdate()
                ->first();

            if (!$lockedTrip || $this->hasDepartedForBarangayRoute($lockedTrip)) {
                return false;
            }

            AuditLog::create([
                'barangay_id' => $lockedTrip->barangay_id,
                'driver_id' => $lockedTrip->driver_id,
                'bus_id' => $lockedTrip->bus_id,
                'route_model_id' => $lockedTrip->route_model_id,
                'trip_id' => $lockedTrip->id,
                'action_type' => 'trip_departed_barangay_route',
                'description' => 'Driver ' . $driver->full_name . ' marked '
                    . ($lockedTrip->bus?->bus_name ?: 'the assigned bus')
                    . ' as departed for the barangay route.',
                'logged_at' => now(),
            ]);

            return true;
        }, 3);

        if (!$departed) {
            return $this->tripErrorResponse($request, 'This return trip has already been marked departed for the barangay route.');
        }

        try {
            $this->liveTrackingFirestoreService->syncTripDeparted($trip->fresh());
        } catch (Throwable $exception) {
            Log::error('Firestore trip departure status sync failed.', [
                'trip_id' => $trip->id,
                'driver_id' => $trip->driver_id,
                'bus_id' => $trip->bus_id,
                'message' => $exception->getMessage(),
            ]);
        }

        $this->notifyBusDepartedForBarangayRoute($trip->fresh());

        return $this->tripSuccessResponse(
            $request,
            'Bus departed for the barangay route notification sent.',
            $trip->fresh()
        );
    }

    public function departForSchool(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user() ?? Auth::user();

        if ($user->role !== 'driver') {
            if ($this->shouldReturnJson($request)) {
                return response()->json(['message' => 'Only driver accounts can access this mobile endpoint.'], 403);
            }

            abort(403, 'Unauthorized action.');
        }

        $driver = Driver::where('user_id', $user->id)->first();
        if (!$driver) {
            if ($this->shouldReturnJson($request)) {
                return response()->json(['message' => 'No driver profile was found for this account.'], 404);
            }

            abort(404);
        }

        $trip = Trip::with('bus')
            ->where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->where('trip_direction', 'outbound')
            ->whereNull('ended_at')
            ->latest('id')
            ->first();

        if (!$trip) {
            return $this->tripErrorResponse($request, 'No active morning trip was found.');
        }

        $departed = DB::transaction(function () use ($trip, $driver): bool {
            $lockedTrip = Trip::with('bus')
                ->whereKey($trip->id)
                ->where('driver_id', $driver->id)
                ->where('trip_status', 'active')
                ->where('trip_direction', 'outbound')
                ->whereNull('ended_at')
                ->lockForUpdate()
                ->first();

            if (!$lockedTrip || $this->hasDepartedForSchool($lockedTrip)) {
                return false;
            }

            AuditLog::create([
                'barangay_id' => $lockedTrip->barangay_id,
                'driver_id' => $lockedTrip->driver_id,
                'bus_id' => $lockedTrip->bus_id,
                'route_model_id' => $lockedTrip->route_model_id,
                'trip_id' => $lockedTrip->id,
                'action_type' => 'trip_departed_for_school',
                'description' => 'Driver ' . $driver->full_name . ' marked '
                    . ($lockedTrip->bus?->bus_name ?: 'the assigned bus')
                    . ' as departed for school.',
                'logged_at' => now(),
            ]);

            return true;
        }, 3);

        if (!$departed) {
            return $this->tripErrorResponse($request, 'Departure for school has already been recorded for this morning trip.');
        }

        try {
            $this->liveTrackingFirestoreService->syncTripDeparted($trip->fresh());
        } catch (Throwable $exception) {
            Log::error('Firestore school departure status sync failed.', [
                'trip_id' => $trip->id,
                'driver_id' => $trip->driver_id,
                'bus_id' => $trip->bus_id,
                'message' => $exception->getMessage(),
            ]);
        }

        $this->notifyBusDepartedForSchool($trip->fresh());

        return $this->tripSuccessResponse(
            $request,
            'Bus departure for school recorded and notification sent.',
            $trip->fresh()
        );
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
                title: $this->busStartNotificationTitle($trip),
                body: $this->busStartNotificationBody($trip),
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

    private function busStartNotificationTitle(Trip $trip): string
    {
        $busName = $trip->bus?->bus_name ?: 'Your school service';

        return $trip->trip_direction === 'return'
            ? "{$busName} is now boarding at school"
            : "{$busName} is on the way to school";
    }

    private function busStartNotificationBody(Trip $trip): string
    {
        return $trip->trip_direction === 'return'
            ? 'Boarding is open at school for the return trip.'
            : 'Track the bus as it travels to school.';
    }

    private function hasDepartedForBarangayRoute(Trip $trip): bool
    {
        return AuditLog::where('trip_id', $trip->id)
            ->where('action_type', 'trip_departed_barangay_route')
            ->exists();
    }

    private function hasDepartedForSchool(Trip $trip): bool
    {
        return AuditLog::where('trip_id', $trip->id)
            ->where('action_type', 'trip_departed_for_school')
            ->exists();
    }

    private function notifyBusDepartedForSchool(Trip $trip): void
    {
        foreach ($this->approvedTripAudienceStudents($trip) as $student) {
            $this->sendBusDepartedForSchoolNotification(
                trip: $trip,
                userId: (int) $student->user_id,
                clickAction: '/student/dashboard',
                studentId: $student->id,
            );

            foreach ($this->approvedLinkedParentsForStudent($trip, $student) as $parent) {
                $this->sendBusDepartedForSchoolNotification(
                    trip: $trip,
                    userId: (int) $parent->user_id,
                    clickAction: '/parent/dashboard',
                    studentId: $student->id,
                    parentId: $parent->id,
                );
            }
        }
    }

    private function sendBusDepartedForSchoolNotification(
        Trip $trip,
        int $userId,
        string $clickAction,
        ?int $studentId = null,
        ?int $parentId = null,
    ): void {
        try {
            $busName = $trip->bus?->bus_name ?: 'Your school service';

            $this->notificationEventService->sendOnce(
                barangayId: $trip->barangay_id,
                userId: $userId,
                type: NotificationEventService::TYPE_BUS_DEPARTED_FOR_SCHOOL,
                title: "{$busName} has departed for school",
                body: 'The bus has completed its pickup stops and is now traveling to school.',
                data: [
                    'type' => NotificationEventService::TYPE_BUS_DEPARTED_FOR_SCHOOL,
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
            Log::error('Bus departed for school notification failed unexpectedly.', [
                'trip_id' => $trip->id,
                'user_id' => $userId,
                'student_id' => $studentId,
                'parent_id' => $parentId,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function notifyBusDepartedForBarangayRoute(Trip $trip): void
    {
        foreach ($this->approvedTripAudienceStudents($trip) as $student) {
            $this->sendBusDepartedForBarangayRouteNotification(
                trip: $trip,
                userId: (int) $student->user_id,
                clickAction: '/student/dashboard',
                studentId: $student->id,
            );

            foreach ($this->approvedLinkedParentsForStudent($trip, $student) as $parent) {
                $this->sendBusDepartedForBarangayRouteNotification(
                    trip: $trip,
                    userId: (int) $parent->user_id,
                    clickAction: '/parent/dashboard',
                    studentId: $student->id,
                    parentId: $parent->id,
                );
            }
        }
    }

    private function sendBusDepartedForBarangayRouteNotification(
        Trip $trip,
        int $userId,
        string $clickAction,
        ?int $studentId = null,
        ?int $parentId = null,
    ): void {
        try {
            $busName = $trip->bus?->bus_name ?: 'Your school service';

            $this->notificationEventService->sendOnce(
                barangayId: $trip->barangay_id,
                userId: $userId,
                type: NotificationEventService::TYPE_BUS_DEPARTED_ROUTE,
                title: "{$busName} has departed for the barangay route",
                body: 'The bus has left school and is now traveling on the barangay route.',
                data: [
                    'type' => NotificationEventService::TYPE_BUS_DEPARTED_ROUTE,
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
            Log::error('Bus departed barangay route notification failed unexpectedly.', [
                'trip_id' => $trip->id,
                'user_id' => $userId,
                'student_id' => $studentId,
                'parent_id' => $parentId,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function correctDirection(Request $request, Driver $driver, Bus $bus): RedirectResponse|JsonResponse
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
            return $this->tripErrorResponse($request, 'No active trip was found.');
        }

        if ($trip->trip_direction === $validated['trip_direction']) {
            return $this->tripErrorResponse($request, 'The active trip already uses that direction.');
        }

        if (!$this->canCorrectTripDirection($trip)) {
            return $this->tripErrorResponse($request, 'Direction cannot be changed because trip activity has already started. End the trip and start a new one with the correct direction.');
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

        return $this->tripSuccessResponse($request, $successMessage, $trip->fresh());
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

    public function end(Request $request): RedirectResponse|JsonResponse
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

        $trip = Trip::where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->latest('id')
            ->first();

        if (!$trip) {
            return $this->tripErrorResponse($request, 'No active trip was found.');
        }

        $ended = DB::transaction(function () use ($trip, $driver): bool {
            $lockedTrip = Trip::with('bus')
                ->whereKey($trip->id)
                ->where('driver_id', $driver->id)
                ->where('trip_status', 'active')
                ->whereNull('ended_at')
                ->lockForUpdate()
                ->first();

            if (!$lockedTrip) {
                return false;
            }

            $endedAt = now();
            $lockedTrip->update([
                'trip_status' => 'ended',
                'ended_at' => $endedAt,
            ]);

            $waitingStateClosure = [
                'is_active' => false,
                'completed_at' => $endedAt,
            ];

            $waitingLifecycle = app(\App\Services\StudentWaitingStateLifecycleService::class);
            if ($waitingLifecycle->isAvailable()) {
                $waitingStateClosure['lifecycle_status'] = $waitingLifecycle::STATUS_TRIP_ENDED;
            }

            StudentWaitingState::where('barangay_id', $lockedTrip->barangay_id)
                ->where('bus_id', $lockedTrip->bus_id)
                ->where('route_model_id', $lockedTrip->route_model_id)
                ->whereIn('action_type', ['wait_request', 'im_here'])
                ->where('is_active', true)
                ->whereBetween('requested_at', [$lockedTrip->started_at, $endedAt])
                ->update($waitingStateClosure);

            AuditLog::create([
                'barangay_id' => $lockedTrip->barangay_id,
                'driver_id' => $lockedTrip->driver_id,
                'bus_id' => $lockedTrip->bus_id,
                'route_model_id' => $lockedTrip->route_model_id,
                'trip_id' => $lockedTrip->id,
                'action_type' => 'trip_ended',
                'description' => 'Driver ' . $driver->full_name . ' ended trip on '
                    . ($lockedTrip->bus?->bus_name ?: 'the assigned bus') . '.',
                'logged_at' => now(),
            ]);

            return true;
        }, 3);

        if (!$ended) {
            return $this->tripErrorResponse($request, 'No active trip was found.');
        }

        $trip->refresh();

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

        if (!$user->is_active && $this->shouldReturnJson($request)) {
            $user->tokens()->delete();

            return response()->json([
                'message' => $successMessage . ' Your account is inactive, so mobile access is now blocked.',
                'trip' => $this->tripPayload($trip->fresh()),
                'account_inactive_after_trip' => true,
            ]);
        }

        if (!$user->is_active && !$this->shouldReturnJson($request)) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Your account is inactive. The current trip has ended, so access is now blocked.',
                ]);
        }

        return $this->tripSuccessResponse($request, $successMessage, $trip->fresh());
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
                title: $this->busEndedNotificationTitle($trip),
                body: $this->busEndedNotificationBody($trip),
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

    private function busEndedNotificationTitle(Trip $trip): string
    {
        $busName = $trip->bus?->bus_name ?: 'Your school service';

        return $trip->trip_direction === 'return'
            ? "{$busName} has arrived at the barangay"
            : "{$busName} has arrived at school";
    }

    private function busEndedNotificationBody(Trip $trip): string
    {
        return $trip->trip_direction === 'return'
            ? 'The bus has arrived at the barangay.'
            : 'The bus has arrived at school.';
    }

    private function tripErrorResponse(Request $request, string $message, int $status = 422): RedirectResponse|JsonResponse
    {
        if ($this->shouldReturnJson($request)) {
            return response()->json([
                'message' => $message,
            ], $status);
        }

        return redirect()
            ->route('driver.dashboard')
            ->with('error', $message);
    }

    private function tripSuccessResponse(Request $request, string $message, ?Trip $trip): RedirectResponse|JsonResponse
    {
        if ($this->shouldReturnJson($request)) {
            return response()->json([
                'message' => $message,
                'trip' => $trip ? $this->tripPayload($trip) : null,
            ]);
        }

        return redirect()
            ->route('driver.dashboard')
            ->with('success', $message);
    }

    private function shouldReturnJson(Request $request): bool
    {
        return $request->expectsJson() || $request->is('api/*');
    }

    private function tripPayload(Trip $trip): array
    {
        return [
            'id' => $trip->id,
            'barangay_id' => $trip->barangay_id,
            'driver_id' => $trip->driver_id,
            'bus_id' => $trip->bus_id,
            'route_model_id' => $trip->route_model_id,
            'trip_status' => $trip->trip_status,
            'trip_direction' => $trip->trip_direction,
            'started_at' => $trip->started_at?->toIso8601String(),
            'last_location_at' => $trip->last_location_at?->toIso8601String(),
            'ended_at' => $trip->ended_at?->toIso8601String(),
            'notes' => $trip->notes,
        ];
    }
}
