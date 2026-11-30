<?php

namespace App\Exceptions;

class InsufficientStockException extends StockOperationException
{
    public function __construct(public readonly int $requested, public readonly int $available)
    {
        parent::__construct("Not enough stock: {$requested} requested but only {$available} available.");
    }
}
