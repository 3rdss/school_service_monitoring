<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\Trip;
use App\Models\User;
use App\Support\AccountEmailVerification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class MobileAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (!$user->is_active && !$this->inactiveDriverCanFinishActiveTrip($user)) {
            throw ValidationException::withMessages([
                'email' => ['This account is inactive. Please contact your administrator.'],
            ]);
        }

        if (AccountEmailVerification::blocks($user)) {
            throw ValidationException::withMessages([
                'email' => [AccountEmailVerification::loginBlockedMessage($user, mobile: true)],
            ]);
        }

        if (!in_array($user->role, ['student', 'parent', 'driver', 'admin', 'super_admin'], true)) {
            abort(403, 'This account role is not supported by the mobile API.');
        }

        $token = $user->createToken(
            $validated['device_name'] ?? 'mobile-device',
            ['mobile:' . $user->role]
        )->plainTextToken;

        return response()->json($this->mobileUserPayload($user, $token));
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($this->mobileUserPayload($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }

    private function mobileUserPayload(User $user, ?string $token = null): array
    {
        $payload = [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'first_name' => $user->first_name,
                'middle_name' => $user->middle_name,
                'last_name' => $user->last_name,
                'suffix' => $user->suffix,
                'email' => $user->email,
                'role' => $user->role,
                'barangay_id' => $user->barangay_id,
                'contact_number' => $user->contact_number,
                'approval_status' => $user->approval_status,
                'is_approved' => (bool) $user->is_approved,
                'is_active' => (bool) $user->is_active,
            ],
            'profile' => $this->profilePayload($user),
            'privacy_terms' => $user->mobilePrivacyTermsPayload(),
        ];

        if ($token !== null) {
            $payload['token'] = $token;
            $payload['token_type'] = 'Bearer';
        }

        return $payload;
    }

    private function profilePayload(User $user): ?array
    {
        return match ($user->role) {
            'student' => $this->studentProfilePayload($user),
            'parent' => $this->parentProfilePayload($user),
            'driver' => $this->driverProfilePayload($user),
            default => null,
        };
    }

    private function studentProfilePayload(User $user): ?array
    {
        $student = Student::where('user_id', $user->id)->first();

        if (!$student) {
            return null;
        }

        return [
            'id' => $student->id,
            'full_name' => $student->full_name,
            'student_id_number' => $student->student_id_number,
            'course' => $student->course,
            'year_level' => $student->year_level,
            // Additive: legacy rows without a level are College; grade_level is null for College.
            'education_level' => $student->education_level ?? 'college',
            'grade_level' => $student->grade_level,
            'status' => $student->status,
            'is_approved' => (bool) $student->is_approved,
        ];
    }

    private function parentProfilePayload(User $user): ?array
    {
        $parent = ParentModel::where('user_id', $user->id)->first();

        if (!$parent) {
            return null;
        }

        return [
            'id' => $parent->id,
            'full_name' => $parent->full_name,
            'student_id_number' => $parent->student_id_number,
            'relationship' => $parent->relationship,
            'status' => $parent->status,
            'is_approved' => (bool) $parent->is_approved,
        ];
    }

    private function driverProfilePayload(User $user): ?array
    {
        $driver = Driver::where('user_id', $user->id)->first();

        if (!$driver) {
            return null;
        }

        return [
            'id' => $driver->id,
            'full_name' => $driver->full_name,
            'bus_id' => $driver->bus_id,
            'is_active' => (bool) $driver->is_active,
        ];
    }

    private function inactiveDriverCanFinishActiveTrip(User $user): bool
    {
        if ($user->role !== 'driver') {
            return false;
        }

        $driver = Driver::where('user_id', $user->id)->first();

        if (!$driver) {
            return false;
        }

        return Trip::where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->exists();
    }
}
