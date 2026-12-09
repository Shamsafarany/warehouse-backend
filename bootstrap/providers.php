<?php

return [
    App\Domains\Cart\Infrastructure\Providers\CartServiceProvider::class,
    App\Domains\Catalog\Infrastructure\Providers\CatalogServiceProvider::class,
    App\Domains\Identity\Infrastructure\Providers\IdentityServiceProvider::class,
    App\Domains\Inventory\Infrastructure\Providers\InventoryServiceProvider::class,
    App\Domains\Order\Infrastructure\Providers\OrderServiceProvider::class,
    App\Providers\AppServiceProvider::class,
    App\Providers\Filament\AdminPanelProvider::class,
];
