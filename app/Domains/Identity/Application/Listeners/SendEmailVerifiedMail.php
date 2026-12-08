<?php

namespace App\Domains\Identity\Application\Listeners;

use App\Domains\Identity\Application\Mail\EmailVerifiedMail;
use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

class SendEmailVerifiedMail implements ShouldQueue
{
    public int $tries = 3;

    public array $backoff = [10, 60];

    public function handle(Verified $event): void
    {
        Mail::to($event->user)->send(new EmailVerifiedMail($event->user));
    }
}
