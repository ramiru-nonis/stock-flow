<?php

namespace Tests\Feature\Authorization;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Ceylon Tea',
            'sku' => 'TEA-001',
            'category_id' => Category::factory()->create()->id,
            'description' => 'Black tea',
            'selling_price' => '650.00',
            'low_stock_threshold' => 5,
            ...$overrides,
        ];
    }

    public function test_staff_can_view_and_search_products(): void
    {
        $product = Product::factory()->create();
        $this->actingAs($this->staff());

        $this->get(route('products.index'))->assertOk()->assertSee($product->name);
        $this->get(route('products.show', $product))->assertOk()->assertSee($product->sku);
    }

    public function test_staff_cannot_create_products(): void
    {
        $payload = $this->payload();
        $this->actingAs($this->staff());

        $this->get(route('products.create'))->assertForbidden();
        $this->post(route('products.store'), $payload)->assertForbidden();

        $this->assertDatabaseCount('products', 0);
    }

    public function test_staff_cannot_edit_products(): void
    {
        $product = Product::factory()->create(['name' => 'Original']);
        $this->actingAs($this->staff());

        $this->get(route('products.edit', $product))->assertForbidden();
        $this->put(route('products.update', $product), $this->payload(['name' => 'Tampered']))->assertForbidden();

        $this->assertSame('Original', $product->fresh()->name);
    }

    public function test_staff_cannot_delete_products(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->staff())->delete(route('products.destroy', $product))->assertForbidden();

        $this->assertNotSoftDeleted($product);
    }

    public function test_staff_get_403_rather_than_validation_errors(): void
    {
        // Authorization runs before validation, so nothing is revealed.
        $this->actingAs($this->staff())->post(route('products.store'), [])->assertForbidden();
    }

    public function test_product_controls_are_hidden_from_staff(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->staff())->get(route('products.index'))
            ->assertDontSee(route('products.create'))
            ->assertDontSee(route('products.edit', $product))
            ->assertDontSee('Staff Management')
            ->assertDontSee('Stock History');
    }

    public function test_owner_sees_the_management_controls(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->owner())->get(route('products.index'))
            ->assertSee(route('products.create'))
            ->assertSee(route('products.edit', $product))
            ->assertSee('Staff Management')
            ->assertSee('Stock History');
    }

    public function test_owner_can_create_update_and_delete_products(): void
    {
        $this->actingAs($this->owner());
        $payload = $this->payload(['sku' => ' tea-001 ']);

        $this->get(route('products.create'))->assertOk();
        $this->post(route('products.store'), $payload)->assertSessionHasNoErrors();

        $product = Product::query()->sole();
        $this->assertSame('TEA-001', $product->sku, 'SKUs are trimmed and upper-cased.');
        $this->assertSame(0, $product->quantity);

        $this->get(route('products.edit', $product))->assertOk();
        $this->put(route('products.update', $product), [...$payload, 'name' => 'Green Tea'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('products.show', $product));
        $this->assertSame('Green Tea', $product->fresh()->name);

        $this->delete(route('products.destroy', $product))->assertRedirect(route('products.index'));
        $this->assertSoftDeleted($product);
    }

    public function test_quantity_cannot_be_set_through_the_product_forms(): void
    {
        $this->actingAs($this->owner());
        $payload = $this->payload(['quantity' => 500]);

        $this->post(route('products.store'), $payload)->assertSessionHasErrors('quantity');
        $this->assertDatabaseCount('products', 0);

        $product = Product::factory()->withStock(10)->create();
        $this->put(route('products.update', $product), $payload)->assertSessionHasErrors('quantity');
        $this->assertSame(10, $product->fresh()->quantity);
    }

    public function test_quantity_is_not_mass_assignable(): void
    {
        $product = Product::factory()->withStock(10)->create();

        $product->update(['quantity' => 999]);

        $this->assertSame(10, $product->fresh()->quantity);
    }

    public function test_product_input_is_validated(): void
    {
        $this->actingAs($this->owner());
        Product::factory()->create(['sku' => 'TAKEN-1']);

        $this->post(route('products.store'), $this->payload([
            'name' => '',
            'sku' => 'taken-1',
            'category_id' => 9999,
            'selling_price' => -1,
            'low_stock_threshold' => -5,
        ]))->assertSessionHasErrors(['name', 'sku', 'category_id', 'selling_price', 'low_stock_threshold']);
    }

    public function test_the_sku_of_a_deleted_product_stays_reserved(): void
    {
        Product::factory()->create(['sku' => 'OLD-1'])->delete();

        $this->actingAs($this->owner())
            ->post(route('products.store'), $this->payload(['sku' => 'OLD-1']))
            ->assertSessionHasErrors('sku');
    }

    public function test_user_supplied_text_is_escaped(): void
    {
        $product = Product::factory()->create(['name' => '<script>alert(1)</script>']);

        $this->actingAs($this->owner())->get(route('products.show', $product))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }
}
