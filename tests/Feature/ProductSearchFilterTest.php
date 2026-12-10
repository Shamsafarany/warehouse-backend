<?php

namespace Tests\Feature;

use App\Domains\Catalog\Infrastructure\Models\Category;
use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Inventory\Infrastructure\Models\Inventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductSearchFilterTest extends TestCase
{
    use RefreshDatabase;

    private function names(string $query = ''): array
    {
        return collect($this->getJson('/api/v1/products' . $query)->assertStatus(200)->json('data.data'))
            ->pluck('name')
            ->all();
    }

    private function productWithStock(array $attributes, int $stock): Product
    {
        $product = Product::factory()->create($attributes);
        Inventory::factory()->create(['product_id' => $product->id, 'stock_quantity' => $stock]);

        return $product;
    }

    public function test_search_matches_the_name(): void
    {
        Product::factory()->create(['name' => 'Steel Hammer']);
        Product::factory()->create(['name' => 'Wooden Chair']);

        $this->assertSame(['Steel Hammer'], $this->names('?search=hammer'));
    }

    public function test_search_is_case_insensitive(): void
    {
        Product::factory()->create(['name' => 'Steel Hammer']);

        $this->assertSame(['Steel Hammer'], $this->names('?search=STEEL'));
    }

    public function test_search_matches_the_description(): void
    {
        Product::factory()->create(['name' => 'Tool A', 'description' => 'Heavy duty drill']);
        Product::factory()->create(['name' => 'Tool B', 'description' => 'Light screwdriver']);

        $this->assertSame(['Tool A'], $this->names('?search=drill'));
    }

    public function test_search_matches_arabic_text(): void
    {
        Product::factory()->create(['name' => 'مطرقة فولاذية']);
        Product::factory()->create(['name' => 'كرسي خشبي']);

        $this->assertSame(['كرسي خشبي'], $this->names('?search=' . urlencode('كرسي')));
    }

    public function test_search_treats_percent_and_underscore_as_plain_characters(): void
    {
        Product::factory()->create(['name' => 'Sale 50% off']);
        Product::factory()->create(['name' => 'Sale 50 items']);
        Product::factory()->create(['name' => 'Part_A']);
        Product::factory()->create(['name' => 'PartXA']);

        $this->assertSame(['Sale 50% off'], $this->names('?search=' . urlencode('50%')));
        $this->assertSame(['Part_A'], $this->names('?search=' . urlencode('Part_A')));
    }

    public function test_search_with_no_match_returns_an_empty_list(): void
    {
        Product::factory()->create(['name' => 'Steel Hammer']);

        $this->assertSame([], $this->names('?search=nothing-like-this'));
    }

    public function test_filter_by_category(): void
    {
        $tools = Category::factory()->create();
        $furniture = Category::factory()->create();
        Product::factory()->create(['name' => 'Hammer', 'category_id' => $tools->id]);
        Product::factory()->create(['name' => 'Chair', 'category_id' => $furniture->id]);

        $this->assertSame(['Hammer'], $this->names("?category_id={$tools->id}"));
    }

    public function test_filter_by_price_range(): void
    {
        Product::factory()->create(['name' => 'Cheap', 'price' => 5]);
        Product::factory()->create(['name' => 'Middle', 'price' => 50]);
        Product::factory()->create(['name' => 'Costly', 'price' => 500]);

        $this->assertSame(['Middle'], $this->names('?min_price=10&max_price=100'));
        $this->assertEqualsCanonicalizing(['Middle', 'Costly'], $this->names('?min_price=10'));
        $this->assertEqualsCanonicalizing(['Cheap', 'Middle'], $this->names('?max_price=100'));
    }

    public function test_price_range_includes_the_boundaries(): void
    {
        Product::factory()->create(['name' => 'Exactly Ten', 'price' => 10]);

        $this->assertSame(['Exactly Ten'], $this->names('?min_price=10&max_price=10'));
    }

    public function test_filter_by_stock(): void
    {
        $this->productWithStock(['name' => 'Available'], 5);
        $this->productWithStock(['name' => 'Sold Out'], 0);

        $this->assertSame(['Available'], $this->names('?in_stock=1'));
        $this->assertSame(['Sold Out'], $this->names('?in_stock=0'));
    }

    public function test_filter_by_active_status(): void
    {
        Product::factory()->create(['name' => 'Live', 'is_active' => true]);
        Product::factory()->create(['name' => 'Hidden', 'is_active' => false]);

        $this->assertSame(['Live'], $this->names('?is_active=1'));
        $this->assertSame(['Hidden'], $this->names('?is_active=0'));
    }

    public function test_filters_can_be_combined(): void
    {
        $tools = Category::factory()->create();
        Product::factory()->create(['name' => 'Steel Hammer', 'category_id' => $tools->id, 'price' => 20]);
        Product::factory()->create(['name' => 'Steel Chair', 'category_id' => Category::factory()->create()->id, 'price' => 20]);
        Product::factory()->create(['name' => 'Steel Saw', 'category_id' => $tools->id, 'price' => 200]);

        $this->assertSame(
            ['Steel Hammer'],
            $this->names("?search=steel&category_id={$tools->id}&max_price=50")
        );
    }

    public function test_sort_by_price_in_both_directions(): void
    {
        Product::factory()->create(['name' => 'B', 'price' => 20]);
        Product::factory()->create(['name' => 'A', 'price' => 10]);
        Product::factory()->create(['name' => 'C', 'price' => 30]);

        $this->assertSame(['A', 'B', 'C'], $this->names('?sort=price&direction=asc'));
        $this->assertSame(['C', 'B', 'A'], $this->names('?sort=price&direction=desc'));
    }

    public function test_sort_by_name(): void
    {
        Product::factory()->create(['name' => 'Banana']);
        Product::factory()->create(['name' => 'Apple']);

        $this->assertSame(['Apple', 'Banana'], $this->names('?sort=name&direction=asc'));
    }

    public function test_default_order_is_newest_first(): void
    {
        Product::factory()->create(['name' => 'Old', 'created_at' => now()->subDay()]);
        Product::factory()->create(['name' => 'New', 'created_at' => now()]);

        $this->assertSame(['New', 'Old'], $this->names('?search=e'));
    }

    public function test_per_page_controls_the_page_size(): void
    {
        Product::factory()->count(12)->create(['name' => 'Same']);

        $response = $this->getJson('/api/v1/products?search=same&per_page=5')->assertStatus(200);

        $response->assertJsonCount(5, 'data.data')
            ->assertJsonPath('data.pagination.per_page', 5)
            ->assertJsonPath('data.pagination.total', 12)
            ->assertJsonPath('data.pagination.total_pages', 3);
    }

    public function test_filtered_results_can_be_paged(): void
    {
        Product::factory()->count(12)->create(['name' => 'Same']);

        $this->assertCount(2, $this->names('?search=same&per_page=5&page=3'));
    }

    public function test_per_page_is_capped_at_100(): void
    {
        $this->getJson('/api/v1/products?per_page=101')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['per_page']);
    }

    public function test_invalid_sort_column_is_rejected(): void
    {
        $this->getJson('/api/v1/products?sort=password')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['sort']);
    }

    public function test_invalid_direction_is_rejected(): void
    {
        $this->getJson('/api/v1/products?sort=price&direction=sideways')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['direction']);
    }

    public function test_unknown_category_is_rejected(): void
    {
        $this->getJson('/api/v1/products?category_id=00000000-0000-0000-0000-000000000000')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category_id']);
    }

    public function test_price_values_are_validated(): void
    {
        $this->getJson('/api/v1/products?min_price=abc')->assertStatus(422)->assertJsonValidationErrors(['min_price']);
        $this->getJson('/api/v1/products?min_price=-1')->assertStatus(422)->assertJsonValidationErrors(['min_price']);
        $this->getJson('/api/v1/products?min_price=50&max_price=10')->assertStatus(422)->assertJsonValidationErrors(['max_price']);
    }

    public function test_array_values_are_rejected_with_422_not_500(): void
    {
        $this->getJson('/api/v1/products?search[]=a')->assertStatus(422)->assertJsonValidationErrors(['search']);
        $this->getJson('/api/v1/products?sort[]=price')->assertStatus(422)->assertJsonValidationErrors(['sort']);
    }

    public function test_stock_flags_must_be_booleans(): void
    {
        $this->getJson('/api/v1/products?in_stock=maybe')->assertStatus(422)->assertJsonValidationErrors(['in_stock']);
    }

    public function test_empty_parameters_are_ignored(): void
    {
        Product::factory()->count(2)->create();

        $this->assertCount(2, $this->names('?search=&category_id=&sort='));
    }

    public function test_deleted_products_are_not_searchable(): void
    {
        Product::factory()->create(['name' => 'Gone Hammer'])->delete();

        $this->assertSame([], $this->names('?search=hammer'));
    }

    public function test_unfiltered_list_is_still_cached_but_filtered_lists_are_not(): void
    {
        Product::factory()->create(['name' => 'Steel Hammer']);
        $this->names();
        $this->names('?search=hammer');

        DB::enableQueryLog();
        $this->names();
        $plainQueries = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'from "products"'))->count();
        DB::flushQueryLog();
        $this->names('?search=hammer');
        $filteredQueries = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'from "products"'))->count();

        $this->assertSame(0, $plainQueries);
        $this->assertGreaterThan(0, $filteredQueries);
    }

    public function test_a_filtered_request_never_returns_the_cached_plain_list(): void
    {
        Product::factory()->create(['name' => 'Steel Hammer']);
        Product::factory()->create(['name' => 'Wooden Chair']);
        $this->assertCount(2, $this->names());

        $this->assertSame(['Wooden Chair'], $this->names('?search=chair'));
    }
}
