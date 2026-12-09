<?php

namespace App\Filament\Widgets;

use App\Domains\Inventory\Infrastructure\Models\Inventory;
use App\Domains\Inventory\Presentation\Filament\Resources\Inventories\Actions\AdjustStockButton;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStockWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Low stock')
            ->query(fn () => Inventory::query()
                ->with('product')
                ->whereColumn('stock_quantity', '<', 'low_stock_threshold')
                ->orderBy('stock_quantity')
                ->limit(5))
            ->columns([
                TextColumn::make('product.name')
                    ->label('Product'),
                TextColumn::make('stock_quantity')
                    ->label('In stock')
                    ->badge()
                    ->color('danger'),
                TextColumn::make('low_stock_threshold')
                    ->label('Alert below'),
            ])
            ->recordActions([
                AdjustStockButton::make(),
            ])
            ->emptyStateHeading('All products are in stock')
            ->emptyStateDescription('Products below their alert level will show up here.')
            ->paginated(false);
    }
}
