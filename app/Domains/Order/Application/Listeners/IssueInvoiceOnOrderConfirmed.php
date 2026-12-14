<?php

namespace App\Domains\Order\Application\Listeners;

use App\Domains\Order\Application\Jobs\GenerateInvoiceJob;
use App\Domains\Order\Domain\Events\OrderConfirmed;

class IssueInvoiceOnOrderConfirmed
{
    public function handle(OrderConfirmed $event): void
    {
        GenerateInvoiceJob::dispatch($event->order);
    }
}
