<?php

namespace App\Domains\Order\Presentation\Filament\Resources\Orders\Schemas;

use App\Domains\Order\Domain\Enums\OrderStatus;
use App\Domains\Order\Infrastructure\Models\Order;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Order')
                    ->columns(4)
                    ->columnSpanFull()
                    ->components([
                        TextEntry::make('id')
                            ->label('Order ID')
                            ->copyable(),
                        TextEntry::make('status')
                            ->badge()
                            ->formatStateUsing(fn (OrderStatus $state): string => ucfirst($state->value))
                            ->color(fn (OrderStatus $state): string => self::statusColor($state)),
                        TextEntry::make('total_amount')
                            ->label('Total')
                            ->numeric(decimalPlaces: 2),
                        TextEntry::make('created_at')
                            ->label('Placed')
                            ->dateTime(),
                    ]),
                Section::make('Customer')
                    ->columns(2)
                    ->columnSpanFull()
                    ->components([
                        TextEntry::make('user.first_name')
                            ->label('Name')
                            ->state(fn (Order $record): string => $record->user->getFullName()),
                        TextEntry::make('user.email')
                            ->label('Email')
                            ->copyable(),
                    ]),
                Section::make('Addresses')
                    ->columns(2)
                    ->columnSpanFull()
                    ->components([
                        TextEntry::make('shipping_address')
                            ->label('Shipping')
                            ->state(fn (Order $record): string => self::addressText($record->shipping_address)),
                        TextEntry::make('billing_address')
                            ->label('Billing')
                            ->state(fn (Order $record): string => self::addressText($record->billing_address)),
                    ]),
            ]);
    }

    public static function statusColor(OrderStatus $status): string
    {
        return match ($status) {
            OrderStatus::PENDING => 'warning',
            OrderStatus::CONFIRMED => 'info',
            OrderStatus::PROCESSING => 'primary',
            OrderStatus::SHIPPED => 'info',
            OrderStatus::DELIVERED => 'success',
            OrderStatus::CANCELLED => 'danger',
        };
    }

    private static function addressText(?array $address): string
    {
        return collect($address)->filter()->implode(', ') ?: '-';
    }
}
