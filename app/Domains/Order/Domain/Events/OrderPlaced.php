<?php

namespace App\Domains\Order\Domain\Events;

use App\Domains\Order\Infrastructure\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class OrderPlaced implements ShouldDispatchAfterCommit
{
    public function __construct(public Order $order) {}
}
