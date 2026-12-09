<?php

namespace App\Domains\Identity\Presentation\Filament\Resources\Users\Actions;

use App\Domains\Identity\Application\Actions\SendEmailVerificationAction;
use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class ResendVerificationButton
{
    public static function make(): Action
    {
        return Action::make('resendVerification')
            ->label('Resend verification')
            ->icon(Heroicon::OutlinedEnvelope)
            ->visible(fn (User $record): bool => ! $record->hasVerifiedEmail())
            ->requiresConfirmation()
            ->action(function (User $record, Action $action): void {
                try {
                    app(SendEmailVerificationAction::class)->execute($record);
                } catch (BusinessRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    $action->halt();
                }

                $action->successNotificationTitle('Verification email sent');
                $action->success();
            });
    }
}
