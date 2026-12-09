<?php

namespace App\Domains\Identity\Policies;

use App\Domains\Identity\Infrastructure\Models\User;

class UserPolicy
{
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }
}
