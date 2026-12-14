<?php

namespace App\Domains\Order\Application\Actions;

use App\Domains\Order\Domain\Enums\OrderStatus;
use App\Domains\Order\Domain\Events\OrderConfirmed;
use App\Domains\Order\Domain\StateMachine\OrderStateMachine;
use App\Domains\Order\Infrastructure\Models\Order;
use Illuminate\Support\Facades\DB;

class ChangeOrderStatusAction
{
    public function __construct(
        protected OrderStateMachine $stateMachine,
        protected CancelOrderAction $cancelOrderAction
    ) {}

    public function execute(
        Order $order,
        OrderStatus $newStatus
    ): Order {

        if ($newStatus === OrderStatus::CANCELLED) {
            return $this->cancelOrderAction->execute($order);
        }
        return DB::transaction(function () use ($order, $newStatus) {

            $order = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->stateMachine->transition(
                $order,
                $newStatus
            );

            $order->save();

            if ($newStatus === OrderStatus::CONFIRMED) {
                event(new OrderConfirmed($order));
            }

            return $order->load('items.product');
        });
    }
}