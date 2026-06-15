<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FcmToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileFcmTokenController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $requiresRegistrationApproval = in_array($user->role, ['student', 'parent'], true);
        $hasRegistrationApproval = $user->is_approved && $user->approval_status === 'approved';

        if ($requiresRegistrationApproval && !$hasRegistrationApproval) {
            return response()->json([
                'message' => 'Approval is required before this device can receive mobile notifications.',
            ], 403);
        }

        $validated = $request->validate([
            'token' => ['required', 'string', 'max:4096'],
            'device_type' => ['nullable', 'string', 'max:50'],
        ]);

        $fcmToken = FcmToken::updateOrCreate(
            ['token' => $validated['token']],
            [
                'user_id' => $user->id,
                'device_type' => $validated['device_type'] ?? 'mobile',
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'message' => 'Mobile FCM token saved successfully.',
            'data' => [
                'id' => $fcmToken->id,
                'user_id' => $fcmToken->user_id,
                'device_type' => $fcmToken->device_type,
                'last_used_at' => $fcmToken->last_used_at?->toIso8601String(),
            ],
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:4096'],
        ]);

        $deleted = FcmToken::where('token', $validated['token'])
            ->where('user_id', $request->user()->id)
            ->delete();

        return response()->json([
            'message' => 'Mobile FCM token removed successfully.',
            'deleted' => $deleted > 0,
        ]);
    }
}
