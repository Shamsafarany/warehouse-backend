<?php

namespace App\Domains\Order\Infrastructure\Providers;

use App\Domains\Order\Application\Listeners\IssueInvoiceOnOrderConfirmed;
use App\Domains\Order\Application\Listeners\SendOrderPlacedEmail;
use App\Domains\Order\Domain\Events\OrderConfirmed;
use App\Domains\Order\Domain\Events\OrderPlaced;
use App\Domains\Order\Infrastructure\Models\Order;
use App\Domains\Order\Infrastructure\Observers\OrderObserver;
use App\Domains\Order\Policies\OrderPolicy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class OrderServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Order::class, OrderPolicy::class);

        Order::observe(OrderObserver::class);

        Event::listen(OrderPlaced::class, SendOrderPlacedEmail::class);
        Event::listen(OrderConfirmed::class, IssueInvoiceOnOrderConfirmed::class);
    }
}
