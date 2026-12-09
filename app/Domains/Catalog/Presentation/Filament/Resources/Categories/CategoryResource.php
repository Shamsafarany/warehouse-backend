<?php

namespace App\Domains\Catalog\Presentation\Filament\Resources\Categories;

use App\Domains\Catalog\Infrastructure\Models\Category;
use App\Domains\Catalog\Presentation\Filament\Resources\Categories\Pages\CreateCategory;
use App\Domains\Catalog\Presentation\Filament\Resources\Categories\Pages\EditCategory;
use App\Domains\Catalog\Presentation\Filament\Resources\Categories\Pages\ListCategories;
use App\Domains\Catalog\Presentation\Filament\Resources\Categories\Schemas\CategoryForm;
use App\Domains\Catalog\Presentation\Filament\Resources\Categories\Tables\CategoriesTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|\UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return CategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CategoriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }
}
