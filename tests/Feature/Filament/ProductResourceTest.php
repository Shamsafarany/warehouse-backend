<?php

namespace Tests\Feature\Filament;

use App\Domains\Catalog\Application\Actions\Product\CreateProductAction;
use App\Domains\Catalog\Application\Actions\Product\DeleteProductAction;
use App\Domains\Catalog\Application\Actions\Product\UpdateProductAction;
use App\Domains\Catalog\Domain\Exceptions\ProductHasOrdersException;
use App\Domains\Catalog\Infrastructure\Models\Category;
use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Catalog\Presentation\Filament\Resources\Products\Pages\CreateProduct;
use App\Domains\Catalog\Presentation\Filament\Resources\Products\Pages\EditProduct;
use App\Domains\Catalog\Presentation\Filament\Resources\Products\Pages\ListProducts;
use App\Domains\Catalog\Presentation\Filament\Resources\Products\ProductResource;
use App\Domains\Identity\Domain\Enums\UserRole;
use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Order\Infrastructure\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => UserRole::ADMIN]));
    }

    public function test_admin_sees_the_products_in_the_list(): void
    {
        $products = Product::factory()->count(3)->create();

        Livewire::test(ListProducts::class)
            ->assertCanSeeTableRecords($products);
    }

    public function test_customer_cannot_open_the_products_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::CUSTOMER]));

        $this->get(ProductResource::getUrl())->assertStatus(403);
    }

    public function test_admin_can_create_a_product_and_its_inventory_starts_at_zero(): void
    {
        $category = Category::factory()->create();

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'category_id' => $category->id,
                'name' => 'Hammer',
                'price' => 25.5,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::where('name', 'Hammer')->first();

        $this->assertNotNull($product);
        $this->assertSame(0, $product->inventories->stock_quantity);
    }

    public function test_creating_a_product_calls_the_create_action(): void
    {
        $category = Category::factory()->create();

        $this->mock(CreateProductAction::class, function ($mock) {
            $mock->shouldReceive('execute')->once()->andReturn(Product::factory()->create());
        });

        Livewire::test(CreateProduct::class)
            ->fillForm(['category_id' => $category->id, 'name' => 'Hammer', 'price' => 10])
            ->call('create');
    }

    public function test_product_requires_a_category_name_and_price(): void
    {
        Livewire::test(CreateProduct::class)
            ->fillForm(['category_id' => null, 'name' => '', 'price' => null])
            ->call('create')
            ->assertHasFormErrors([
                'category_id' => 'required',
                'name' => 'required',
                'price' => 'required',
            ]);
    }

    public function test_admin_can_edit_a_product(): void
    {
        $product = Product::factory()->create(['name' => 'Old name']);

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['name' => 'New name'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('New name', $product->fresh()->name);
    }

    public function test_editing_a_product_calls_the_update_action(): void
    {
        $product = Product::factory()->create();

        $this->mock(UpdateProductAction::class, function ($mock) use ($product) {
            $mock->shouldReceive('execute')->once()->andReturn($product);
        });

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['name' => 'New name'])
            ->call('save');
    }

    public function test_admin_can_delete_a_product_without_orders(): void
    {
        $product = Product::factory()->create();

        Livewire::test(ListProducts::class)
            ->callTableAction('delete', $product);

        $this->assertSoftDeleted($product);
    }

    public function test_deleting_a_product_calls_the_delete_action(): void
    {
        $product = Product::factory()->create();

        $this->mock(DeleteProductAction::class, function ($mock) {
            $mock->shouldReceive('execute')->once();
        });

        Livewire::test(ListProducts::class)
            ->callTableAction('delete', $product);
    }

    public function test_product_with_orders_cannot_be_deleted(): void
    {
        $product = Product::factory()->create(['price' => 100]);
        $order = Order::factory()->create();
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => 100,
            'quantity' => 1,
            'subtotal' => 100,
        ]);

        Livewire::test(ListProducts::class)
            ->callTableAction('delete', $product)
            ->assertNotified((new ProductHasOrdersException())->getMessage());

        $this->assertNotSoftDeleted($product);
    }
}
