<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BoardingLog;
use App\Models\Driver;
use App\Models\StudentQrToken;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DriverQrValidationController extends Controller
{
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();

        if ($user->role !== 'driver') {
            abort(403, 'Unauthorized action.');
        }

        $driver = Driver::with('bus')
            ->where('user_id', $user->id)
            ->firstOrFail();

        if (!$driver->bus_id || !$driver->bus) {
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

        $scanSource = $validated['scan_source'] ?? 'manual';

        $qrToken = StudentQrToken::with('student')
            ->where('token', $validated['qr_token'])
            ->first();

        if (!$qrToken) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'QR token is invalid.',
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'QR token is invalid.');
        }

        if ($qrToken->used_at !== null) {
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

        if (!$qrToken->is_active) {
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

        if ($qrToken->expires_at <= now()) {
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

        $student = $qrToken->student;

        if (!$student || $student->barangay_id !== $driver->barangay_id) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'QR token does not belong to a valid student in your barangay.',
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'QR token does not belong to a valid student in your barangay.');
        }

        if ($student->status !== 'approved' || !$student->is_approved) {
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

        $existingWaitingState = StudentWaitingState::where('student_id', $student->id)
            ->where('bus_id', $driver->bus_id)
            ->where('is_active', true)
            ->first();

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
                if ($request->expectsJson()) {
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
            'route_model_id' => $driver->bus->route_id,
            'pickup_point_id' => $existingWaitingState?->pickup_point_id,
            'boarded_at' => now(),
            'boarding_status' => 'boarded',
            'scan_source' => $scanSource,
        ]);

        $qrToken->update([
            'used_at' => now(),
            'is_active' => false,
        ]);

        AuditLog::create([
            'barangay_id' => $driver->barangay_id,
            'student_id' => $student->id,
            'driver_id' => $driver->id,
            'bus_id' => $driver->bus_id,
            'route_model_id' => $driver->bus->route_id,
            'pickup_point_id' => $existingWaitingState?->pickup_point_id,
            'trip_id' => $activeTrip?->id,
            'boarding_log_id' => $boardingLog->id,
            'action_type' => 'qr_boarding_validated',
            'description' => 'Student ' . $student->full_name . ' boarded '
                . $driver->bus->bus_name . ' using QR validation by Driver '
                . $driver->full_name . '.',
            'logged_at' => now(),
        ]);

        if ($existingWaitingState) {
            $existingWaitingState->update([
                'is_active' => false,
                'completed_at' => now(),
            ]);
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
                    ],
                    'closed_waiting_state_id' => $existingWaitingState?->id,
                ],
            ]);
        }

        return redirect()
            ->route('driver.dashboard')
            ->with('success', 'QR token validated and boarding logged successfully.');
    }
}
