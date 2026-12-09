<?php

namespace App\Domains\Inventory\Presentation\Filament\Resources\Inventories\Schemas;

use App\Domains\Inventory\Infrastructure\Models\Inventory;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InventoryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Stock')
                    ->columns(4)
                    ->columnSpanFull()
                    ->components([
                        TextEntry::make('product.name')
                            ->label('Product'),
                        TextEntry::make('stock_quantity')
                            ->label('In stock')
                            ->badge()
                            ->color(fn (Inventory $record): string => $record->stock_quantity < $record->low_stock_threshold ? 'danger' : 'success'),
                        TextEntry::make('reserved_quantity')
                            ->label('Reserved'),
                        TextEntry::make('low_stock_threshold')
                            ->label('Alert when stock is below'),
                    ]),
            ]);
    }
}
