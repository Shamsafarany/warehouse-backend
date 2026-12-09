<?php

namespace App\Domains\Inventory\Application\Listeners;

use App\Domains\Inventory\Domain\Events\LowStockDetected;
use App\Domains\Inventory\Infrastructure\Services\InventoryLoggerService;

class LogLowStock
{
    public function __construct(protected InventoryLoggerService $logger) {}

    public function handle(LowStockDetected $event): void
    {
        $this->logger->logLowStock($event->inventory);
    }
}
