<?php

namespace App\Domains\Identity\Application\Actions;

use App\Domains\Identity\Domain\Exceptions\InvalidVerificationLinkException;
use App\Domains\Identity\Infrastructure\Models\User;
use Illuminate\Auth\Events\Verified;

class VerifyUserEmailAction
{
    public function execute(string $id, string $hash): bool
    {
        $user = User::findOrFail($id);

        if (! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            throw new InvalidVerificationLinkException();
        }

        if ($user->hasVerifiedEmail()) {
            return false;
        }

        $user->markEmailAsVerified();

        event(new Verified($user));

        return true;
    }
}
