<?php

namespace Tests\Feature;

use App\Domains\Cart\Infrastructure\Models\Cart;
use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Identity\Domain\Enums\UserRole;
use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Inventory\Application\Jobs\LowStockAlertJob;
use App\Domains\Inventory\Application\Mail\LowStockAlertMail;
use App\Domains\Inventory\Domain\Events\LowStockDetected;
use App\Domains\Inventory\Infrastructure\Models\Inventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class LowStockAlertTest extends TestCase
{
    use RefreshDatabase;

    private function placeOrder(Inventory $inventory, int $quantity)
    {
        $user = User::factory()->create(['role' => UserRole::CUSTOMER]);

        $cart = Cart::factory()->create(['user_id' => $user->id]);
        $cart->items()->create(['product_id' => $inventory->product_id, 'quantity' => $quantity]);

        return $this->actingAs($user, 'sanctum')->postJson('/api/v1/orders');
    }

    private function inventoryWithStock(int $stock): Inventory
    {
        $product = Product::factory()->create(['is_active' => true, 'price' => 100.00]);

        return Inventory::factory()->create(['product_id' => $product->id, 'stock_quantity' => $stock]);
    }

    public function test_new_inventory_has_a_default_threshold_of_10(): void
    {
        $inventory = $this->inventoryWithStock(50);

        $this->assertSame(10, $inventory->fresh()->low_stock_threshold);
    }

    public function test_event_fires_when_stock_drops_below_the_threshold(): void
    {
        Event::fake([LowStockDetected::class]);
        $inventory = $this->inventoryWithStock(12);

        $this->placeOrder($inventory, 3)->assertStatus(201);

        Event::assertDispatched(LowStockDetected::class, fn ($event) => $event->inventory->is($inventory));
    }

    public function test_event_fires_when_stock_goes_from_10_to_9(): void
    {
        Event::fake([LowStockDetected::class]);
        $inventory = $this->inventoryWithStock(10);

        $this->placeOrder($inventory, 1)->assertStatus(201);

        Event::assertDispatched(LowStockDetected::class);
    }

    public function test_event_does_not_fire_when_stock_stays_above_the_threshold(): void
    {
        Event::fake([LowStockDetected::class]);
        $inventory = $this->inventoryWithStock(50);

        $this->placeOrder($inventory, 2)->assertStatus(201);

        Event::assertNotDispatched(LowStockDetected::class);
    }

    public function test_admins_are_not_spammed_when_stock_is_already_low(): void
    {
        Event::fake([LowStockDetected::class]);
        $inventory = $this->inventoryWithStock(8);

        $this->placeOrder($inventory, 1)->assertStatus(201);

        Event::assertNotDispatched(LowStockDetected::class);
    }

    public function test_event_uses_the_inventory_own_threshold(): void
    {
        Event::fake([LowStockDetected::class]);
        $inventory = $this->inventoryWithStock(25);
        $inventory->update(['low_stock_threshold' => 20]);

        $this->placeOrder($inventory, 6)->assertStatus(201);

        Event::assertDispatched(LowStockDetected::class);
    }

    public function test_event_does_not_fire_when_the_order_fails(): void
    {
        Event::fake([LowStockDetected::class]);
        $inventory = $this->inventoryWithStock(5);

        $this->placeOrder($inventory, 6)->assertStatus(422);

        $this->assertSame(5, $inventory->fresh()->stock_quantity);
        Event::assertNotDispatched(LowStockDetected::class);
    }

    public function test_listener_pushes_the_low_stock_alert_job_onto_the_queue(): void
    {
        Queue::fake();
        $firstAdmin = User::factory()->create(['role' => UserRole::ADMIN]);
        $secondAdmin = User::factory()->create(['role' => UserRole::ADMIN]);
        $inventory = $this->inventoryWithStock(12);

        $this->placeOrder($inventory, 3)->assertStatus(201);

        Queue::assertPushed(LowStockAlertJob::class, 2);
        Queue::assertPushed(LowStockAlertJob::class, fn ($job) => $job->admin->is($firstAdmin) && $job->inventory->is($inventory));
        Queue::assertPushed(LowStockAlertJob::class, fn ($job) => $job->admin->is($secondAdmin) && $job->inventory->is($inventory));
    }

    public function test_admin_stock_adjustment_fires_the_event_when_stock_drops_below_the_threshold(): void
    {
        Event::fake([LowStockDetected::class]);
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $inventory = $this->inventoryWithStock(12);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/admin/inventories/{$inventory->id}/adjust", [
                'type' => 'out',
                'quantity' => 3,
                'notes' => 'Damaged items',
            ])
            ->assertStatus(200);

        Event::assertDispatched(LowStockDetected::class, fn ($event) => $event->inventory->is($inventory));
    }

    public function test_admin_stock_adjustment_does_not_fire_the_event_when_stock_is_already_low(): void
    {
        Event::fake([LowStockDetected::class]);
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $inventory = $this->inventoryWithStock(8);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/admin/inventories/{$inventory->id}/adjust", [
                'type' => 'out',
                'quantity' => 2,
                'notes' => 'Damaged items',
            ])
            ->assertStatus(200);

        Event::assertNotDispatched(LowStockDetected::class);
    }

    public function test_adding_stock_does_not_fire_the_event(): void
    {
        Event::fake([LowStockDetected::class]);
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $inventory = $this->inventoryWithStock(5);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/admin/inventories/{$inventory->id}/adjust", [
                'type' => 'in',
                'quantity' => 20,
                'notes' => 'Restock',
            ])
            ->assertStatus(200);

        Event::assertNotDispatched(LowStockDetected::class);
    }

    public function test_all_admins_receive_the_low_stock_email_and_customers_do_not(): void
    {
        Mail::fake();
        $firstAdmin = User::factory()->create(['role' => UserRole::ADMIN]);
        $secondAdmin = User::factory()->create(['role' => UserRole::ADMIN]);
        $inventory = $this->inventoryWithStock(12);

        $this->placeOrder($inventory, 3)->assertStatus(201);

        Mail::assertSent(LowStockAlertMail::class, 2);
        Mail::assertSent(LowStockAlertMail::class, fn ($mail) => $mail->hasTo($firstAdmin->email));
        Mail::assertSent(LowStockAlertMail::class, fn ($mail) => $mail->hasTo($secondAdmin->email));
    }

    public function test_low_stock_email_shows_the_product_and_remaining_stock(): void
    {
        $inventory = $this->inventoryWithStock(9);

        $mail = new LowStockAlertMail($inventory->load('product'));

        $mail->assertSeeInHtml($inventory->product->name);
        $mail->assertSeeInHtml('<strong>9</strong>', false);
    }
}
