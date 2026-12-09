<?php

namespace App\Domains\Identity\Application\Jobs;

use App\Domains\Identity\Application\Mail\EmailVerifiedMail;
use App\Domains\Identity\Infrastructure\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendEmailVerifiedMailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60];

    public function __construct(public User $user) {}

    public function handle(): void
    {
        Mail::to($this->user)->send(new EmailVerifiedMail($this->user));
    }
}
