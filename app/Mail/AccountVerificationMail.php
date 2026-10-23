<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Email confirmation for Students, Parents, and Drivers (Company Admins keep their own mails). */
class AccountVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public const PURPOSE_REGISTRATION = 'registration';
    public const PURPOSE_DRIVER_CREATED = 'driver_created';
    public const PURPOSE_EMAIL_CHANGED = 'email_changed';
    public const PURPOSE_RESEND = 'resend';

    public function __construct(
        public readonly string $recipientName,
        public readonly string $role,
        public readonly string $companyName,
        public readonly string $verificationUrl,
        public readonly string $signInUrl,
        public readonly string $purpose = self::PURPOSE_RESEND,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->purpose === self::PURPOSE_REGISTRATION
                ? 'Confirm Your Email to Complete Your Registration'
                : 'Confirm Your Email Address',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.account-verification',
            with: [
                'isRegistration' => in_array($this->role, ['student', 'parent'], true),
                'roleLabel' => match ($this->role) {
                    'student' => 'Student',
                    'parent' => 'Parent',
                    'driver' => 'Driver',
                    default => 'account',
                },
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
