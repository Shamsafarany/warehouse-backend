<?php

namespace App\Domains\Identity\Infrastructure\Providers;

use App\Domains\Identity\Application\Listeners\SendEmailVerifiedMail;
use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Identity\Infrastructure\Observers\UserObserver;
use App\Domains\Identity\Policies\UserPolicy;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class IdentityServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);

        User::observe(UserObserver::class);

        Event::listen(Verified::class, SendEmailVerifiedMail::class);
    }
}
