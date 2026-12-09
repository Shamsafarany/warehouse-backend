<?php

namespace App\Domains\Catalog\Application\Actions\Product;

use App\Domains\Catalog\Domain\Exceptions\ProductHasOrdersException;
use App\Domains\Catalog\Infrastructure\Models\Product;
use Illuminate\Support\Facades\Gate;

class DeleteProductAction
{
    public function execute(Product $product): void
    {
        Gate::authorize('delete', $product);
        if ($product->orderItems()->exists()) {
            throw new ProductHasOrdersException();
        }

        $product->delete();
    }
}