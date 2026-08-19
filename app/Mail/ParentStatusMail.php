<?php

namespace App\Mail;

use App\Models\ParentModel;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ParentStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public ParentModel $parent;
    public string $statusText;

    public function __construct(ParentModel $parent, string $statusText)
    {
        $this->parent = $parent;
        $this->statusText = $statusText;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: match ($this->statusText) {
                'deactivated' => 'Parent Account Deactivated',
                'reactivated' => 'Parent Account Reactivated',
                default => 'Parent Registration Status Update',
            },
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.parent-status',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
