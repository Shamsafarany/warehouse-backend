<?php

namespace App\Domains\Inventory\Infrastructure\Models;

use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Shared\Infrastructure\Support\LikePattern;
use Database\Factories\InventoryFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(InventoryFactory::class)]
class Inventory extends Model
{
    use HasUlids,  HasFactory;

    protected $fillable = [
        'product_id',
        'stock_quantity',
        'reserved_quantity',
        'low_stock_threshold',
    ];

    protected function casts(): array
    {
        return [
            'stock_quantity' => 'integer',
            'reserved_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function droppedBelowThreshold(int $stockBefore): bool
    {
        return $stockBefore >= $this->low_stock_threshold
            && $this->stock_quantity < $this->low_stock_threshold;
    }

    public function scopeSearchProduct(Builder $query, string $term): Builder
    {
        $like = LikePattern::contains($term);

        return $query->whereHas('product', function (Builder $query) use ($like) {
            $query->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$like]);
        });
    }

    public function scopeLowStock(Builder $query, bool $low): Builder
    {
        return $query->whereColumn('stock_quantity', $low ? '<' : '>=', 'low_stock_threshold');
    }

    public function scopeOutOfStock(Builder $query, bool $out): Builder
    {
        return $query->where('stock_quantity', $out ? '=' : '>', 0);
    }
}
