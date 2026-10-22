<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CompanyAdminEmailVerificationController extends Controller
{
    public function __invoke(Request $request, string $id, string $hash): RedirectResponse
    {
        $admin = User::where('role', 'admin')->find($id);

        // The hash ties the link to the current email, so a link sent before an email change stops working.
        if (!$request->hasValidSignature()
            || !$admin
            || !hash_equals(sha1($admin->getEmailForVerification()), $hash)) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'This confirmation link is invalid or has expired. Please ask the Super Admin to resend the confirmation email.']);
        }

        if (!$admin->hasVerifiedEmail()) {
            $admin->markEmailAsVerified();
        }

        return redirect()
            ->route('login')
            ->with('status', 'Your email address has been confirmed. You may now log in.');
    }
}
