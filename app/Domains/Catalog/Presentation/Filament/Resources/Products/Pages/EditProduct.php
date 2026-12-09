<?php

namespace App\Domains\Catalog\Presentation\Filament\Resources\Products\Pages;

use App\Domains\Catalog\Application\Actions\Product\UpdateProductAction;
use App\Domains\Catalog\Presentation\Filament\Resources\Products\ProductResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(UpdateProductAction::class)->execute($record, $data);
    }
}
