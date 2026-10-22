<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\URL;

final class CompanyAdminEmailVerification
{
    public const EXPIRES_IN_HOURS = 72;

    public const LOGIN_BLOCKED_MESSAGE = 'Your email address has not been confirmed yet. Open the confirmation email sent to your inbox (check Spam too) and click Confirm Email. If the link expired or you cannot find it, ask the Super Admin to resend it.';

    /** Only Company Admins must confirm their email; other roles are unaffected. */
    public static function blocks(?User $user): bool
    {
        return $user?->role === 'admin' && !$user->hasVerifiedEmail();
    }

    public static function url(User $admin): string
    {
        return URL::temporarySignedRoute(
            'company-admin.verification.verify',
            now()->addHours(self::EXPIRES_IN_HOURS),
            ['id' => $admin->getKey(), 'hash' => sha1($admin->getEmailForVerification())],
        );
    }
}
