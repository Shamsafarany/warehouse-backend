<?php

namespace App\Domains\Identity\Application\Actions;

use App\Domains\Identity\Domain\Exceptions\CannotDeleteOwnAccountException;
use App\Domains\Identity\Infrastructure\Models\User;
use Illuminate\Support\Facades\Log;

class DeleteUserByAdminAction
{
    public function __construct(protected DeleteUserAccountAction $deleteUserAccountAction)
    {}

    public function execute(User $admin, User $user): void
    {
        if ($admin->is($user)) {
            throw new CannotDeleteOwnAccountException();
        }

        $this->deleteUserAccountAction->execute($user);

        Log::info('User deleted by admin', [
            'admin_id' => $admin->id,
            'user_id' => $user->id,
        ]);
    }
}
