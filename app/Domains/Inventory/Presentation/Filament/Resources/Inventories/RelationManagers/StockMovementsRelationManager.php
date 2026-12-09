<?php

namespace App\Domains\Inventory\Presentation\Filament\Resources\Inventories\RelationManagers;

use App\Domains\Inventory\Infrastructure\Models\StockMovement;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StockMovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'stockMovements';

    protected static ?string $title = 'Stock movements';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('type')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'in' ? 'Stock in' : 'Stock out')
                    ->color(fn (string $state): string => $state === 'in' ? 'success' : 'danger'),
                TextColumn::make('quantity')
                    ->formatStateUsing(fn (StockMovement $record): string => ($record->type === 'in' ? '+' : '-') . $record->quantity),
                TextColumn::make('notes')
                    ->wrap(),
                TextColumn::make('reference_id')
                    ->label('Reference')
                    ->copyable(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
