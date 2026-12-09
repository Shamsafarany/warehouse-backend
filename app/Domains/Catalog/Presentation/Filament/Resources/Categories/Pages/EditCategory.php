<?php

namespace App\Domains\Catalog\Presentation\Filament\Resources\Categories\Pages;

use App\Domains\Catalog\Application\Actions\Category\UpdateCategoryAction;
use App\Domains\Catalog\Presentation\Filament\Resources\Categories\CategoryResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(UpdateCategoryAction::class)->execute($record, $data);
    }
}
