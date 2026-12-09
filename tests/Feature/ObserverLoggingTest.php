<?php

namespace Tests\Feature;

use App\Domains\Cart\Infrastructure\Models\Cart;
use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Identity\Domain\Enums\UserRole;
use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Inventory\Infrastructure\Models\Inventory;
use App\Domains\Inventory\Infrastructure\Services\InventoryLoggerService;
use App\Domains\Order\Application\Actions\PlaceOrderAction;
use App\Domains\Order\Domain\Enums\OrderStatus;
use App\Domains\Order\Infrastructure\Models\Order;
use App\Domains\Order\Infrastructure\Services\OrderLoggerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class ObserverLoggingTest extends TestCase
{
    use RefreshDatabase;

    private function customerWithCart(int $stock, int $quantity): User
    {
        $user = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $product = Product::factory()->create(['is_active' => true, 'price' => 100.00]);
        Inventory::factory()->create(['product_id' => $product->id, 'stock_quantity' => $stock]);

        $cart = Cart::factory()->create(['user_id' => $user->id]);
        $cart->items()->create(['product_id' => $product->id, 'quantity' => $quantity]);

        return $user;
    }

    public function test_placed_order_is_logged_after_commit(): void
    {
        $user = $this->customerWithCart(stock: 50, quantity: 2);

        $this->mock(OrderLoggerService::class, function ($mock) {
            $mock->shouldReceive('logCreated')->once();
        });

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/orders')->assertStatus(201);
    }

    public function test_order_is_not_logged_when_the_transaction_rolls_back(): void
    {
        $user = $this->customerWithCart(stock: 50, quantity: 2);

        $this->mock(OrderLoggerService::class, function ($mock) {
            $mock->shouldReceive('logCreated')->never();
        });

        try {
            DB::transaction(function () use ($user) {
                app(PlaceOrderAction::class)->execute($user);

                throw new RuntimeException('Something failed after the order was created');
            });
        } catch (RuntimeException $e) {
        }

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_status_change_is_logged_with_old_and_new_status(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $order = Order::factory()->create(['status' => OrderStatus::PENDING]);

        $this->mock(OrderLoggerService::class, function ($mock) {
            $mock->shouldReceive('logStatusChanged')
                ->once()
                ->withArgs(fn ($order, $oldStatus, $newStatus) => $oldStatus === 'pending' && $newStatus === 'confirmed');
        });

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/orders/{$order->id}/status", ['status' => OrderStatus::CONFIRMED->value])
            ->assertStatus(200);
    }

    public function test_low_stock_is_logged(): void
    {
        $user = $this->customerWithCart(stock: 12, quantity: 3);

        $this->mock(InventoryLoggerService::class, function ($mock) {
            $mock->shouldIgnoreMissing();
            $mock->shouldReceive('logLowStock')->once();
        });

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/orders')->assertStatus(201);
    }
}
