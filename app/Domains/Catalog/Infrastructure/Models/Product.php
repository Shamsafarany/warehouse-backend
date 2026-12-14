<?php

namespace App\Domains\Catalog\Infrastructure\Models;

use App\Domains\Cart\Infrastructure\Models\CartItem;
use App\Domains\Inventory\Infrastructure\Models\Inventory;
use App\Domains\Order\Infrastructure\Models\OrderItem;
use App\Domains\Shared\Infrastructure\Support\LikePattern;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UseFactory(ProductFactory::class)]
class Product extends Model
{
    use HasUlids, SoftDeletes,  HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)
            ->orderByDesc('is_primary')
            ->orderBy('sort_order');
    }

    public function inventories(): HasOne
    {
        return $this->hasOne(Inventory::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = LikePattern::contains($term);

        return $query->where(function (Builder $query) use ($like) {
            $query->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("LOWER(description) LIKE ? ESCAPE '!'", [$like]);
        });
    }

    public function scopeInCategory(Builder $query, string $categoryId): Builder
    {
        return $query->where('category_id', $categoryId);
    }

    public function scopePriceBetween(Builder $query, ?float $min, ?float $max): Builder
    {
        return $query
            ->when($min !== null, fn (Builder $query) => $query->where('price', '>=', $min))
            ->when($max !== null, fn (Builder $query) => $query->where('price', '<=', $max));
    }

    public function scopeStockStatus(Builder $query, bool $inStock): Builder
    {
        return $query->whereHas('inventories', function (Builder $query) use ($inStock) {
            $query->where('stock_quantity', $inStock ? '>' : '<=', 0);
        });
    }
}
