<?php

namespace App\Domains\Cart\Infrastructure\Providers;

use App\Domains\Cart\Infrastructure\Models\Cart;
use App\Domains\Cart\Policies\CartPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class CartServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Cart::class, CartPolicy::class);
    }
}
