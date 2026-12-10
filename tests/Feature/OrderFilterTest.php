<?php

namespace Tests\Feature;

use App\Domains\Identity\Domain\Enums\UserRole;
use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Order\Domain\Enums\OrderStatus;
use App\Domains\Order\Infrastructure\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => UserRole::ADMIN]);
    }

    private function adminIds(string $query = ''): array
    {
        return collect(
            $this->actingAs($this->admin, 'sanctum')
                ->getJson('/api/v1/admin/orders' . $query)
                ->assertStatus(200)
                ->json('data')
        )->pluck('id')->all();
    }

    private function customerIds(User $user, string $query = ''): array
    {
        return collect(
            $this->actingAs($user, 'sanctum')
                ->getJson('/api/v1/orders/history' . $query)
                ->assertStatus(200)
                ->json('data.items')
        )->pluck('id')->all();
    }

    public function test_admin_can_filter_by_status(): void
    {
        $pending = Order::factory()->create(['status' => OrderStatus::PENDING]);
        $shipped = Order::factory()->create(['status' => OrderStatus::SHIPPED]);

        $this->assertSame([$pending->id], $this->adminIds('?status=pending'));
        $this->assertSame([$shipped->id], $this->adminIds('?status=shipped'));
    }

    public function test_admin_can_filter_by_customer(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $aliceOrder = Order::factory()->create(['user_id' => $alice->id]);
        Order::factory()->create(['user_id' => $bob->id]);

        $this->assertSame([$aliceOrder->id], $this->adminIds("?user_id={$alice->id}"));
    }

    public function test_admin_can_filter_by_date_range(): void
    {
        $old = Order::factory()->create(['created_at' => '2026-01-10 12:00:00']);
        $middle = Order::factory()->create(['created_at' => '2026-02-15 12:00:00']);
        $recent = Order::factory()->create(['created_at' => '2026-03-20 12:00:00']);

        $this->assertSame([$middle->id], $this->adminIds('?from=2026-02-01&to=2026-02-28'));
        $this->assertEqualsCanonicalizing([$middle->id, $recent->id], $this->adminIds('?from=2026-02-01'));
        $this->assertEqualsCanonicalizing([$old->id, $middle->id], $this->adminIds('?to=2026-02-28'));
    }

    public function test_date_range_includes_the_whole_first_and_last_day(): void
    {
        $morning = Order::factory()->create(['created_at' => '2026-02-01 00:00:00']);
        $night = Order::factory()->create(['created_at' => '2026-02-01 23:59:59']);
        Order::factory()->create(['created_at' => '2026-02-02 00:00:00']);

        $this->assertEqualsCanonicalizing([$morning->id, $night->id], $this->adminIds('?from=2026-02-01&to=2026-02-01'));
    }

    public function test_admin_can_search_by_customer_email(): void
    {
        $alice = User::factory()->create(['email' => 'alice@example.com']);
        $bob = User::factory()->create(['email' => 'bob@example.com']);
        $aliceOrder = Order::factory()->create(['user_id' => $alice->id]);
        Order::factory()->create(['user_id' => $bob->id]);

        $this->assertSame([$aliceOrder->id], $this->adminIds('?search=ALICE@'));
    }

    public function test_admin_can_search_by_customer_name(): void
    {
        $alice = User::factory()->create(['first_name' => 'Alice', 'last_name' => 'Walker']);
        $bob = User::factory()->create(['first_name' => 'Bob', 'last_name' => 'Stone']);
        $aliceOrder = Order::factory()->create(['user_id' => $alice->id]);
        Order::factory()->create(['user_id' => $bob->id]);

        $this->assertSame([$aliceOrder->id], $this->adminIds('?search=walker'));
    }

    public function test_admin_can_search_by_order_number(): void
    {
        $target = Order::factory()->create();
        Order::factory()->count(3)->create();
        $lastEight = strtolower(substr($target->id, -8));

        $this->assertContains($target->id, $this->adminIds("?search={$lastEight}"));
        $this->assertSame([$target->id], $this->adminIds("?search={$lastEight}"));
    }

    public function test_search_treats_wildcards_as_plain_characters(): void
    {
        $alice = User::factory()->create(['email' => 'alice@example.com']);
        Order::factory()->create(['user_id' => $alice->id]);

        $this->assertSame([], $this->adminIds('?search=' . urlencode('%')));
        $this->assertSame([], $this->adminIds('?search=' . urlencode('a_ice')));
    }

    public function test_filters_can_be_combined(): void
    {
        $alice = User::factory()->create();
        $match = Order::factory()->create(['user_id' => $alice->id, 'status' => OrderStatus::SHIPPED, 'created_at' => '2026-02-10 10:00:00']);
        Order::factory()->create(['user_id' => $alice->id, 'status' => OrderStatus::PENDING, 'created_at' => '2026-02-10 10:00:00']);
        Order::factory()->create(['status' => OrderStatus::SHIPPED, 'created_at' => '2026-02-10 10:00:00']);
        Order::factory()->create(['user_id' => $alice->id, 'status' => OrderStatus::SHIPPED, 'created_at' => '2026-05-10 10:00:00']);

        $this->assertSame(
            [$match->id],
            $this->adminIds("?status=shipped&user_id={$alice->id}&from=2026-02-01&to=2026-02-28")
        );
    }

    public function test_admin_can_sort_by_total_amount(): void
    {
        $small = Order::factory()->create(['total_amount' => 10]);
        $big = Order::factory()->create(['total_amount' => 900]);
        $medium = Order::factory()->create(['total_amount' => 100]);

        $this->assertSame([$small->id, $medium->id, $big->id], $this->adminIds('?sort=total_amount&direction=asc'));
        $this->assertSame([$big->id, $medium->id, $small->id], $this->adminIds('?sort=total_amount&direction=desc'));
    }

    public function test_default_order_is_newest_first(): void
    {
        $old = Order::factory()->create(['created_at' => now()->subDays(2)]);
        $new = Order::factory()->create(['created_at' => now()]);

        $this->assertSame([$new->id, $old->id], $this->adminIds());
    }

    public function test_admin_per_page_controls_the_page_size(): void
    {
        Order::factory()->count(12)->create();

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/orders?per_page=5')
            ->assertStatus(200)
            ->assertJsonCount(5, 'data');

        $this->assertCount(2, $this->adminIds('?per_page=5&page=3'));
    }

    public function test_admin_filters_are_validated(): void
    {
        $this->actingAs($this->admin, 'sanctum');

        $this->getJson('/api/v1/admin/orders?status=flying')->assertStatus(422)->assertJsonValidationErrors(['status']);
        $this->getJson('/api/v1/admin/orders?user_id=00000000-0000-0000-0000-000000000000')->assertStatus(422)->assertJsonValidationErrors(['user_id']);
        $this->getJson('/api/v1/admin/orders?from=not-a-date')->assertStatus(422)->assertJsonValidationErrors(['from']);
        $this->getJson('/api/v1/admin/orders?from=2026-03-01&to=2026-02-01')->assertStatus(422)->assertJsonValidationErrors(['to']);
        $this->getJson('/api/v1/admin/orders?sort=user_id')->assertStatus(422)->assertJsonValidationErrors(['sort']);
        $this->getJson('/api/v1/admin/orders?direction=up')->assertStatus(422)->assertJsonValidationErrors(['direction']);
        $this->getJson('/api/v1/admin/orders?per_page=500')->assertStatus(422)->assertJsonValidationErrors(['per_page']);
        $this->getJson('/api/v1/admin/orders?search[]=a')->assertStatus(422)->assertJsonValidationErrors(['search']);
    }

    public function test_empty_parameters_are_ignored(): void
    {
        Order::factory()->count(2)->create();

        $this->assertCount(2, $this->adminIds('?status=&search=&from=&to='));
    }

    public function test_customer_cannot_use_the_admin_list_with_filters(): void
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/v1/admin/orders?status=pending')
            ->assertStatus(403);
    }

    public function test_customer_history_can_be_filtered_by_status(): void
    {
        $user = User::factory()->create();
        $pending = Order::factory()->create(['user_id' => $user->id, 'status' => OrderStatus::PENDING]);
        Order::factory()->create(['user_id' => $user->id, 'status' => OrderStatus::DELIVERED]);

        $this->assertSame([$pending->id], $this->customerIds($user, '?status=pending'));
    }

    public function test_customer_history_can_be_filtered_by_date_range(): void
    {
        $user = User::factory()->create();
        Order::factory()->create(['user_id' => $user->id, 'created_at' => '2026-01-10 12:00:00']);
        $middle = Order::factory()->create(['user_id' => $user->id, 'created_at' => '2026-02-15 12:00:00']);

        $this->assertSame([$middle->id], $this->customerIds($user, '?from=2026-02-01&to=2026-02-28'));
    }

    public function test_customer_history_never_includes_other_customers_orders(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $mine = Order::factory()->create(['user_id' => $user->id, 'status' => OrderStatus::PENDING]);
        Order::factory()->create(['user_id' => $other->id, 'status' => OrderStatus::PENDING]);

        $this->assertSame([$mine->id], $this->customerIds($user, '?status=pending'));
        $this->assertSame([$mine->id], $this->customerIds($user));
    }

    public function test_customer_cannot_filter_history_by_another_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Order::factory()->create(['user_id' => $other->id]);

        $this->assertSame([], $this->customerIds($user, "?user_id={$other->id}"));
    }

    public function test_customer_history_supports_sorting_and_paging(): void
    {
        $user = User::factory()->create();
        $small = Order::factory()->create(['user_id' => $user->id, 'total_amount' => 10]);
        $big = Order::factory()->create(['user_id' => $user->id, 'total_amount' => 500]);

        $this->assertSame([$big->id, $small->id], $this->customerIds($user, '?sort=total_amount&direction=desc'));

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/orders/history?per_page=1')
            ->assertJsonPath('data.pagination.per_page', 1)
            ->assertJsonPath('data.pagination.total', 2)
            ->assertJsonCount(1, 'data.items');
    }

    public function test_customer_history_filters_are_validated(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $this->getJson('/api/v1/orders/history?status=flying')->assertStatus(422)->assertJsonValidationErrors(['status']);
        $this->getJson('/api/v1/orders/history?per_page=0')->assertStatus(422)->assertJsonValidationErrors(['per_page']);
        $this->getJson('/api/v1/orders/history?from=2026-03-01&to=2026-02-01')->assertStatus(422)->assertJsonValidationErrors(['to']);
    }

    public function test_guest_cannot_read_order_history(): void
    {
        $this->getJson('/api/v1/orders/history?status=pending')->assertStatus(401);
    }
}
