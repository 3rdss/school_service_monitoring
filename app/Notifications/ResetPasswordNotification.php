<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Lang;

class ResetPasswordNotification extends BaseResetPassword
{
    /**
     * Build the mail representation of the notification.
     *
     * We override only the visual presentation of the email.
     * The token, reset URL generation, and expiry behavior are
     * inherited unchanged from the Laravel framework base class.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable): MailMessage
    {
        // Build the reset URL using the same logic as the framework base class.
        $resetUrl = $this->resetUrl($notifiable);

        // Read the configured expiry from auth config — same source the framework uses.
        $expiresInMinutes = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);

        return (new MailMessage())
            ->subject(Lang::get('Reset Your Password'))
            ->view('emails.reset-password', [
                'resetUrl'         => $resetUrl,
                'expiresInMinutes' => $expiresInMinutes,
            ]);
    }
}
