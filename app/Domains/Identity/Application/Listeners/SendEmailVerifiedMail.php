<?php

namespace App\Domains\Identity\Application\Listeners;

use App\Domains\Identity\Application\Jobs\SendEmailVerifiedMailJob;
use Illuminate\Auth\Events\Verified;

class SendEmailVerifiedMail
{
    public function handle(Verified $event): void
    {
        SendEmailVerifiedMailJob::dispatch($event->user);
    }
}
