<?php

namespace Tests\Feature\Authorization;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_view_categories(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->staff())->get(route('categories.index'))
            ->assertOk()
            ->assertSee($category->name)
            ->assertDontSee(route('categories.create'))
            ->assertDontSee(route('categories.edit', $category));
    }

    public function test_staff_cannot_manage_categories(): void
    {
        $category = Category::factory()->create(['name' => 'Original']);
        $this->actingAs($this->staff());

        $this->get(route('categories.create'))->assertForbidden();
        $this->post(route('categories.store'), ['name' => 'New'])->assertForbidden();
        $this->get(route('categories.edit', $category))->assertForbidden();
        $this->put(route('categories.update', $category), ['name' => 'Tampered'])->assertForbidden();
        $this->delete(route('categories.destroy', $category))->assertForbidden();

        $this->assertDatabaseCount('categories', 1);
        $this->assertSame('Original', $category->fresh()->name);
    }

    public function test_owner_can_create_update_and_delete_categories(): void
    {
        $this->actingAs($this->owner());

        $this->post(route('categories.store'), ['name' => 'Dairy'])->assertSessionHasNoErrors();
        $category = Category::query()->sole();

        $this->put(route('categories.update', $category), ['name' => 'Dairy & Eggs'])->assertSessionHasNoErrors();
        $this->assertSame('Dairy & Eggs', $category->fresh()->name);

        $this->delete(route('categories.destroy', $category))->assertSessionHas('success');
        $this->assertModelMissing($category);
    }

    public function test_category_names_must_be_unique(): void
    {
        Category::factory()->create(['name' => 'Dairy']);

        $this->actingAs($this->owner())
            ->post(route('categories.store'), ['name' => 'Dairy'])
            ->assertSessionHasErrors('name');
    }

    public function test_a_category_with_products_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->owner())
            ->delete(route('categories.destroy', $product->category))
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('error');

        $this->assertModelExists($product->category);
    }

    public function test_deleted_products_still_protect_their_category(): void
    {
        $product = Product::factory()->create();
        $category = $product->category;
        $product->delete();

        $this->actingAs($this->owner())
            ->delete(route('categories.destroy', $category))
            ->assertSessionHas('error');

        $this->assertModelExists($category);
    }
}
