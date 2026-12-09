<?php

namespace Tests\Feature\Filament;

use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Identity\Domain\Enums\UserRole;
use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Inventory\Infrastructure\Models\Inventory;
use App\Domains\Order\Domain\Enums\OrderStatus;
use App\Domains\Order\Infrastructure\Models\Order;
use App\Filament\Widgets\LatestOrdersWidget;
use App\Filament\Widgets\LowStockWidget;
use App\Filament\Widgets\StoreStatsOverview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => UserRole::ADMIN]));
    }

    private function inventoryWithStock(int $stock): Inventory
    {
        $product = Product::factory()->create();

        return Inventory::factory()->create(['product_id' => $product->id, 'stock_quantity' => $stock]);
    }

    public function test_dashboard_loads_with_the_widgets(): void
    {
        $this->get('/admin')
            ->assertStatus(200);
    }

    public function test_stats_count_pending_orders_and_low_stock_items(): void
    {
        Order::factory()->count(2)->create(['status' => OrderStatus::PENDING]);
        Order::factory()->create(['status' => OrderStatus::DELIVERED]);
        $this->inventoryWithStock(3);
        $this->inventoryWithStock(50);

        Livewire::test(StoreStatsOverview::class)
            ->assertSeeInOrder(['Pending orders', '2'])
            ->assertSeeInOrder(['Low stock items', '1']);
    }

    public function test_revenue_does_not_count_cancelled_orders(): void
    {
        Order::factory()->create(['status' => OrderStatus::DELIVERED, 'total_amount' => 100]);
        Order::factory()->create(['status' => OrderStatus::CANCELLED, 'total_amount' => 50]);

        Livewire::test(StoreStatsOverview::class)
            ->assertSee('100.00')
            ->assertDontSee('150.00');
    }

    public function test_latest_orders_shows_only_the_five_newest(): void
    {
        $old = Order::factory()->create(['created_at' => now()->subDays(10)]);
        $recent = Order::factory()->count(5)->create();

        Livewire::test(LatestOrdersWidget::class)
            ->assertCanSeeTableRecords($recent)
            ->assertCanNotSeeTableRecords([$old]);
    }

    public function test_low_stock_widget_lists_only_low_stock_items(): void
    {
        $low = $this->inventoryWithStock(2);
        $enough = $this->inventoryWithStock(80);

        Livewire::test(LowStockWidget::class)
            ->assertCanSeeTableRecords([$low])
            ->assertCanNotSeeTableRecords([$enough]);
    }

    public function test_stock_can_be_adjusted_from_the_low_stock_widget(): void
    {
        $inventory = $this->inventoryWithStock(2);

        Livewire::test(LowStockWidget::class)
            ->callTableAction('adjustStock', $inventory, ['type' => 'in', 'quantity' => 40, 'notes' => 'Restock']);

        $this->assertSame(42, $inventory->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', ['inventory_id' => $inventory->id, 'type' => 'in', 'quantity' => 40]);
    }

    public function test_customer_cannot_open_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::CUSTOMER]));

        $this->get('/admin')->assertStatus(403);
    }
}
