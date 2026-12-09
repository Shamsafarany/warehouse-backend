<?php

namespace App\Filament\Widgets;

use App\Domains\Order\Domain\Enums\OrderStatus;
use App\Domains\Order\Infrastructure\Models\Order;
use App\Domains\Order\Presentation\Filament\Resources\Orders\OrderResource;
use App\Domains\Order\Presentation\Filament\Resources\Orders\Schemas\OrderInfolist;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrdersWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Latest orders')
            ->query(fn () => Order::query()->with('user')->latest()->limit(5))
            ->columns([
                TextColumn::make('id')
                    ->label('Order')
                    ->formatStateUsing(fn (string $state): string => '#' . strtoupper(substr($state, -8))),
                TextColumn::make('user.first_name')
                    ->label('Customer')
                    ->state(fn (Order $record): string => $record->user->getFullName()),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state): string => ucfirst($state->value))
                    ->color(fn (OrderStatus $state): string => OrderInfolist::statusColor($state)),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->numeric(decimalPlaces: 2),
                TextColumn::make('created_at')
                    ->label('Placed')
                    ->since(),
            ])
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]))
            ->paginated(false);
    }
}
