<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePrivacyTermsAccepted
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        if (!in_array($user->role, ['driver', 'admin', 'super_admin'], true)) {
            return $next($request);
        }

        $currentVersion = config('privacy.terms_version');

        if (
            $user->privacy_terms_accepted_at === null ||
            $user->privacy_terms_version !== $currentVersion
        ) {
            return redirect()->route('privacy.accept');
        }

        return $next($request);
    }
}
