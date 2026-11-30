<?php

namespace Tests\Feature;

use App\Livewire\ProductTable;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_can_be_searched_by_name_or_sku_and_filtered_by_category(): void
    {
        $tea = Product::factory()->create(['name' => 'Green Tea', 'sku' => 'BEV-1']);
        $soap = Product::factory()->create(['name' => 'Bath Soap', 'sku' => 'HOU-7']);

        Livewire::actingAs($this->staff())->test(ProductTable::class)
            ->assertSee([$tea->name, $soap->name])
            ->set('search', 'green')
            ->assertSee($tea->name)->assertDontSee($soap->name)
            ->set('search', 'HOU-7')
            ->assertSee($soap->name)->assertDontSee($tea->name)
            ->set('categoryId', (string) $tea->category_id)
            ->assertSee('No products found')
            ->call('clearFilters')
            ->assertSee([$tea->name, $soap->name]);
    }

    public function test_search_cannot_be_used_for_sql_injection(): void
    {
        Product::factory()->count(2)->create();

        Livewire::actingAs($this->staff())->test(ProductTable::class)
            ->set('search', "' OR 1=1 --")
            ->assertSee('No products found');

        $this->assertDatabaseCount('products', 2);
    }

    public function test_the_list_is_paginated_and_search_returns_to_page_one(): void
    {
        Product::factory()->count(config('shop.per_page') + 3)->sequence(
            fn ($sequence) => ['name' => sprintf('Item %02d', $sequence->index + 1)],
        )->create();

        Livewire::actingAs($this->staff())->test(ProductTable::class)
            ->assertSee('Item 01')->assertDontSee('Item 13')
            ->call('gotoPage', 2)
            ->assertSee('Item 13')->assertDontSee('Item 01')
            ->set('search', 'Item 01')
            ->assertSee('Item 01');
    }

    public function test_the_number_of_queries_does_not_grow_with_the_number_of_rows(): void
    {
        $this->actingAs($this->owner());

        $countQueries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            Livewire::test(ProductTable::class);
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        Product::factory()->create();
        $withOne = $countQueries();

        Product::factory()->count(8)->create();

        $this->assertSame($withOne, $countQueries());
    }
}
