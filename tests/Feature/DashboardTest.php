<?php

namespace Tests\Feature;

use App\Enums\MovementReason;
use App\Models\Category;
use App\Models\Product;
use App\Services\InventoryStatsService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_and_staff_see_the_dashboard(): void
    {
        $product = Product::factory()->withStock(1)->create();
        app(StockService::class)->stockIn($product, $this->staff(), 1, MovementReason::Restock);

        foreach ([$this->owner(), $this->staff()] as $user) {
            $this->actingAs($user)->get(route('dashboard'))
                ->assertOk()
                ->assertSee(['Total Products', 'Low Stock Products', 'Total Categories', 'Recent Stock Movements', 'Low-stock alerts'])
                ->assertSee($product->name)
                ->assertViewHas('stats', ['total_products' => 1, 'low_stock' => 1, 'categories' => 1, 'movements_last_7_days' => 1])
                ->assertViewHas('recentMovements', fn ($movements) => $movements->count() === 1)
                ->assertViewHas('lowStockProducts', fn ($products) => $products->count() === 1);
        }
    }

    public function test_dashboard_counts_are_cached(): void
    {
        app(InventoryStatsService::class)->summary();

        $this->assertTrue(Cache::has(InventoryStatsService::CACHE_KEY));
    }

    public function test_the_cache_is_cleared_when_stock_changes(): void
    {
        $stats = app(InventoryStatsService::class);
        $product = Product::factory()->withStock(6, threshold: 5)->create();
        $this->assertSame(0, $stats->summary()['low_stock']);

        app(StockService::class)->stockOut($product, $this->staff(), 1, MovementReason::Sale);

        $this->assertSame(1, $stats->summary()['low_stock']);
        $this->assertSame(1, $stats->summary()['movements_last_7_days']);
    }

    public function test_the_cache_is_cleared_when_products_or_categories_change(): void
    {
        $stats = app(InventoryStatsService::class);
        $this->assertSame(0, $stats->summary()['total_products']);

        $product = Product::factory()->create();
        $this->assertSame(1, $stats->summary()['total_products']);

        $product->delete();
        $this->assertSame(0, $stats->summary()['total_products']);

        $before = $stats->summary()['categories'];
        Category::factory()->create();
        $this->assertSame($before + 1, $stats->summary()['categories']);
    }
}
