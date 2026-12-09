<?php

namespace App\Domains\Order\Presentation\Filament\Resources\Orders\Pages;

use App\Domains\Order\Presentation\Filament\Resources\Orders\Actions\CancelOrderButton;
use App\Domains\Order\Presentation\Filament\Resources\Orders\Actions\ChangeStatusButton;
use App\Domains\Order\Presentation\Filament\Resources\Orders\OrderResource;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ChangeStatusButton::make(),
            CancelOrderButton::make(),
        ];
    }
}
