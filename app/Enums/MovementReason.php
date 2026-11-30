<?php

namespace App\Enums;

enum MovementReason: string
{
    case Restock = 'restock';
    case Sale = 'sale';
    case Damage = 'damage';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
