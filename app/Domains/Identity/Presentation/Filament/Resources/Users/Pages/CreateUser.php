<?php

namespace App\Domains\Identity\Presentation\Filament\Resources\Users\Pages;

use App\Domains\Identity\Application\Actions\CreateUserByAdminAction;
use App\Domains\Identity\Presentation\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(CreateUserByAdminAction::class)->execute(auth()->user(), $data);
    }
}
