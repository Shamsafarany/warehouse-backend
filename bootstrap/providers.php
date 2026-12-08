<?php

use App\Domains\Identity\Infrastructure\Providers\IdentityServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\ObserverServiceProvider;

return [
    AppServiceProvider::class,
    ObserverServiceProvider::class,
    IdentityServiceProvider::class,
];
