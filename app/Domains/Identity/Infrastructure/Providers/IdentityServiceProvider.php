<?php

namespace App\Domains\Identity\Infrastructure\Providers;

use App\Domains\Identity\Application\Listeners\SendEmailVerifiedMail;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class IdentityServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(Verified::class, SendEmailVerifiedMail::class);
    }
}
