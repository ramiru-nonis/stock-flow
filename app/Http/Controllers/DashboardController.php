<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Services\InventoryStatsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const LIST_SIZE = 8;

    public function __invoke(InventoryStatsService $stats): View
    {
        return view('dashboard', [
            'stats' => $stats->summary(),
            'recentMovements' => StockMovement::query()
                ->with(['product', 'user'])
                ->newestFirst()
                ->limit(self::LIST_SIZE)
                ->get(),
            'lowStockProducts' => Product::query()
                ->lowStock()
                ->with('category')
                ->orderBy('quantity')
                ->orderBy('name')
                ->limit(self::LIST_SIZE)
                ->get(),
        ]);
    }
}
