<?php

namespace App\Domains\Inventory\Infrastructure\Providers;

use App\Domains\Inventory\Application\Listeners\LogLowStock;
use App\Domains\Inventory\Application\Listeners\SendLowStockAlert;
use App\Domains\Inventory\Domain\Events\LowStockDetected;
use App\Domains\Inventory\Infrastructure\Models\Inventory;
use App\Domains\Inventory\Infrastructure\Models\StockMovement;
use App\Domains\Inventory\Infrastructure\Observers\InventoryObserver;
use App\Domains\Inventory\Infrastructure\Observers\StockMovementObserver;
use App\Domains\Inventory\Policies\InventoryPolicy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class InventoryServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Inventory::class, InventoryPolicy::class);

        Inventory::observe(InventoryObserver::class);
        StockMovement::observe(StockMovementObserver::class);

        Event::listen(LowStockDetected::class, SendLowStockAlert::class);
        Event::listen(LowStockDetected::class, LogLowStock::class);
    }
}
