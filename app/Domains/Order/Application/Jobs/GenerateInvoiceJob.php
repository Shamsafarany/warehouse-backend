<?php

namespace App\Domains\Order\Application\Jobs;

use App\Domains\Order\Application\Actions\IssueInvoiceAction;
use App\Domains\Order\Application\Mail\InvoiceMail;
use App\Domains\Order\Domain\Exceptions\OrderNotInvoiceableException;
use App\Domains\Order\Infrastructure\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class GenerateInvoiceJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60];

    public function __construct(public Order $order) {}

    public function handle(IssueInvoiceAction $issueInvoice): void
    {
        try {
            $invoice = $issueInvoice->execute($this->order);
        } catch (OrderNotInvoiceableException) {
            return;
        }

        $invoice->load(['order.items', 'order.user']);

        if ($invoice->order->user === null) {
            return;
        }

        Mail::to($invoice->order->user)->send(new InvoiceMail($invoice));
    }
}
