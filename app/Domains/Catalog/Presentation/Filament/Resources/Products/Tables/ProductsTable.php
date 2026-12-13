<?php

namespace App\Domains\Catalog\Presentation\Filament\Resources\Products\Tables;

use App\Domains\Catalog\Application\Actions\Product\DeleteProductAction;
use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('images.url')
                    ->label('Images')
                    ->stacked()
                    ->limit(3),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category.name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('price')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                TextColumn::make('inventories.stock_quantity')
                    ->label('Stock'),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'name'),
                TernaryFilter::make('is_active')
                    ->label('Active'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->using(function (Model $record, DeleteAction $action): bool {
                        try {
                            app(DeleteProductAction::class)->execute($record);
                        } catch (BusinessRuleException $e) {
                            $action->failureNotificationTitle($e->getMessage());

                            return false;
                        }

                        return true;
                    }),
            ]);
    }
}
