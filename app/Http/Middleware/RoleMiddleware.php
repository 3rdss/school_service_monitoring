<?php

namespace App\Http\Middleware;

use App\Models\Driver;
use App\Models\Trip;
use App\Support\AccountEmailVerification;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        $user = Auth::user();

        if (!$user->is_active && !$this->inactiveDriverCanFinishActiveTrip($user, $role)) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Your account is inactive. Please contact the administrator.',
                ]);
        }

        if ($user->role !== $role) {
            abort(403, 'Unauthorized access.');
        }

        // Also ends a remembered or already-open Company Admin session after the Super Admin changes the email.
        if (AccountEmailVerification::blocks($user)) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors(['email' => AccountEmailVerification::loginBlockedMessage($user)])
                ->with('email_unconfirmed', true);
        }

        return $next($request);
    }

    private function inactiveDriverCanFinishActiveTrip($user, string $role): bool
    {
        if ($role !== 'driver' || $user->role !== 'driver') {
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
