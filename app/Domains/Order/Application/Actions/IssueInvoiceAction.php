<?php

namespace App\Domains\Order\Application\Actions;

use App\Domains\Order\Domain\Enums\OrderStatus;
use App\Domains\Order\Domain\Exceptions\OrderNotInvoiceableException;
use App\Domains\Order\Infrastructure\Models\Invoice;
use App\Domains\Order\Infrastructure\Models\Order;
use Illuminate\Support\Facades\DB;

class IssueInvoiceAction
{
    public function execute(Order $order): Invoice
    {
        return DB::transaction(function () use ($order) {
            $order = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = Invoice::query()->where('order_id', $order->id)->first();

            if ($existing) {
                return $existing;
            }

            if (in_array($order->status, [OrderStatus::PENDING, OrderStatus::CANCELLED], true)) {
                throw new OrderNotInvoiceableException();
            }

            $issuedAt = now();

            return Invoice::create([
                'order_id' => $order->id,
                'number' => $this->nextNumber($issuedAt->year),
                'issued_at' => $issuedAt,
            ]);
        });
    }

    private function nextNumber(int $year): string
    {
        DB::table('invoice_counters')->insertOrIgnore(['year' => $year, 'last_number' => 0]);

        $counter = DB::table('invoice_counters')
            ->where('year', $year)
            ->lockForUpdate()
            ->first();

        $next = $counter->last_number + 1;

        DB::table('invoice_counters')->where('year', $year)->update(['last_number' => $next]);

        return sprintf('INV-%d-%06d', $year, $next);
    }
}
