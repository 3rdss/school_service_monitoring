<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\User;
use App\Services\RegistrationAlertService;
use App\Support\AccountEmailVerification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountEmailVerificationController extends Controller
{
    public function __invoke(Request $request, string $id, string $hash, RegistrationAlertService $alerts): RedirectResponse
    {
        $user = User::whereIn('role', AccountEmailVerification::ROLES)->find($id);

        // The hash ties the link to the current email, so a link sent before an email change stops working.
        if (!$request->hasValidSignature()
            || !$user
            || !hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => $user?->role === 'admin'
                    ? 'This confirmation link is invalid or has expired. Please ask the Super Admin to resend the confirmation email.'
                    : 'This confirmation link is invalid or has expired. Use Resend confirmation email below to get a new link.'])
                ->with('email_unconfirmed', true);
        }

        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            $this->alertCompanyAdmins($user, $alerts);
        }

        return redirect()
            ->route('login')
            ->with('status', in_array($user->role, ['student', 'parent'], true)
                ? 'Your email address has been confirmed. Your registration is now under review by your Company. You may log in to follow its status.'
                : 'Your email address has been confirmed. You may now log in.');
    }

    /** Pending registrations reach the Company Admin only after the email is confirmed. */
    private function alertCompanyAdmins(User $user, RegistrationAlertService $alerts): void
    {
        if ($user->role === 'student') {
            $student = Student::where('user_id', $user->id)->where('status', 'pending')->first();
            if ($student) {
                $alerts->notifyStudentRegistration($student);
            }
        }

        if ($user->role === 'parent') {
            $parent = ParentModel::where('user_id', $user->id)->where('status', 'pending')->first();
            if ($parent) {
                $alerts->notifyParentRegistration($parent);
            }
        }
    }
}
