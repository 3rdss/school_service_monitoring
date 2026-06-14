<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobilePrivacyAgreementController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'privacy_terms' => $request->user()->mobilePrivacyTermsPayload(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'accepted' => ['required', 'accepted'],
        ]);

        $user = $request->user();
        $user->update([
            'privacy_terms_accepted_at' => now(),
            'privacy_terms_version' => config('privacy.terms_version'),
        ]);

        return response()->json([
            'message' => 'Privacy Notice & User Agreement accepted.',
            'privacy_terms' => $user->fresh()->mobilePrivacyTermsPayload(),
        ]);
    }
}
