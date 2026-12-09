<?php

namespace Tests\Feature\Filament;

use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Identity\Domain\Enums\UserRole;
use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Inventory\Application\Actions\AdjustStockAction;
use App\Domains\Inventory\Application\Actions\UpdateInventoryAction;
use App\Domains\Inventory\Domain\Events\LowStockDetected;
use App\Domains\Inventory\Domain\Exceptions\InsufficientStockException;
use App\Domains\Inventory\Infrastructure\Models\Inventory;
use App\Domains\Inventory\Presentation\Filament\Resources\Inventories\InventoryResource;
use App\Domains\Inventory\Presentation\Filament\Resources\Inventories\Pages\EditInventory;
use App\Domains\Inventory\Presentation\Filament\Resources\Inventories\Pages\ListInventories;
use App\Domains\Inventory\Presentation\Filament\Resources\Inventories\Pages\ViewInventory;
use App\Domains\Inventory\Presentation\Filament\Resources\Inventories\RelationManagers\StockMovementsRelationManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

class InventoryResourceTest extends TestCase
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

    public function test_admin_sees_the_inventory_list(): void
    {
        $inventories = collect([$this->inventoryWithStock(20), $this->inventoryWithStock(30)]);

        Livewire::test(ListInventories::class)
            ->assertCanSeeTableRecords($inventories);
    }

    public function test_customer_cannot_open_the_inventory_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::CUSTOMER]));

        $this->get(InventoryResource::getUrl())->assertStatus(403);
    }

    public function test_inventory_cannot_be_created_from_the_panel(): void
    {
        $this->assertFalse(InventoryResource::canCreate());
    }

    public function test_low_stock_filter_shows_only_low_stock_items(): void
    {
        $low = $this->inventoryWithStock(3);
        $enough = $this->inventoryWithStock(50);

        Livewire::test(ListInventories::class)
            ->filterTable('low_stock')
            ->assertCanSeeTableRecords([$low])
            ->assertCanNotSeeTableRecords([$enough]);
    }

    public function test_admin_can_add_stock_and_the_movement_is_logged(): void
    {
        $inventory = $this->inventoryWithStock(10);

        Livewire::test(ListInventories::class)
            ->callTableAction('adjustStock', $inventory, ['type' => 'in', 'quantity' => 5, 'notes' => 'Restock']);

        $this->assertSame(15, $inventory->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', [
            'inventory_id' => $inventory->id,
            'type' => 'in',
            'quantity' => 5,
            'notes' => 'Restock',
        ]);
    }

    public function test_admin_can_remove_stock_and_the_movement_is_logged(): void
    {
        $inventory = $this->inventoryWithStock(10);

        Livewire::test(ListInventories::class)
            ->callTableAction('adjustStock', $inventory, ['type' => 'out', 'quantity' => 4, 'notes' => 'Damaged']);

        $this->assertSame(6, $inventory->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', [
            'inventory_id' => $inventory->id,
            'type' => 'out',
            'quantity' => 4,
        ]);
    }

    public function test_removing_more_stock_than_available_is_refused(): void
    {
        $inventory = $this->inventoryWithStock(10);

        Livewire::test(ListInventories::class)
            ->callTableAction('adjustStock', $inventory, ['type' => 'out', 'quantity' => 50, 'notes' => 'Too much'])
            ->assertNotified((new InsufficientStockException())->getMessage());

        $this->assertSame(10, $inventory->fresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_adjusting_stock_requires_a_reason(): void
    {
        $inventory = $this->inventoryWithStock(10);

        Livewire::test(ListInventories::class)
            ->callTableAction('adjustStock', $inventory, ['type' => 'in', 'quantity' => 5, 'notes' => ''])
            ->assertHasTableActionErrors(['notes' => 'required']);

        $this->assertSame(10, $inventory->fresh()->stock_quantity);
    }

    public function test_adjust_stock_button_calls_the_adjust_stock_action(): void
    {
        $inventory = $this->inventoryWithStock(10);

        $this->mock(AdjustStockAction::class, function ($mock) use ($inventory) {
            $mock->shouldReceive('execute')->once()->andReturn($inventory);
        });

        Livewire::test(ListInventories::class)
            ->callTableAction('adjustStock', $inventory, ['type' => 'in', 'quantity' => 5, 'notes' => 'Restock']);
    }

    public function test_removing_stock_below_the_threshold_fires_the_low_stock_event(): void
    {
        Event::fake([LowStockDetected::class]);
        $inventory = $this->inventoryWithStock(12);

        Livewire::test(ListInventories::class)
            ->callTableAction('adjustStock', $inventory, ['type' => 'out', 'quantity' => 3, 'notes' => 'Damaged']);

        Event::assertDispatched(LowStockDetected::class, fn ($event) => $event->inventory->is($inventory));
    }

    public function test_admin_can_adjust_stock_from_the_view_page(): void
    {
        $inventory = $this->inventoryWithStock(10);

        Livewire::test(ViewInventory::class, ['record' => $inventory->getRouteKey()])
            ->callAction('adjustStock', ['type' => 'in', 'quantity' => 2, 'notes' => 'Found extra']);

        $this->assertSame(12, $inventory->fresh()->stock_quantity);
    }

    public function test_view_page_lists_the_stock_movements(): void
    {
        $inventory = $this->inventoryWithStock(10);
        $first = $inventory->stockMovements()->create(['type' => 'in', 'quantity' => 5, 'notes' => 'First']);
        $second = $inventory->stockMovements()->create(['type' => 'out', 'quantity' => 2, 'notes' => 'Second']);

        Livewire::test(StockMovementsRelationManager::class, [
            'ownerRecord' => $inventory,
            'pageClass' => ViewInventory::class,
        ])->assertCanSeeTableRecords([$first, $second]);
    }

    public function test_admin_can_edit_the_alert_threshold(): void
    {
        $inventory = $this->inventoryWithStock(10);

        Livewire::test(EditInventory::class, ['record' => $inventory->getRouteKey()])
            ->fillForm(['reserved_quantity' => 2, 'low_stock_threshold' => 25])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(25, $inventory->fresh()->low_stock_threshold);
        $this->assertSame(2, $inventory->fresh()->reserved_quantity);
    }

    public function test_editing_settings_calls_the_update_inventory_action(): void
    {
        $inventory = $this->inventoryWithStock(10);

        $this->mock(UpdateInventoryAction::class, function ($mock) use ($inventory) {
            $mock->shouldReceive('execute')->once()->andReturn($inventory);
        });

        Livewire::test(EditInventory::class, ['record' => $inventory->getRouteKey()])
            ->fillForm(['reserved_quantity' => 2, 'low_stock_threshold' => 25])
            ->call('save');
    }

    public function test_editing_settings_never_changes_the_stock(): void
    {
        $inventory = $this->inventoryWithStock(10);

        Livewire::test(EditInventory::class, ['record' => $inventory->getRouteKey()])
            ->fillForm(['reserved_quantity' => 2, 'low_stock_threshold' => 25])
            ->call('save');

        $this->assertSame(10, $inventory->fresh()->stock_quantity);
    }
}
