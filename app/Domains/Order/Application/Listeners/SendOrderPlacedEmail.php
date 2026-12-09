<?php

namespace App\Domains\Order\Application\Listeners;

use App\Domains\Order\Application\Jobs\SendOrderPlacedEmailJob;
use App\Domains\Order\Domain\Events\OrderPlaced;

class SendOrderPlacedEmail
{
    public function handle(OrderPlaced $event): void
    {
        SendOrderPlacedEmailJob::dispatch($event->order);
    }
}
