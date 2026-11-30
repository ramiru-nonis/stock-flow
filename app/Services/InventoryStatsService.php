<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Cache;

/**
 * Cached counters for the dashboard cards. Only plain integers are cached;
 * the lists on the dashboard are always queried live.
 */
class InventoryStatsService
{
    public const CACHE_KEY = 'inventory.dashboard-stats';

    /**
     * @return array{total_products: int, low_stock: int, categories: int, movements_last_7_days: int}
     */
    public function summary(): array
    {
        return Cache::remember(self::CACHE_KEY, config('shop.stats_cache_ttl'), fn (): array => [
            'total_products' => Product::query()->count(),
            'low_stock' => Product::query()->lowStock()->count(),
            'categories' => Category::query()->count(),
            'movements_last_7_days' => StockMovement::query()->where('created_at', '>=', now()->subDays(7))->count(),
        ]);
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
