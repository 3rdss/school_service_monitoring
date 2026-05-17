<?php

namespace App\Http\Controllers\Firebase;

use App\Http\Controllers\Controller;
use App\Services\Firebase\FirebaseCustomTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class FirebaseTokenController extends Controller
{
    public function __construct(
        private FirebaseCustomTokenService $firebaseCustomTokenService
    ) {
    }

    public function issue(): JsonResponse
    {
        $user = Auth::user();

        abort_unless($user, 401, 'Unauthenticated.');

        $token = $this->firebaseCustomTokenService->createToken(
            'web_user_' . $user->id,
            [
                'user_id' => $user->id,
                'role' => $user->role,
                'barangay_id' => $user->barangay_id,
                'is_active' => (bool) $user->is_active,
                'is_approved' => (bool) $user->is_approved,
                'approval_status' => $user->approval_status,
            ]
        );

        return response()->json([
            'custom_token' => $token,
            'firebase' => [
                'apiKey' => config('firebase.web.api_key'),
                'authDomain' => config('firebase.web.auth_domain'),
                'projectId' => config('firebase.project_id'),
                'appId' => config('firebase.web.app_id'),
                'messagingSenderId' => config('firebase.web.messaging_sender_id'),
            ],
        ]);
    }
}
