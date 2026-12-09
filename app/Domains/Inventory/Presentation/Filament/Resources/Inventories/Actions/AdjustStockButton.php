<?php

namespace App\Domains\Inventory\Presentation\Filament\Resources\Inventories\Actions;

use App\Domains\Inventory\Application\Actions\AdjustStockAction;
use App\Domains\Inventory\Infrastructure\Models\Inventory;
use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class AdjustStockButton
{
    public static function make(): Action
    {
        return Action::make('adjustStock')
            ->label('Adjust stock')
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->modalHeading('Adjust stock')
            ->modalSubmitActionLabel('Save')
            ->schema([
                Select::make('type')
                    ->options([
                        'in' => 'Add stock',
                        'out' => 'Remove stock',
                    ])
                    ->required(),
                TextInput::make('quantity')
                    ->required()
                    ->integer()
                    ->minValue(1),
                Textarea::make('notes')
                    ->label('Reason')
                    ->required()
                    ->maxLength(500),
                TextInput::make('reference_id')
                    ->label('Reference (optional)')
                    ->maxLength(255),
            ])
            ->action(function (Inventory $record, array $data, Action $action): void {
                try {
                    app(AdjustStockAction::class)->execute($record, $data);
                } catch (BusinessRuleException $e) {
                    Notification::make()
                        ->danger()
                        ->title($e->getMessage())
                        ->send();

                    $action->halt();
                }

                $record->refresh();

                $action->successNotificationTitle('Stock updated');
                $action->success();
            });
    }
}
