<?php

namespace Tests\Feature;

use App\Domains\Catalog\Infrastructure\Cache\CatalogCache;
use App\Domains\Catalog\Infrastructure\Models\Category;
use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Catalog\Infrastructure\Models\ProductImage;
use App\Domains\Catalog\Presentation\Filament\Resources\Products\Pages\EditProduct;
use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Inventory\Infrastructure\Models\Inventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class CatalogCacheTest extends TestCase
{
    use RefreshDatabase;

    private function productNames(int $page = 1): array
    {
        return collect($this->getJson("/api/v1/products?page={$page}")->json('data.data'))->pluck('name')->all();
    }

    private function categoryNames(): array
    {
        return collect($this->getJson('/api/v1/categories')->json('data'))->pluck('name')->all();
    }

    public function test_product_list_is_served_from_the_cache_on_the_second_request(): void
    {
        Product::factory()->count(2)->create();
        $this->getJson('/api/v1/products')->assertStatus(200);

        DB::enableQueryLog();
        $this->getJson('/api/v1/products')->assertStatus(200);
        $productQueries = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'from "products"'));

        $this->assertCount(0, $productQueries);
    }

    public function test_category_list_is_served_from_the_cache_on_the_second_request(): void
    {
        Category::factory()->count(2)->create();
        $this->getJson('/api/v1/categories')->assertStatus(200);

        DB::enableQueryLog();
        $this->getJson('/api/v1/categories')->assertStatus(200);
        $categoryQueries = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'from "categories"'));

        $this->assertCount(0, $categoryQueries);
    }

    public function test_a_change_that_skips_the_observers_stays_hidden_until_the_cache_is_cleared(): void
    {
        Product::factory()->create(['name' => 'First']);
        $this->productNames();

        Product::withoutEvents(fn () => Product::factory()->create(['name' => 'Hidden']));

        $this->assertNotContains('Hidden', $this->productNames());
    }

    public function test_creating_a_product_clears_the_product_list_cache(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::factory()->create();
        $this->productNames();

        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/admin/products', [
            'category_id' => $category->id,
            'name' => 'Fresh Product',
            'price' => 10,
        ])->assertStatus(201);

        $this->assertContains('Fresh Product', $this->productNames());
    }

    public function test_updating_a_product_clears_the_product_list_cache(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = Product::factory()->create(['name' => 'Old Name']);
        $this->productNames();

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/products/{$product->id}", ['name' => 'New Name'])
            ->assertStatus(200);

        $names = $this->productNames();
        $this->assertContains('New Name', $names);
        $this->assertNotContains('Old Name', $names);
    }

    public function test_deleting_a_product_clears_the_product_list_cache(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = Product::factory()->create(['name' => 'Doomed']);
        $this->productNames();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/admin/products/{$product->id}")
            ->assertStatus(200);

        $this->assertNotContains('Doomed', $this->productNames());
    }

    public function test_every_page_of_the_product_list_is_cleared_together(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Product::factory()->count(20)->create();
        $this->productNames(1);
        $secondPage = $this->productNames(2);
        $product = Product::where('name', $secondPage[0])->first();

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/products/{$product->id}", ['name' => 'Renamed On Page Two'])
            ->assertStatus(200);

        $all = array_merge($this->productNames(1), $this->productNames(2));
        $this->assertContains('Renamed On Page Two', $all);
    }

    public function test_pages_are_cached_separately(): void
    {
        Product::factory()->count(20)->create();

        $this->assertCount(15, $this->productNames(1));
        $this->assertCount(5, $this->productNames(2));
    }

    public function test_renaming_a_category_clears_both_lists(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::factory()->create(['name' => 'Old Category']);
        Product::factory()->create(['category_id' => $category->id]);
        $this->categoryNames();
        $this->productNames();

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/categories/{$category->id}", ['name' => 'New Category'])
            ->assertStatus(200);

        $this->assertContains('New Category', $this->categoryNames());
        $productCategory = $this->getJson('/api/v1/products')->json('data.data.0.category.name');
        $this->assertSame('New Category', $productCategory);
    }

    public function test_creating_a_category_clears_the_category_list_cache(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->categoryNames();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/categories', ['name' => 'Brand New'])
            ->assertStatus(201);

        $this->assertContains('Brand New', $this->categoryNames());
    }

    public function test_deleting_a_category_clears_the_category_list_cache(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::factory()->create(['name' => 'Short Lived']);
        $this->categoryNames();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/admin/categories/{$category->id}")
            ->assertStatus(200);

        $this->assertNotContains('Short Lived', $this->categoryNames());
    }

    public function test_adding_a_product_updates_the_products_count_of_its_category(): void
    {
        $category = Category::factory()->create();
        $this->getJson('/api/v1/categories');

        Product::factory()->create(['category_id' => $category->id]);

        $count = collect($this->getJson('/api/v1/categories')->json('data'))
            ->firstWhere('id', $category->id)['products_count'];

        $this->assertSame(1, $count);
    }

    public function test_moving_a_product_to_another_category_updates_both_counts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $from = Category::factory()->create();
        $to = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $from->id]);
        $this->getJson('/api/v1/categories');

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/products/{$product->id}", ['category_id' => $to->id])
            ->assertStatus(200);

        $counts = collect($this->getJson('/api/v1/categories')->json('data'))->pluck('products_count', 'id');
        $this->assertSame(0, $counts[$from->id]);
        $this->assertSame(1, $counts[$to->id]);
    }

    public function test_changes_made_in_the_admin_panel_also_clear_the_cache(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = Product::factory()->create(['name' => 'Panel Old']);
        $this->productNames();

        $this->actingAs($admin);
        Livewire::test(EditProduct::class, ['record' => $product->getKey()])
            ->fillForm(['name' => 'Panel New'])
            ->call('save');

        $this->assertContains('Panel New', $this->productNames());
    }

    public function test_a_miss_then_a_hit_are_logged_for_the_product_list(): void
    {
        Product::factory()->create();
        $channel = Mockery::mock();
        Log::shouldReceive('channel')->with('admin')->andReturn($channel);
        $channel->shouldReceive('info')->once()->withArgs(fn ($message) => str_contains($message, 'Miss'));
        $channel->shouldReceive('info')->once()->withArgs(fn ($message) => str_contains($message, 'Hit'));

        $this->getJson('/api/v1/products');
        $this->getJson('/api/v1/products');
    }

    public function test_clearing_the_cache_is_logged(): void
    {
        $channel = Mockery::mock();
        Log::shouldReceive('channel')->with('admin')->andReturn($channel);
        $channel->shouldReceive('info')->once()->withArgs(fn ($message) => str_contains($message, 'Cleared'));

        CatalogCache::forgetProducts();
    }

    public function test_cached_lists_work_with_the_database_cache_store(): void
    {
        config(['cache.default' => 'database']);
        Cache::forgetDriver('database');
        $products = Product::factory()->count(2)->create();
        $products->each(fn ($product) => Inventory::factory()->create(['product_id' => $product->id]));
        $products->each(fn ($product) => ProductImage::factory()->create(['product_id' => $product->id]));
        Category::factory()->count(2)->create();

        foreach (['/api/v1/products', '/api/v1/categories'] as $url) {
            $first = $this->getJson($url)->assertStatus(200)->json('data');
            $second = $this->getJson($url)->assertStatus(200)->json('data');

            $this->assertSame($first, $second);
        }
    }
}
