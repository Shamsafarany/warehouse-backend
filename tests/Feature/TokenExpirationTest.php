<?php

namespace Tests\Feature;

use App\Domains\Identity\Infrastructure\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TokenExpirationTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_sanctum_token_is_rejected_with_401(): void
    {
        $issuedAt = Carbon::create(2026, 12, 8, 12, 0, 0);
        Carbon::setTestNow($issuedAt);

        $user = User::factory()->create();

        // Create a token that expires in 7 days
        $plainTextToken = $user->createToken(
            'auth_token',
            ['*'],
            $issuedAt->copy()->addDays(7)
        )->plainTextToken;

        // Valid right before 7 days pass
        $this->withHeader('Authorization', 'Bearer ' . $plainTextToken)
            ->getJson('/api/v1/auth/me')
            ->assertOk();

        // Advance clock past 7 days, and drop the guard's cached user from request 1
        $this->app['auth']->forgetGuards();
        Carbon::setTestNow($issuedAt->copy()->addDays(7)->addMinute());

        $this->withHeader('Authorization', 'Bearer ' . $plainTextToken)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }
}