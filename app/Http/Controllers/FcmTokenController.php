<?php

namespace App\Http\Controllers;

use App\Models\FcmToken;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class FcmTokenController extends Controller
{
    public function serviceWorkerConfig()
    {
        $config = [
            'apiKey' => config('firebase.web.api_key'),
            'authDomain' => config('firebase.web.auth_domain'),
            'projectId' => config('firebase.project_id'),
            'messagingSenderId' => config('firebase.web.messaging_sender_id'),
            'appId' => config('firebase.web.app_id'),
        ];

        return response('self.firebaseMessagingConfig = ' . json_encode($config, JSON_UNESCAPED_SLASHES) . ';', 200)
            ->header('Content-Type', 'application/javascript; charset=UTF-8')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
    }

    /**
     * Store or update an FCM token for the authenticated user.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $requiresRegistrationApproval = in_array($user->role, ['student', 'parent'], true);
        $hasRegistrationApproval = $user->is_approved && $user->approval_status === 'approved';

        if ($requiresRegistrationApproval && !$hasRegistrationApproval) {
            return response()->json([
                'message' => 'Approval is required before this device can receive notifications.',
            ], 403);
        }

        $request->validate([
            'token' => 'required|string',
            'device_type' => 'nullable|string|max:50',
        ]);

        // If the token already exists, updateOrCreate will update the user_id 
        // and the last_used_at timestamp. This prevents duplicate token records.
        $fcmToken = FcmToken::updateOrCreate(
            ['token' => $request->token],
            [
                'user_id' => $user->id,
                'device_type' => $request->device_type ?? 'web',
                'last_used_at' => now(),
            ]
        );

        $request->session()->put('fcm_token', $request->token);

        return response()->json([
            'message' => 'Token saved successfully',
            'data' => $fcmToken
        ]);
    }

    /**
     * Optional: Delete a token (e.g., on logout)
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->validate([
            'token' => 'required|string',
        ]);

        FcmToken::where('token', $request->token)
            ->where('user_id', Auth::id())
            ->delete();

        if ($request->session()->get('fcm_token') === $request->token) {
            $request->session()->forget('fcm_token');
        }

        return response()->json([
            'message' => 'Token removed successfully'
        ]);
    }
}
