<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentQrToken;
use App\Models\AuditLog;
use App\Services\ReusableQrCredentialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class MobileStudentQrController extends Controller
{
    public function show(Request $request, ReusableQrCredentialService $reusableQrService): JsonResponse
    {
        $user = Auth::user();

        if ($user->role !== 'student') {
            abort(403, 'Only student accounts can access this mobile endpoint.');
        }

        $student = Student::where('user_id', $user->id)->firstOrFail();

        if ($student->status !== 'approved' || !$student->is_approved) {
            return response()->json([
                'success' => true,
                'can_generate' => false,
                'message' => 'Only approved students can generate QR tokens.',
                'student' => $this->studentPayload($student),
                'active_qr_token' => null,
                'reusable_qr_credential' => null,
            ]);
        }

        $this->deactivateExpiredOrInvalidTokens($student);

        $activeQrToken = $this->activeQrToken($student);

        return response()->json([
            'success' => true,
            'can_generate' => true,
            'student' => $this->studentPayload($student),
            'active_qr_token' => $this->tokenPayload($activeQrToken),
            'reusable_qr_credential' => $reusableQrService->payload($reusableQrService->activeFor($student)),
        ]);
    }

    public function refresh(Request $request, ReusableQrCredentialService $reusableQrService): JsonResponse
    {
        $user = Auth::user();

        if ($user->role !== 'student') {
            abort(403, 'Only student accounts can access this mobile endpoint.');
        }

        $student = Student::where('user_id', $user->id)->firstOrFail();

        if ($student->status !== 'approved' || !$student->is_approved) {
            return response()->json([
                'success' => false,
                'message' => 'Only approved students can generate QR tokens.',
            ], 403);
        }

        StudentQrToken::where('student_id', $student->id)
            ->where('is_active', true)
            ->update([
                'is_active' => false,
            ]);

        $qrToken = StudentQrToken::create([
            'barangay_id' => $student->barangay_id,
            'student_id' => $student->id,
            'token' => hash('sha256', $student->id . '|' . Str::uuid() . '|' . now()->timestamp),
            'expires_at' => now()->addMinutes(2),
            'used_at' => null,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'QR token refreshed successfully.',
            'student' => $this->studentPayload($student),
            'active_qr_token' => $this->tokenPayload($qrToken),
            'reusable_qr_credential' => $reusableQrService->payload($reusableQrService->activeFor($student)),
        ], 201);
    }

    public function generateReusable(
        Request $request,
        ReusableQrCredentialService $reusableQrService
    ): JsonResponse {
        return $this->saveReusableCredential($request, $reusableQrService, false);
    }

    public function replaceReusable(
        Request $request,
        ReusableQrCredentialService $reusableQrService
    ): JsonResponse {
        return $this->saveReusableCredential($request, $reusableQrService, true);
    }

    private function saveReusableCredential(
        Request $request,
        ReusableQrCredentialService $reusableQrService,
        bool $replace
    ): JsonResponse {
        $user = Auth::user();

        if ($user->role !== 'student') {
            abort(403, 'Only student accounts can access this mobile endpoint.');
        }

        $student = Student::where('user_id', $user->id)->firstOrFail();

        if ($student->status !== 'approved' || ! $student->is_approved || ! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Only active and approved students can generate a reusable QR.',
            ], 403);
        }

        $existing = $reusableQrService->activeFor($student);
        $credential = $reusableQrService->generate($student, $replace);

        if (! $existing || $replace) {
            AuditLog::create([
                'barangay_id' => $student->barangay_id,
                'student_id' => $student->id,
                'action_type' => $replace ? 'student_reusable_qr_replaced' : 'student_reusable_qr_generated',
                'description' => $student->full_name.($replace
                    ? ' replaced the reusable QR credential. The previous QR is no longer valid.'
                    : ' generated a reusable QR credential.'),
                'logged_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => $replace
                ? 'Reusable QR replaced. The previous QR is no longer valid.'
                : ($existing ? 'Your reusable QR is ready to view.' : 'Reusable QR generated successfully.'),
            'student' => $this->studentPayload($student),
            'active_qr_token' => $this->tokenPayload($this->activeQrToken($student)),
            'reusable_qr_credential' => $reusableQrService->payload($credential),
        ], $existing && ! $replace ? 200 : 201);
    }

    private function deactivateExpiredOrInvalidTokens(Student $student): void
    {
        StudentQrToken::where('student_id', $student->id)
            ->where(function ($query): void {
                $query->where('expires_at', '<', now())
                    ->orWhere('is_active', false);
            })
            ->update([
                'is_active' => false,
            ]);
    }

    private function activeQrToken(Student $student): ?StudentQrToken
    {
        return StudentQrToken::where('student_id', $student->id)
            ->where('is_active', true)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();
    }

    private function studentPayload(Student $student): array
    {
        return [
            'id' => $student->id,
            'full_name' => $student->full_name,
            'student_id_number' => $student->student_id_number,
            'barangay_id' => $student->barangay_id,
            'approval_status' => $student->status,
            'is_approved' => (bool) $student->is_approved,
        ];
    }

    private function tokenPayload(?StudentQrToken $qrToken): ?array
    {
        if (!$qrToken) {
            return null;
        }

        return [
            'id' => $qrToken->id,
            'token' => $qrToken->token,
            'expires_at' => $qrToken->expires_at?->toIso8601String(),
            'expires_in_seconds' => max(0, now()->diffInSeconds($qrToken->expires_at, false)),
            'is_active' => (bool) $qrToken->is_active,
        ];
    }
}
