<?php

namespace App\Enums;

enum MovementType: string
{
    case In = 'in';
    case Out = 'out';

    public function label(): string
    {
        return match ($this) {
            self::In => 'Stock In',
            self::Out => 'Stock Out',
        };
    }

    /**
     * The reasons that are valid for this movement type. This is the single
     * source of truth used by validation, the service layer and the UI.
     *
     * @return list<MovementReason>
     */
    public function reasons(): array
    {
        return match ($this) {
            self::In => [MovementReason::Restock, MovementReason::Adjustment],
            self::Out => [MovementReason::Sale, MovementReason::Damage, MovementReason::Adjustment],
        };
    }

    public function allows(MovementReason $reason): bool
    {
        return in_array($reason, $this->reasons(), true);
    }
}
