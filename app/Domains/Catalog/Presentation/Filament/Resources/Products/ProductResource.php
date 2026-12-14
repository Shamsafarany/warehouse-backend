<?php

namespace App\Domains\Catalog\Presentation\Filament\Resources\Products;

use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Catalog\Presentation\Filament\Resources\Products\Pages\CreateProduct;
use App\Domains\Catalog\Presentation\Filament\Resources\Products\Pages\EditProduct;
use App\Domains\Catalog\Presentation\Filament\Resources\Products\Pages\ListProducts;
use App\Domains\Catalog\Presentation\Filament\Resources\Products\Pages\ViewProduct;
use App\Domains\Catalog\Presentation\Filament\Resources\Products\Schemas\ProductForm;
use App\Domains\Catalog\Presentation\Filament\Resources\Products\Schemas\ProductInfolist;
use App\Domains\Catalog\Presentation\Filament\Resources\Products\Tables\ProductsTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static string|\UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return ProductForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ProductInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'view' => ViewProduct::route('/{record}'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
