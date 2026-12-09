<?php

namespace App\Domains\Order\Presentation\Filament\Resources\Orders\Pages;

use App\Domains\Order\Presentation\Filament\Resources\Orders\OrderResource;
use Filament\Resources\Pages\ListRecords;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;
}
