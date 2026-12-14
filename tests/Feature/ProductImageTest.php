<?php

namespace Tests\Feature;

use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Catalog\Infrastructure\Models\ProductImage;
use App\Domains\Catalog\Presentation\Filament\Resources\Products\Pages\ListProducts;
use App\Domains\Catalog\Presentation\Filament\Resources\Products\Pages\ViewProduct;
use App\Domains\Catalog\Presentation\Filament\Resources\Products\ProductResource;
use App\Domains\Identity\Domain\Enums\UserRole;
use App\Domains\Identity\Infrastructure\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_details_include_images_with_the_primary_one_first(): void
    {
        $product = Product::factory()->create();
        ProductImage::factory()->create(['product_id' => $product->id, 'url' => 'https://example.com/side.jpg', 'sort_order' => 1]);
        ProductImage::factory()->create(['product_id' => $product->id, 'url' => 'https://example.com/main.jpg', 'is_primary' => true, 'sort_order' => 2]);

        $this->getJson("/api/v1/products/{$product->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data.images')
            ->assertJsonPath('data.images.0.url', 'https://example.com/main.jpg')
            ->assertJsonPath('data.images.0.is_primary', true)
            ->assertJsonPath('data.images.1.url', 'https://example.com/side.jpg')
            ->assertJsonStructure(['data' => ['images' => ['*' => ['id', 'url', 'is_primary', 'sort_order']]]]);
    }

    public function test_product_list_includes_images(): void
    {
        $product = Product::factory()->create();
        ProductImage::factory()->create(['product_id' => $product->id, 'url' => 'https://example.com/main.jpg', 'is_primary' => true]);

        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonPath('data.data.0.images.0.url', 'https://example.com/main.jpg');
    }

    public function test_product_without_images_returns_an_empty_list(): void
    {
        $product = Product::factory()->create();

        $this->getJson("/api/v1/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.images', []);
    }

    public function test_admin_product_table_shows_the_images(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::ADMIN]));
        $product = Product::factory()->create();
        ProductImage::factory()->create(['product_id' => $product->id, 'url' => 'https://example.com/main.jpg', 'is_primary' => true]);

        Livewire::test(ListProducts::class)
            ->assertCanSeeTableRecords([$product])
            ->assertTableColumnExists('images.url')
            ->assertSee('https://example.com/main.jpg');
    }

    public function test_admin_product_view_page_shows_details_images_and_edit_button(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::ADMIN]));
        $product = Product::factory()->create(['name' => 'Steel Hammer']);
        ProductImage::factory()->create(['product_id' => $product->id, 'url' => 'https://example.com/main.jpg', 'is_primary' => true]);

        $this->get(ProductResource::getUrl('view', ['record' => $product]))
            ->assertOk()
            ->assertSee('Steel Hammer')
            ->assertSee('https://example.com/main.jpg');

        Livewire::test(ViewProduct::class, ['record' => $product->getRouteKey()])
            ->assertActionVisible('edit');
    }

    public function test_customer_cannot_open_the_product_view_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::CUSTOMER]));
        $product = Product::factory()->create();

        $this->get(ProductResource::getUrl('view', ['record' => $product]))->assertStatus(403);
    }
}
