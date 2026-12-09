<?php

namespace App\Domains\Catalog\Presentation\Filament\Resources\Products\Pages;

use App\Domains\Catalog\Application\Actions\Product\CreateProductAction;
use App\Domains\Catalog\Presentation\Filament\Resources\Products\ProductResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(CreateProductAction::class)->execute($data);
    }
}
