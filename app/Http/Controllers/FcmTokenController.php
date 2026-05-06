<?php

namespace App\Http\Controllers;

use App\Models\FcmToken;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class FcmTokenController extends Controller
{
    /**
     * Store or update an FCM token for the authenticated user.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'token' => 'required|string',
            'device_type' => 'nullable|string|max:50',
        ]);

        // If the token already exists, updateOrCreate will update the user_id 
        // and the last_used_at timestamp. This prevents duplicate token records.
        $fcmToken = FcmToken::updateOrCreate(
            ['token' => $request->token],
            [
                'user_id' => Auth::id(),
                'device_type' => $request->device_type ?? 'web',
                'last_used_at' => now(),
            ]
        );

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

        return response()->json([
            'message' => 'Token removed successfully'
        ]);
    }
}
