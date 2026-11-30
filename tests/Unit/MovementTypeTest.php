<?php

namespace Tests\Unit;

use App\Enums\MovementReason;
use App\Enums\MovementType;
use PHPUnit\Framework\TestCase;

class MovementTypeTest extends TestCase
{
    public function test_stock_in_allows_restock_and_adjustment_only(): void
    {
        $this->assertSame([MovementReason::Restock, MovementReason::Adjustment], MovementType::In->reasons());
        $this->assertFalse(MovementType::In->allows(MovementReason::Sale));
        $this->assertFalse(MovementType::In->allows(MovementReason::Damage));
    }

    public function test_stock_out_allows_sale_damage_and_adjustment_only(): void
    {
        $this->assertSame(
            [MovementReason::Sale, MovementReason::Damage, MovementReason::Adjustment],
            MovementType::Out->reasons(),
        );
        $this->assertFalse(MovementType::Out->allows(MovementReason::Restock));
    }
}
