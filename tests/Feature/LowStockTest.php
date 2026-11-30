<?php

namespace Tests\Feature;

use App\Livewire\LowStockTable;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LowStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_low_stock_scope_includes_quantities_at_or_below_the_threshold(): void
    {
        $below = Product::factory()->withStock(2, threshold: 5)->create();
        $equal = Product::factory()->withStock(5, threshold: 5)->create();
        $above = Product::factory()->withStock(6, threshold: 5)->create();
        $empty = Product::factory()->withStock(0, threshold: 0)->create();

        $ids = Product::query()->lowStock()->pluck('id');

        $this->assertEqualsCanonicalizing([$below->id, $equal->id, $empty->id], $ids->all());
        $this->assertFalse($ids->contains($above->id));
    }

    public function test_each_product_uses_its_own_threshold(): void
    {
        $strict = Product::factory()->withStock(10, threshold: 20)->create();
        $relaxed = Product::factory()->withStock(10, threshold: 2)->create();

        $this->assertTrue($strict->isLowStock());
        $this->assertFalse($relaxed->isLowStock());
        $this->assertSame([$strict->id], Product::query()->lowStock()->pluck('id')->all());
    }

    public function test_deleted_products_are_not_listed(): void
    {
        Product::factory()->withStock(0)->create()->delete();

        $this->assertSame(0, Product::query()->lowStock()->count());
    }

    public function test_the_low_stock_page_can_be_searched_and_filtered(): void
    {
        $tea = Product::factory()->withStock(1)->create(['name' => 'Green Tea', 'sku' => 'TEA-9']);
        $soap = Product::factory()->withStock(0)->create(['name' => 'Bath Soap', 'sku' => 'SOAP-1']);
        $rice = Product::factory()->withStock(100)->create(['name' => 'Basmati Rice']);

        $this->actingAs($this->staff())->get(route('low-stock.index'))->assertOk();

        Livewire::test(LowStockTable::class)
            ->assertSee(['Green Tea', 'Bath Soap'])
            ->assertDontSee($rice->name)
            ->set('search', 'TEA-9')
            ->assertSee($tea->name)->assertDontSee($soap->name)
            ->set('search', '')
            ->set('categoryId', (string) $soap->category_id)
            ->assertSee($soap->name)->assertDontSee($tea->name)
            ->call('clearFilters')
            ->set('outOfStockOnly', true)
            ->assertSee($soap->name)->assertDontSee($tea->name);
    }
}
