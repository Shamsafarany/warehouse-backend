<?php

namespace App\Domains\Inventory\Presentation\Filament\Resources\Inventories\Pages;

use App\Domains\Inventory\Presentation\Filament\Resources\Inventories\Actions\AdjustStockButton;
use App\Domains\Inventory\Presentation\Filament\Resources\Inventories\InventoryResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewInventory extends ViewRecord
{
    protected static string $resource = InventoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            AdjustStockButton::make(),
            EditAction::make()->label('Edit settings'),
        ];
    }
}
