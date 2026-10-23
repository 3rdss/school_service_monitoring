<?php

namespace App\Support;

use App\Mail\AccountVerificationMail;
use App\Mail\CompanyAdminVerificationMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Email confirmation for every account that signs in to a Company: Company Admins, Drivers,
 * Students, and Parents. The Super Admin is not affected.
 */
final class AccountEmailVerification
{
    public const EXPIRES_IN_HOURS = 72;

    public const ROLES = ['admin', 'driver', 'student', 'parent'];

    public const COMPANY_ADMIN_BLOCKED_MESSAGE = 'Your email address has not been confirmed yet. Open the confirmation email sent to your inbox (check Spam too) and click Confirm Email. If the link expired or you cannot find it, ask the Super Admin to resend it.';

    public const ACCOUNT_BLOCKED_MESSAGE = 'Your email address has not been confirmed yet. Open the confirmation email sent to your inbox (check Spam too) and click Confirm Email. If the link expired or you cannot find it, use Resend confirmation email below.';

    public const MOBILE_ACCOUNT_BLOCKED_MESSAGE = 'Your email address has not been confirmed yet. Open the confirmation email sent to your inbox (check Spam too) and click Confirm Email. If the link expired, use Resend confirmation email on the website Log In page.';

    public static function requiresConfirmation(?User $user): bool
    {
        return $user !== null && in_array($user->role, self::ROLES, true);
    }

    public static function blocks(?User $user): bool
    {
        return self::requiresConfirmation($user) && !$user->hasVerifiedEmail();
    }

    public static function loginBlockedMessage(User $user, bool $mobile = false): string
    {
        if ($user->role === 'admin') {
            return self::COMPANY_ADMIN_BLOCKED_MESSAGE;
        }

        return $mobile ? self::MOBILE_ACCOUNT_BLOCKED_MESSAGE : self::ACCOUNT_BLOCKED_MESSAGE;
    }

    public static function url(User $user): string
    {
        return URL::temporarySignedRoute(
            'account.verification.verify',
            now()->addHours(self::EXPIRES_IN_HOURS),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())],
        );
    }

    /**
     * After a Student, Parent, or Driver changes their own email: clear the confirmation, revoke mobile
     * tokens, email a link to the new address, and sign them out until they confirm it.
     */
    public static function reconfirmAndSignOut(Request $request, User $user): RedirectResponse
    {
        $user->forceFill(['email_verified_at' => null])->save();
        $user->tokens()->delete();
        $sent = self::send($user, AccountVerificationMail::PURPOSE_EMAIL_CHANGED);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->withInput(['email' => $user->email])
            ->with('status', $sent
                ? "Your changes were saved. We sent a confirmation link to {$user->email}. Confirm your new email address, then log in again."
                : 'Your changes were saved, but the confirmation email could not be sent. Use Resend confirmation email below.')
            ->with('email_unconfirmed', true);
    }

    /**
     * Email a fresh confirmation link. Returns false (and logs without personal data) if mail fails,
     * so the caller can show a warning; the account itself is always kept.
     */
    public static function send(User $user, string $purpose = AccountVerificationMail::PURPOSE_RESEND): bool
    {
        $companyName = $user->barangay?->name ?? 'your Company';

        try {
            $mail = $user->role === 'admin'
                ? new CompanyAdminVerificationMail(
                    recipientName: $user->display_name,
                    companyName: $companyName,
                    verificationUrl: self::url($user),
                    signInUrl: route('login'),
                )
                : new AccountVerificationMail(
                    recipientName: $user->display_name,
                    role: (string) $user->role,
                    companyName: $companyName,
                    verificationUrl: self::url($user),
                    signInUrl: route('login'),
                    purpose: $purpose,
                );

            Mail::to($user->email)->send($mail);

            return true;
        } catch (Throwable $exception) {
            Log::warning('Account confirmation email could not be sent.', [
                'user_id' => $user->id,
                'role' => $user->role,
                'company_id' => $user->barangay_id,
                'exception_class' => $exception::class,
            ]);

            return false;
        }
    }
}
