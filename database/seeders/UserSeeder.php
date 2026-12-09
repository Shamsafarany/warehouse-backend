<?php

namespace Database\Seeders;

use App\Domains\Identity\Domain\Enums\UserRole;
use App\Domains\Identity\Infrastructure\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Known admin for logging in to the admin panel
        User::factory()->create([
            'first_name' => 'Admin',
            'last_name' => 'User',
            'email' => 'admin@example.com',
            'role' => UserRole::ADMIN->value,
        ]);

        // 3 Admin Users
        User::factory(3)->create([
            'role' => UserRole::ADMIN->value,
        ]);

        // 5 Customer Users
        User::factory(5)->create([
            'role' => UserRole::CUSTOMER->value,
        ]);
    }
}
