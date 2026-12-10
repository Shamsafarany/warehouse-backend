<?php

namespace Tests\Feature;

use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Identity\Domain\Enums\UserRole;
use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Inventory\Infrastructure\Models\Inventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => UserRole::ADMIN]);
    }

    private function inventory(string $productName, int $stock, int $threshold = 10): Inventory
    {
        $product = Product::factory()->create(['name' => $productName]);

        return Inventory::factory()->create([
            'product_id' => $product->id,
            'stock_quantity' => $stock,
            'low_stock_threshold' => $threshold,
        ]);
    }

    private function ids(string $query = ''): array
    {
        return collect(
            $this->actingAs($this->admin, 'sanctum')
                ->getJson('/api/v1/admin/inventories' . $query)
                ->assertStatus(200)
                ->json('data.data')
        )->pluck('id')->all();
    }

    public function test_search_by_product_name(): void
    {
        $hammer = $this->inventory('Steel Hammer', 50);
        $this->inventory('Wooden Chair', 50);

        $this->assertSame([$hammer->id], $this->ids('?search=hammer'));
        $this->assertSame([$hammer->id], $this->ids('?search=STEEL'));
    }

    public function test_search_treats_wildcards_as_plain_characters(): void
    {
        $this->inventory('Steel Hammer', 50);
        $sale = $this->inventory('Sale 50% off', 50);

        $this->assertSame([], $this->ids('?search=' . urlencode('_')));
        $this->assertSame([$sale->id], $this->ids('?search=' . urlencode('50%')));
    }

    public function test_low_stock_uses_each_items_own_threshold(): void
    {
        $low = $this->inventory('Low', 5, 10);
        $this->inventory('Fine', 50, 10);
        $lowForItsThreshold = $this->inventory('Custom Threshold', 40, 100);
        $this->inventory('Custom Fine', 40, 20);

        $this->assertEqualsCanonicalizing([$low->id, $lowForItsThreshold->id], $this->ids('?low_stock=1'));
    }

    public function test_stock_exactly_at_the_threshold_is_not_low(): void
    {
        $this->inventory('At Threshold', 10, 10);

        $this->assertSame([], $this->ids('?low_stock=1'));
    }

    public function test_low_stock_zero_returns_only_healthy_items(): void
    {
        $this->inventory('Low', 5, 10);
        $healthy = $this->inventory('Fine', 50, 10);

        $this->assertSame([$healthy->id], $this->ids('?low_stock=0'));
    }

    public function test_out_of_stock_filter(): void
    {
        $empty = $this->inventory('Empty', 0);
        $some = $this->inventory('Some', 3);

        $this->assertSame([$empty->id], $this->ids('?out_of_stock=1'));
        $this->assertSame([$some->id], $this->ids('?out_of_stock=0'));
    }

    public function test_filters_can_be_combined(): void
    {
        $match = $this->inventory('Steel Hammer', 2);
        $this->inventory('Steel Chair', 50);
        $this->inventory('Wooden Hammer', 2);

        $this->assertEqualsCanonicalizing(
            [$match->id],
            $this->ids('?search=steel&low_stock=1')
        );
    }

    public function test_sort_by_stock_quantity(): void
    {
        $few = $this->inventory('A', 3);
        $many = $this->inventory('B', 90);
        $middle = $this->inventory('C', 40);

        $this->assertSame([$few->id, $middle->id, $many->id], $this->ids('?sort=stock_quantity&direction=asc'));
        $this->assertSame([$many->id, $middle->id, $few->id], $this->ids('?sort=stock_quantity&direction=desc'));
    }

    public function test_per_page_and_paging(): void
    {
        foreach (range(1, 12) as $i) {
            $this->inventory("Item {$i}", 50);
        }

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/inventories?per_page=5')
            ->assertJsonPath('data.pagination.per_page', 5)
            ->assertJsonPath('data.pagination.total', 12)
            ->assertJsonCount(5, 'data.data');

        $this->assertCount(2, $this->ids('?per_page=5&page=3'));
    }

    public function test_filters_are_validated(): void
    {
        $this->actingAs($this->admin, 'sanctum');

        $this->getJson('/api/v1/admin/inventories?low_stock=maybe')->assertStatus(422)->assertJsonValidationErrors(['low_stock']);
        $this->getJson('/api/v1/admin/inventories?out_of_stock=maybe')->assertStatus(422)->assertJsonValidationErrors(['out_of_stock']);
        $this->getJson('/api/v1/admin/inventories?sort=product_id')->assertStatus(422)->assertJsonValidationErrors(['sort']);
        $this->getJson('/api/v1/admin/inventories?direction=up')->assertStatus(422)->assertJsonValidationErrors(['direction']);
        $this->getJson('/api/v1/admin/inventories?per_page=101')->assertStatus(422)->assertJsonValidationErrors(['per_page']);
        $this->getJson('/api/v1/admin/inventories?search[]=a')->assertStatus(422)->assertJsonValidationErrors(['search']);
    }

    public function test_empty_parameters_are_ignored(): void
    {
        $this->inventory('One', 5);
        $this->inventory('Two', 50);

        $this->assertCount(2, $this->ids('?search=&low_stock=&out_of_stock='));
    }

    public function test_customer_cannot_use_the_inventory_list(): void
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/v1/admin/inventories?low_stock=1')
            ->assertStatus(403);
    }
}
