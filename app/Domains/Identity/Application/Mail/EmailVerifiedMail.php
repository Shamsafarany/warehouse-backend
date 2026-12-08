<?php

namespace App\Domains\Identity\Application\Mail;

use App\Domains\Identity\Infrastructure\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class EmailVerifiedMail extends Mailable
{
    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'تم تفعيل بريدك الإلكتروني');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.email-verified');
    }
}
