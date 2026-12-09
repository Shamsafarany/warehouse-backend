<?php

namespace App\Domains\Inventory\Presentation\Filament\Resources\Inventories;

use App\Domains\Inventory\Infrastructure\Models\Inventory;
use App\Domains\Inventory\Presentation\Filament\Resources\Inventories\Pages\EditInventory;
use App\Domains\Inventory\Presentation\Filament\Resources\Inventories\Pages\ListInventories;
use App\Domains\Inventory\Presentation\Filament\Resources\Inventories\Pages\ViewInventory;
use App\Domains\Inventory\Presentation\Filament\Resources\Inventories\RelationManagers\StockMovementsRelationManager;
use App\Domains\Inventory\Presentation\Filament\Resources\Inventories\Schemas\InventoryForm;
use App\Domains\Inventory\Presentation\Filament\Resources\Inventories\Schemas\InventoryInfolist;
use App\Domains\Inventory\Presentation\Filament\Resources\Inventories\Tables\InventoriesTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class InventoryResource extends Resource
{
    protected static ?string $model = Inventory::class;

    protected static ?string $modelLabel = 'inventory';

    protected static ?string $pluralModelLabel = 'inventory';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|\UnitEnum|null $navigationGroup = 'Warehouse';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getRecordTitle(?Model $record): ?string
    {
        return $record?->product?->name;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('product');
    }

    public static function getNavigationBadge(): ?string
    {
        $lowStock = Inventory::whereColumn('stock_quantity', '<', 'low_stock_threshold')->count();

        return $lowStock > 0 ? (string) $lowStock : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Schema $schema): Schema
    {
        return InventoryForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return InventoryInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InventoriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            StockMovementsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInventories::route('/'),
            'view' => ViewInventory::route('/{record}'),
            'edit' => EditInventory::route('/{record}/edit'),
        ];
    }
}
