<?php

namespace App\Domains\Order\Presentation\Filament\Resources\Orders\Actions;

use App\Domains\Order\Application\Actions\ChangeOrderStatusAction;
use App\Domains\Order\Domain\Enums\OrderStatus;
use App\Domains\Order\Domain\StateMachine\OrderStateMachine;
use App\Domains\Order\Infrastructure\Models\Order;
use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class ChangeStatusButton
{
    public static function make(): Action
    {
        return Action::make('changeStatus')
            ->label('Change status')
            ->icon(Heroicon::OutlinedArrowPath)
            ->authorize('updateStatus')
            ->visible(fn (Order $record): bool => self::nextStatuses($record) !== [])
            ->modalHeading('Change order status')
            ->modalSubmitActionLabel('Save')
            ->schema(fn (Order $record): array => [
                Select::make('status')
                    ->label('New status')
                    ->options(self::nextStatuses($record))
                    ->required(),
            ])
            ->action(function (Order $record, array $data, Action $action): void {
                try {
                    app(ChangeOrderStatusAction::class)->execute($record, OrderStatus::from($data['status']));
                } catch (BusinessRuleException $e) {
                    Notification::make()
                        ->danger()
                        ->title($e->getMessage())
                        ->send();

                    $action->halt();
                }

                $record->refresh();

                $action->successNotificationTitle('Order status updated');
                $action->success();
            });
    }

    private static function nextStatuses(Order $order): array
    {
        $stateMachine = app(OrderStateMachine::class);

        return collect(OrderStatus::cases())
            ->reject(fn (OrderStatus $status): bool => $status === OrderStatus::CANCELLED)
            ->filter(fn (OrderStatus $status): bool => $stateMachine->canTransition($order->status, $status))
            ->mapWithKeys(fn (OrderStatus $status): array => [$status->value => ucfirst($status->value)])
            ->all();
    }
}
