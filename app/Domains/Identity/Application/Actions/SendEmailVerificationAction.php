<?php

namespace App\Domains\Identity\Application\Actions;

use App\Domains\Identity\Domain\Exceptions\EmailAlreadyVerifiedException;
use App\Domains\Identity\Infrastructure\Models\User;

class SendEmailVerificationAction
{
    public function execute(User $user): void
    {
        if ($user->hasVerifiedEmail()) {
            throw new EmailAlreadyVerifiedException();
        }

        $user->sendEmailVerificationNotification();
    }
}
