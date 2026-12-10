<?php

namespace App\Domains\Catalog\Application\Services;

use App\Domains\Catalog\Application\Actions\Product\CreateProductAction;
use App\Domains\Catalog\Application\Actions\Product\UpdateProductAction;
use App\Domains\Catalog\Application\Actions\Product\DeleteProductAction;
use App\Domains\Catalog\Infrastructure\Cache\CatalogCache;
use App\Domains\Catalog\Infrastructure\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\Paginator;

class ProductService
{
    public function __construct(
        protected CreateProductAction $createProductAction,
        protected UpdateProductAction $updateProductAction,
        protected DeleteProductAction $deleteProductAction
    ) {}

    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $filters = array_filter($filters, fn ($value) => $value !== null);

        if ($filters === []) {
            return CatalogCache::products(
                Paginator::resolveCurrentPage(),
                fn () => $this->query($filters)->paginate(15)
            );
        }

        return $this->query($filters)->paginate($filters['per_page'] ?? 15);
    }

    private function query(array $filters): Builder
    {
        $sort = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? 'desc';

        return Product::with(['category', 'images', 'inventories'])
            ->when(isset($filters['search']), fn (Builder $query) => $query->search($filters['search']))
            ->when(isset($filters['category_id']), fn (Builder $query) => $query->inCategory($filters['category_id']))
            ->priceBetween($filters['min_price'] ?? null, $filters['max_price'] ?? null)
            ->when(isset($filters['in_stock']), fn (Builder $query) => $query->stockStatus((bool) $filters['in_stock']))
            ->when(isset($filters['is_active']), fn (Builder $query) => $query->where('is_active', (bool) $filters['is_active']))
            ->orderBy($sort, $direction)
            ->orderBy('id');
    }

    public function create(array $data): Product
    {
        return $this->createProductAction->execute($data);
    }

    public function update(Product $product, array $data): Product
    {
        return $this->updateProductAction->execute($product, $data);
    }

    public function delete(Product $product): void
    {
        $this->deleteProductAction->execute($product);
    }
}