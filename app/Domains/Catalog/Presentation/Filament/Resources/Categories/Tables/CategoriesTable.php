<?php

namespace App\Domains\Catalog\Presentation\Filament\Resources\Categories\Tables;

use App\Domains\Catalog\Application\Actions\Category\DeleteCategoryAction;
use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->limit(50),
                TextColumn::make('products_count')
                    ->counts('products')
                    ->label('Products')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->using(function (Model $record, DeleteAction $action): bool {
                        try {
                            app(DeleteCategoryAction::class)->execute($record);
                        } catch (BusinessRuleException $e) {
                            $action->failureNotificationTitle($e->getMessage());

                            return false;
                        }

                        return true;
                    }),
            ]);
    }
}
