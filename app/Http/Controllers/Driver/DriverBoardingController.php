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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class DriverBoardingController extends Controller
{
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

        if (!$driver->bus_id || !$driver->bus) {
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

        $validated = $request->validate([
            'student_id_number' => ['required', 'digits:9'],
        ], [
            'student_id_number.digits' => 'Student ID number must be exactly 9 digits.',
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
                    'message' => 'No approved student was found with that Student ID Number in your barangay.',
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'No approved student was found with that Student ID Number in your barangay.');
        }

        $existingWaitingState = StudentWaitingState::where('student_id', $student->id)
            ->where('bus_id', $driver->bus_id)
            ->where('is_active', true)
            ->first();

        $pickupPointId = $existingWaitingState?->pickup_point_id;
        $routeModelId = $driver->bus->route_id;

        $activeTrip = Trip::where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->first();

        if ($activeTrip) {
            $alreadyBoarded = BoardingLog::where('student_id', $student->id)
                ->where('trip_id', $activeTrip->id)
                ->where('boarding_status', 'boarded')
                ->exists();

            if ($alreadyBoarded) {
                if ($this->shouldReturnJson($request)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Student already boarded for this trip.',
                    ], 422);
                }

                return redirect()
                    ->route('driver.dashboard')
                    ->with('error', 'Student already boarded for this trip.');
            }
        }

        $boardingLog = BoardingLog::create([
            'barangay_id' => $driver->barangay_id,
            'student_id' => $student->id,
            'driver_id' => $driver->id,
            'bus_id' => $driver->bus_id,
            'trip_id' => $activeTrip?->id,
            'route_model_id' => $routeModelId,
            'pickup_point_id' => $pickupPointId,
            'boarded_at' => now(),
            'boarding_status' => 'boarded',
            'scan_source' => 'manual',
        ]);

        AuditLog::create([
            'barangay_id' => $driver->barangay_id,
            'student_id' => $student->id,
            'driver_id' => $driver->id,
            'bus_id' => $driver->bus_id,
            'route_model_id' => $routeModelId,
            'pickup_point_id' => $pickupPointId,
            'trip_id' => $activeTrip?->id,
            'boarding_log_id' => $boardingLog->id,
            'action_type' => 'manual_boarding_logged',
            'description' => 'Student ' . $student->full_name . ' boarded '
                . $driver->bus->bus_name . ' after manual validation by Driver '
                . $driver->full_name . '.',
            'logged_at' => now(),
        ]);

        // Trigger 3: Notify parent about boarding confirmation
        $parents = ParentModel::where('student_id_number', $student->student_id_number)
            ->where('barangay_id', $student->barangay_id)
            ->where('is_approved', true)
            ->where('status', 'approved')
            ->get();

        $busName = $driver->bus?->bus_name ?? 'the bus';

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

        if ($existingWaitingState) {
            $existingWaitingState->update([
                'is_active' => false,
                'completed_at' => now(),
            ]);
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
                        'bus_id' => $driver->bus_id,
                        'bus_name' => $driver->bus?->bus_name,
                        'trip_id' => $activeTrip?->id,
                        'route_model_id' => $routeModelId,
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
}
