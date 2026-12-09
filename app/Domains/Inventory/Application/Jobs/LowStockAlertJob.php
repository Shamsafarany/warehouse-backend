<?php

namespace App\Domains\Inventory\Application\Jobs;

use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Inventory\Application\Mail\LowStockAlertMail;
use App\Domains\Inventory\Infrastructure\Models\Inventory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class LowStockAlertJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60];

    public function __construct(public Inventory $inventory, public User $admin) {}

    public function handle(): void
    {
        $this->inventory->load('product');

        Mail::to($this->admin)->send(new LowStockAlertMail($this->inventory));
    }
}
