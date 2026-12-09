<?php

namespace App\Domains\Catalog\Infrastructure\Observers;

use App\Domains\Catalog\Infrastructure\Cache\CatalogCache;
use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Catalog\Infrastructure\Services\CatalogLoggerService;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class ProductObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(protected CatalogLoggerService $logger) {}

    public function created(Product $product): void
    {
        $this->logger->logProductActivity('Created successfully with initial inventory', $product);
        CatalogCache::forgetProducts();
        CatalogCache::forgetCategories();
    }

    public function updated(Product $product): void
    {
        $this->logger->logProductActivity('Updated details', $product);
        CatalogCache::forgetProducts();

        if ($product->wasChanged('category_id')) {
            CatalogCache::forgetCategories();
        }
    }

    public function deleted(Product $product): void
    {
        $this->logger->logProductActivity('Deleted', $product);
        CatalogCache::forgetProducts();
        CatalogCache::forgetCategories();
    }
}