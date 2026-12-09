<?php

namespace App\Domains\Order\Application\Jobs;

use App\Domains\Order\Application\Mail\OrderPlacedMail;
use App\Domains\Order\Infrastructure\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendOrderPlacedEmailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60];

    public function __construct(public Order $order) {}

    public function handle(): void
    {
        $this->order->load(['user', 'items']);

        Mail::to($this->order->user)->send(new OrderPlacedMail($this->order));
    }
}
