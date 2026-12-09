<?php

namespace App\Domains\Catalog\Infrastructure\Providers;

use App\Domains\Catalog\Infrastructure\Models\Category;
use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Catalog\Infrastructure\Observers\CategoryObserver;
use App\Domains\Catalog\Infrastructure\Observers\ProductObserver;
use App\Domains\Catalog\Policies\CategoryPolicy;
use App\Domains\Catalog\Policies\ProductPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class CatalogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);

        Category::observe(CategoryObserver::class);
        Product::observe(ProductObserver::class);
    }
}
