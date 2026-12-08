<?php

namespace Tests\Feature;

use App\Domains\Identity\Domain\Enums\UserRole;
use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Identity\Application\Notifications\QueuedVerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'New',
            'last_name' => 'Admin',
            'email' => 'new.admin@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => UserRole::ADMIN->value,
        ], $overrides);
    }

    public function test_admin_can_create_another_admin(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/users', $this->payload());

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'status_code' => 201,
                'message' => 'تم إنشاء المستخدم بنجاح',
            ])
            ->assertJsonPath('data.role', UserRole::ADMIN->value);

        $this->assertDatabaseHas('users', [
            'email' => 'new.admin@example.com',
            'role' => UserRole::ADMIN->value,
        ]);

        $created = User::where('email', 'new.admin@example.com')->first();
        Notification::assertSentTo($created, QueuedVerifyEmail::class);
    }

    public function test_admin_can_create_a_customer(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/users', $this->payload([
                'email' => 'customer@example.com',
                'role' => UserRole::CUSTOMER->value,
            ]))
            ->assertStatus(201);

        $this->assertDatabaseHas('users', [
            'email' => 'customer@example.com',
            'role' => UserRole::CUSTOMER->value,
        ]);
    }

    public function test_customer_cannot_create_users(): void
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/v1/admin/users', $this->payload())
            ->assertStatus(403)
            ->assertJson([
                'success' => false,
                'status_code' => 403,
            ]);

        $this->assertDatabaseMissing('users', ['email' => 'new.admin@example.com']);
    }

    public function test_guest_cannot_create_users(): void
    {
        $this->postJson('/api/v1/admin/users', $this->payload())
            ->assertStatus(401);

        $this->assertDatabaseMissing('users', ['email' => 'new.admin@example.com']);
    }

    public function test_role_is_required_and_must_be_valid(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/users', $this->payload(['role' => 'superuser']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['role']);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/users', array_diff_key($this->payload(), ['role' => true]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['role']);
    }

    public function test_email_must_be_unique(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/users', $this->payload(['email' => $admin->email]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }
}
