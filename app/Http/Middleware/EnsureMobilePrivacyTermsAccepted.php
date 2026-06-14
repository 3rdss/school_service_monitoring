<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMobilePrivacyTermsAccepted
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $user->hasAcceptedCurrentPrivacyTerms()) {
            return $next($request);
        }

        return new JsonResponse([
            'message' => 'Accept the current Privacy Notice & User Agreement before continuing.',
            'privacy_terms' => $user->mobilePrivacyTermsPayload(),
        ], 403);
    }
}
