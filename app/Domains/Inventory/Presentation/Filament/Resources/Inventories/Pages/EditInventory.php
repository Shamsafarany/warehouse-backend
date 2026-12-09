<?php

namespace App\Domains\Inventory\Presentation\Filament\Resources\Inventories\Pages;

use App\Domains\Inventory\Application\Actions\UpdateInventoryAction;
use App\Domains\Inventory\Presentation\Filament\Resources\Inventories\InventoryResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditInventory extends EditRecord
{
    protected static string $resource = InventoryResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(UpdateInventoryAction::class)->execute($record, $data);
    }
}
