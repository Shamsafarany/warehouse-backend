<?php

namespace App\Domains\Order\Infrastructure\Models;

use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Order\Domain\Enums\OrderStatus;
use App\Domains\Payment\Infrastructure\Models\Payment;
use App\Domains\Shared\Infrastructure\Support\LikePattern;
use Carbon\Carbon;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;


#[UseFactory(OrderFactory::class)]
class Order extends Model
{
    use HasUlids, HasFactory;

    protected $fillable = [
        'user_id',
        'status',
        'total_amount',
        'shipping_address',
        'billing_address',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'total_amount' => 'decimal:2',
            'shipping_address' => 'array',
            'billing_address' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = LikePattern::contains($term);

        return $query->where(function (Builder $query) use ($like) {
            $query->whereRaw("LOWER(id) LIKE ? ESCAPE '!'", [$like])
                ->orWhereHas('user', function (Builder $query) use ($like) {
                    $query->whereRaw("LOWER(email) LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("LOWER(first_name) LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("LOWER(last_name) LIKE ? ESCAPE '!'", [$like]);
                });
        });
    }

    public function scopePlacedBetween(Builder $query, ?string $from, ?string $to): Builder
    {
        return $query
            ->when($from !== null, fn (Builder $query) => $query->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($to !== null, fn (Builder $query) => $query->where('created_at', '<=', Carbon::parse($to)->endOfDay()));
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('status', $filters['status']))
            ->when(isset($filters['user_id']), fn (Builder $query) => $query->where('user_id', $filters['user_id']))
            ->when(isset($filters['search']), fn (Builder $query) => $query->search($filters['search']))
            ->placedBetween($filters['from'] ?? null, $filters['to'] ?? null)
            ->orderBy($filters['sort'] ?? 'created_at', $filters['direction'] ?? 'desc')
            ->orderBy('id');
    }
}
