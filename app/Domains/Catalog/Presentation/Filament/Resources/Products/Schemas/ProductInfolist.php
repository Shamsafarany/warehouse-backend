<?php

namespace App\Domains\Catalog\Presentation\Filament\Resources\Products\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Product')
                    ->columns(3)
                    ->columnSpanFull()
                    ->components([
                        TextEntry::make('name'),
                        TextEntry::make('category.name')
                            ->label('Category'),
                        TextEntry::make('price')
                            ->numeric(decimalPlaces: 2),
                        TextEntry::make('inventories.stock_quantity')
                            ->label('Stock'),
                        IconEntry::make('is_active')
                            ->label('Active')
                            ->boolean(),
                        TextEntry::make('created_at')
                            ->dateTime(),
                        TextEntry::make('description')
                            ->placeholder('No description')
                            ->columnSpanFull(),
                    ]),
                Section::make('Images')
                    ->columnSpanFull()
                    ->components([
                        ImageEntry::make('images.url')
                            ->hiddenLabel()
                            ->imageHeight(180)
                            ->placeholder('No images yet'),
                    ]),
            ]);
    }
}
