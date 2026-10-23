<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\FcmToken;
use App\Models\Driver;
use App\Models\Trip;
use App\Support\AccountEmailVerification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        return response()
            ->view('auth.login')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = Auth::user();

        if (!$user->is_active && !$this->inactiveDriverCanFinishActiveTrip($user)) {
            Auth::logout();

            return back()->withErrors([
                'email' => 'Your account is inactive. Please contact the administrator.',
            ]);
        }

        if (AccountEmailVerification::blocks($user)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withInput($request->only('email'))
                ->withErrors(['email' => AccountEmailVerification::loginBlockedMessage($user)])
                ->with('email_unconfirmed', true);
        }

        if (!$user->is_active) {
            session()->flash(
                'warning',
                'Your account is inactive. Please finish and end the current trip. Access will be blocked after the trip ends.'
            );
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $fcmToken = $request->session()->pull('fcm_token');
        $userId = Auth::id();

        if ($fcmToken && $userId) {
            FcmToken::where('token', $fcmToken)
                ->where('user_id', $userId)
                ->delete();
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')
            ->withHeaders([
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);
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
