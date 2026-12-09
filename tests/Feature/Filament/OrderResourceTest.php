<?php

namespace Tests\Feature\Filament;

use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Identity\Domain\Enums\UserRole;
use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Inventory\Infrastructure\Models\Inventory;
use App\Domains\Order\Application\Actions\CancelOrderAction;
use App\Domains\Order\Application\Actions\ChangeOrderStatusAction;
use App\Domains\Order\Domain\Enums\OrderStatus;
use App\Domains\Order\Domain\Exceptions\InvalidOrderStatusTransitionException;
use App\Domains\Order\Infrastructure\Models\Order;
use App\Domains\Order\Presentation\Filament\Resources\Orders\OrderResource;
use App\Domains\Order\Presentation\Filament\Resources\Orders\Pages\ListOrders;
use App\Domains\Order\Presentation\Filament\Resources\Orders\Pages\ViewOrder;
use App\Domains\Order\Presentation\Filament\Resources\Orders\RelationManagers\ItemsRelationManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => UserRole::ADMIN]));
    }

    private function orderWithStatus(OrderStatus $status): Order
    {
        return Order::factory()->create(['status' => $status]);
    }

    private function orderWithItem(OrderStatus $status, int $stock, int $quantity): array
    {
        $product = Product::factory()->create(['price' => 100]);
        $inventory = Inventory::factory()->create(['product_id' => $product->id, 'stock_quantity' => $stock]);
        $order = $this->orderWithStatus($status);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => 100,
            'quantity' => $quantity,
            'subtotal' => 100 * $quantity,
        ]);

        return [$order, $inventory];
    }

    public function test_admin_sees_the_orders_list(): void
    {
        $orders = Order::factory()->count(3)->create();

        Livewire::test(ListOrders::class)
            ->assertCanSeeTableRecords($orders);
    }

    public function test_customer_cannot_open_the_orders_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::CUSTOMER]));

        $this->get(OrderResource::getUrl())->assertStatus(403);
    }

    public function test_orders_cannot_be_created_from_the_panel(): void
    {
        $this->assertFalse(OrderResource::canCreate());
    }

    public function test_orders_can_be_filtered_by_status(): void
    {
        $pending = $this->orderWithStatus(OrderStatus::PENDING);
        $shipped = $this->orderWithStatus(OrderStatus::SHIPPED);

        Livewire::test(ListOrders::class)
            ->filterTable('status', OrderStatus::PENDING->value)
            ->assertCanSeeTableRecords([$pending])
            ->assertCanNotSeeTableRecords([$shipped]);
    }

    public function test_orders_can_be_searched_by_customer_name(): void
    {
        $customer = User::factory()->create(['first_name' => 'Zainab']);
        $mine = Order::factory()->create(['user_id' => $customer->id]);
        $other = Order::factory()->create();

        Livewire::test(ListOrders::class)
            ->searchTable('Zainab')
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$other]);
    }

    public function test_view_page_shows_the_customer_and_total(): void
    {
        $order = Order::factory()->create(['total_amount' => 250]);

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->assertSuccessful()
            ->assertSee($order->user->email)
            ->assertSee('250.00');
    }

    public function test_view_page_lists_the_order_items(): void
    {
        [$order] = $this->orderWithItem(OrderStatus::PENDING, 10, 2);

        Livewire::test(ItemsRelationManager::class, [
            'ownerRecord' => $order,
            'pageClass' => ViewOrder::class,
        ])->assertCanSeeTableRecords($order->items);
    }

    public function test_admin_can_confirm_a_pending_order(): void
    {
        $order = $this->orderWithStatus(OrderStatus::PENDING);

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('changeStatus', ['status' => OrderStatus::CONFIRMED->value]);

        $this->assertSame(OrderStatus::CONFIRMED, $order->fresh()->status);
    }

    public function test_admin_can_change_the_status_from_the_list(): void
    {
        $order = $this->orderWithStatus(OrderStatus::CONFIRMED);

        Livewire::test(ListOrders::class)
            ->callTableAction('changeStatus', $order, ['status' => OrderStatus::PROCESSING->value]);

        $this->assertSame(OrderStatus::PROCESSING, $order->fresh()->status);
    }

    public function test_change_status_button_calls_the_change_order_status_action(): void
    {
        $order = $this->orderWithStatus(OrderStatus::PENDING);

        $this->mock(ChangeOrderStatusAction::class, function ($mock) use ($order) {
            $mock->shouldReceive('execute')->once()->andReturn($order);
        });

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('changeStatus', ['status' => OrderStatus::CONFIRMED->value]);
    }

    public function test_status_that_the_state_machine_does_not_allow_is_rejected(): void
    {
        $order = $this->orderWithStatus(OrderStatus::PENDING);

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('changeStatus', ['status' => OrderStatus::SHIPPED->value])
            ->assertHasActionErrors(['status']);

        $this->assertSame(OrderStatus::PENDING, $order->fresh()->status);
    }

    public function test_cancelled_is_not_a_choice_in_change_status(): void
    {
        $order = $this->orderWithStatus(OrderStatus::PENDING);

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('changeStatus', ['status' => OrderStatus::CANCELLED->value])
            ->assertHasActionErrors(['status']);

        $this->assertSame(OrderStatus::PENDING, $order->fresh()->status);
    }

    public function test_change_status_is_hidden_for_finished_orders(): void
    {
        $delivered = $this->orderWithStatus(OrderStatus::DELIVERED);
        $cancelled = $this->orderWithStatus(OrderStatus::CANCELLED);

        Livewire::test(ViewOrder::class, ['record' => $delivered->getRouteKey()])
            ->assertActionHidden('changeStatus');

        Livewire::test(ViewOrder::class, ['record' => $cancelled->getRouteKey()])
            ->assertActionHidden('changeStatus');
    }

    public function test_cancelling_an_order_puts_the_items_back_in_stock(): void
    {
        [$order, $inventory] = $this->orderWithItem(OrderStatus::PENDING, 5, 2);

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('cancelOrder');

        $this->assertSame(OrderStatus::CANCELLED, $order->fresh()->status);
        $this->assertSame(7, $inventory->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', [
            'inventory_id' => $inventory->id,
            'type' => 'in',
            'quantity' => 2,
        ]);
    }

    public function test_cancel_button_calls_the_cancel_order_action(): void
    {
        $order = $this->orderWithStatus(OrderStatus::PENDING);

        $this->mock(CancelOrderAction::class, function ($mock) use ($order) {
            $mock->shouldReceive('execute')->once()->andReturn($order);
        });

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('cancelOrder');
    }

    public function test_a_refused_status_change_shows_the_error_message(): void
    {
        $order = $this->orderWithStatus(OrderStatus::PENDING);

        $this->mock(ChangeOrderStatusAction::class, function ($mock) {
            $mock->shouldReceive('execute')->once()->andThrow(new InvalidOrderStatusTransitionException());
        });

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('changeStatus', ['status' => OrderStatus::CONFIRMED->value])
            ->assertNotified((new InvalidOrderStatusTransitionException())->getMessage());
    }

    public function test_cancel_is_hidden_once_the_order_has_shipped(): void
    {
        $order = $this->orderWithStatus(OrderStatus::SHIPPED);

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->assertActionHidden('cancelOrder');
    }
}
