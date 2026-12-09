<?php

namespace Tests\Feature;

use App\Domains\Cart\Infrastructure\Models\Cart;
use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Identity\Domain\Enums\UserRole;
use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Inventory\Infrastructure\Models\Inventory;
use App\Domains\Order\Application\Actions\PlaceOrderAction;
use App\Domains\Order\Application\Jobs\SendOrderPlacedEmailJob;
use App\Domains\Order\Application\Mail\OrderPlacedMail;
use App\Domains\Order\Domain\Events\OrderPlaced;
use App\Domains\Order\Infrastructure\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class OrderPlacedEmailTest extends TestCase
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

    public function test_placing_an_order_fires_the_order_placed_event(): void
    {
        Event::fake([OrderPlaced::class]);
        $user = $this->customerWithCart(stock: 50, quantity: 2);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/orders')->assertStatus(201);

        $order = Order::where('user_id', $user->id)->first();
        Event::assertDispatched(OrderPlaced::class, fn ($event) => $event->order->is($order));
    }

    public function test_event_is_not_fired_when_the_order_fails_and_rolls_back(): void
    {
        Event::fake([OrderPlaced::class]);
        $user = $this->customerWithCart(stock: 1, quantity: 5);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/orders')->assertStatus(422);

        $this->assertDatabaseCount('orders', 0);
        Event::assertNotDispatched(OrderPlaced::class);
    }

    public function test_event_is_not_fired_when_an_outer_transaction_rolls_back(): void
    {
        Event::fake([OrderPlaced::class]);
        $user = $this->customerWithCart(stock: 50, quantity: 2);

        try {
            DB::transaction(function () use ($user) {
                app(PlaceOrderAction::class)->execute($user);

                throw new RuntimeException('Something failed after the order was created');
            });
        } catch (RuntimeException $e) {
        }

        $this->assertDatabaseCount('orders', 0);
        Event::assertNotDispatched(OrderPlaced::class);
    }

    public function test_listener_pushes_the_email_job_onto_the_queue(): void
    {
        Queue::fake();
        $user = $this->customerWithCart(stock: 50, quantity: 2);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/orders')->assertStatus(201);

        $order = Order::where('user_id', $user->id)->first();
        Queue::assertPushed(SendOrderPlacedEmailJob::class, fn ($job) => $job->order->is($order));
    }

    public function test_customer_receives_the_order_placed_email(): void
    {
        Mail::fake();
        $user = $this->customerWithCart(stock: 50, quantity: 2);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/orders')->assertStatus(201);

        Mail::assertSent(OrderPlacedMail::class, fn ($mail) => $mail->hasTo($user->email));
    }

    public function test_order_placed_email_shows_the_order_details(): void
    {
        $user = $this->customerWithCart(stock: 50, quantity: 2);
        $order = app(PlaceOrderAction::class)->execute($user);

        $mail = new OrderPlacedMail($order->load(['user', 'items']));

        $mail->assertSeeInHtml($order->id);
        $mail->assertSeeInHtml($order->items->first()->product_name);
        $mail->assertSeeInHtml('200.00');
    }
}
