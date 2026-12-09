<?php

namespace App\Domains\Identity\Presentation\Filament\Resources\Users\Pages;

use App\Domains\Identity\Application\Actions\ChangeUserRoleAction;
use App\Domains\Identity\Application\Actions\UpdateUserProfileAction;
use App\Domains\Identity\Domain\Enums\UserRole;
use App\Domains\Identity\Presentation\Filament\Resources\Users\UserResource;
use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $role = $data['role'] ?? null;
        unset($data['role']);

        $record = app(UpdateUserProfileAction::class)->execute($record, $data);

        if ($role !== null && $record->role->value !== $role) {
            try {
                $record = app(ChangeUserRoleAction::class)->execute(auth()->user(), $record, UserRole::from($role));
            } catch (BusinessRuleException $e) {
                Notification::make()->danger()->title($e->getMessage())->send();

                $this->halt();
            }
        }

        return $record;
    }
}
