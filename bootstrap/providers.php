<?php

use App\Domains\Cart\Infrastructure\Providers\CartServiceProvider;
use App\Domains\Catalog\Infrastructure\Providers\CatalogServiceProvider;
use App\Domains\Identity\Infrastructure\Providers\IdentityServiceProvider;
use App\Domains\Inventory\Infrastructure\Providers\InventoryServiceProvider;
use App\Domains\Order\Infrastructure\Providers\OrderServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    IdentityServiceProvider::class,
    CatalogServiceProvider::class,
    CartServiceProvider::class,
    InventoryServiceProvider::class,
    OrderServiceProvider::class,
];
