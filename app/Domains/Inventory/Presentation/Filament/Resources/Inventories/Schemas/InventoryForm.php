<?php

namespace App\Domains\Inventory\Presentation\Filament\Resources\Inventories\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class InventoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('reserved_quantity')
                    ->required()
                    ->integer()
                    ->minValue(0),
                TextInput::make('low_stock_threshold')
                    ->label('Alert when stock is below')
                    ->required()
                    ->integer()
                    ->minValue(0)
                    ->helperText('Admins get a low stock email when stock drops below this number.'),
            ]);
    }
}
