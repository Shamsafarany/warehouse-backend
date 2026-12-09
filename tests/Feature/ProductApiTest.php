<?php

namespace Tests\Feature;

use App\Domains\Catalog\Infrastructure\Models\Category;
use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Order\Infrastructure\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_anyone_can_view_product_list(): void
    {
        Product::factory()->count(3)->create();

        $response = $this->getJson('/api/v1/products');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'status_code',
                'message',
                'data' => [
                    'data' => [
                        '*' => [
                            'type',
                            'id',
                            'category', 
                            'name',
                            'description',
                            'price',
                            'is_active',
                            'created_at',
                            'updated_at',
                        ]
                    ],
                    'pagination' => [
                        'total',
                        'count',
                        'per_page',
                        'current_page',
                        'total_pages',
                    ]
                ]
            ]);
    }

    public function test_anyone_can_view_single_product(): void
    {
        $product = Product::factory()->create();

        $response = $this->getJson("/api/v1/products/{$product->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $product->id,
                    'name' => $product->name,
                ]
            ]);
    }

    public function test_admin_can_create_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::factory()->create();

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/products', [
                'category_id' => $category->id,
                'name' => 'New Laptop',
                'description' => 'High performance laptop',
                'price' => 1200.50,
                'is_active' => true,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'تم إنشاء المنتج بنجاح',
                'data' => [
                    'name' => 'New Laptop',
                    'price' => 1200.50,
                ]
            ]);
    }

    public function test_customer_cannot_create_product(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::factory()->create();

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/v1/admin/products', [
                'category_id' => $category->id,
                'name' => 'Forbidden Product',
                'price' => 100.00,
            ]);

        // Returns 403 because admin middleware or policy blocks non-admins
        $response->assertStatus(403);
    }

    public function test_admin_can_delete_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = Product::factory()->create();

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/admin/products/{$product->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم حذف المنتج بنجاح',
            ]);

        $this->assertSoftDeleted($product);
    }

    public function test_cannot_delete_a_product_that_is_linked_to_orders(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = Product::factory()->create();
        OrderItem::factory()->create(['product_id' => $product->id]);

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/admin/products/{$product->id}");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'status_code' => 422,
                'message' => 'لا يمكن حذف المنتج لأنه مرتبط بطلبات موجودة مسبقاً.',
            ]);

        $this->assertNotSoftDeleted($product);
    }

    public function test_create_requires_a_name(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/products', [
                'category_id' => $category->id,
                'price' => 100,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_create_requires_a_price(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/products', [
                'category_id' => $category->id,
                'name' => 'No Price',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['price']);
    }

    public function test_create_rejects_a_negative_price(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/products', [
                'category_id' => $category->id,
                'name' => 'Negative',
                'price' => -5,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['price']);
    }

    public function test_create_rejects_a_category_that_does_not_exist(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/products', [
                'category_id' => '00000000-0000-0000-0000-000000000000',
                'name' => 'Orphan',
                'price' => 10,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category_id']);
    }

    public function test_create_strips_html_tags_from_the_name(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/products', [
                'category_id' => $category->id,
                'name' => '<b>Laptop</b>',
                'price' => 10,
            ])
            ->assertStatus(201);

        $this->assertDatabaseHas('products', ['name' => 'Laptop']);
    }

    public function test_admin_create_saves_the_product_in_the_database(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/products', [
                'category_id' => $category->id,
                'name' => 'Stored Product',
                'price' => 99.5,
            ])
            ->assertStatus(201);

        $this->assertDatabaseHas('products', [
            'name' => 'Stored Product',
            'category_id' => $category->id,
        ]);
    }

    public function test_guest_cannot_create_product(): void
    {
        $category = Category::factory()->create();

        $this->postJson('/api/v1/admin/products', [
            'category_id' => $category->id,
            'name' => 'Guest Product',
            'price' => 10,
        ])->assertStatus(401);

        $this->assertDatabaseMissing('products', ['name' => 'Guest Product']);
    }

    public function test_customer_cannot_update_product(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::factory()->create();

        $this->actingAs($customer, 'sanctum')
            ->patchJson("/api/v1/admin/products/{$product->id}", ['name' => 'Hacked'])
            ->assertStatus(403);

        $this->assertDatabaseMissing('products', ['name' => 'Hacked']);
    }

    public function test_customer_cannot_delete_product(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::factory()->create();

        $this->actingAs($customer, 'sanctum')
            ->deleteJson("/api/v1/admin/products/{$product->id}")
            ->assertStatus(403);

        $this->assertNotSoftDeleted($product);
    }

    public function test_admin_can_update_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = Product::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/products/{$product->id}", [
                'name' => 'Updated Name',
                'price' => 250,
            ])
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم تحديث المنتج بنجاح',
            ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated Name',
            'price' => 250,
        ]);
    }

    public function test_partial_update_keeps_the_other_fields(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = Product::factory()->create(['name' => 'Original Name']);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/products/{$product->id}", ['price' => 777])
            ->assertStatus(200);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Original Name',
            'price' => 777,
        ]);
    }

    public function test_update_rejects_a_negative_price(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = Product::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/products/{$product->id}", ['price' => -1])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['price']);
    }

    public function test_updating_a_missing_product_returns_404(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/v1/admin/products/00000000-0000-0000-0000-000000000000', ['name' => 'X'])
            ->assertStatus(404);
    }

    public function test_showing_a_missing_product_returns_404(): void
    {
        $this->getJson('/api/v1/products/00000000-0000-0000-0000-000000000000')
            ->assertStatus(404);
    }

    public function test_deleted_product_is_hidden_from_list_and_show(): void
    {
        $product = Product::factory()->create();
        $product->delete();

        $this->getJson("/api/v1/products/{$product->id}")->assertStatus(404);

        $ids = collect($this->getJson('/api/v1/products')->json('data.data'))->pluck('id');
        $this->assertNotContains($product->id, $ids);
    }

    public function test_product_list_is_paginated_with_15_per_page(): void
    {
        Product::factory()->count(20)->create();

        $this->getJson('/api/v1/products')
            ->assertStatus(200)
            ->assertJsonPath('data.pagination.total', 20)
            ->assertJsonPath('data.pagination.per_page', 15)
            ->assertJsonPath('data.pagination.total_pages', 2)
            ->assertJsonCount(15, 'data.data');
    }

    public function test_show_returns_the_category_of_the_product(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $this->getJson("/api/v1/products/{$product->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.category.id', $category->id);
    }
}
