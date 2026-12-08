<?php

namespace App\Domains\Identity\Application\Actions;

use App\Domains\Identity\Domain\Exceptions\InvalidPasswordResetTokenException;
use App\Domains\Identity\Infrastructure\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ResetUserPasswordAction
{
    public function execute(array $data): void
    {
        $status = Password::reset(
            Arr::only($data, ['email', 'token', 'password', 'password_confirmation']),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();

                $user->tokens()->delete();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw new InvalidPasswordResetTokenException();
        }
    }
}
