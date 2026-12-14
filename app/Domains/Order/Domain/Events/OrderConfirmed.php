<?php

namespace App\Domains\Order\Domain\Events;

use App\Domains\Order\Infrastructure\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class OrderConfirmed implements ShouldDispatchAfterCommit
{
    public function __construct(public Order $order) {}
}
