<?php

namespace App\Domains\Order\Presentation\Filament\Resources\Orders\Tables;

use App\Domains\Order\Domain\Enums\OrderStatus;
use App\Domains\Order\Infrastructure\Models\Order;
use App\Domains\Order\Presentation\Filament\Resources\Orders\Actions\ChangeStatusButton;
use App\Domains\Order\Presentation\Filament\Resources\Orders\Schemas\OrderInfolist;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('Order')
                    ->formatStateUsing(fn (string $state): string => '#' . strtoupper(substr($state, -8)))
                    ->searchable(),
                TextColumn::make('user.first_name')
                    ->label('Customer')
                    ->state(fn (Order $record): string => $record->user->getFullName())
                    ->searchable(['first_name', 'last_name']),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state): string => ucfirst($state->value))
                    ->color(fn (OrderStatus $state): string => OrderInfolist::statusColor($state))
                    ->sortable(),
                TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Items'),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Placed')
                    ->since()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(OrderStatus::cases())->mapWithKeys(fn (OrderStatus $status): array => [$status->value => ucfirst($status->value)])->all()),
            ])
            ->recordActions([
                ChangeStatusButton::make(),
                ViewAction::make(),
            ]);
    }
}
