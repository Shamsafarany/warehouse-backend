<?php

namespace App\Domains\Inventory\Application\Listeners;

use App\Domains\Identity\Domain\Enums\UserRole;
use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Inventory\Application\Jobs\LowStockAlertJob;
use App\Domains\Inventory\Domain\Events\LowStockDetected;

class SendLowStockAlert
{
    public function handle(LowStockDetected $event): void
    {
        $admins = User::where('role', UserRole::ADMIN)->get();

        foreach ($admins as $admin) {
            LowStockAlertJob::dispatch($event->inventory, $admin);
        }
    }
}
