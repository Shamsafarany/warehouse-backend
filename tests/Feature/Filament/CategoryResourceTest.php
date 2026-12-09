<?php

namespace Tests\Feature\Filament;

use App\Domains\Catalog\Application\Actions\Category\CreateCategoryAction;
use App\Domains\Catalog\Application\Actions\Category\DeleteCategoryAction;
use App\Domains\Catalog\Application\Actions\Category\UpdateCategoryAction;
use App\Domains\Catalog\Domain\Exceptions\CategoryHasProductsException;
use App\Domains\Catalog\Infrastructure\Models\Category;
use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Catalog\Presentation\Filament\Resources\Categories\CategoryResource;
use App\Domains\Catalog\Presentation\Filament\Resources\Categories\Pages\CreateCategory;
use App\Domains\Catalog\Presentation\Filament\Resources\Categories\Pages\EditCategory;
use App\Domains\Catalog\Presentation\Filament\Resources\Categories\Pages\ListCategories;
use App\Domains\Identity\Domain\Enums\UserRole;
use App\Domains\Identity\Infrastructure\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => UserRole::ADMIN]));
    }

    public function test_admin_sees_the_categories_in_the_list(): void
    {
        $categories = Category::factory()->count(3)->create();

        Livewire::test(ListCategories::class)
            ->assertCanSeeTableRecords($categories);
    }

    public function test_customer_cannot_open_the_categories_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::CUSTOMER]));

        $this->get(CategoryResource::getUrl())->assertStatus(403);
    }

    public function test_admin_can_create_a_category(): void
    {
        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => 'Tools', 'description' => 'Hand tools'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('categories', ['name' => 'Tools', 'description' => 'Hand tools']);
    }

    public function test_creating_a_category_calls_the_create_action(): void
    {
        $this->mock(CreateCategoryAction::class, function ($mock) {
            $mock->shouldReceive('execute')->once()->andReturn(Category::factory()->create());
        });

        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => 'Tools'])
            ->call('create');
    }

    public function test_category_name_is_required_and_unique(): void
    {
        Category::factory()->create(['name' => 'Tools']);

        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => ''])
            ->call('create')
            ->assertHasFormErrors(['name' => 'required']);

        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => 'Tools'])
            ->call('create')
            ->assertHasFormErrors(['name' => 'unique']);
    }

    public function test_admin_can_edit_a_category(): void
    {
        $category = Category::factory()->create(['name' => 'Old name']);

        Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
            ->fillForm(['name' => 'New name'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('New name', $category->fresh()->name);
    }

    public function test_editing_a_category_calls_the_update_action(): void
    {
        $category = Category::factory()->create();

        $this->mock(UpdateCategoryAction::class, function ($mock) use ($category) {
            $mock->shouldReceive('execute')->once()->andReturn($category);
        });

        Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
            ->fillForm(['name' => 'New name'])
            ->call('save');
    }

    public function test_admin_can_delete_an_empty_category(): void
    {
        $category = Category::factory()->create();

        Livewire::test(ListCategories::class)
            ->callTableAction('delete', $category);

        $this->assertModelMissing($category);
    }

    public function test_deleting_a_category_calls_the_delete_action(): void
    {
        $category = Category::factory()->create();

        $this->mock(DeleteCategoryAction::class, function ($mock) {
            $mock->shouldReceive('execute')->once()->andReturn(true);
        });

        Livewire::test(ListCategories::class)
            ->callTableAction('delete', $category);
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id]);

        Livewire::test(ListCategories::class)
            ->callTableAction('delete', $category)
            ->assertNotified((new CategoryHasProductsException())->getMessage());

        $this->assertModelExists($category);
    }
}
