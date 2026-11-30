<?php

namespace App\Support;

use App\Models\StockMovement;

/** Outcome of a successful stock operation. */
final readonly class StockResult
{
    public function __construct(
        public StockMovement $movement,
        public int $previousQuantity,
        public int $newQuantity,
    ) {}
}
