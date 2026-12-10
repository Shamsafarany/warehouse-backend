<?php

namespace App\Domains\Inventory\Application\Services;

use App\Domains\Inventory\Application\Actions\AdjustStockAction;
use App\Domains\Inventory\Application\Actions\CreateInventoryAction;
use App\Domains\Inventory\Application\Actions\UpdateInventoryAction;
use App\Domains\Inventory\Infrastructure\Models\Inventory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class InventoryService
{
    public function __construct(
        protected CreateInventoryAction $createInventoryAction,
        protected UpdateInventoryAction $updateInventoryAction,
        protected AdjustStockAction $adjustStockAction
    ) {}

    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $filters = array_filter($filters, fn ($value) => $value !== null);

        return Inventory::with(['product'])
            ->withCount(['stockMovements'])
            ->when(isset($filters['search']), fn (Builder $query) => $query->searchProduct($filters['search']))
            ->when(isset($filters['low_stock']), fn (Builder $query) => $query->lowStock((bool) $filters['low_stock']))
            ->when(isset($filters['out_of_stock']), fn (Builder $query) => $query->outOfStock((bool) $filters['out_of_stock']))
            ->orderBy($filters['sort'] ?? 'created_at', $filters['direction'] ?? 'desc')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 15);
    }

    public function update(Inventory $inventory, array $data): Inventory
    {
        return $this->updateInventoryAction->execute($inventory, $data);
    }

    public function adjust(Inventory $inventory, array $data): Inventory
    {
        return $this->adjustStockAction->execute($inventory, $data);
    }
}