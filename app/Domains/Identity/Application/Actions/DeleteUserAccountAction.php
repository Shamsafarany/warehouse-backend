<?php

namespace App\Domains\Identity\Application\Actions;

use App\Domains\Identity\Infrastructure\Models\User;


class DeleteUserAccountAction
{
    public function execute(User $user): void
    {
        $user->tokens()->delete();
        
        $user->delete();
    }
}