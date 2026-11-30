<?php

namespace Tests\Feature\Api;

use App\Enums\ApiAbility;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiInventoryTest extends TestCase
{
    use RefreshDatabase;

    private function actingWithToken(User $user, ?array $abilities = null): void
    {
        Sanctum::actingAs($user, $abilities ?? ApiAbility::values());
    }

    public function test_products_are_listed_paginated_and_searchable(): void
    {
        Product::factory()->count(3)->create();
        $match = Product::factory()->create(['name' => 'Special Tea']);
        $this->actingWithToken($this->staff());

        $this->getJson('/api/products?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 4)
            ->assertJsonStructure(['data' => [['id', 'name', 'sku', 'category' => ['id', 'name'], 'price' => ['amount', 'currency'], 'converted_price', 'quantity', 'is_low_stock']], 'links', 'meta']);

        $this->getJson('/api/products?search=Special')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $match->id);
        $this->getJson('/api/products?per_page=1000')->assertUnprocessable();
    }

    public function test_a_single_product_can_be_read(): void
    {
        $product = Product::factory()->create(['selling_price' => 2500]);
        $this->actingWithToken($this->staff());

        $this->getJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.sku', $product->sku)
            ->assertJsonPath('data.price', ['amount' => '2500.00', 'currency' => 'LKR'])
            ->assertJsonPath('data.converted_price', null); // no API key in tests
    }

    public function test_missing_products_return_404_without_internal_details(): void
    {
        $this->actingWithToken($this->staff());

        $this->getJson('/api/products/999999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);
    }

    public function test_low_stock_products_can_be_listed(): void
    {
        $low = Product::factory()->withStock(1)->create();
        Product::factory()->withStock(50)->create();
        $this->actingWithToken($this->staff());

        $this->getJson('/api/low-stock')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $low->id);
    }

    public function test_the_movement_history_is_owner_only(): void
    {
        StockMovement::factory()->count(2)->create();

        $this->actingWithToken($this->staff());
        $this->getJson('/api/stock-movements')->assertForbidden();

        $this->actingWithToken($this->owner());
        $this->getJson('/api/stock-movements')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['id', 'type', 'reason', 'quantity', 'note', 'product' => ['id', 'name', 'sku'], 'user' => ['id', 'name'], 'created_at']], 'meta'])
            ->assertJsonMissingPath('data.0.user.email')
            ->assertJsonMissingPath('data.0.user.password');
    }

    public function test_movement_history_filters_are_validated(): void
    {
        $this->actingWithToken($this->owner());

        $this->getJson('/api/stock-movements?type=sideways')->assertUnprocessable()->assertJsonValidationErrors('type');
    }

    public function test_staff_can_record_a_movement_as_themselves(): void
    {
        $product = Product::factory()->withStock(10)->create();
        $user = $this->staff();
        $this->actingWithToken($user);

        $this->postJson('/api/stock-movements', [
            'product_id' => $product->id,
            'type' => 'out',
            'reason' => 'sale',
            'quantity' => 4,
            'note' => 'API sale',
            'user_id' => $this->owner()->id, // must be ignored
        ])->assertCreated()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('stock', ['previous_quantity' => 10, 'new_quantity' => 6]);

        $this->assertSame(6, $product->fresh()->quantity);
        $this->assertDatabaseHas('stock_movements', ['user_id' => $user->id, 'quantity' => 4]);
    }

    public function test_movement_input_is_validated(): void
    {
        $this->actingWithToken($this->staff());

        $this->postJson('/api/stock-movements', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['product_id', 'type', 'reason', 'quantity']);

        $product = Product::factory()->create();

        $this->postJson('/api/stock-movements', [
            'product_id' => $product->id, 'type' => 'in', 'reason' => 'sale', 'quantity' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors(['reason', 'quantity']);

        $this->postJson('/api/stock-movements', [
            'product_id' => $product->id, 'type' => ['in'], 'reason' => 'restock', 'quantity' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors('type');

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_insufficient_stock_returns_422(): void
    {
        $product = Product::factory()->withStock(2)->create();
        $this->actingWithToken($this->staff());

        $this->postJson('/api/stock-movements', [
            'product_id' => $product->id, 'type' => 'out', 'reason' => 'sale', 'quantity' => 3,
        ])->assertUnprocessable()->assertJsonValidationErrors('quantity');

        $this->assertSame(2, $product->fresh()->quantity);
    }

    public function test_a_read_only_token_cannot_change_stock(): void
    {
        $product = Product::factory()->withStock(10)->create();
        $this->actingWithToken($this->owner(), [ApiAbility::Read->value]);

        $this->postJson('/api/stock-movements', [
            'product_id' => $product->id, 'type' => 'out', 'reason' => 'sale', 'quantity' => 1,
        ])->assertForbidden();

        $this->assertSame(10, $product->fresh()->quantity);
    }

    public function test_a_write_only_token_cannot_read(): void
    {
        $this->actingWithToken($this->owner(), [ApiAbility::WriteStock->value]);

        $this->getJson('/api/products')->assertForbidden();
        $this->getJson('/api/stock-movements')->assertForbidden();
    }

    public function test_the_api_offers_no_way_to_manage_products_or_staff(): void
    {
        $product = Product::factory()->create();
        $this->actingWithToken($this->staff());

        $this->postJson('/api/products', ['name' => 'x'])->assertMethodNotAllowed();
        $this->putJson("/api/products/{$product->id}", ['name' => 'x'])->assertMethodNotAllowed();
        $this->deleteJson("/api/products/{$product->id}")->assertMethodNotAllowed();
        $this->postJson('/api/staff', ['name' => 'x'])->assertNotFound();

        $this->assertNotSoftDeleted($product);
    }
}
