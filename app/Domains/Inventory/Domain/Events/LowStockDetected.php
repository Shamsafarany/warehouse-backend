<?php

namespace App\Domains\Inventory\Domain\Events;

use App\Domains\Inventory\Infrastructure\Models\Inventory;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class LowStockDetected implements ShouldDispatchAfterCommit
{
    public function __construct(public Inventory $inventory) {}
}
