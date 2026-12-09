<?php

namespace App\Domains\Order\Infrastructure\Observers;

use App\Domains\Order\Infrastructure\Models\Order;
use App\Domains\Order\Infrastructure\Services\OrderLoggerService;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class OrderObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(protected OrderLoggerService $loggerService) {}

    public function created(Order $order): void
    {
        $this->loggerService->logCreated($order);
    }

    public function updated(Order $order): void
    {
        // Check if the status attribute was modified
        if ($order->wasChanged('status')) {
            $oldStatus = $order->getPrevious()['status'];
            $newStatus = $order->status->value;

            $this->loggerService->logStatusChanged($order, $oldStatus, $newStatus);

            // Specifically log cancellations if status transitioned to cancelled
            if ($newStatus === 'cancelled') {
                $this->loggerService->logCancelled($order);
            }
        }
    }
}