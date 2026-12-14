<?php

namespace Tests\Feature;

use App\Domains\Identity\Domain\Enums\UserRole;
use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Order\Application\Actions\ChangeOrderStatusAction;
use App\Domains\Order\Application\Jobs\GenerateInvoiceJob;
use App\Domains\Order\Application\Mail\InvoiceMail;
use App\Domains\Order\Domain\Enums\OrderStatus;
use App\Domains\Order\Domain\Events\OrderConfirmed;
use App\Domains\Order\Infrastructure\Models\Invoice;
use App\Domains\Order\Infrastructure\Models\Order;
use App\Domains\Order\Infrastructure\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class InvoiceConfirmationTest extends TestCase
{
    use RefreshDatabase;

    private function pendingOrder(): Order
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::PENDING->value,
            'total_amount' => 51.00,
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_name' => 'مطرقة فولاذية',
            'unit_price' => 25.50,
            'quantity' => 2,
            'subtotal' => 51.00,
        ]);

        return $order;
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::ADMIN]);
    }

    public function test_confirming_an_order_fires_the_order_confirmed_event(): void
    {
        Event::fake([OrderConfirmed::class]);
        $order = $this->pendingOrder();

        $this->actingAs($this->admin(), 'sanctum')
            ->patchJson("/api/v1/admin/orders/{$order->id}/status", ['status' => 'confirmed'])
            ->assertOk();

        Event::assertDispatched(OrderConfirmed::class, fn ($event) => $event->order->is($order));
    }

    public function test_other_status_changes_do_not_fire_the_event(): void
    {
        Event::fake([OrderConfirmed::class]);
        $order = Order::factory()->create(['status' => OrderStatus::CONFIRMED->value]);

        app(ChangeOrderStatusAction::class)->execute($order, OrderStatus::PROCESSING);

        Event::assertNotDispatched(OrderConfirmed::class);
    }

    public function test_event_is_not_fired_when_the_transition_is_invalid(): void
    {
        Event::fake([OrderConfirmed::class]);
        $order = Order::factory()->create(['status' => OrderStatus::DELIVERED->value]);

        $this->actingAs($this->admin(), 'sanctum')
            ->patchJson("/api/v1/admin/orders/{$order->id}/status", ['status' => 'confirmed'])
            ->assertStatus(422);

        Event::assertNotDispatched(OrderConfirmed::class);
    }

    public function test_event_is_not_fired_when_an_outer_transaction_rolls_back(): void
    {
        Event::fake([OrderConfirmed::class]);
        $order = $this->pendingOrder();

        try {
            DB::transaction(function () use ($order) {
                app(ChangeOrderStatusAction::class)->execute($order, OrderStatus::CONFIRMED);

                throw new RuntimeException('Something failed after the status change');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(OrderStatus::PENDING, $order->fresh()->status);
        Event::assertNotDispatched(OrderConfirmed::class);
    }

    public function test_listener_pushes_the_invoice_job_onto_the_queue(): void
    {
        Queue::fake();
        $order = $this->pendingOrder();

        app(ChangeOrderStatusAction::class)->execute($order, OrderStatus::CONFIRMED);

        Queue::assertPushed(GenerateInvoiceJob::class, fn ($job) => $job->order->is($order));
    }

    public function test_job_issues_the_invoice_and_emails_it_with_an_attachment(): void
    {
        Mail::fake();
        $order = $this->pendingOrder();
        $order->update(['status' => OrderStatus::CONFIRMED->value]);

        (new GenerateInvoiceJob($order))->handle(app(\App\Domains\Order\Application\Actions\IssueInvoiceAction::class));

        $invoice = Invoice::where('order_id', $order->id)->first();
        $this->assertNotNull($invoice);

        Mail::assertSent(InvoiceMail::class, function (InvoiceMail $mail) use ($order, $invoice) {
            $attachment = $mail->attachments()[0];

            return $mail->hasTo($order->user->email)
                && $attachment->as === "{$invoice->number}.html";
        });
    }

    public function test_invoice_email_shows_the_invoice_details(): void
    {
        $order = $this->pendingOrder();
        $order->update(['status' => OrderStatus::CONFIRMED->value]);
        $invoice = app(\App\Domains\Order\Application\Actions\IssueInvoiceAction::class)->execute($order);
        $invoice->load(['order.items', 'order.user']);

        $mail = new InvoiceMail($invoice);

        $mail->assertSeeInHtml($invoice->number);
        $mail->assertSeeInHtml($order->id);
        $mail->assertSeeInHtml('51.00');
    }

    public function test_running_the_job_twice_keeps_a_single_invoice(): void
    {
        Mail::fake();
        $order = $this->pendingOrder();
        $order->update(['status' => OrderStatus::CONFIRMED->value]);
        $action = app(\App\Domains\Order\Application\Actions\IssueInvoiceAction::class);

        (new GenerateInvoiceJob($order))->handle($action);
        (new GenerateInvoiceJob($order))->handle($action);

        $this->assertSame(1, Invoice::count());
    }

    public function test_job_skips_an_order_that_was_cancelled_in_the_meantime(): void
    {
        Mail::fake();
        $order = $this->pendingOrder();
        $order->update(['status' => OrderStatus::CANCELLED->value]);

        (new GenerateInvoiceJob($order))->handle(app(\App\Domains\Order\Application\Actions\IssueInvoiceAction::class));

        $this->assertSame(0, Invoice::count());
        Mail::assertNothingSent();
    }

    public function test_confirming_through_the_api_creates_the_invoice_and_sends_the_email(): void
    {
        Mail::fake();
        $order = $this->pendingOrder();

        $this->actingAs($this->admin(), 'sanctum')
            ->patchJson("/api/v1/admin/orders/{$order->id}/status", ['status' => 'confirmed'])
            ->assertOk();

        $this->assertDatabaseHas('invoices', ['order_id' => $order->id]);
        Mail::assertSent(InvoiceMail::class, fn ($mail) => $mail->hasTo($order->user->email));
    }
}
