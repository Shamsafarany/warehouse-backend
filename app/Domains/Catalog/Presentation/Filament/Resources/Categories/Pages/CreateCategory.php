<?php

namespace App\Domains\Catalog\Presentation\Filament\Resources\Categories\Pages;

use App\Domains\Catalog\Application\Actions\Category\CreateCategoryAction;
use App\Domains\Catalog\Presentation\Filament\Resources\Categories\CategoryResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCategory extends CreateRecord
{
    protected static string $resource = CategoryResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(CreateCategoryAction::class)->execute($data);
    }
}
