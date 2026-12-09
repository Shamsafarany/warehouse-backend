<?php

namespace App\Domains\Identity\Application\Actions;

use App\Domains\Identity\Domain\Enums\UserRole;
use App\Domains\Identity\Domain\Exceptions\CannotChangeOwnRoleException;
use App\Domains\Identity\Infrastructure\Models\User;
use Illuminate\Support\Facades\Log;

class ChangeUserRoleAction
{
    public function execute(User $admin, User $user, UserRole $role): User
    {
        if ($admin->is($user)) {
            throw new CannotChangeOwnRoleException();
        }

        $user->role = $role;
        $user->save();

        Log::info('User role changed by admin', [
            'admin_id' => $admin->id,
            'user_id' => $user->id,
            'role' => $role->value,
        ]);

        return $user;
    }
}
