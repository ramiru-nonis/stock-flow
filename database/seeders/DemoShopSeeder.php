<?php

namespace Database\Seeders;

use App\Enums\MovementReason;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * DEVELOPMENT AND DEMONSTRATION DATA ONLY.
 *
 * All stock is created through StockService, so every seeded quantity is fully
 * explained by the audit history. Safe to run more than once.
 */
class DemoShopSeeder extends Seeder
{
    public const OWNER_EMAIL = 'owner@stockflow.test';

    public const STAFF_EMAIL = 'staff@stockflow.test';

    /**
     * name, SKU, price (LKR), low-stock threshold, opening stock, units sold
     */
    private const CATALOGUE = [
        'Beverages' => [
            ['Ceylon Black Tea 200g', 'BEV-TEA-200', 650, 10, 60, 18],
            ['Instant Coffee 100g', 'BEV-COF-100', 1250, 8, 30, 24],
            ['Bottled Water 1.5L', 'BEV-WAT-150', 150, 24, 144, 60],
            ['Orange Juice 1L', 'BEV-JUI-100', 780, 6, 18, 18],
        ],
        'Groceries' => [
            ['Samba Rice 5kg', 'GRO-RIC-005', 1450, 10, 40, 12],
            ['White Sugar 1kg', 'GRO-SUG-001', 295, 15, 50, 38],
            ['Red Lentils 1kg', 'GRO-LEN-001', 520, 10, 35, 9],
            ['Coconut Oil 750ml', 'GRO-OIL-750', 980, 8, 20, 15],
        ],
        'Snacks' => [
            ['Cream Crackers 500g', 'SNK-CRK-500', 560, 12, 48, 21],
            ['Milk Chocolate 100g', 'SNK-CHO-100', 450, 10, 40, 33],
            ['Cassava Chips 150g', 'SNK-CHP-150', 320, 10, 30, 8],
        ],
        'Household' => [
            ['Laundry Powder 1kg', 'HOU-DET-001', 690, 8, 24, 10],
            ['Dishwash Liquid 500ml', 'HOU-DSH-500', 375, 6, 18, 14],
            ['LED Bulb 9W', 'HOU-BUL-009', 2500, 5, 15, 3],
        ],
        'Stationery' => [
            ['A4 Exercise Book 120pg', 'STA-BOK-120', 180, 20, 100, 42],
            ['Blue Ballpoint Pen (10 pack)', 'STA-PEN-010', 250, 10, 25, 7],
        ],
    ];

    public function run(StockService $stock): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Demo data is disabled in production. Use "php artisan shop:create-owner".');

            return;
        }

        $owner = $this->user('Nimal Perera (Owner)', self::OWNER_EMAIL, UserRole::Owner);
        $staff = $this->user('Kasuni Silva (Staff)', self::STAFF_EMAIL, UserRole::Staff);

        $position = 0;

        try {
            foreach (self::CATALOGUE as $categoryName => $products) {
                $category = Category::firstOrCreate(
                    ['name' => $categoryName],
                    ['description' => "{$categoryName} sold in the shop."],
                );

                foreach ($products as [$name, $sku, $price, $threshold, $opening, $sold]) {
                    $position++;

                    $product = Product::withTrashed()->firstOrCreate(['sku' => $sku], [
                        'category_id' => $category->id,
                        'name' => $name,
                        'selling_price' => $price,
                        'low_stock_threshold' => $threshold,
                    ]);

                    // Only new products get history, so re-seeding adds nothing.
                    if (! $product->wasRecentlyCreated) {
                        continue;
                    }

                    // Spread timestamps over recent days for a realistic history.
                    Carbon::setTestNow(Carbon::now()->subDays(12)->addMinutes($position * 7));
                    $stock->stockIn($product, $owner, $opening, MovementReason::Restock, 'Opening stock');

                    Carbon::setTestNow();
                    Carbon::setTestNow(Carbon::now()->subDays($position % 6)->subMinutes($position * 11));
                    $stock->stockOut($product, $staff, $sold, MovementReason::Sale, 'Counter sales');

                    if ($sku === 'HOU-BUL-009') {
                        $stock->stockOut($product, $staff, 1, MovementReason::Damage, 'Bulb cracked during shelving');
                    }

                    Carbon::setTestNow();
                }
            }
        } finally {
            Carbon::setTestNow();
        }

        $this->command?->info('Demo accounts (development only): '.self::OWNER_EMAIL.' and '.self::STAFF_EMAIL.'.');
    }

    private function user(string $name, string $email, UserRole $role): User
    {
        $user = User::firstWhere('email', $email);

        if ($user === null) {
            $user = new User(['name' => $name, 'email' => $email, 'password' => config('shop.demo_password')]);
            $user->forceFill(['role' => $role, 'email_verified_at' => now()])->save();
        }

        return $user;
    }
}
