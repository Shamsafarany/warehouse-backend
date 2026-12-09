<?php

namespace App\Domains\Order\Presentation\Filament\Resources\Orders\Actions;

use App\Domains\Order\Application\Actions\CancelOrderAction;
use App\Domains\Order\Domain\Enums\OrderStatus;
use App\Domains\Order\Domain\StateMachine\OrderStateMachine;
use App\Domains\Order\Infrastructure\Models\Order;
use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class CancelOrderButton
{
    public static function make(): Action
    {
        return Action::make('cancelOrder')
            ->label('Cancel order')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->authorize('cancel')
            ->visible(fn (Order $record): bool => app(OrderStateMachine::class)->canTransition($record->status, OrderStatus::CANCELLED))
            ->requiresConfirmation()
            ->modalHeading('Cancel this order?')
            ->modalDescription('The ordered items will be put back into stock.')
            ->modalSubmitActionLabel('Cancel order')
            ->action(function (Order $record, Action $action): void {
                try {
                    app(CancelOrderAction::class)->execute($record);
                } catch (BusinessRuleException $e) {
                    Notification::make()
                        ->danger()
                        ->title($e->getMessage())
                        ->send();

                    $action->halt();
                }

                $record->refresh();

                $action->successNotificationTitle('Order cancelled and stock restored');
                $action->success();
            });
    }
}
