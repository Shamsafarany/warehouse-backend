<?php

namespace Tests\Feature;

use App\Domains\Order\Application\Actions\IssueInvoiceAction;
use App\Domains\Order\Domain\Enums\OrderStatus;
use App\Domains\Order\Domain\Exceptions\OrderNotInvoiceableException;
use App\Domains\Order\Infrastructure\Models\Invoice;
use App\Domains\Order\Infrastructure\Models\Order;
use App\Domains\Order\Infrastructure\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    private function confirmedOrder(): Order
    {
        return Order::factory()->create(['status' => OrderStatus::CONFIRMED->value]);
    }

    public function test_confirmed_order_gets_an_invoice_with_the_first_number_of_the_year(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 14));
        $order = $this->confirmedOrder();

        $invoice = app(IssueInvoiceAction::class)->execute($order);

        $this->assertSame('INV-2026-000001', $invoice->number);
        $this->assertSame($order->id, $invoice->order_id);
        $this->assertNotNull($invoice->issued_at);
    }

    public function test_issuing_twice_returns_the_same_invoice(): void
    {
        $order = $this->confirmedOrder();

        $first = app(IssueInvoiceAction::class)->execute($order);
        $second = app(IssueInvoiceAction::class)->execute($order);

        $this->assertTrue($first->is($second));
        $this->assertSame(1, Invoice::count());
    }

    public function test_numbers_increase_and_restart_each_year(): void
    {
        $action = app(IssueInvoiceAction::class);

        $this->travelTo(now()->setDate(2026, 12, 30));
        $a = $action->execute($this->confirmedOrder());
        $b = $action->execute($this->confirmedOrder());

        $this->travelTo(now()->setDate(2027, 1, 2));
        $c = $action->execute($this->confirmedOrder());

        $this->assertSame('INV-2026-000001', $a->number);
        $this->assertSame('INV-2026-000002', $b->number);
        $this->assertSame('INV-2027-000001', $c->number);
    }

    public function test_pending_order_cannot_be_invoiced(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::PENDING->value]);

        $this->expectException(OrderNotInvoiceableException::class);

        app(IssueInvoiceAction::class)->execute($order);
    }

    public function test_cancelled_order_cannot_be_invoiced(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::CANCELLED->value]);

        try {
            app(IssueInvoiceAction::class)->execute($order);
            $this->fail('Expected OrderNotInvoiceableException.');
        } catch (OrderNotInvoiceableException) {
            $this->assertSame(0, Invoice::count());
        }
    }

    public function test_invoice_view_shows_number_items_and_total(): void
    {
        $order = $this->confirmedOrder();
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_name' => 'مطرقة فولاذية',
            'unit_price' => 25.50,
            'quantity' => 2,
            'subtotal' => 51.00,
        ]);
        $order->update(['total_amount' => 51.00]);

        $invoice = app(IssueInvoiceAction::class)->execute($order);
        $invoice->load('order.items', 'order.user');

        $html = view('invoices.invoice', ['invoice' => $invoice])->render();

        $this->assertStringContainsString($invoice->number, $html);
        $this->assertStringContainsString('مطرقة فولاذية', $html);
        $this->assertStringContainsString('51.00', $html);
        $this->assertStringContainsString('window.print()', $html);
    }
}
