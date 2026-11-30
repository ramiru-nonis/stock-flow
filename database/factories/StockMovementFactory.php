<?php

namespace Database\Factories;

use App\Enums\MovementReason;
use App\Enums\MovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * For tests that need history rows. It does not change product quantities.
 *
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'user_id' => User::factory(),
            'type' => MovementType::In,
            'reason' => MovementReason::Restock,
            'quantity' => fake()->numberBetween(1, 20),
            'note' => null,
        ];
    }

    public function out(MovementReason $reason = MovementReason::Sale): static
    {
        return $this->state(['type' => MovementType::Out, 'reason' => $reason]);
    }
}
