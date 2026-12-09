<?php

namespace App\Domains\Inventory\Presentation\Filament\Resources\Inventories\Tables;

use App\Domains\Inventory\Infrastructure\Models\Inventory;
use App\Domains\Inventory\Presentation\Filament\Resources\Inventories\Actions\AdjustStockButton;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InventoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.name')
                    ->label('Product')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('stock_quantity')
                    ->label('In stock')
                    ->badge()
                    ->color(fn (Inventory $record): string => $record->stock_quantity < $record->low_stock_threshold ? 'danger' : 'success')
                    ->sortable(),
                TextColumn::make('reserved_quantity')
                    ->label('Reserved')
                    ->sortable(),
                TextColumn::make('low_stock_threshold')
                    ->label('Alert below')
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->label('Last change')
                    ->since()
                    ->sortable(),
            ])
            ->defaultSort('stock_quantity')
            ->filters([
                Filter::make('low_stock')
                    ->label('Low stock only')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereColumn('stock_quantity', '<', 'low_stock_threshold')),
            ])
            ->recordActions([
                AdjustStockButton::make(),
                ViewAction::make(),
            ]);
    }
}
