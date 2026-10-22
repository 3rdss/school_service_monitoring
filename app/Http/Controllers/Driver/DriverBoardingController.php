<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BoardingLog;
use App\Models\Driver;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Services\NotificationEventService;
use App\Services\StudentWaitingStateLifecycleService;
use App\Support\StudentIdNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DriverBoardingController extends Controller
{
    public function preview(Request $request): JsonResponse
    {
        $user = $request->user() ?? Auth::user();

        if ($user->role !== 'driver') {
            return response()->json([
                'success' => false,
                'message' => 'Only driver accounts can access this endpoint.',
            ], 403);
        }

        $driver = Driver::with('bus.route')
            ->where('user_id', $user->id)
            ->first();

        if (!$driver) {
            return response()->json([
                'success' => false,
                'message' => 'No driver profile was found for this account.',
            ], 404);
        }

        $activeTrip = Trip::with(['bus', 'route'])
            ->where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->first();

        $operationalBusId = $activeTrip?->bus_id ?? $driver->bus_id;
        $operationalRouteModelId = $activeTrip?->route_model_id ?? $driver->bus?->route_id;
        $operationalBusName = $activeTrip?->bus?->bus_name ?? $driver->bus?->bus_name ?? 'the bus';
        $operationalRouteName = $activeTrip?->route?->route_name ?? $driver->bus?->route?->route_name ?? 'N/A';

        if (!$operationalBusId) {
            return response()->json([
                'success' => false,
                'message' => 'No bus is assigned to your account.',
            ], 422);
        }

        if (!$operationalRouteModelId) {
            return response()->json([
                'success' => false,
                'message' => 'No route is assigned to this bus.',
            ], 422);
        }

        if (!$activeTrip) {
            return response()->json([
                'success' => false,
                'message' => 'Start an active trip before using non-QR fallback boarding.',
            ], 422);
        }

        $request->merge(['student_id_number' => StudentIdNumber::normalize($request->input('student_id_number'))]);
        $validated = $request->validate([
            'student_id_number' => ['required', StudentIdNumber::RULE],
        ], [
            'student_id_number.regex' => StudentIdNumber::MESSAGE,
        ]);

        $student = Student::where('student_id_number', $validated['student_id_number'])
            ->where('barangay_id', $driver->barangay_id)
            ->where('status', 'approved')
            ->where('is_approved', true)
            ->first();

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'No approved student was found with that Student ID Number in your Company.',
            ], 422);
        }

        $alreadyBoarded = BoardingLog::where('student_id', $student->id)
            ->where('trip_id', $activeTrip->id)
            ->where('boarding_status', 'boarded')
            ->exists();

        if ($alreadyBoarded) {
            return response()->json([
                'success' => false,
                'message' => 'Student already boarded for this trip.',
            ], 422);
        }

        $existingWaitingState = StudentWaitingState::with('pickupPoint')
            ->where('student_id', $student->id)
            ->where('bus_id', $operationalBusId)
            ->where('is_active', true)
            ->first();

        return response()->json([
            'success' => true,
            'message' => 'Student found. Review before confirming non-QR fallback boarding.',
            'data' => [
                'boarding_preview' => [
                    'student_name' => $student->full_name,
                    'student_id_number' => $student->student_id_number,
                    'pickup_point_name' => $existingWaitingState?->pickupPoint?->pickup_point_name ?? 'Not linked',
                    'bus_name' => $operationalBusName,
                    'route_name' => $operationalRouteName,
                    'trip_id' => $activeTrip->id,
                    'trip_direction' => $this->formatTripDirection($activeTrip->trip_direction),
                    'boarding_status' => 'Pending confirmation',
                    'source' => 'Non-QR fallback',
                ],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user() ?? Auth::user();

        if ($user->role !== 'driver') {
            if ($this->shouldReturnJson($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Only driver accounts can access this mobile endpoint.',
                ], 403);
            }

            abort(403, 'Unauthorized action.');
        }

        $driver = Driver::with('bus')
            ->where('user_id', $user->id)
            ->first();

        if (!$driver) {
            if ($this->shouldReturnJson($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No driver profile was found for this account.',
                ], 404);
            }

            abort(404, 'No driver profile was found for this account.');
        }

        $activeTrip = Trip::with('bus')
            ->where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->first();

        $operationalBusId = $activeTrip?->bus_id ?? $driver->bus_id;
        $operationalRouteModelId = $activeTrip?->route_model_id ?? $driver->bus?->route_id;
        $operationalBusName = $activeTrip?->bus?->bus_name ?? $driver->bus?->bus_name ?? 'the bus';

        if (!$operationalBusId) {
            if ($this->shouldReturnJson($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No bus is assigned to your account.',
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'No bus is assigned to your account.');
        }

        if (!$operationalRouteModelId) {
            if ($this->shouldReturnJson($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No route is assigned to this bus.',
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'No route is assigned to this bus.');
        }

        if (!$activeTrip) {
            if ($this->shouldReturnJson($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Start an active trip before using non-QR fallback boarding.',
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'Start an active trip before using non-QR fallback boarding.');
        }

        $request->merge(['student_id_number' => StudentIdNumber::normalize($request->input('student_id_number'))]);
        $validated = $request->validate([
            'student_id_number' => ['required', StudentIdNumber::RULE],
        ], [
            'student_id_number.regex' => StudentIdNumber::MESSAGE,
        ]);

        $student = Student::where('student_id_number', $validated['student_id_number'])
            ->where('barangay_id', $driver->barangay_id)
            ->where('status', 'approved')
            ->where('is_approved', true)
            ->first();

        if (!$student) {
            if ($this->shouldReturnJson($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No approved student was found with that Student ID Number in your Company.',
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'No approved student was found with that Student ID Number in your Company.');
        }

        $existingWaitingState = null;
        $pickupPointId = null;
        $boardingLog = null;

        $boardingResult = DB::transaction(function () use (
            $activeTrip,
            $student,
            $driver,
            $operationalBusId,
            $operationalRouteModelId,
            $operationalBusName,
            &$existingWaitingState,
            &$pickupPointId,
            &$boardingLog
        ): string {
            $lockedTrip = Trip::whereKey($activeTrip->id)
                ->where('driver_id', $driver->id)
                ->where('trip_status', 'active')
                ->whereNull('ended_at')
                ->lockForUpdate()
                ->first();

            if (!$lockedTrip) {
                return 'trip_ended';
            }

            Student::whereKey($student->id)->lockForUpdate()->firstOrFail();

            $alreadyBoarded = BoardingLog::where('student_id', $student->id)
                ->where('trip_id', $lockedTrip->id)
                ->where('boarding_status', 'boarded')
                ->exists();

            if ($alreadyBoarded) {
                return 'already_boarded';
            }

            $existingWaitingState = StudentWaitingState::where('student_id', $student->id)
                ->where('bus_id', $operationalBusId)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();
            $pickupPointId = $existingWaitingState?->pickup_point_id;

            $boardingLog = BoardingLog::create([
                'barangay_id' => $driver->barangay_id,
                'student_id' => $student->id,
                'driver_id' => $driver->id,
                'bus_id' => $operationalBusId,
                'trip_id' => $lockedTrip->id,
                'route_model_id' => $operationalRouteModelId,
                'pickup_point_id' => $pickupPointId,
                'boarded_at' => now(),
                'boarding_status' => 'boarded',
                'scan_source' => 'manual',
            ]);

            AuditLog::create([
                'barangay_id' => $driver->barangay_id,
                'student_id' => $student->id,
                'driver_id' => $driver->id,
                'bus_id' => $operationalBusId,
                'route_model_id' => $operationalRouteModelId,
                'pickup_point_id' => $pickupPointId,
                'trip_id' => $lockedTrip->id,
                'boarding_log_id' => $boardingLog->id,
                'action_type' => 'manual_boarding_logged',
                'description' => 'Student ' . $student->full_name . ' boarded '
                    . $operationalBusName . ' after manual validation by Driver '
                    . $driver->full_name . '.',
                'logged_at' => now(),
            ]);

            if ($existingWaitingState) {
                app(StudentWaitingStateLifecycleService::class)->close(
                    $existingWaitingState,
                    StudentWaitingStateLifecycleService::STATUS_BOARDED
                );
            }

            return 'created';
        }, 3);

        if ($boardingResult !== 'created') {
            $message = $boardingResult === 'already_boarded'
                ? 'Student already boarded for this trip.'
                : 'Start an active trip before using non-QR fallback boarding.';

            if ($this->shouldReturnJson($request)) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', $message);
        }

        // Trigger 3: Notify parent about boarding confirmation
        $parents = ParentModel::where('student_id_number', $student->student_id_number)
            ->where('barangay_id', $student->barangay_id)
            ->where('is_approved', true)
            ->where('status', 'approved')
            ->get();

        $busName = $operationalBusName;

        if ($student->user_id) {
            try {
                app(NotificationEventService::class)->sendOnce(
                    barangayId: (int) $student->barangay_id,
                    userId: (int) $student->user_id,
                    type: NotificationEventService::TYPE_STUDENT_BOARDING_CONFIRMATION,
                    title: 'Boarding Confirmed',
                    body: "Your boarding has been confirmed for {$busName}.",
                    data: [
                        'type' => NotificationEventService::TYPE_STUDENT_BOARDING_CONFIRMATION,
                        'boarding_log_id' => (string) $boardingLog->id,
                        'student_id' => (string) $student->id,
                        'click_action' => '/student/dashboard',
                    ],
                    tripId: $activeTrip?->id,
                    pickupPointId: $pickupPointId,
                    studentId: $student->id,
                );
            } catch (\Exception $e) {
                Log::error("[FCM Trigger] Failed to notify student about boarding: " . $e->getMessage(), [
                    'boarding_log_id' => $boardingLog->id,
                    'student_id' => $student->id,
                    'user_id' => $student->user_id,
                ]);
            }
        }

        foreach ($parents as $parentModel) {
            if ($parentModel->user_id) {
                try {
                    app(NotificationEventService::class)->sendOnce(
                        barangayId: (int) $student->barangay_id,
                        userId: (int) $parentModel->user_id,
                        type: NotificationEventService::TYPE_BOARDING_CONFIRMATION,
                        title: 'Boarding Confirmation',
                        body: "Your child, {$student->full_name}, has boarded {$busName}.",
                        data: [
                            'type' => NotificationEventService::TYPE_BOARDING_CONFIRMATION,
                            'boarding_log_id' => (string) $boardingLog->id,
                            'student_id' => (string) $student->id,
                            'click_action' => '/parent/dashboard',
                        ],
                        tripId: $activeTrip?->id,
                        pickupPointId: $pickupPointId,
                        studentId: $student->id,
                        parentId: $parentModel->id,
                    );
                } catch (\Exception $e) {
                    Log::error("[FCM Trigger] Failed to notify parent: " . $e->getMessage(), [
                        'boarding_log_id' => $boardingLog->id,
                        'parent_id' => $parentModel->id,
                        'user_id' => $parentModel->user_id,
                    ]);
                }
            }
        }

        if ($this->shouldReturnJson($request)) {
            return response()->json([
                'success' => true,
                'message' => 'Boarding logged successfully.',
                'data' => [
                    'boarding_log' => [
                        'id' => $boardingLog->id,
                        'student_id' => $student->id,
                        'student_name' => $student->full_name,
                        'student_id_number' => $student->student_id_number,
                        'driver_id' => $driver->id,
                        'bus_id' => $operationalBusId,
                        'bus_name' => $operationalBusName,
                        'trip_id' => $activeTrip?->id,
                        'route_model_id' => $operationalRouteModelId,
                        'pickup_point_id' => $pickupPointId,
                        'boarding_status' => $boardingLog->boarding_status,
                        'scan_source' => $boardingLog->scan_source,
                        'boarded_at' => optional($boardingLog->boarded_at)?->toIso8601String(),
                    ],
                    'closed_waiting_state_id' => $existingWaitingState?->id,
                ],
            ]);
        }

        return redirect()
            ->route('driver.dashboard')
            ->with('success', 'Boarding logged successfully.');
    }

    private function shouldReturnJson(Request $request): bool
    {
        return $request->expectsJson() || $request->is('api/*');
    }

    private function formatTripDirection(?string $direction): string
    {
        return match ($direction) {
            'outbound' => 'Outbound (Barangay to School)',
            'return' => 'Return (School to Barangay)',
            default => 'N/A',
        };
    }
}
