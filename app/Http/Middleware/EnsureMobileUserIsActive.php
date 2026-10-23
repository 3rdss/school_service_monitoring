<?php

namespace App\Http\Middleware;

use App\Models\Driver;
use App\Models\Trip;
use App\Support\AccountEmailVerification;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMobileUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && !$user->is_active && !$this->inactiveDriverCanFinishActiveTrip($user)) {
            return response()->json([
                'message' => 'This account is inactive. Please contact your administrator.',
            ], 403);
        }

        if (AccountEmailVerification::blocks($user)) {
            return response()->json([
                'message' => AccountEmailVerification::loginBlockedMessage($user, mobile: true),
            ], 403);
        }

        return $next($request);
    }

    private function inactiveDriverCanFinishActiveTrip($user): bool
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
