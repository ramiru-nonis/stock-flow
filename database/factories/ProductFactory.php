<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * For tests: factories may set "quantity" directly to arrange a starting
 * state. Application code must go through StockService.
 *
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => ucfirst(fake()->unique()->words(3, true)),
            'sku' => strtoupper(fake()->unique()->bothify('SKU-####-???')),
            'description' => fake()->sentence(),
            'selling_price' => fake()->randomFloat(2, 50, 5000),
            'quantity' => 20,
            'low_stock_threshold' => 5,
        ];
    }

    public function withStock(int $quantity, int $threshold = 5): static
    {
        return $this->state(['quantity' => $quantity, 'low_stock_threshold' => $threshold]);
    }
}
