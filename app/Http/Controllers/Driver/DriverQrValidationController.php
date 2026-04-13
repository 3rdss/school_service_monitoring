<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BoardingLog;
use App\Models\Driver;
use App\Models\StudentQrToken;
use App\Models\StudentWaitingState;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DriverQrValidationController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user->role !== 'driver') {
            abort(403, 'Unauthorized action.');
        }

        $driver = Driver::with('bus')
            ->where('user_id', $user->id)
            ->firstOrFail();

        if (!$driver->bus_id || !$driver->bus) {
            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'No bus is assigned to your account.');
        }

        $validated = $request->validate([
            'qr_token' => 'required|string|size:64',
        ]);

        $qrToken = StudentQrToken::with('student')
            ->where('token', $validated['qr_token'])
            ->first();

        if (!$qrToken) {
            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'QR token is invalid.');
        }

        if ($qrToken->used_at !== null) {
            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'QR token has already been used.');
        }

        if (!$qrToken->is_active) {
            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'QR token is inactive.');
        }

        if ($qrToken->expires_at <= now()) {
            $qrToken->update([
                'is_active' => false,
            ]);

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'QR token has expired.');
        }

        $student = $qrToken->student;

        if (!$student || $student->barangay_id !== $driver->barangay_id) {
            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'QR token does not belong to a valid student in your barangay.');
        }

        if ($student->status !== 'approved' || !$student->is_approved) {
            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'Student is not approved for boarding.');
        }

        $existingWaitingState = StudentWaitingState::where('student_id', $student->id)
            ->where('bus_id', $driver->bus_id)
            ->where('is_active', true)
            ->first();

        $boardingLog = BoardingLog::create([
            'barangay_id' => $driver->barangay_id,
            'student_id' => $student->id,
            'driver_id' => $driver->id,
            'bus_id' => $driver->bus_id,
            'route_model_id' => $driver->bus->route_id,
            'pickup_point_id' => $existingWaitingState?->pickup_point_id,
            'boarded_at' => now(),
            'boarding_status' => 'boarded',
            'scan_source' => 'qr_groundwork',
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
            'boarding_log_id' => $boardingLog->id,
            'action_type' => 'qr_boarding_validated',
            'description' => 'Driver validated student QR token and logged boarding.',
            'logged_at' => now(),
        ]);

        if ($existingWaitingState) {
            $existingWaitingState->update([
                'is_active' => false,
                'completed_at' => now(),
            ]);
        }

        return redirect()
            ->route('driver.dashboard')
            ->with('success', 'QR token validated and boarding logged successfully.');
    }
}