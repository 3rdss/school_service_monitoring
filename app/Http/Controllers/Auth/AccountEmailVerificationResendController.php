<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AccountEmailVerification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountEmailVerificationResendController extends Controller
{
    /**
     * Self-service resend from the Log In page. The reply is the same whether or not the address exists
     * or still needs confirming, so it cannot be used to discover accounts.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'Enter the email address you registered with.',
            'email.email' => 'Enter a valid email address, such as name@example.com.',
        ]);

        $user = User::whereIn('role', AccountEmailVerification::ROLES)
            ->where('email', $validated['email'])
            ->first();

        if (AccountEmailVerification::blocks($user)) {
            AccountEmailVerification::send($user);
        }

        return redirect()
            ->route('login')
            ->withInput(['email' => $validated['email']])
            ->with('status', 'If that email still needs to be confirmed, a new confirmation email was sent. Check your inbox and Spam folder.');
    }
}
