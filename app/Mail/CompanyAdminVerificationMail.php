<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Sent when the Super Admin resends the confirmation link or changes a Company Admin's email. */
class CompanyAdminVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $recipientName,
        public readonly string $companyName,
        public readonly string $verificationUrl,
        public readonly string $signInUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Confirm Your Company Admin Email Address',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.company-admin-verification',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
