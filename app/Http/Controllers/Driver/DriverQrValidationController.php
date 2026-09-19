<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BoardingLog;
use App\Models\Driver;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\StudentQrToken;
use App\Models\StudentReusableQrCredential;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Services\NotificationEventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DriverQrValidationController extends Controller
{
    public function preview(Request $request): JsonResponse
    {
        $user = Auth::user();

        if ($user->role !== 'driver') {
            abort(403, 'Unauthorized action.');
        }

        $driver = Driver::with('bus.route')
            ->where('user_id', $user->id)
            ->firstOrFail();

        $activeTrip = Trip::with(['bus', 'route'])
            ->where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->first();

        if (!$activeTrip && !$driver->bus_id) {
            return response()->json([
                'success' => false,
                'message' => 'No bus is assigned to your account.',
            ], 422);
        }

        $validated = $request->validate([
            'qr_token' => 'required|string|size:64',
            'scan_source' => 'nullable|in:qr,manual',
        ]);

        $qrToken = StudentQrToken::with('student')
            ->where('token', $validated['qr_token'])
            ->first();

        $reusableQrCredential = $qrToken ? null : StudentReusableQrCredential::with('student.user')
            ->where('token_hash', StudentReusableQrCredential::hashToken($validated['qr_token']))
            ->whereNull('revoked_at')
            ->first();

        if (! $qrToken && ! $reusableQrCredential) {
            return response()->json([
                'success' => false,
                'message' => 'QR is invalid or no longer active. Ask the Student to show their current QR.',
            ], 422);
        }

        if ($qrToken && $qrToken->used_at !== null) {
            return response()->json([
                'success' => false,
                'message' => 'QR token has already been used.',
            ], 422);
        }

        if ($qrToken && ! $qrToken->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'QR token is inactive.',
            ], 422);
        }

        if ($qrToken && $qrToken->expires_at <= now()) {
            return response()->json([
                'success' => false,
                'message' => 'QR token has expired.',
            ], 422);
        }

        $student = $qrToken?->student ?? $reusableQrCredential?->student;

        if (!$student || $student->barangay_id !== $driver->barangay_id) {
            return response()->json([
                'success' => false,
                'message' => 'QR token does not belong to a valid student in your Company.',
            ], 422);
        }

        if ($student->status !== 'approved' || ! $student->is_approved || ! $student->user?->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Student is not approved for boarding.',
            ], 422);
        }

        if (!$activeTrip) {
            return response()->json([
                'success' => false,
                'message' => 'No active trip was found. Start a trip before validating QR boarding.',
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

        $existingWaitingState = StudentWaitingState::where('student_id', $student->id)
            ->where('bus_id', $activeTrip->bus_id)
            ->where('is_active', true)
            ->first();

        return response()->json([
            'success' => true,
            'message' => 'QR token verified. Review the student details before confirming boarding.',
            'data' => [
                'boarding_preview' => [
                    'student_name' => $student->full_name ?? '-',
                    'student_id_number' => $student->student_id_number ?? '-',
                    'pickup_point_name' => $existingWaitingState?->pickupPoint?->pickup_point_name ?? 'Not linked',
                    'boarding_status' => 'Ready to board',
                    'bus_name' => $activeTrip->bus?->bus_name ?? '-',
                    'route_name' => $activeTrip->route?->route_name ?? '-',
                    'trip_id' => $activeTrip->id,
                    'trip_direction' => $activeTrip->trip_direction,
                    'trip_direction_label' => $this->tripDirectionLabel($activeTrip->trip_direction),
                    'boarded_at' => 'Pending confirmation',
                    'scan_source' => $reusableQrCredential ? 'REUSABLE QR' : 'DYNAMIC QR',
                    'qr_type' => $reusableQrCredential ? 'reusable' : 'dynamic',
                    'boarding_log_id' => null,
                ],
            ],
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();

        if ($user->role !== 'driver') {
            abort(403, 'Unauthorized action.');
        }

        $driver = Driver::with('bus')
            ->where('user_id', $user->id)
            ->firstOrFail();

        $activeTrip = Trip::with(['bus', 'route'])
            ->where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->first();

        if (!$activeTrip && !$driver->bus_id) {
            if ($request->expectsJson()) {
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
            'qr_token' => 'required|string|size:64',
            'scan_source' => 'nullable|in:qr,manual',
        ]);

        // This endpoint accepts a verified QR credential. How the token reached
        // the endpoint (camera or typed/pasted fallback) does not make it a
        // non-QR boarding. Student-ID fallback uses DriverBoardingController.
        $scanSource = 'qr';

        $qrToken = StudentQrToken::with('student')
            ->where('token', $validated['qr_token'])
            ->first();

        $reusableQrCredential = $qrToken ? null : StudentReusableQrCredential::with('student.user')
            ->where('token_hash', StudentReusableQrCredential::hashToken($validated['qr_token']))
            ->whereNull('revoked_at')
            ->first();

        if (! $qrToken && ! $reusableQrCredential) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'QR is invalid or no longer active. Ask the Student to show their current QR.',
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'QR is invalid or no longer active. Ask the Student to show their current QR.');
        }

        if ($qrToken && $qrToken->used_at !== null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'QR token has already been used.',
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'QR token has already been used.');
        }

        if ($qrToken && ! $qrToken->is_active) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'QR token is inactive.',
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'QR token is inactive.');
        }

        if ($qrToken && $qrToken->expires_at <= now()) {
            $qrToken->update([
                'is_active' => false,
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'QR token has expired.',
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'QR token has expired.');
        }

        $student = $qrToken?->student ?? $reusableQrCredential?->student;

        if (!$student || $student->barangay_id !== $driver->barangay_id) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'QR token does not belong to a valid student in your Company.',
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'QR token does not belong to a valid student in your Company.');
        }

        if ($student->status !== 'approved' || ! $student->is_approved || ! $student->user?->is_active) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Student is not approved for boarding.',
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'Student is not approved for boarding.');
        }

        if (!$activeTrip) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No active trip was found. Start a trip before validating QR boarding.',
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'No active trip was found. Start a trip before validating QR boarding.');
        }

        $existingWaitingState = null;
        $boardingLog = null;

        $boardingResult = DB::transaction(function () use (
            $activeTrip,
            $student,
            $driver,
            $qrToken,
            $reusableQrCredential,
            $scanSource,
            &$existingWaitingState,
            &$boardingLog
        ): string {
            $lockedTrip = Trip::with(['bus', 'route'])
                ->whereKey($activeTrip->id)
                ->where('driver_id', $driver->id)
                ->where('trip_status', 'active')
                ->whereNull('ended_at')
                ->lockForUpdate()
                ->first();

            if (!$lockedTrip) {
                return 'trip_ended';
            }

            Student::whereKey($student->id)->lockForUpdate()->firstOrFail();

            $lockedQrToken = null;

            if ($reusableQrCredential) {
                $lockedReusableQrCredential = StudentReusableQrCredential::whereKey($reusableQrCredential->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedReusableQrCredential->revoked_at !== null) {
                    return 'credential_revoked';
                }
            } else {
                $lockedQrToken = StudentQrToken::whereKey($qrToken->id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            if ($lockedQrToken && $lockedQrToken->used_at !== null) {
                return 'token_used';
            }

            if ($lockedQrToken && ! $lockedQrToken->is_active) {
                return 'token_inactive';
            }

            if ($lockedQrToken && $lockedQrToken->expires_at <= now()) {
                $lockedQrToken->update(['is_active' => false]);

                return 'token_expired';
            }

            $alreadyBoarded = BoardingLog::where('student_id', $student->id)
                ->where('trip_id', $lockedTrip->id)
                ->where('boarding_status', 'boarded')
                ->exists();

            if ($alreadyBoarded) {
                return 'already_boarded';
            }

            $existingWaitingState = StudentWaitingState::where('student_id', $student->id)
                ->where('bus_id', $lockedTrip->bus_id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            $boardingLog = BoardingLog::create([
                'barangay_id' => $driver->barangay_id,
                'student_id' => $student->id,
                'driver_id' => $driver->id,
                'bus_id' => $lockedTrip->bus_id,
                'trip_id' => $lockedTrip->id,
                'route_model_id' => $lockedTrip->route_model_id,
                'pickup_point_id' => $existingWaitingState?->pickup_point_id,
                'boarded_at' => now(),
                'boarding_status' => 'boarded',
                'scan_source' => $reusableQrCredential ? 'qr_reusable' : $scanSource,
            ]);

            if ($lockedQrToken) {
                $lockedQrToken->update([
                    'used_at' => now(),
                    'is_active' => false,
                ]);
            } else {
                StudentQrToken::where('student_id', $student->id)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            AuditLog::create([
                'barangay_id' => $driver->barangay_id,
                'student_id' => $student->id,
                'driver_id' => $driver->id,
                'bus_id' => $lockedTrip->bus_id,
                'route_model_id' => $lockedTrip->route_model_id,
                'pickup_point_id' => $existingWaitingState?->pickup_point_id,
                'trip_id' => $lockedTrip->id,
                'boarding_log_id' => $boardingLog->id,
                'action_type' => 'qr_boarding_validated',
                'description' => 'Student ' . $student->full_name . ' boarded '
                    . ($lockedTrip->bus?->bus_name ?? 'the active trip bus')
                    . ($reusableQrCredential ? ' using reusable QR validation by Driver ' : ' using dynamic QR validation by Driver ')
                    . $driver->full_name . '.',
                'logged_at' => now(),
            ]);

            if ($existingWaitingState) {
                $existingWaitingState->update([
                    'is_active' => false,
                    'completed_at' => now(),
                ]);
            }

            return 'created';
        }, 3);

        if ($boardingResult !== 'created') {
            $message = match ($boardingResult) {
                'token_used' => 'QR token has already been used.',
                'token_inactive' => 'QR token is inactive.',
                'token_expired' => 'QR token has expired.',
                'credential_revoked' => 'Reusable QR has been replaced or revoked.',
                'already_boarded' => 'Student already boarded for this trip.',
                default => 'No active trip was found. Start a trip before validating QR boarding.',
            };

            if ($request->expectsJson()) {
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

        $busName = $activeTrip->bus?->bus_name ?? 'the bus';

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
                    tripId: $activeTrip->id,
                    pickupPointId: $existingWaitingState?->pickup_point_id,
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
                        tripId: $activeTrip->id,
                        pickupPointId: $existingWaitingState?->pickup_point_id,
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

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'QR token validated and boarding logged successfully.',
                'data' => [
                    'boarding_log' => [
                        'id' => $boardingLog->id,
                        'student_name' => $student->full_name ?? '—',
                        'pickup_point_name' => $existingWaitingState?->pickupPoint?->pickup_point_name ?? '—',
                        'boarded_at' => optional($boardingLog->boarded_at)->format('Y-m-d h:i A') ?? '—',
                        'boarding_status' => ucfirst($boardingLog->boarding_status),
                        'scan_source' => $boardingLog->scan_source,
                        'scan_source_label' => $boardingLog->scan_source_label,
                    ],
                    'boarding_confirmation' => [
                        'student_name' => $student->full_name ?? '-',
                        'student_id_number' => $student->student_id_number ?? '-',
                        'pickup_point_name' => $existingWaitingState?->pickupPoint?->pickup_point_name ?? 'Not linked',
                        'boarding_status' => ucfirst($boardingLog->boarding_status),
                        'bus_name' => $activeTrip->bus?->bus_name ?? '-',
                        'route_name' => $activeTrip->route?->route_name ?? '-',
                        'trip_id' => $activeTrip->id,
                        'trip_direction' => $activeTrip->trip_direction,
                        'trip_direction_label' => $this->tripDirectionLabel($activeTrip->trip_direction),
                        'boarded_at' => optional($boardingLog->boarded_at)->format('M d, Y h:i A') ?? '-',
                        'scan_source' => $this->scanSourceLabel($boardingLog->scan_source),
                        'boarding_log_id' => $boardingLog->id,
                    ],
                    'closed_waiting_state_id' => $existingWaitingState?->id,
                ],
            ]);
        }

        return redirect()
            ->route('driver.dashboard')
            ->with('success', 'QR token validated and boarding logged successfully.');
    }

    private function tripDirectionLabel(?string $direction): string
    {
        return match ($direction) {
            'outbound' => 'Outbound',
            'return' => 'Return',
            default => 'No active trip',
        };
    }

    private function scanSourceLabel(?string $source): string
    {
        return match (strtolower((string) $source)) {
            'qr_reusable' => 'Reusable QR',
            'qr' => 'Dynamic QR',
            'manual' => 'Manual Confirmation',
            default => strtoupper((string) ($source ?: 'qr')),
        };
    }
}
