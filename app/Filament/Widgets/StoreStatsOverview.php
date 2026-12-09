<?php

namespace App\Filament\Widgets;

use App\Domains\Inventory\Infrastructure\Models\Inventory;
use App\Domains\Order\Domain\Enums\OrderStatus;
use App\Domains\Order\Infrastructure\Models\Order;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StoreStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $pendingOrders = Order::where('status', OrderStatus::PENDING)->count();

        $ordersToday = Order::whereDate('created_at', today())->count();

        $monthRevenue = Order::where('status', '!=', OrderStatus::CANCELLED)
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('total_amount');

        $lowStock = Inventory::whereColumn('stock_quantity', '<', 'low_stock_threshold')->count();

        return [
            Stat::make('Pending orders', $pendingOrders)
                ->description('Waiting to be confirmed')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color($pendingOrders > 0 ? 'warning' : 'success'),
            Stat::make('Orders today', $ordersToday)
                ->description('Last 7 days')
                ->descriptionIcon(Heroicon::OutlinedShoppingBag)
                ->chart($this->ordersPerDay())
                ->color('primary'),
            Stat::make('Revenue this month', number_format((float) $monthRevenue, 2))
                ->description('Cancelled orders not counted')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('success'),
            Stat::make('Low stock items', $lowStock)
                ->description($lowStock > 0 ? 'Needs restocking' : 'All products are in stock')
                ->descriptionIcon(Heroicon::OutlinedArchiveBox)
                ->color($lowStock > 0 ? 'danger' : 'success'),
        ];
    }

    private function ordersPerDay(): array
    {
        $counts = Order::query()
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->get(['created_at'])
            ->countBy(fn (Order $order): string => $order->created_at->toDateString());

        return collect(range(6, 0))
            ->map(fn (int $daysAgo): int => $counts->get(now()->subDays($daysAgo)->toDateString(), 0))
            ->all();
    }
}
