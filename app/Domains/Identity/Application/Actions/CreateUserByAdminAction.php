<?php

namespace App\Domains\Identity\Application\Actions;

use App\Domains\Identity\Domain\Enums\UserRole;
use App\Domains\Identity\Infrastructure\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class CreateUserByAdminAction
{
    public function execute(User $admin, array $data): User
    {
        Gate::forUser($admin)->authorize('create', User::class);

        $user = new User([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
        $user->role = UserRole::from($data['role']);
        $user->save();

        event(new Registered($user));

        Log::info('User created by admin', [
            'admin_id' => $admin->id,
            'user_id' => $user->id,
            'role' => $user->role->value,
        ]);

        return $user;
    }
}
