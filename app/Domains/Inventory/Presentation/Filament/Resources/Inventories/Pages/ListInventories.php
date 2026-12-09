<?php

namespace App\Domains\Inventory\Presentation\Filament\Resources\Inventories\Pages;

use App\Domains\Inventory\Presentation\Filament\Resources\Inventories\InventoryResource;
use Filament\Resources\Pages\ListRecords;

class ListInventories extends ListRecords
{
    protected static string $resource = InventoryResource::class;
}
