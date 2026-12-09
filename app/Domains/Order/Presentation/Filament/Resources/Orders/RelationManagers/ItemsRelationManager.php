<?php

namespace App\Domains\Order\Presentation\Filament\Resources\Orders\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Items';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('product_name')
            ->columns([
                TextColumn::make('product_name')
                    ->label('Product'),
                TextColumn::make('quantity'),
                TextColumn::make('unit_price')
                    ->numeric(decimalPlaces: 2),
                TextColumn::make('subtotal')
                    ->numeric(decimalPlaces: 2)
                    ->summarize(Sum::make()->label('Total')),
            ]);
    }
}
