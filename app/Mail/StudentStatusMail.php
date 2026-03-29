<?php

namespace App\Mail;

use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StudentStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public Student $student;
    public string $statusText;

    public function __construct(Student $student, string $statusText)
    {
        $this->student = $student;
        $this->statusText = $statusText;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Student Registration Status Update',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.student-status',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}